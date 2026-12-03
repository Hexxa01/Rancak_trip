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
    nav.append(button('Informasi dan bantuan',()=>show('editorial'),true));
    if(user)nav.append(button('Pengaduan saya',()=>show('tiket'),true),button('Laporan saya',()=>show('laporan-saya'),true));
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
        if (id === navigation) {
            page.replaceChildren(content);
            const heading = content.querySelector('h1');
            if (heading) {
                heading.tabIndex = -1;
                heading.focus();
            }
        }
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
        case 'administrasi': return administrationPage(option||{});
        case 'ulasan-saya': {
            const content=titled('Ulasan saya'),n=option?.pageNumber||1,rows=await api('/wisata/api/me/reviews?page='+n);
            if(!rows.data.length)content.append(element('p','Belum ada ulasan.'));
            for(const row of rows.data)content.append(button(row.rating+' / 5 · '+row.body,()=>show('ulasan',{id:row.destination_id})));
            pagination(content,n,rows.last_page,next=>show('ulasan-saya',{pageNumber:next}));return content;
        }
        case 'ulasan': return reviewScreen(option);
        case 'kategori-editorial': return editorialCategories(option.kind);
        case 'editorial': return editorialPage(option||{});
        case 'tiket': return ticketScreen(option||{});
        case 'kasus': return caseScreen(option||{});
        case 'laporan-saya': return caseScreen({...option,mine:true});
        case 'kirim-laporan': return reportForm(option);
        case 'direktori': return directory(option||{});
        case 'detail-usaha': return publicBusiness(option);
        case 'usaha': return businessManager(option||{});
        case 'daftar-umkm': return organizationForm(null,true);
        case 'mitra': return partnerScreen(option || {});
        case 'moderasi': return moderationScreen(option || {});
        case 'notifikasi': return notificationScreen(option||{});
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
            return authForm(screen,option);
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

function authForm(mode,option) {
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
            if(mode==='masuk' && Number.isSafeInteger(option?.reviewId))show('ulasan',{id:option.reviewId});
            else show('profil');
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
        if(user.active_role==='WISATAWAN')content.append(button('Ulasan saya',()=>show('ulasan-saya')));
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
            field('min_rating','Rating minimum (1–5)','number',filters.min_rating,false),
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
        if(item.rating_count!=null)card.append(element('p',item.rating_count?item.rating_average+' / 5 · '+item.rating_count+' ulasan':'Belum ada ulasan.'));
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
    content.append(button(data.rating_count?data.rating_average+' / 5 · '+data.rating_count+' ulasan':'Ulasan wisatawan',()=>show('ulasan',{id})),reportButton('destination',id));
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
    content.append(button('Statistik destinasi',()=>show('administrasi',{orgPath:partnerBase+'/'+org.id+'/statistics'})));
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
async function notificationScreen({pageNumber=1}){
    const result=await api('/wisata/api/notifications?page='+pageNumber),content=titled('Notifikasi');
    content.append(element('p',result.unread+' belum dibaca'),button('Tandai semua dibaca',async()=>{await api('/wisata/api/notifications/read-all','PUT');show('notifikasi');}));
    pagination(content,pageNumber,result.data.last_page,n=>show('notifikasi',{pageNumber:n}));
    if(!result.data.data.length) content.append(element('p','Belum ada notifikasi.'));
    for(const item of result.data.data){
        content.append(element('p',[item.action,item.reason,item.created_at].filter(Boolean).join(' · ')));
        if(item.category==='ticket')content.append(button('Buka pengaduan',()=>show('tiket',{id:item.resource_id,admin:user.active_role==='SUPER_ADMIN'})));
        if(item.category==='case'&&user.active_role==='SUPER_ADMIN')content.append(button('Buka kasus',()=>show('kasus',{id:item.resource_id})));
        if(item.category==='report')content.append(button('Lihat laporan saya',()=>show('laporan-saya')));
        if(!item.read_at) content.append(button('Tandai dibaca',async()=>{await api('/wisata/api/notifications/'+item.id+'/read','PUT');show('notifikasi');}));
    }
    return content;
}
async function moderationScreen({resource='organizations',filters={},pageNumber=1}){
    const content=titled('Moderasi');
    content.append(button('Dasbor administrasi',()=>show('administrasi')),button('Kasus dan laporan',()=>show('kasus')),button('Pengaduan pengguna',()=>show('tiket',{admin:true})),button('Kelola publikasi',()=>show('editorial',{manage:true})));
    for(const [key,label] of [['organizations','Organisasi'],['destinations','Destinasi'],['catalog/assets','Media'],['catalog/entries','Profil dan produk'],['audit','Audit']]) content.append(button(label,()=>show('moderasi',{resource:key})));
    if(resource!=='audit' && !resource.startsWith('catalog/')){
        const search=form([field('q','Cari nama','text',filters.q,false)],'Cari',values=>show('moderasi',{resource,filters:Object.fromEntries(Object.entries(values).filter(([,v])=>v))}));
        search.prepend(selectField('region_id','Wilayah',(await api(publicApi+'/regions')).data.map(x=>[x.id,x.name]),filters.region_id));content.append(search);
    }
    if(resource!=='audit'){
        const fields=resource==='destinations'?{organization_id:'ID organisasi',category_id:'ID kategori',publication_status:'Status publikasi',operation_status:'Status operasional',restricted:'Dibatasi (1/0)'}:resource.startsWith('catalog/')?{region_id:'ID wilayah',organization_id:'ID organisasi',status:'Status',restricted:'Dibatasi (1/0)',...(resource.endsWith('assets')?{target:'Induk: destination, entry, editorial'}:{kind:'Jenis profil/produk: profile, product',category:'Kategori'})}:{};
        if(Object.keys(fields).length)content.append(form(Object.entries(fields).map(([k,l])=>field(k,l,'text',filters[k],false)),'Filter status',v=>show('moderasi',{resource,filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x))})));
    }
    const base='/wisata/api/moderation/'+resource;
    const result=await api(base+'?'+new URLSearchParams({page:pageNumber,...filters}));
    if(!result.data.length) content.append(element('p','Belum ada data.'));
    for(const row of result.data){
        const card=element('article',undefined,'card');
        card.append(element('h2',row.name||row.action||row.draft?.name||row.format+' · '+row.id),element('p',row.moderation_reason||row.verification_status||row.publication_status||row.created_at));
        if(resource!=='audit'){
            const details=element('div');
            card.append(button('Lihat detail',async()=>{
                const detail=await api(base+'/'+row.id);
                details.replaceChildren(element('p',detail.data.description||detail.data.address||''));
                if(resource==='catalog/entries'){
                    for(const version of ['draft','published']){
                        const item=detail.data[version];
                        if(item)details.append(element('h3',version==='draft'?'Draf':'Terbit'),element('p',[item.name,item.description,item.category].filter(Boolean).join(' · ')));
                    }
                }
                if(resource==='organizations')details.append(element('p',detail.destinations_count+' destinasi · '+detail.catalog_count+' entri katalog'));
                if(resource==='catalog/assets')details.append(element('p',[detail.data.status,detail.data.bytes+' byte',detail.data.error].filter(Boolean).join(' · ')));
                if(resource==='catalog/assets' && detail.data.status==='ready'){
                    const preview=element('img');preview.src=base+'/'+row.id+'/preview/thumbnail';preview.alt='Pratinjau media untuk moderasi';details.append(preview);
                }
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
        figure.append(reportButton('media',item.id));
        if(item.caption)figure.append(element('figcaption',item.caption));
        section.append(figure);
    }
    return section;
}
async function mediaEditor(org,target,id,saved,save){
    const section=element('section'),url=target==='editorial'?'/wisata/api/administration/editorial-media/'+id:'/wisata/api/organizations/'+org+'/'+target+'/'+id+'/media';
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
    content.append(element('p',d.description),element('p',d.category),publicGallery(d.gallery),reportButton(d.kind,id));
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
        content.append(button('Statistik usaha',()=>show('administrasi',{orgPath:root+'/'+org.id+'/statistics'})));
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
const editorialNames={event:'Event wisata',news:'Berita pariwisata',culture:'Budaya Minangkabau',faq:'Pusat bantuan'};
const reportCategories=['informasi','spam','tidak_pantas','penyamaran','hak_cipta','duplikat','kontak','berbahaya','lainnya'];
const ticketCategories=['akun','login','peran','destinasi','umkm','media','informasi','moderasi','teknis','saran','lainnya'];
const labels=values=>values.map(v=>[v,v.replaceAll('_',' ')]);
function reportButton(type,id){
    return button('Laporkan',()=>show(user?'kirim-laporan':'masuk',{type,id}),true);
}
function reportForm({type,id}){
    const content=titled('Laporkan konten');
    const panel=form([field('description','Keterangan','textarea')],'Kirim laporan',async v=>{
        await api('/wisata/api/me/reports','POST',{...v,resource_type:type,resource_id:String(id)});show('laporan-saya');
    });
    panel.prepend(selectField('category','Kategori',labels(reportCategories)));content.append(panel);return content;
}
async function reviewScreen({id,pageNumber=1}){
    const content=titled('Ulasan wisatawan'),base='/wisata/api/me/destinations/'+id+'/review';
    const [place,reviews]=await Promise.all([api(publicApi+'/destinations/'+id),api(publicApi+'/destinations/'+id+'/reviews?page='+pageNumber)]);
    content.append(element('p',place.data.rating_count?place.data.rating_average+' / 5 · '+place.data.rating_count+' ulasan':'Belum ada ulasan.'),element('p','Ulasan berasal dari pengguna. Kunjungan tidak diverifikasi.'));
    for(const review of reviews.data)content.append(element('h3',review.rating+' / 5'),element('p',review.author_name+' · '+new Date(review.created_at).toLocaleDateString('id-ID')+(review.edited_at?' · Diedit':'')),element('p',review.body),reportButton('review',review.id));
    pagination(content,pageNumber,reviews.last_page,next=>show('ulasan',{id,pageNumber:next}));
    if(user?.active_role==='WISATAWAN'){
        const own=(await api(base)).data;
        if(own)content.append(element('p','Ulasan Anda · '+own.rating+' / 5'));
        const editor=form([field('body','Ulasan Anda','textarea',own?.body)],'Simpan ulasan',async v=>{await api(base,'PUT',v);show('ulasan',{id});});
        editor.prepend(selectField('rating','Rating',labels(['1','2','3','4','5']),own?.rating||'5'));
        content.append(editor);if(own)content.append(button('Hapus ulasan saya',async()=>{if(confirm('Hapus ulasan Anda?')){await api(base,'DELETE');show('ulasan',{id});}},true));
    }else if(!user)content.append(button('Masuk untuk mengulas',()=>show('masuk',{reviewId:Number(id)})));
    return content;
}
async function editorialPage({kind='event',id,pageNumber=1,filters={},manage=false}){
    const content=titled(editorialNames[kind]),base=(manage?'/wisata/api/administration/editorial/':publicApi+'/editorial/')+kind;
    const go=options=>show('editorial',{kind,manage,...options});
    for(const [key,label] of Object.entries(editorialNames))content.append(button(label,()=>go({kind:key}),true));
    if(!id){
        if(manage)content.append(button('Kelola kategori',()=>show('kategori-editorial',{kind})));
        if(manage)content.append(form([field('title','Judul')],'Buat draf',async v=>go({id:(await api(base,'POST',v)).data.id})));
        else{
            const fields=[field('q','Cari judul','search',filters.q,false),field('category','Kategori','text',filters.category,false)];
            if(kind==='event')fields.push(field('region_id','ID wilayah','number',filters.region_id,false));
            if(kind==='event')fields.push(field('from','Mulai tanggal','date',filters.from,false),field('until','Sampai tanggal','date',filters.until,false));
            content.append(form(fields,'Terapkan filter',v=>go({filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x))})));
            if(kind==='event')content.append(button('Event mendatang',()=>go({filters:{...filters,upcoming:'1'}}),true));
            if(kind==='faq'){
                const contact=(await api(publicApi+'/help/contact')).data.support_email;if(contact)content.append(element('p','Kontak platform · '+contact));
                content.append(element('p','Wisatawan dapat menyimpan favorit dan merancang perjalanan. Pokdarwis dan UMKM menerbitkan informasi sendiri. Super Admin memeriksa laporan setelah publikasi. Gunakan tombol Laporkan pada konten bermasalah. Harga dan kontak bersifat informasi. Pemesanan dan pembayaran tidak tersedia.'),button('Pengaduan saya',()=>show(user?'tiket':'masuk')));
            }
        }
        const rows=await api(base+'?'+new URLSearchParams({...filters,page:pageNumber}));
        if(!rows.data.length)content.append(element('p','Belum ada konten.'));
        for(const row of rows.data)content.append(button((row.title||row.draft.title)+(row.start_at?' · '+row.start_at.replace('T',' ')+' WIB':''),()=>go({id:row.id})));
        pagination(content,pageNumber,rows.last_page,n=>go({pageNumber:n,filters}));return content;
    }
    const result=await api(base+'/'+id),entry=result.data,d=manage?entry.draft:entry;
    content.append(element('h2',d.title),element('p',d.summary),element('p',d.body));
    for(const key of ['category','source','author','event_status','venue','address','organizer','contact'])if(d[key])content.append(element('p',d[key]));
    if(d.published_at||entry.published_at)content.append(element('p','Terbit '+(d.published_at||entry.published_at)));
    if(d.source_url){const a=element('a','Baca sumber');a.href=d.source_url;a.rel='noopener';content.append(a);}
    if(d.start_at)content.append(element('p',d.start_at+' — '+d.end_at+' WIB'));
    if(d.maps_url){const link=element('a','Google Maps');link.href=d.maps_url;content.append(link);}
    if(!manage){if(d.gallery?.length)content.append(publicGallery(d.gallery));if(kind!=='faq')content.append(reportButton(kind,id));return content;}
    const change=async(action,extra={})=>{await api(base+'/'+id+'/'+action,'POST',{version:entry.version,...extra});go({id});};
    const fields={title:'Judul',summary:'Ringkasan',body:'Isi',category:'Kategori',source:'Sumber',source_url:'URL sumber (HTTPS)',author:'Penulis',...(kind==='event'?{start_at:'Mulai (WIB)',end_at:'Selesai (WIB)',venue:'Nama tempat',address:'Alamat',organizer:'Penyelenggara',contact:'Kontak',region_id:'ID wilayah',latitude:'Lintang',longitude:'Bujur',maps_url:'Google Maps'}:{}),...(kind==='faq'?{position:'Urutan'}:{})};
    const editor=form(Object.entries(fields).map(([key,label])=>field(key,label,key==='body'?'textarea':key.endsWith('_at')?'datetime-local':'text',d[key],key==='title')),'Simpan draf',v=>change('draft',{content:v}));
    if(kind==='event')editor.prepend(selectField('event_status','Status event',labels(['scheduled','postponed','cancelled','completed']),d.event_status||'scheduled'));
    if(kind!=='faq')content.append(await mediaEditor(null,'editorial',id,d.gallery||[],gallery=>change('draft',{content:{gallery}})));
    content.append(editor,button('Terbitkan',()=>change('publish')),button('Arsipkan',()=>confirm('Arsipkan konten?')&&change('archive'),true));
    for(const rev of result.history)content.append(element('p','Revisi '+rev.version+' · '+rev.created_at));
    return content;
}
async function ticketScreen({id,admin=false,pageNumber=1,filters={}}){
    const base='/wisata/api/'+(admin?'administration':'me')+'/tickets',content=titled(admin?'Pengaduan pengguna':'Pengaduan saya');
    const go=options=>show('tiket',{admin,filters,...options});
    if(!id){
        if(!admin){
            const panel=form([field('subject','Judul masalah'),field('description','Deskripsi masalah','textarea')],'Kirim pengaduan',async v=>go({id:(await api(base,'POST',v)).data.id}));
            panel.prepend(selectField('category','Kategori',labels(ticketCategories)));
            content.append(element('p','Jangan sertakan kata sandi, OTP, atau token.'),panel);
        }
        if(admin){
            const filter=form([],'Terapkan filter',v=>go({filters:Object.fromEntries(Object.entries(v).filter(([,value])=>value))}));
            filter.prepend(selectField('category','Kategori pengaduan',labels(ticketCategories),filters.category),selectField('status','Status pengaduan',labels(['open','in_progress','awaiting_user','resolved','closed']),filters.status));
            content.append(filter);
        }
        const list=await api(base+'?'+new URLSearchParams({...filters,page:pageNumber}));
        if(!list.data.length)content.append(element('p','Belum ada pengaduan.'));
        for(const row of list.data)content.append(button(row.subject+' · '+row.status,()=>go({id:row.id})));
        pagination(content,pageNumber,list.last_page,n=>go({pageNumber:n}));return content;
    }
    const {data,updates}=await api(base+'/'+id);
    content.append(element('h2',data.subject),element('p',data.number+' · '+data.status),element('p',data.description));
    for(const row of updates)content.append(element('p',row.status+' · '+row.message));
    const choices=(admin?{open:['in_progress'],in_progress:['awaiting_user','resolved'],awaiting_user:['in_progress','resolved'],resolved:['closed','in_progress']}:{awaiting_user:['in_progress'],resolved:['open','closed']})[data.status]||[];
    const send=async v=>{await api(base+'/'+id+'/updates','POST',v);go({id});};
    if(choices.length){
        const panel=form([field('message','Pesan penanganan','textarea')],'Simpan perubahan',send);
        panel.prepend(selectField('status','Status berikutnya',labels(choices)));content.append(panel);
    }
    if(admin)content.append(form([field('message','Catatan internal','textarea')],'Simpan catatan',v=>send({...v,internal:true,status:data.status})));
    return content;
}
async function caseScreen({id,pageNumber=1,mine=false}){
    const content=titled(mine?'Laporan saya':'Kasus moderasi'),base='/wisata/api/'+(mine?'me/reports':'administration/cases');
    if(!id){
        if(!mine){
            const create=form([field('resource_id','ID konten'),field('description','Alasan pemeriksaan','textarea')],'Buka kasus pemeriksaan',async v=>{const c=await api(base,'POST',{...v,category:'lainnya'});show('kasus',{id:c.data.id});});
            create.prepend(selectField('resource_type','Jenis konten',labels(['destination','profile','product','media','review','event','news','culture'])));content.append(create);
        }
        const list=await api(base+'?page='+pageNumber);
        if(!list.data.length)content.append(element('p','Belum ada laporan.'));
        for(const row of list.data){
            const label=row.resource_type+' #'+row.resource_id+' · '+row.status;
            content.append(mine?element('p',label+(row.resolution?' · '+row.resolution:'')):button(label,()=>show('kasus',{id:row.id})));
        }
        pagination(content,pageNumber,list.last_page,n=>show(mine?'laporan-saya':'kasus',{pageNumber:n}));return content;
    }
    const result=await api(base+'/'+id+'?page='+pageNumber),c=result.data;
    pagination(content,pageNumber,result.reports.last_page,n=>show('kasus',{id,pageNumber:n}));
    content.append(element('h2',c.resource_type+' #'+c.resource_id),element('p',c.status));
    for(const row of result.reports.data)content.append(element('p',row.category+' · '+row.description));
    if(['open','under_review'].includes(c.status)){
        const panel=form([field('reason','Alasan atau catatan','textarea')],'Terapkan tindakan',async v=>{if(confirm('Terapkan tindakan moderasi?')){await api(base+'/'+id+'/'+v.action,'POST',{reason:v.reason});show('kasus',{id});}});
        panel.prepend(selectField('action','Tindakan',[['inspect','Periksa'],['note','Catat'],['hide','Sembunyikan'],['restore','Pulihkan'],['resolve','Selesaikan'],['dismiss','Tutup tanpa tindakan']]));content.append(panel);
    }
    for(const row of result.history)content.append(element('p',row.action+' · '+row.created_at));
    return content;
}

function metricList(content,metrics){
    const names={'period': 'Periode', 'organization_regions': 'Mitra per wilayah', 'organization_status': 'Status organisasi', 'destination_regions': 'Destinasi per wilayah', 'destination_categories': 'Kategori destinasi', 'hidden_destinations': 'Destinasi tersembunyi', 'hidden_entries': 'Profil dan produk tersembunyi', 'profiles': 'Profil usaha', 'product_count': 'Jumlah produk', 'destination_count': 'Jumlah destinasi', 'report_states': 'Status laporan', 'moderation_actions': 'Tindakan moderasi', 'roles': 'Peran aktif', 'product_actions': 'Aktivitas produk', 'profile_actions': 'Aktivitas profil', 'top_products': 'Produk paling aktif', 'users': 'Jumlah akun', 'new_users': 'Akun baru', 'account_status': 'Status akun', 'organizations': 'Organisasi', 'destinations': 'Destinasi', 'operations': 'Status operasional', 'products': 'Produk', 'media': 'Media', 'ratings': 'Distribusi rating', 'favorites': 'Favorit', 'itineraries': 'Itinerary', 'tickets': 'Pengaduan', 'cases': 'Kasus', 'reports': 'Laporan', 'editorial': 'Publikasi', 'editorial_views': 'Tayangan publikasi', 'destination_activity': 'Aktivitas destinasi', 'business_activity': 'Aktivitas usaha', 'states': 'Status publikasi', 'reviews': 'Jumlah ulasan', 'average_rating': 'Rata-rata rating', 'actions': 'Aktivitas', 'top': 'Interaksi tertinggi', 'trend': 'Tren harian'};
    for(const [key,value] of Object.entries(metrics)){
        if(key==='period')continue;
        const block=element('section');block.append(element('h3',names[key]||key));
        if(key==='trend'&&Array.isArray(value)&&value.length){
            const peak=Math.max(...value.map(day=>day.total));
            for(const day of value){const bar=element('meter');bar.max=peak;bar.value=day.total;bar.setAttribute('aria-label',day.day+' · '+day.total);block.append(element('p',day.day+' · '+day.total),bar);}
        }else if(Array.isArray(value)){if(!value.length)block.append(element('p','Belum ada data.'));for(const item of value)block.append(element('p',(item.label??item.resource_id??item.day)+' · '+item.total));}
        else if(value && typeof value==='object')metricList(block,value);
        else block.append(element('p',value??'Belum tersedia'));
        content.append(block);
    }
}
async function administrationPage({section='overview',id,pageNumber=1,filters={},orgPath}){
    const content=titled(orgPath?'Statistik organisasi':'Administrasi'),base='/wisata/api/administration/';
    const go=opts=>show('administrasi',{section,orgPath,...opts});
    if(!orgPath)for(const [key,label] of Object.entries({overview:'Ringkasan',reviews:'Ulasan',users:'Akun',categories:'Kategori destinasi',facilities:'Fasilitas',settings:'Pengaturan kontak',audit:'Audit'}))content.append(button(label,()=>go({section:key}),true));
    if(section==='overview'){
        const panel=form(orgPath?[]:[field('region_id','ID wilayah (opsional)','number',filters.region_id,false)],'Terapkan periode',v=>go({filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x))}));
        panel.prepend(selectField('days','Periode',[['1','Hari ini'],['7','7 hari'],['30','30 hari']],filters.days||'7'));content.append(panel);
        if(!orgPath){
            const health=(await api(publicApi+'/health')).data;
            content.append(element('p','Status layanan · '+health.status),button('Aktivitas terbaru',()=>go({section:'audit'}),true));
        }
        metricList(content,await api((orgPath||base+'overview')+'?'+new URLSearchParams(filters)));return content;
    }
    if(section==='reviews'){
        const rows=await api(base+'reviews?'+new URLSearchParams({...filters,page:pageNumber}));
        content.append(form([field('rating','Rating','number',filters.rating,false),field('destination_id','ID destinasi','number',filters.destination_id,false)],'Filter ulasan',v=>go({filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x))})));
        for(const row of rows.data){const card=element('article',undefined,'card');card.append(element('h2',row.rating+' / 5'),element('p',row.body),element('p',row.moderation_reason||'Terbit'),form([field('description','Catatan pemeriksaan')],'Buka kasus',async v=>{const c=await api(base+'cases','POST',{...v,resource_type:'review',resource_id:String(row.id),category:'lainnya'});show('kasus',{id:c.data.id});}));content.append(card);}
        pagination(content,pageNumber,rows.last_page,n=>go({pageNumber:n,filters}));return content;
    }
    if(section==='settings'){
        const row=(await api(base+'settings')).data.find(v=>v.key==='support_email');
        content.append(form([field('support_email','Email bantuan','email',row?.value),field('reason','Alasan')],'Simpan kontak',async v=>{await api(base+'settings','PUT',v);go({});}));return content;
    }
    const master=['categories','facilities'].includes(section);
    const url=base+(master?'master/':'')+section;
    if(master){
        const edit=row=>{const panel=form([field('name','Nama','text',row?.name),field('position','Urutan','number',row?.position??0),field('reason','Alasan perubahan')],'Simpan data',async v=>{await api(url+(row?'/'+row.id:''),'POST',v);go({});});
            panel.prepend(selectField('active','Status',[['1','Aktif'],['0','Nonaktif']],row?.active===false?'0':'1'));content.append(panel);};
        content.append(button('Buat data',()=>edit()));const rows=await api(url+'?page='+pageNumber);
        for(const row of rows.data)content.append(button(row.name+' · '+row.usage_count+' penggunaan',()=>edit(row),true));
        pagination(content,pageNumber,rows.last_page,n=>go({pageNumber:n}));return content;
    }
    if(section==='users'&&id){
        const result=await api(url+'/'+id),u=result.data;
        content.append(element('h2',u.name),element('p',u.email));
        const act=(action,label,grant)=>content.append(form([field('reason','Alasan '+label)],label,async v=>{if(confirm(label+'?')){await api(url+'/'+id+'/'+action,'POST',{...v,...(grant?{grant_id:grant}:{})});go({id});}}));
        if(!result.grants.some(g=>g.code==='SUPER_ADMIN')){
            act(u.is_active?'suspend':'restore',u.is_active?'Tangguhkan akun':'Pulihkan akun');act('revoke','Cabut semua sesi');
            for(const g of result.grants){content.append(element('p',g.code+' · '+g.status));if(['SUSPENDED','ACTIVE','APPROVED'].includes(g.status))act(g.status==='SUSPENDED'?'role-restore':'role-suspend',(g.status==='SUSPENDED'?'Pulihkan ':'Tangguhkan ')+g.code,g.id);}
        }
        content.append(button('Aktivitas akun',()=>go({section:'audit',filters:{actor_id:id}}),true));
        for(const m of result.memberships)content.append(element('p','Organisasi '+m.organization_id+' · '+m.membership_role));return content;
    }
    const fields=section==='users'?{q:'Cari nama',role:'Kode peran',active:'Status aktif 1/0'}:{actor_id:'ID pelaku',action:'Tindakan',resource_type:'Jenis objek',outcome:'Hasil',from:'Dari tanggal',until:'Sampai tanggal'};
    content.append(form(Object.entries(fields).map(([k,l])=>field(k,l,['from','until'].includes(k)?'date':'text',filters[k],false)),'Filter',v=>go({filters:Object.fromEntries(Object.entries(v).filter(([,x])=>x))})));
    const rows=await api(url+'?'+new URLSearchParams({...filters,page:pageNumber}));
    for(const row of rows.data)content.append(section==='users'?button(row.name,()=>go({id:row.id})):element('p',row.created_at+' · '+row.active_role+' · '+row.action+' · '+row.details));
    pagination(content,pageNumber,rows.last_page,n=>go({pageNumber:n,filters}));return content;
}

async function editorialCategories(kind){
    const base='/wisata/api/administration/editorial-categories/'+kind,content=titled('Kategori '+editorialNames[kind]),rows=(await api(base)).data;
    function editor(row){
        const panel=form([field('name','Nama kategori','text',row?.name),field('position','Urutan','number',row?.position??0),field('reason','Alasan')],'Simpan kategori',async v=>{
            await api(base+(row?'/'+row.id:''),'POST',v);show('kategori-editorial',{kind});
        });
        panel.prepend(selectField('active','Status',[['1','Aktif'],['0','Nonaktif']],row?.active===false?'0':'1'));content.append(panel);
    }
    content.append(button('Tambah kategori',()=>editor()));
    for(const row of rows)content.append(button(row.name+' · '+(row.active?'Aktif':'Nonaktif'),()=>editor(row)));
    return content;
}
