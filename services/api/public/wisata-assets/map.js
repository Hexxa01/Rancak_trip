const panel = document.querySelector('#points');
const message = document.querySelector('#map-message');
const canvas = document.querySelector('#map-canvas');
const params = new URLSearchParams(location.search);
const picking = params.get('mode') === 'pilih';
const key = document.querySelector('#map-page').dataset.key;
let map;
let marker;
let selected;
const legal = (x,y) => Number.isFinite(x) && Math.abs(x)<=90 && Number.isFinite(y) && Math.abs(y)<=180;
const add = (tag, text) => {
    const item=document.createElement(tag);
    item.textContent=text;
    panel.append(item);
    return item;
};
function input(label,min,max) {
    const wrapper=add('label',label);
    const field=document.createElement('input');
    field.type='number';field.step='any';field.min=min;field.max=max;
    wrapper.append(field);
    return field;
}
const lat=picking?input('Lintang',-90,90):null, lng=picking?input('Bujur',-180,180):null;
function point(x,y){
    if(!legal(x,y)) return;
    selected={lat:x,lng:y};
    lat.value=x.toFixed(7);lng.value=y.toFixed(7);
    if(map){
        if(!marker) marker=new google.maps.Marker({map});
        marker.setPosition(selected);
    }
}
async function init(){
    if(picking){
        document.querySelector('#map-title').textContent='Pilih lokasi';
        if(params.has('lat') && params.has('lng'))point(Number(params.get('lat')),Number(params.get('lng')));
        const save=add('button','Gunakan koordinat');
        save.onclick=async()=>{
            const x=lat.valueAsNumber,y=lng.valueAsNumber;
            if(!legal(x,y)){message.textContent='Isi koordinat yang valid.';return;}
            point(x,y);
            if(window.opener){window.opener.postMessage({type:'lokasi-dipilih',lat:x,lng:y},location.origin);window.close();return;}
            try{await navigator.clipboard.writeText(x+','+y);message.textContent='Koordinat disalin. Kembali ke aplikasi dan pilih Tempel koordinat.';}
            catch{message.textContent='Salin koordinat ini ke aplikasi: '+x+','+y;}
        };
    }
    let points=[];
    if(!picking){
        let page=1,last=1;
        do{
            const res=await fetch('/api/v1/destinations/map?page='+page,{headers:{Accept:'application/json'}});
            if(!res.ok)throw Error();
            const result=await res.json();points.push(...result.data);last=result.last_page;
        }while(++page<=last);
        for(const d of points){
            const link=add('a',d.name);
            link.href='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(d.latitude+','+d.longitude);
            link.rel='noopener noreferrer';link.target='_blank';
        }
    }
    if(!key){message.textContent=picking?'Masukkan koordinat lokasi.':points.length?'Pilih destinasi untuk membuka petunjuk arah Google Maps.':'Belum ada destinasi terbit dengan koordinat.';return;}
    const script=document.createElement('script');
    const loaded=new Promise((resolve,reject)=>{window.rancakMapsReady=resolve;script.onerror=reject;});
    script.src='https://maps.googleapis.com/maps/api/js?loading=async&callback=rancakMapsReady&key='+encodeURIComponent(key);
    document.head.append(script);await loaded;
    canvas.hidden=false;
    map=new google.maps.Map(canvas,{center:selected||{lat:-0.95,lng:100.35},zoom:8,streetViewControl:false});
    if(picking){if(selected)point(selected.lat,selected.lng);map.addListener('click',e=>point(e.latLng.lat(),e.latLng.lng()));}
    else for(const d of points)new google.maps.Marker({map,title:d.name,position:{lat:Number(d.latitude),lng:Number(d.longitude)}});
    message.textContent=picking?'Ketuk peta untuk memilih pin.':'Lokasi destinasi terbit.';
}
init().catch(()=>{message.textContent='Peta belum dapat dimuat. Muat ulang atau gunakan koordinat yang tersedia.';});
