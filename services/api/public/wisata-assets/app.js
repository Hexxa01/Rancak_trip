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
    content.append(element('p', user.email));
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
        if (user.active_role && user.active_role !== 'WISATAWAN') {
            content.append(element('p', 'Pengelolaan untuk peran ini belum tersedia pada Fase 2.'));
        }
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
        panel.append(filterForm);
        content.append(panel);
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
    select.name = name;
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
    content.append(element('p', data.description), element('p', data.address));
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
