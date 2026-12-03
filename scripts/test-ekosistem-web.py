"""Alur Chromium Fase 5 untuk server lokal dan database rancak_trip_e2e."""
import json
import os
import re
import subprocess
from uuid import uuid4

from playwright.sync_api import expect, sync_playwright

base = os.getenv("RANCAK_WEB_TEST_URL", "http://127.0.0.1:3001")
assert re.fullmatch(r"http://(127\.0\.0\.1|localhost):[0-9]+", base)
container = os.getenv("RANCAK_E2E_API_CONTAINER", "rancak-fase2-web")
bootstrap = r"""
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local','testing') || DB::connection()->getDatabaseName()!=='rancak_trip_e2e') exit(1);
"""
def fixture(command, data=None):
    return subprocess.run(["docker", "exec", "-i", container, "php", "-r", bootstrap+command],
                          input=json.dumps(data), capture_output=True, text=True, check=True).stdout

create = r"""
$rows=[];
foreach(['WISATAWAN','SUPER_ADMIN','WISATAWAN'] as $role){
    $password=Illuminate\Support\Str::random(30);
    $email='uji-ekosistem-'.Illuminate\Support\Str::uuid().'@example.test';
    $u=App\Models\User::factory()->create(['name'=>'DEMO Penguji','email'=>$email,'password'=>$password]);
    $u->roles()->attach(App\Models\Role::where('code','WISATAWAN')->firstOrFail(),['status'=>'APPROVED']);
    if($role==='SUPER_ADMIN'){
        $u->roles()->attach(App\Models\Role::where('code',$role)->firstOrFail(),['status'=>'APPROVED']);
        $u->forceFill(['mfa_secret'=>OTPHP\TOTP::generate()->getSecret()])->save();
    }
    $rows[]=compact('email','password');
}
echo json_encode($rows,JSON_THROW_ON_ERROR);
"""
accounts=json.loads(fixture(create))
key=uuid4().hex[:10]
def login(browser, account):
    page=browser.new_context(viewport={"width":390,"height":840}).new_page()
    page.goto(base+"/wisata")
    page.on("dialog",lambda d:d.accept())
    click(page,"Masuk")
    page.get_by_label("Email",exact=True).fill(account["email"])
    page.get_by_label("Sandi",exact=True).fill(account["password"])
    page.locator("#page").get_by_role("button",name="Masuk",exact=True).click()
    expect(page.get_by_role("heading",name="Profil")).to_be_visible()
    return page

def click(page,label):
    page.get_by_role("button",name=label,exact=True).click()

try:
    with sync_playwright() as pw:
        browser=pw.chromium.launch(executable_path=os.getenv("CHROMIUM_BIN","/usr/bin/chromium"),args=["--no-sandbox","--disable-dev-shm-usage"])
        traveler=login(browser,accounts[0])
        click(traveler,"Pengaduan saya")
        traveler.get_by_label("Kategori",exact=True).select_option("teknis")
        traveler.get_by_label("Judul masalah").fill("DEMO "+key)
        traveler.get_by_label("Deskripsi masalah").fill("Pengujian alur penanganan")
        click(traveler,"Kirim pengaduan")
        expect(traveler.get_by_role("heading",name="DEMO "+key)).to_be_visible()
        admin=login(browser,accounts[1])
        code=fixture(r"""$email=json_decode(stream_get_contents(STDIN),true);$user=App\Models\User::where('email',$email)->firstOrFail();echo OTPHP\TOTP::createFromSecret($user->mfa_secret)->now();""",accounts[1]["email"])
        admin.get_by_label("Kode autentikator Super Admin").fill(code)
        click(admin,"Aktifkan Super Admin")
        click(admin,"Moderasi");click(admin,"Pengaduan pengguna");click(admin,"DEMO "+key+" · open")
        admin.get_by_label("Pesan penanganan").fill("Pengaduan sedang diperiksa")
        admin.get_by_label("Status berikutnya").select_option("in_progress");click(admin,"Simpan perubahan")
        expect(admin.get_by_text("in_progress · Pengaduan sedang diperiksa",exact=True)).to_be_visible()
        click(admin,"Moderasi");click(admin,"Kelola publikasi");click(admin,"Pusat bantuan")
        admin.get_by_label("Judul",exact=True).fill("DEMO FAQ "+key);click(admin,"Buat draf")
        admin.get_by_label("Isi",exact=True).fill("Jawaban uji publikasi mandiri")
        admin.get_by_label("Kategori",exact=True).fill("panduan");click(admin,"Simpan draf")
        expect(admin.get_by_text("Jawaban uji publikasi mandiri",exact=True).first).to_be_visible()
        click(admin,"Terbitkan")
        expect(admin.get_by_text(re.compile("Revisi ")).first).to_be_visible()
        guest=browser.new_context(viewport={"width":360,"height":800}).new_page()
        guest.goto(base+"/wisata");click(guest,"Informasi dan bantuan");click(guest,"Pusat bantuan")
        guest.get_by_label("Cari judul").fill(key);click(guest,"Terapkan filter");click(guest,"DEMO FAQ "+key)
        expect(guest.get_by_text("Jawaban uji publikasi mandiri",exact=True)).to_be_visible()
        assert guest.evaluate("document.documentElement.scrollWidth===innerWidth")
        # Periksa satu siklus moderasi sebagai tiga akun melalui HTTP sungguhan.
        reporter=login(browser,accounts[2])
        def private(page,path,method="GET",body=None):
            return page.evaluate("""async ({path,method,body})=>{
                const csrf=document.querySelector('meta[name=csrf-token]').content;
                const response=await fetch('/wisata/api/'+path,{method,credentials:'same-origin',
                  headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                  body:body===null?undefined:JSON.stringify(body)});
                return {status:response.status,data:response.status===204?null:await response.json()};
            }""",{"path":path,"method":method,"body":body})
        # Memuat ulang halaman mengambil token CSRF sesi terkini.
        for client in [traveler,reporter,admin]:
            client.reload()
            expect(client.get_by_role("heading",name="Kenali ranah Minang")).to_be_visible()
        dest=guest.request.get(base+'/api/v1/destinations').json()['data'][0]['id']
        endpoint=f'me/destinations/{dest}/review'
        click(traveler,"Eksplorasi")
        traveler.get_by_role("button",name="Lihat detail",exact=True).first.click()
        traveler.get_by_role("button",name=re.compile(r"^(Ulasan wisatawan|.* ulasan)$")).click()
        traveler.get_by_label("Rating",exact=True).select_option("4")
        traveler.get_by_label("Ulasan Anda",exact=True).fill("DEMO ulasan "+key)
        with traveler.expect_response(lambda response: response.url.endswith("/"+endpoint) and response.request.method=="PUT") as saved:
            click(traveler,"Simpan ulasan")
        assert saved.value.status==201
        review_id=saved.value.json()['data']['id']
        expect(traveler.get_by_text("DEMO ulasan "+key,exact=True).first).to_be_visible()
        visible=lambda:guest.request.get(f'{base}/api/v1/destinations/{dest}').json()['data']['rating_count']
        count=visible()
        report=private(reporter,'me/reports','POST',{'resource_type':'review','resource_id':str(review_id),'category':'informasi','description':'DEMO pemeriksaan'})
        assert report['status']==201 and visible()==count
        cases=private(admin,'administration/cases')['data']['data']
        case=next(c for c in cases if c['resource_type']=='review' and c['resource_id']==str(review_id))
        click(admin,"Moderasi")
        click(admin,"Kasus dan laporan")
        click(admin,f"review #{review_id} · open")
        for action in ['inspect','hide','resolve']:
            admin.get_by_label("Tindakan",exact=True).select_option(action)
            admin.get_by_label("Alasan atau catatan",exact=True).fill("DEMO "+action)
            with admin.expect_response(lambda response: response.url.endswith(f"/cases/{case['id']}/{action}")) as handled:
                click(admin,"Terapkan tindakan")
            assert handled.value.status==200
            expect(admin.get_by_text("kasus_"+action+" · ",exact=False).first).to_be_visible()
        assert visible()==count-1
        assert private(traveler,endpoint,'PUT',{'rating':5,'body':'DEMO revisi'})['status']==403
        assert any(n['action']=='ulasan_hide' for n in private(traveler,'notifications')['data']['data']['data'])
        ticket=next(r for r in private(admin,'administration/tickets')['data']['data'] if r['subject']=='DEMO '+key)
        assert private(admin,f"administration/tickets/{ticket['id']}/updates",'POST',{'status':'resolved','message':'Selesai diperiksa'})['status']==200
        assert private(reporter,f"me/tickets/{ticket['id']}")['status']==404
        assert private(traveler,f"me/tickets/{ticket['id']}")['data']['data']['status']=='resolved'
        for kind in ['event','news','culture']:
            path='administration/editorial/'+kind
            entry=private(admin,path,'POST',{'title':'DEMO '+kind+' '+key})['data']['data']['id']
            public=f'{base}/api/v1/editorial/{kind}/{entry}'
            assert guest.request.get(public).status==404
            payload={'body':'Isi DEMO','category':'uji','summary':'Ringkasan','author':'Tim penguji','source':'Fixture lokal'}
            if kind=='event':
                payload.update(start_at='2027-03-12T09:00',end_at='2027-03-12T10:00',event_status='scheduled',venue='Lokasi DEMO',address='Alamat uji',organizer='Panitia uji')
            def change(action,version,**fields):
                assert private(admin,f'{path}/{entry}/{action}','POST',dict(version=version,**fields))['status']==200
            change('draft',1,content=payload)
            change('publish',2)
            assert guest.request.get(public).status==200
            version=3
            if kind=='event':
                change('draft',3,content={'event_status':'postponed'})
                change('publish',4)
                assert guest.request.get(public).json()['data']['event_status']=='postponed'
                version=5
            change('archive',version)
            assert guest.request.get(public).status==404
        assert private(admin,'administration/overview')['status']==200
        browser.close()
finally:
    fixture(r"""foreach(json_decode(stream_get_contents(STDIN),true) as $email){
        if(!preg_match('/^uji-ekosistem-[a-f0-9-]+@example\.test$/D',$email))exit(1);
        $u=App\Models\User::where('email',$email)->firstOrFail();$u->forceFill(['is_active'=>false])->save();App\Support\TravelerAccess::revoke($u);
    }""",[account["email"] for account in accounts])
print("Lulus alur situs pengaduan, MFA, penanganan admin, publikasi FAQ dan pembacaan tamu.")
