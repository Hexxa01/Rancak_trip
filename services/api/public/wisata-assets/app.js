const page = document.querySelector('#page');
const nav = document.querySelector('#nav');
const status = document.querySelector('#status');
let csrf = document.querySelector('meta[name="csrf-token"]').content;
let user;
let navigation = 0;
const account = '/wisata/api/auth';
const me = '/wisata/api/me';
const publicApi = '/api/v1';

class ApiError extends Error {
    constructor(message, code, fields) {
        super(message);
        this.code = code;
        this.fields = fields;
    }
}

async function api(path, method = 'GET', body) {
    const response = await fetch(path, {
        method, credentials: 'same-origin',
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const payload = response.status === 204 ? {} : await response.json();
    if (!response.ok) {
        throw new ApiError(payload.message ?? 'Permintaan gagal.', response.status, payload.errors);
    }
    if (payload.data?.csrf_token) csrf = payload.data.csrf_token;
    return payload;
}

function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function notice(message, error = false) {
    status.textContent = message;
    status.classList.toggle('error', error);
}

function button(label, action, secondary = false) {
    const node = element('button', label, secondary ? 'secondary' : undefined);
    node.type = 'button';
    node.addEventListener('click', () => run(node, action));
    return node;
}

async function run(control, action) {
    if (control.disabled) return;
    control.disabled = true;
    notice('');
    try {
        await action();
    } catch (error) {
        if (error.code === 401 && user) {
            user = undefined;
            show('masuk');
        }
        const details = Object.values(error.fields ?? {}).flat().join(' ');
        notice(details || (error instanceof ApiError ? error.message : 'Koneksi bermasalah. Coba lagi.'), true);
    } finally {
        control.disabled = false;
    }
}

function field(name, label, type = 'text', value = '', required = true) {
    return {name, label, type, value, required};
}

function form(fields, label, submit) {
    const node = element('form');
    for (const item of fields) {
        const wrapper = element('label', item.label);
        const input = element(item.type === 'textarea' ? 'textarea' : 'input');
        if (item.type !== 'textarea') input.type = item.type;
        if (item.type === 'password') input.autocomplete = item.name === 'password_confirmation' ? 'new-password' : 'off';
        input.name = item.name;
        input.value = item.value ?? '';
        input.required = item.required;
        wrapper.append(input);
        node.append(wrapper);
    }
    const control = element('button', label);
    control.type = 'submit';
    node.append(control);
    node.addEventListener('submit', event => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(node));
        run(control, () => submit(values));
    });
    return node;
}

function rebuildNav() {
    nav.replaceChildren(button('Beranda', () => show('beranda'), true), button('Eksplorasi', () => show('eksplorasi'), true));
    if (user?.active_role === 'WISATAWAN') {
        nav.append(button('Trip Planner', () => show('perjalanan'), true), button('Favorit', () => show('favorit'), true));
    }
    nav.append(button('UMKM lokal',()=>show('direktori'),true));
    if(user?.active_role==='UMKM')nav.append(button('Usaha saya',()=>show('usaha')));
    if(user?.active_role==='POKDARWIS') nav.append(button('Destinasi kelolaan',()=>show('mitra')),button('Notifikasi',()=>show('notifikasi')));
    if(user?.active_role==='SUPER_ADMIN') nav.append(button('Moderasi',()=>show('moderasi')));
    nav.append(button(user ? 'Profil' : 'Masuk', () => show(user ? 'profil' : 'masuk'), true));
}

function show(screen, options) {
    navigation += 1;
    const id = navigation;
    rebuildNav();
    notice('');
    page.replaceChildren(element('p', 'Memuat…'));
    Promise.resolve(render(screen, options)).then(content => {
        if (id === navigation) page.replaceChildren(content);
    }).catch(error => {
        if (id !== navigation) return;
        if (error.code === 401 && user) {
            user = undefined;
            show('masuk');
            notice('Sesi telah berakhir. Silakan masuk kembali.', true);
            return;
        }
        page.replaceChildren(element('p', error instanceof ApiError ? error.message : 'Koneksi bermasalah.'), button('Coba lagi', () => show(screen, options)));
    });
}

const titled = (title) => {
    const content = element('div');
    content.append(element('h1', title));
    return content;
};

async function render(screen, option) {
    switch (screen) {
        case 'direktori': return directory(option||{});
        case 'detail-usaha': return publicBusiness(option);
        case 'usaha': return businessManager(option||{});
        case 'daftar-umkm': return organizationForm(null,true);
        case 'mitra': return partnerScreen(option || {});
        case 'moderasi': return moderationScreen(option || {});
        case 'notifikasi': return notificationScreen();
        case 'pendaftaran': return organizationForm();
        case 'beranda': {
            const content = titled('Kenali ranah Minang');
            content.className = 'hero';
            content.append(element('p', 'Jelajahi informasi wisata Sumatera Barat.'), button('Jelajahi destinasi', () => show('eksplorasi')));
            return content;
        }
        case 'masuk':
        case 'daftar':
        case 'lupa':
        case 'reset':
            return authForm(screen);
        case 'profil':
            return profile();
        case 'eksplorasi':
        case 'favorit':
            return catalog(screen, option);
        case 'destinasi':
            return destination(option);
        case 'perjalanan':
            return tripList(option);
        case 'editor':
            return tripEditor(option);
        default:
            return titled('Halaman tidak tersedia');
    }
}

function authForm(mode) {
    const titles = {masuk: 'Masuk', daftar: 'Daftar', lupa: 'Lupa sandi', reset: 'Atur ulang sandi'};
    const endpoints = {masuk: 'login', daftar: 'register', lupa: 'forgot-password', reset: 'reset-password'};
    const content = titled(titles[mode]);
    const inputs = [field('email', 'Email', 'email')];
    if (mode === 'daftar') inputs.unshift(field('name', 'Nama'));
    if (mode === 'reset') inputs.push(field('code', 'Kode dari email'));
    if (mode !== 'lupa') inputs.push(field('password', 'Sandi', 'password'));
    if (mode === 'daftar' || mode === 'reset') inputs.push(field('password_confirmation', 'Ulangi sandi', 'password'));
    content.append(form(inputs, titles[mode], async values => {
        const payload = await api(`${account}/${endpoints[mode]}`, 'POST', values);
        if (mode === 'lupa') {
            show('reset');
            notice(payload.data.message);
        } else if (mode === 'reset') {
            user = undefined;
            show('masuk');
            notice('Sandi diperbarui. Silakan masuk kembali.');
        } else {
            user = payload.data;
            show('profil');
        }
    }));
    const actions = element('div', undefined, 'actions');
    for (const [key, label] of Object.entries(titles)) {
        if (key !== mode) actions.append(button(label, () => show(key), true));
    }
    content.append(actions);
    return content;
}

function profile() {
    if (!user) return authForm('masuk');
    const content = titled('Profil');
    content.append(element('p', user.email),button('Notifikasi akun',()=>show('notifikasi'),true));
    content.append(form([field('name', 'Nama', 'text', user.name)], 'Simpan profil', async values => {
        user = (await api(`${account}/me`, 'PATCH', values)).data;
        notice('Profil disimpan.');
    }));
    if (!user.email_verified) {
        content.append(element('h2', 'Verifikasi email'), form([field('code', 'Kode dari email')], 'Verifikasi', async values => {
            user = (await api(`${account}/verify-email`, 'POST', values)).data;
            show('profil');
        }), button('Kirim ulang kode', async () => {
            await api(`${account}/send-verification`, 'POST');
            notice('Kode baru diminta.');
        }, true));
    } else {
        content.append(element('p', `Peran aktif: ${user.roles.find(role => role.code === user.active_role)?.name ?? 'Belum dipilih'}`));
        if(user.active_role==='WISATAWAN' && !user.roles.some(role=>role.code==='POKDARWIS')) content.append(button('Daftar Pokdarwis',()=>show('pendaftaran')));
        if(user.active_role==='WISATAWAN'&&!user.roles.some(r=>r.code==='UMKM'))content.append(button('Daftar UMKM',()=>show('daftar-umkm')));
        for (const role of user.roles) {
            if (role.code === 'SUPER_ADMIN') {
                content.append(form([field('mfa_code', 'Kode autentikator Super Admin')], 'Aktifkan Super Admin', values => switchRole(role.code, values)));
            } else if (role.code !== user.active_role) {
                content.append(button(`Aktifkan ${role.name}`, () => switchRole(role.code), true));
            }
        }
    }
    content.append(form([field('password', 'Sandi untuk memperbarui sesi', 'password')], 'Perbarui sesi', async values => {
        user = (await api(`${account}/renew`, 'POST', values)).data;
        show('profil');
        notice('Sesi diperbarui.');
    }));
    content.append(button('Keluar', async () => {
        await api(`${account}/logout`, 'POST');
        window.location.reload();
    }, true));
    return content;
}

async function switchRole(role, fields = {}) {
    user = (await api(`${account}/select-role`, 'POST', {role, ...fields})).data;
    show('profil');
}

function pagination(content, current, last, go) {
    const actions = element('div', undefined, 'actions');
    if (current > 1) actions.append(button('Sebelumnya', () => go(current - 1), true));
    if (current < last) actions.append(button('Berikutnya', () => go(current + 1), true));
    content.append(actions);
}

async function catalog(screen, settings = {}) {
    const favorite = screen === 'favorit';
    if (favorite && user?.active_role !== 'WISATAWAN') return profile();
    const {filters = {}, recommended = false, pageNumber = 1, pick} = settings;
    const query = new URLSearchParams({page: pageNumber, ...filters});
    const url = favorite ? `${me}/favorites` : `${publicApi}/destinations${recommended ? '/recommendations' : ''}`;
    const result = await api(`${url}?${query}`);
    const content = titled(favorite ? 'Favorit' : 'Eksplorasi');
    if (!favorite) {
        content.append(form([field('search', 'Nama destinasi', 'text', filters.search, false)], 'Cari', values => {
            show(screen, {filters: values.search ? values : {}, pick});
        }));
        const [regions, categories, facilities] = await Promise.all([
            api(`${publicApi}/regions`), api(`${publicApi}/categories`), api(`${publicApi}/facilities`),
        ]);
        const panel = element('details', undefined, 'card');
        panel.open = recommended;
        panel.append(element('summary', 'Filter rekomendasi'));
        const filterForm = form([
            field('min_price', 'Harga minimum (Rp)', 'number', filters.min_price, false),
            field('max_price', 'Harga maksimum (Rp)', 'number', filters.max_price, false),
            field('budget', 'Anggaran per destinasi (Rp)', 'number', filters.budget, false),
        ], 'Tampilkan rekomendasi', values => {
            show(screen, {recommended: true, filters: Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '')), pick});
        });
        filterForm.prepend(
            selectField('status', 'Status', [['OPEN', 'Buka'], ['TEMPORARILY_CLOSED', 'Tutup sementara'], ['UNDER_MAINTENANCE', 'Dalam perawatan']], filters.status),
            selectField('facility', 'Fasilitas', facilities.data.map(item => [item.slug, item.name]), filters.facility),
            selectField('category', 'Kategori', categories.data.map(item => [item.slug, item.name]), filters.category),
            selectField('region_id', 'Wilayah', regions.data.map(item => [item.id, item.name]), filters.region_id),
        );
        filterForm.append(button('Terapkan ke eksplorasi',()=>show(screen,{filters:Object.fromEntries([...new FormData(filterForm)].filter(([k,v])=>v && k!=='budget')),pick})));
        panel.append(filterForm);
        content.append(panel,button('Peta destinasi',()=>window.open('/wisata/peta','_blank','noopener')));
    }
    if (!result.data.length) content.append(element('p', favorite ? 'Belum ada favorit.' : 'Belum ada destinasi yang sesuai.'));
    for (const item of result.data) {
        const card = element('article', undefined, 'card');
        card.append(element('h2', item.name), element('p', item.summary));
        if (recommended) card.append(element('small', item.indicative_price_idr == null ? 'Harga belum diketahui' : `Estimasi Rp ${item.indicative_price_idr}`));
        card.append(button(pick ? 'Pilih destinasi' : 'Lihat detail', () => pick ? pick(item) : show('destinasi', item.id)));
        content.append(card);
    }
    pagination(content, result.meta.current_page, result.meta.last_page, next => show(screen, {...settings, pageNumber: next}));
    return content;
}

function selectField(name, label, options, current) {
    const wrapper = element('label', label);
    const select = element('select');
    select.name = name; select.setAttribute('aria-label',label);
    for (const [value, text] of [['', 'Pilih'], ...options]) {
        const option = element('option', text);
        option.value = value;
        option.selected = String(value) === String(current ?? '');
        select.append(option);
    }
    wrapper.append(select);
    return wrapper;
}

async function destination(id) {
    const {data} = await api(`${publicApi}/destinations/${id}`);
    const content = titled(data.name);
    content.append(element('p', data.description), element('p', data.address),publicGallery(data.media),button('UMKM di wilayah ini',()=>show('direktori',{filters:{region_id:data.region.id}}),true));
    content.append(element('p', statusLabels[data.operation_status]),element('p',data.status_reason || ''),element('p',data.indicative_price_idr==null?'Harga belum diketahui':'Harga informatif Rp '+data.indicative_price_idr));
    for(const h of data.opening_hours||[]) content.append(element('p',weekdays[h.weekday-1]+' · '+(h.is_closed?'Tutup':h.opens_at+'–'+h.closes_at)+' WIB'));
    if(data.latitude!=null && data.longitude!=null) content.append(mapLink(data));
    if(data.contact) {
        const link=element('a','Hubungi pengelola');link.href='tel:'+data.contact.replace(/[^+0-9]/g,'');
        link.addEventListener('click',()=>api(publicApi+'/destinations/'+id+'/contact','POST').catch(()=>{}));content.append(link);
    }
    if (!user) {
        content.append(button('Masuk untuk menyimpan favorit', () => show('masuk')));
    } else if (user.active_role === 'WISATAWAN') {
        let favorite = (await api(`${me}/favorites/${id}`)).data.favorite;
        const save = button(favorite ? 'Hapus favorit' : 'Simpan sebagai favorit', async () => {
            await api(`${me}/favorites/${id}`, favorite ? 'DELETE' : 'PUT');
            favorite = !favorite;
            save.textContent = favorite ? 'Hapus favorit' : 'Simpan sebagai favorit';
        });
        content.append(save, button('Tambahkan ke perjalanan', () => show('perjalanan', {add: data}), true));
    }
    return content;
}

async function tripList(settings = {}) {
    if (user?.active_role !== 'WISATAWAN') return profile();
    const {pageNumber = 1, add} = settings;
    const result = await api(`${me}/itineraries?page=${pageNumber}`);
    const content = titled('Trip Planner');
    if (add) content.append(element('p', `Pilih perjalanan untuk menambahkan ${add.name}.`));
    content.append(button('Buat perjalanan', () => show('editor', {add})));
    if (!result.data.length) content.append(element('p', 'Belum ada perjalanan.'));
    for (const plan of result.data) {
        const card = element('article', undefined, 'card');
        card.append(element('h2', plan.name), element('p', `${plan.start_date} – ${plan.end_date}`), button('Buka', () => show('editor', {id: plan.id, add})));
        content.append(card);
    }
    pagination(content, result.current_page, result.last_page, next => show('perjalanan', {...settings, pageNumber: next}));
    return content;
}

async function tripEditor(settings = {}) {
    if (user?.active_role !== 'WISATAWAN') return profile();
    const {id, draft, add} = settings;
    const plan = draft ?? (id ? (await api(`${me}/itineraries/${id}`)).data : {name: '', start_date: '', end_date: '', notes: '', days: []});
    const content = titled(id ? 'Detail perjalanan' : 'Buat perjalanan');
    const header = form([
        field('name', 'Nama perjalanan', 'text', plan.name),
        field('start_date', 'Tanggal mulai', 'date', plan.start_date),
        field('end_date', 'Tanggal selesai', 'date', plan.end_date),
        field('notes', 'Catatan perjalanan', 'textarea', plan.notes, false),
    ], id ? 'Simpan perubahan' : 'Buat perjalanan', async values => {
        const outside = plan.days.some(day => (day.date < values.start_date || day.date > values.end_date) && day.stops.length);
        if (outside && !window.confirm('Hapus persinggahan di luar rentang tanggal yang baru?')) return;
        const {data} = await api(`${me}/itineraries${id ? `/${id}` : ''}`, id ? 'PATCH' : 'POST', {
            ...values, ...(id ? {version: plan.version} : {}),
            days: plan.days.filter(day => day.date >= values.start_date && day.date <= values.end_date).map(day => ({
                date: day.date, stops: day.stops.map(stop => ({
                    ...(stop.id ? {id: stop.id} : {destination_id: stop.destination_id}),
                    visit_time: stop.visit_time || null, duration_minutes: stop.duration_minutes || null, notes: stop.notes || null,
                })),
            })),
        });
        show('editor', {id: data.id, add: id ? undefined : add});
        notice('Perjalanan disimpan.');
    });
    content.append(header);
    if (!id) return content;
    function retainHeader() {
        Object.assign(plan, Object.fromEntries(new FormData(header)));
    }
    function redraw(nextAdd = add) {
        retainHeader();
        show('editor', {id, draft: plan, add: nextAdd});
    }
    if (add) content.append(element('p', `Pilih hari untuk ${add.name}.`));
    for (const warning of plan.warnings ?? []) content.append(element('p', `${warning.date}: ${warning.message}`));
    const cost = plan.known_cost_idr == null ? 'belum diketahui' : `Rp ${plan.known_cost_idr}`;
    content.append(element('p', `Estimasi informatif: ${cost}. Harga belum diketahui: ${plan.unknown_price_count ?? 0}. Jadwal WIB.`));
    const daysPanel = element('div');
    for (const day of plan.days) {
        const section = element('section', undefined, 'card');
        section.append(element('h2', day.date));
        function insert(item) {
            day.stops.push({destination_id: item.id, destination_name: item.name, available: true});
            redraw(null);
        }
        if (add) {
            section.append(button('Tambahkan ke hari ini', () => insert(add)));
        } else {
            section.append(button('Pilih dari destinasi', () => { retainHeader(); show('eksplorasi', {pick: item => { day.stops.push({destination_id:item.id,destination_name:item.name,available:true}); show('editor',{id,draft:plan}); }}); }, true),
                button('Pilih dari favorit', () => { retainHeader(); show('favorit', {pick: item => { day.stops.push({destination_id:item.id,destination_name:item.name,available:true}); show('editor',{id,draft:plan}); }}); }, true));
        }
        day.stops.forEach((stop, index) => {
            const group = element('fieldset');
            group.append(element('legend', `${index + 1}. ${stop.destination_name}${stop.available ? '' : ' · Tidak tersedia'}`));
            for (const [key, label, type] of [['visit_time', 'Waktu kunjungan', 'time'], ['duration_minutes', 'Durasi (menit)', 'number'], ['notes', 'Catatan kunjungan', 'text']]) {
                const wrapper = element('label', label);
                const input = element('input');
                input.type = type;
                input.value = stop[key] ?? '';
                input.addEventListener('input', () => { stop[key] = input.value; });
                wrapper.append(input);
                group.append(wrapper);
            }
            const move = target => {
                [day.stops[index], day.stops[target]] = [day.stops[target], day.stops[index]];
                redraw();
            };
            if (index > 0) group.append(button('Naik', () => move(index - 1), true));
            if (index < day.stops.length - 1) group.append(button('Turun', () => move(index + 1), true));
            group.append(button('Hapus persinggahan', () => {
                if (window.confirm('Hapus persinggahan ini?')) {
                    day.stops.splice(index, 1);
                    redraw();
                }
            }, true));
            section.append(group);
        });
        daysPanel.append(section);
    }
    header.insertBefore(daysPanel, header.lastElementChild);
    content.append(button('Salin perjalanan', async () => {
        retainHeader();
        await navigator.clipboard.writeText([plan.name, 'Waktu WIB', plan.notes, ...plan.days.flatMap(day => [
            day.date, ...day.stops.map(stop => [stop.visit_time, stop.destination_name, stop.duration_minutes ? `${stop.duration_minutes} menit` : '', stop.notes].filter(Boolean).join(' · ')),
        ])].filter(Boolean).join('\n'));
        notice('Teks perjalanan disalin.');
    }, true));
    content.append(button('Hapus perjalanan', async () => {
        if (!window.confirm('Hapus perjalanan ini secara permanen?')) return;
        await api(`${me}/itineraries/${id}`, 'DELETE');
        show('perjalanan');
    }, true));
    return content;
}

try {
    user = (await api(`${account}/me`)).data;
    show('beranda');
} catch (error) {
    if (error.code === 401) {
        show('beranda');
    } else {
        rebuildNav();
        page.replaceChildren(element('p', 'Sesi belum dapat dipulihkan.'), button('Coba lagi', () => window.location.reload()));
    }
}

const partnerBase='/wisata/api/partner/organizations';
const weekdays=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
const statusLabels={OPEN:'Buka',TEMPORARILY_CLOSED:'Tutup sementara',UNDER_MAINTENANCE:'Dalam perawatan',DRAFT:'Draf',PUBLISHED:'Terbit',ARCHIVED:'Diarsipkan'};
function mapLink(data){
    const link=element('a','Buka lokasi di Google Maps');
    link.href='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(data.latitude+','+data.longitude);
    link.target='_blank';link.rel='noopener noreferrer';return link;
}
async function organizationForm(org,business=false){
    const content=titled(org?'Profil organisasi':business?'Daftar UMKM':'Daftar Pokdarwis');
    const panel=form([field('name','Nama organisasi','text',org?.name),field('description','Deskripsi','textarea',org?.description),field('address','Alamat','text',org?.address),field('contact_name','Penanggung jawab','text',org?.contact_name),field('contact','Telepon organisasi','tel',org?.contact)],org?'Simpan profil organisasi':business?'Aktifkan UMKM':'Aktifkan Pokdarwis',async values=>{
        await api(org?partnerBase+'/'+org.id:business?'/wisata/api/umkm/onboarding':'/wisata/api/partner/onboarding',org?'PATCH':'POST',values);
        if(!org) await switchRole(business?'UMKM':'POKDARWIS');
        show(business?'usaha':'mitra');
    });
    if(business)panel.prepend(selectField('category','Kategori usaha',businessCategories));
    panel.prepend(selectField('region_id','Wilayah',(await api(publicApi+'/regions')).data.map(x=>[x.id,x.name]),org?.region_id));
    content.append(panel);return content;
}
async function partnerScreen({orgId,id,editProfile=false,pageNumber=1}){
    const orgs=(await api(partnerBase)).data;
    const org=orgs.find(x=>x.id===orgId) || orgs[0];
    if(!org) return titled('Belum ada organisasi aktif');
    if(editProfile) return organizationForm(org);
    const url=partnerBase+'/'+org.id+'/destinations';
    if(id) return destinationEditor(org,id,url);
    const content=titled(org.name);
    orgs.filter(x=>x.id!==org.id).forEach(x=>content.append(button(x.name,()=>show('mitra',{orgId:x.id}))));
    content.append(button('Profil organisasi',()=>show('mitra',{orgId:org.id,editProfile:true})),form([field('name','Nama destinasi')],'Buat draf',async values=>{
        const d=(await api(url,'POST',{content:values})).data;
        show('mitra',{orgId:org.id,id:d.id});
    }));
    const result=await api(url+'?page='+pageNumber);
    if(!result.data.length) content.append(element('p','Belum ada destinasi.'));
    for(const d of result.data) content.append(button((d.draft_content?.name||d.name)+' · '+(statusLabels[d.publication_status]||'Draf'),()=>show('mitra',{orgId:org.id,id:d.id}),true));
    pagination(content,result.current_page,result.last_page,next=>show('mitra',{orgId:org.id,pageNumber:next}));
    return content;
}
async function destinationEditor(org,id,base){
    const url=base+'/'+id;
    const {destination:d,content:v,history,events}=(await api(url)).data;
    const content=titled(v.name||d.name);
    const reload=()=>show('mitra',{orgId:org.id,id});
    const change=async(action,body={})=>{
        await api(url+'/'+action,'POST',{version:d.edit_version,...body});
        reload();
    };
    if(d.moderation_reason) content.append(element('p','Disembunyikan oleh admin · '+d.moderation_reason));
    const fields=[['name','Nama'],['summary','Ringkasan'],['description','Deskripsi lengkap'],['address','Alamat'],['latitude','Lintang'],['longitude','Bujur'],['google_maps_url','Tautan Google Maps'],['contact','Telepon'],['indicative_price_idr','Harga informatif (Rp)'],['additional_costs','Biaya tambahan']];
    const editor=form(fields.map(([key,label])=>field(key,label,'text',v[key],false)),'Simpan draf',async values=>{
        const hours=[];
        for(let i=1;i<=7;i++) {
            const opens=values['open'+i],closes=values['close'+i];
            if(opens || closes || values['closed'+i]) hours.push({weekday:i,is_closed:!!values['closed'+i],opens_at:opens||null,closes_at:closes||null});
            delete values['open'+i];delete values['close'+i];delete values['closed'+i];
        }
        const facility_ids=[...editor.querySelectorAll('[data-facility]:checked')].map(el=>Number(el.value));
        await change('draft',{content:{...Object.fromEntries(Object.entries(values).map(([key,value])=>[key,value===''?null:value])),facility_ids,opening_hours:hours}});
    });
    const [regions,categories,facilities]=await Promise.all(['regions','categories','facilities'].map(key=>api(publicApi+'/'+key)));
    editor.prepend(selectField('category_id','Kategori',categories.data.map(x=>[x.id,x.name]),v.category_id),selectField('region_id','Wilayah',regions.data.map(x=>[x.id,x.name]),v.region_id||org.region_id));
    editor.append(button('Pilih pin lokasi',()=>{
        const q=new URLSearchParams({mode:'pilih'});
        if(editor.elements.latitude.value && editor.elements.longitude.value){q.set('lat',editor.elements.latitude.value);q.set('lng',editor.elements.longitude.value);}
        const picker=window.open('/wisata/peta?'+q,'pilih-lokasi');
        if(!picker) throw new ApiError('Izinkan jendela pemilihan lokasi.',400);
        function receive(event){
            if(event.origin!==location.origin || event.source!==picker || event.data?.type!=='lokasi-dipilih')return;
            editor.elements.latitude.value=event.data.lat;editor.elements.longitude.value=event.data.lng;
            window.removeEventListener('message',receive);
        }
        window.addEventListener('message',receive);
    },true));
    const submit=editor.querySelector('button');
    for(const f of facilities.data){
        const label=element('label',f.name),box=element('input');box.type='checkbox';box.dataset.facility='';box.value=f.id;box.checked=(v.facility_ids||[]).includes(f.id);label.append(box);editor.insertBefore(label,submit);
    }
    weekdays.forEach((day,index)=>{
        const i=index+1,h=(v.opening_hours||[]).find(x=>x.weekday===i);
        const row=element('fieldset');row.append(element('legend',day+' (WIB)'));
        for(const [prefix,label,type,value] of [['open','Buka','time',h?.opens_at],['close','Tutup','time',h?.closes_at],['closed','Libur','checkbox',h?.is_closed]]){
            const wrapper=element('label',label),input=element('input');input.name=prefix+i;input.type=type;
            if(type==='checkbox') input.checked=!!value;else input.value=value||'';
            wrapper.append(input);row.append(wrapper);
        }
        editor.insertBefore(row,submit);
    });
    content.append(editor,element('h2','Pratinjau draf tersimpan'),element('p',v.summary||''),element('p',v.description||''),element('p',v.address||''));
    if(v.latitude!=null && v.longitude!=null) content.append(mapLink(v));
    content.append(button('Terbitkan draf tersimpan',()=>window.confirm('Terbitkan informasi ini kepada publik?')&&change('publish')),button('Arsipkan destinasi',()=>window.confirm('Arsipkan destinasi ini?')&&change('archive'),true));
    const statusForm=form([field('status_reason','Alasan','text',d.status_reason,false),field('estimated_reopen_at','Estimasi buka kembali (WIB)','datetime-local','',false)],'Simpan status',async values=>{
        if(values.estimated_reopen_at) values.estimated_reopen_at+=':00+07:00';
        await api(url+'/status','PUT',values);reload();
    });
    statusForm.prepend(selectField('operation_status','Status operasional',Object.entries(statusLabels).slice(0,3),d.operation_status));
    content.append(await mediaEditor(org.id,'destinations',id,v.gallery||[],gallery=>change('draft',{content:{gallery}})),statusForm,element('h2','Histori'));
    for(const rev of history) content.append(element('p','Versi '+rev.version+' · '+rev.created_at));
    for(const event of events) content.append(element('p',event.action+' · '+event.created_at));
    return content;
}
async function notificationScreen(){
    const result=await api('/wisata/api/notifications'),content=titled('Notifikasi');
    if(!result.data.data.length) content.append(element('p','Belum ada notifikasi.'));
    for(const item of result.data.data){
        content.append(element('p',[item.action,item.reason,item.created_at].filter(Boolean).join(' · ')));
        if(!item.read_at) content.append(button('Tandai dibaca',async()=>{await api('/wisata/api/notifications/'+item.id+'/read','PUT');show('notifikasi');}));
    }
    return content;
}
async function moderationScreen({resource='organizations',filters={},pageNumber=1}){
    const content=titled('Moderasi');
    for(const [key,label] of [['organizations','Organisasi'],['destinations','Destinasi'],['catalog/assets','Media'],['catalog/entries','Profil dan produk'],['audit','Audit']]) content.append(button(label,()=>show('moderasi',{resource:key})));
    if(resource!=='audit' && !resource.startsWith('catalog/')){
        const search=form([field('q','Cari nama','text',filters.q,false)],'Cari',values=>show('moderasi',{resource,filters:Object.fromEntries(Object.entries(values).filter(([,v])=>v))}));
        search.prepend(selectField('region_id','Wilayah',(await api(publicApi+'/regions')).data.map(x=>[x.id,x.name]),filters.region_id));content.append(search);
    }
    const base='/wisata/api/moderation/'+resource;
    const result=await api(base+'?'+new URLSearchParams({page:pageNumber,...filters}));
    if(!result.data.length) content.append(element('p','Belum ada data.'));
    for(const row of result.data){
        const card=element('article',undefined,'card');
        card.append(element('h2',row.name||row.action||row.draft?.name||row.format+' · '+row.id),element('p',row.moderation_reason||row.verification_status||row.publication_status||row.created_at));
        if(resource!=='audit'){
            const details=element('div');
            if(!resource.startsWith('catalog/'))card.append(button('Lihat detail',async()=>{
                const detail=await api(base+'/'+row.id);
                details.replaceChildren(element('p',detail.data.description||detail.data.address||''));
                for(const m of detail.members||[]) details.append(element('p','Akun '+m.id+' · '+(m.is_active?'Aktif':'Ditangguhkan')));
                for(const rev of detail.history||[]) details.append(element('p','Versi '+rev.version+' · '+rev.created_at));
                for(const e of detail.events||[]) details.append(element('p',e.action+' · '+e.created_at));
            },true),details);
            const action=row.moderation_reason?'restore':'restrict';
            const label=action==='restore'?'Pulihkan':resource==='organizations'?'Tangguhkan organisasi':resource==='destinations'?'Sembunyikan destinasi':'Sembunyikan konten';
            card.append(form([field('reason','Alasan tindakan')],label,async values=>{
                if(!window.confirm(label+'?')) return;
                await api(base+'/'+row.id+'/'+action,'POST',values);show('moderasi',{resource,filters,pageNumber});
            }));
        }
        content.append(card);
    }
    pagination(content,result.current_page,result.last_page,next=>show('moderasi',{resource,filters,pageNumber:next}));
    return content;
}

const businessCategories=['kuliner','oleh-oleh','kerajinan','lainnya'].map(x=>[x,x]);
function publicGallery(items=[]){
    const section=element('section');
    section.append(element('h2','Galeri'));
    if(!items.length)section.append(element('p','Belum ada media yang dipublikasikan.'));
    for(const item of items){
        const figure=element('figure');
        if(item.cover)figure.append(element('strong','Foto sampul'));
        if(item.type==='video'){
            const video=element('video');video.controls=true;video.preload='none';video.poster=item.thumbnail;video.src=item.url;
            video.setAttribute('aria-label',item.alt||'Video');figure.append(video);
        }else{
            const image=element('img');image.loading='lazy';image.src=item.thumbnail;image.alt=item.alt||item.caption||'Foto';
            const link=element('a');link.href=item.url;link.target='_blank';link.rel='noopener';link.append(image);figure.append(link);
        }
        if(item.caption)figure.append(element('figcaption',item.caption));
        section.append(figure);
    }
    return section;
}
async function mediaEditor(org,target,id,saved,save){
    const section=element('section'),url='/wisata/api/organizations/'+org+'/'+target+'/'+id+'/media';
    const file=element('input');file.type='file';file.multiple=true;file.accept='.jpeg,.jpg,.png,.webp,.mp4';file.setAttribute('aria-label','Pilih foto atau video');
    const progress=element('progress');progress.max=100;progress.value=0;
    const library=element('div'),arrangement=element('div');
    let xhr,assets=[],pending=[];
    const gallery=saved.map(item=>({...item}));
    const selection=element('p');
    file.onchange=()=>{pending=Array.from(file.files,f=>({f,id:crypto.randomUUID()}));progress.value=0;selection.textContent=pending.map(({f})=>f.name+' · '+f.size+' byte').join(', ');};
    section.append(element('h2','Kelola galeri'),file,selection,progress,button('Unggah media',async()=>{
        if(!pending.length)throw new ApiError('Pilih berkas terlebih dahulu.',422);
        file.disabled=true;
        try{while(pending.length){
        const current=pending[0], f=current.f;
        const format=f.name.split('.').pop().toLowerCase();
        if(!['jpg','jpeg','webp','png','mp4'].includes(format)||f.size>(format==='mp4'?100:10)*1048576)throw new ApiError('Format atau ukuran media tidak sesuai.',422);
        const asset=(await api(url,'POST',{request_id:current.id,format,bytes:f.size})).data;
        if(asset.status==='uploading')await new Promise((resolve,reject)=>{
            xhr=new XMLHttpRequest();xhr.open('POST','/wisata/api/assets/'+asset.id+'/upload');xhr.timeout=180000;
            xhr.setRequestHeader('X-CSRF-TOKEN',csrf);xhr.setRequestHeader('Accept','application/json');
            xhr.upload.onprogress=e=>{if(e.lengthComputable)progress.value=100*e.loaded/e.total;};
            xhr.onload=()=>{if(xhr.status===410)current.id=crypto.randomUUID();return xhr.status>=200&&xhr.status<300?resolve():reject(new ApiError('Unggah gagal. Periksa berkas dan coba lagi.',xhr.status));};
            xhr.onabort=xhr.onerror=xhr.ontimeout=()=>reject(new ApiError('Unggah terputus. Coba lagi.',0));
            const body=new FormData();body.append('file',f);xhr.send(body);
        });
        pending.shift();
        await refresh();
        }file.value='';selection.textContent='';}finally{file.disabled=false;}
    }),button('Batalkan unggah',()=>xhr?.abort(),true),button('Perbarui status',()=>refresh(),true),library,arrangement);
    function renderGallery(){
        arrangement.replaceChildren(element('h3','Urutan galeri draf'));
        gallery.forEach((item,i)=>{
            const row=element('article',undefined,'card');
            const img=element('img');img.src='/wisata/api/assets/'+item.id+'/thumbnail';img.alt=item.alt||'Pratinjau';row.append(img);
            for(const [key,label] of [['caption','Keterangan'],['alt','Teks alternatif']]){
                const wrap=element('label',label),input=element('input');input.value=item[key]||'';input.oninput=()=>item[key]=input.value;wrap.append(input);row.append(wrap);
            }
            if(i)row.append(button('Naik',()=>{[gallery[i-1],gallery[i]]=[item,gallery[i-1]];renderGallery();},true));
            if(assets.find(x=>x.id===item.id)?.format!=='mp4')row.append(button(item.cover?'Sampul terpilih':'Jadikan sampul',()=>{gallery.forEach(g=>g.cover=g===item);renderGallery();},true));
            row.append(button('Lepas dari draf',()=>{gallery.splice(i,1);renderGallery();},true));arrangement.append(row);
        });
        arrangement.append(button('Simpan susunan galeri',()=>save(gallery)));
    }
    async function refresh(){
        assets=(await api(url)).data;library.replaceChildren();
        for(const a of assets){
            const row=element('article');row.append(element('p',a.format.toUpperCase()+' · '+a.status+(a.moderation_reason?' · '+a.moderation_reason:'')+(a.error?' · '+a.error:'')));
            if(a.status==='ready'){
                const img=element('img');img.src='/wisata/api/assets/'+a.id+'/thumbnail';img.alt='Pratinjau media';row.append(img,button('Tambahkan ke draf',()=>{if(!gallery.some(g=>g.id===a.id))gallery.push({id:a.id});renderGallery();},true));
            }
            if(a.status==='failed')row.append(button('Proses ulang',async()=>{await api('/wisata/api/assets/'+a.id+'/retry','POST');await refresh();},true));
            row.append(button('Hapus aset',async()=>{if(confirm('Hapus aset ini?')){await api('/wisata/api/assets/'+a.id+'/remove','POST');await refresh();}},true));
            library.append(row);
        }
        renderGallery();
    }
    await refresh();return section;
}
async function directory({filters={},pageNumber=1}){
    const content=titled('UMKM lokal');
    const panel=form([field('q','Cari nama','text',filters.q,false),field('min_price','Harga minimum','number',filters.min_price,false),field('max_price','Harga maksimum','number',filters.max_price,false)],'Cari katalog',v=>show('direktori',{filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x!==''))}));
    panel.prepend(selectField('category','Kategori',businessCategories,filters.category),selectField('kind','Tampilkan',[['profile','Usaha'],['product','Produk']],filters.kind||'profile'),selectField('region_id','Wilayah',(await api(publicApi+'/regions')).data.map(r=>[r.id,r.name]),filters.region_id));
    content.append(panel);
    const result=await api(publicApi+'/businesses?'+new URLSearchParams({...filters,page:pageNumber}));
    if(!result.data.length)content.append(element('p','Belum ada hasil.'));
    for(const row of result.data)content.append(button(row.name,()=>show('detail-usaha',row.id),true));
    pagination(content,result.current_page,result.last_page,next=>show('direktori',{filters,pageNumber:next}));
    return content;
}
async function publicBusiness(id){
    const {data:d,contact}=await api(publicApi+'/businesses/'+id),content=titled(d.name);
    content.append(element('p',d.description),element('p',d.category),publicGallery(d.gallery));
    if(d.kind==='product')content.append(element('p',d.price_idr==null?'Harga belum diketahui':'Rp '+d.price_idr+' '+(d.unit||'')),element('p',d.availability.replaceAll('_',' ')));
    else content.append(element('p',d.address),element('p',d.hours||''),button('Lihat produk usaha',()=>show('direktori',{filters:{kind:'product',organization_id:d.organization_id}})));
    for(const key of ['telephone','whatsapp'])if(contact[key])content.append(button(key==='telephone'?'Telepon':'WhatsApp',async()=>{location.href=(await api(publicApi+'/businesses/'+id+'/contact/'+key,'POST')).data.url;}));
    if(contact.maps_url){const link=element('a','Google Maps');link.href=contact.maps_url;link.rel='noopener';content.append(link);}
    return content;
}
async function businessManager({orgId,id,pageNumber=1}){
    const root='/wisata/api/umkm/organizations',orgs=(await api(root)).data,org=orgs.find(o=>o.id===orgId)||orgs[0];
    if(!org)return titled('Belum ada organisasi UMKM aktif');
    const url=root+'/'+org.id+'/entries',content=titled(org.name);
    const go=entry=>show('usaha',{orgId:org.id,id:entry});
    if(!id){
        for(const o of orgs.filter(o=>o.id!==org.id))content.append(button(o.name,()=>show('usaha',{orgId:o.id})));
        content.append(form([field('name','Nama produk')],'Buat draf produk',async v=>go((await api(url,'POST',v)).data.id)));
        const result=await api(url+'?page='+pageNumber);
        for(const e of result.data)content.append(button(e.draft.name+' · '+(e.kind==='profile'?'Profil usaha':'Produk')+' · '+e.state,()=>go(e.id),true));
        pagination(content,result.current_page,result.last_page,next=>show('usaha',{orgId:org.id,pageNumber:next}));
        const stats=await api(root+'/'+org.id+'/analytics');
        for(const item of stats.products)content.append(element('p','Produk '+item.state+' · '+item.total));
        for(const event of stats.data)content.append(element('p',event.action+' · '+event.total));
        return content;
    }
    const {data:e,history}=await api(url+'/'+id),d=e.draft;
    let saving=false;
    const change=async(action,values)=>{
        if(saving)return;
        saving=true;content.inert=true;
        try{await api(url+'/'+id+'/'+action,'POST',{version:e.version,...(values?{content:values}:{})});go(action==='delete'?null:id);}
        finally{saving=false;content.inert=false;}
    };
    const fields=e.kind==='profile'?{address:'Alamat',telephone:'Telepon',whatsapp:'WhatsApp',maps_url:'Tautan Google Maps',hours:'Jam operasional',latitude:'Lintang',longitude:'Bujur'}:{price_idr:'Harga informatif (Rp)',unit:'Satuan harga'};
    content.append(element('h2',d.name),element('p',e.moderation_reason||e.state),element('p','Versi tersimpan '+e.version));
    const editor=form(Object.entries({name:'Nama',description:'Deskripsi',...fields}).map(([k,label])=>field(k,label,'text',d[k],false)),'Simpan draf',v=>change('draft',Object.fromEntries(Object.entries(v).map(([k,x])=>[k,x||null]))));
    editor.prepend(selectField('category','Kategori',businessCategories,d.category));
    if(e.kind==='profile')editor.prepend(selectField('region_id','Wilayah',(await api(publicApi+'/regions')).data.map(r=>[r.id,r.name]),d.region_id));
    else editor.prepend(selectField('availability','Ketersediaan',[['tersedia','Tersedia'],['sementara_tidak_tersedia','Sementara tidak tersedia']],d.availability));
    content.append(editor,element('h3','Pratinjau draf tersimpan'),element('p',d.description||''),await mediaEditor(org.id,'entries',id,d.gallery||[],gallery=>change('draft',{gallery})));
    for(const [act,label] of [['publish','Terbitkan'],['archive','Arsipkan'],...(e.kind==='product'?[['delete','Hapus produk']]:[])])content.append(button(label,()=>confirm(label+'?')&&change(act)));
    for(const rev of history)content.append(element('p','Versi '+rev.version+' · '+rev.created_at));
    return content;
}
