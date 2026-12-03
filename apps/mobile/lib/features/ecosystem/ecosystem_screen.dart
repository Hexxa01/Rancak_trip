import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../business/gallery.dart';
import '../traveler/account_screen.dart';
import '../traveler/traveler_api.dart';
import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';

const editorialKinds = {
  'event': 'Event wisata',
  'news': 'Berita pariwisata',
  'culture': 'Budaya Minangkabau',
  'faq': 'Pusat bantuan',
};

class EcosystemScreen extends ConsumerStatefulWidget {
  const EcosystemScreen({
    super.key,
    this.mode = 'home',
    this.id,
    this.resourceType,
    this.resourceId,
    this.orgPath,
  });
  final String mode;
  final int? id;
  final String? resourceType, resourceId, orgPath;
  @override
  ConsumerState<EcosystemScreen> createState() => _EcosystemState();
}

class _EcosystemState extends ConsumerState<EcosystemScreen> {
  int page = 1;
  String editorialCategory = '', region = '', day = '';
  bool upcoming = false;
  String get editorialQuery => Uri(
    queryParameters: {
      if (search.isNotEmpty) 'q': search,
      if (editorialCategory.isNotEmpty) 'category': editorialCategory,
      if (region.isNotEmpty) 'region_id': region,
      if (kind == 'event' && day.isNotEmpty) ...{'from': day, 'until': day},
      if (kind == 'event' && upcoming) 'upcoming': '1',
    },
  ).query;
  late int? selected = widget.mode == 'reviews' ? null : widget.id;
  String category = 'lainnya', search = '', kind = 'event', period = '7';
  String? rating;
  late String mode = widget.mode;
  String? get role => ref.watch(accountProvider).value?.role;
  TravelerApi get api => ref.read(travelerApiProvider);
  void go(String next, {int? id}) => setState(() {
    mode = next;
    selected = id;
    page = 1;
    category = 'lainnya';
  });
  Widget action(String text, VoidCallback callback) =>
      OutlinedButton(onPressed: callback, child: Text(text));
  Widget select(
    String label,
    String value,
    List<String> values,
    ValueChanged<String> change,
  ) => DropdownButtonFormField<String>(
    key: ValueKey('$label:$value'),
    initialValue: value,
    decoration: InputDecoration(labelText: label),
    items: [
      for (final v in values)
        DropdownMenuItem(value: v, child: Text(v.replaceAll('_', ' '))),
    ],
    onChanged: (v) {
      if (v != null) change(v);
    },
  );
  Widget load(String path, Widget Function(Json) render) => ref
      .watch(businessData(path))
      .when(
        data: render,
        error: (e, _) => MessagePanel(
          e.toString(),
          onRetry: () => ref.invalidate(businessData(path)),
        ),
        loading: () => const LoadingPanel(),
      );
  Widget list(String path, Widget Function(Json) tile) {
    final url = '$path${path.contains('?') ? '&' : '?'}page=$page';
    return load(
      url,
      (r) => Column(
        children: [
          if (records(r['data']).isEmpty) const Text('Belum ada data.'),
          for (final row in records(r['data'])) tile(row),
          Wrap(
            children: [
              if (page > 1) action('Sebelumnya', () => setState(() => page--)),
              if (page < r['last_page'])
                action('Berikutnya', () => setState(() => page++)),
            ],
          ),
        ],
      ),
    );
  }

  Future<void> mutate(String path, String method, Json values) async {
    await api.request(path, method: method, body: values);
    if (mounted) ref.invalidate(businessData);
  }

  Future<bool> confirm(String label) async =>
      await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          title: Text(label),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(c, false),
              child: const Text('Batal'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(c, true),
              child: const Text('Lanjutkan'),
            ),
          ],
        ),
      ) ??
      false;
  Widget report(String type, String id) => action(
    'Laporkan',
    () => Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            EcosystemScreen(mode: 'report', resourceType: type, resourceId: id),
      ),
    ),
  );
  @override
  Widget build(BuildContext context) {
    final account = ref.watch(accountProvider).value;
    final admin = account?.role == 'SUPER_ADMIN';
    Widget body;
    if (mode == 'home') {
      body = Column(
        children: [
          for (final e in editorialKinds.entries)
            action(e.value, () {
              kind = e.key;
              search = '';
              go('editorial');
            }),
          if (account != null) ...[
            if (account.role == 'WISATAWAN')
              action('Ulasan saya', () => go('myReviews')),
            action('Pengaduan saya', () => go('tickets')),
            action('Laporan saya', () => go('reports')),
          ],
          if (admin) ...[
            action('Ringkasan administrasi', () => go('statistics')),
            action('Kasus moderasi', () => go('cases')),
            action('Pengaduan pengguna', () => go('adminTickets')),
            action('Audit', () => go('audit')),
          ],
        ],
      );
    } else if (mode == 'editorial') {
      body = editorial();
    } else if (mode == 'myReviews' && account?.role == 'WISATAWAN') {
      body = list(
        'me/reviews',
        (row) => ListTile(
          title: Text(row['body']),
          subtitle: Text("${row['rating']} / 5"),
          onTap: () => Navigator.of(context).push(
            MaterialPageRoute<void>(
              builder: (_) =>
                  EcosystemScreen(mode: 'reviews', id: row['destination_id']),
            ),
          ),
        ),
      );
    } else if (mode == 'reviews') {
      body = reviews(account?.role);
    } else if (mode == 'report') {
      body = account == null
          ? const Text('Masuk melalui Profil untuk mengirim laporan.')
          : reportForm();
    } else if (mode == 'statistics' && (admin || widget.orgPath != null)) {
      body = statistics();
    } else if (account == null) {
      body = const Text('Masuk melalui Profil untuk mengakses halaman ini.');
    } else if (mode == 'tickets' || (mode == 'adminTickets' && admin)) {
      body = tickets(mode == 'adminTickets');
    } else if (mode == 'cases' && admin) {
      body = cases();
    } else if (mode == 'audit' && admin) {
      body = list(
        'administration/audit',
        (r) =>
            ListTile(title: Text(r['action']), subtitle: Text(r['created_at'])),
      );
    } else if (mode == 'reports') {
      body = list(
        'me/reports',
        (r) => ListTile(
          title: Text('${r['category']} · ${r['status']}'),
          subtitle: Text(r['resolution'] ?? r['description']),
        ),
      );
    } else {
      body = const Text('Akses tidak tersedia.');
    }
    return Scaffold(
      appBar: AppBar(
        title: Text(
          {
                'reviews': 'Ulasan wisatawan',
                'report': 'Laporkan konten',
                'statistics': 'Statistik',
                'cases': 'Kasus moderasi',
                'tickets': 'Pengaduan saya',
                'adminTickets': 'Pengaduan pengguna',
                'editorial': editorialKinds[kind],
              }[mode] ??
              'Informasi dan bantuan',
        ),
      ),
      body: RancakPageList(
        children: [
          if (mode != 'home' && widget.mode == 'home')
            action('Kembali ke menu', () => go('home')),
          body,
        ],
      ),
    );
  }

  Widget reviews(String? activeRole) {
    final id = widget.id, base = 'me/destinations/$id/review';
    return Column(
      children: [
        const Text(
          'Ulasan berasal dari pengguna. Kunjungan tidak diverifikasi.',
        ),
        load(
          'destinations/$id',
          (d) => Text(
            d['data']['rating_average'] == null
                ? 'Belum ada rating.'
                : '${d['data']['rating_average']} / 5 · ${d['data']['rating_count']} ulasan',
          ),
        ),
        list(
          'destinations/$id/reviews',
          (r) => ListTile(
            title: Text('${r['rating']} / 5'),
            subtitle: Text(
              "${r['author_name']} · ${r['created_at'].toString().split('T').first}${r['edited_at'] == null ? '' : ' · Diedit'}\n${r['body']}",
            ),
            trailing: report('review', r['id'].toString()),
          ),
        ),
        if (activeRole == 'WISATAWAN')
          load(base, (response) {
            final own = response['data'];
            final currentRating = rating ?? own?['rating']?.toString() ?? '5';
            return Column(
              children: [
                select('Rating', currentRating, [
                  '1',
                  '2',
                  '3',
                  '4',
                  '5',
                ], (v) => setState(() => rating = v)),
                TravelerAction(
                  label: 'Simpan ulasan',
                  fields: [
                    accountField('body', 'Ulasan Anda', initial: own?['body']),
                  ],
                  submit: (v) => mutate(base, 'PUT', {
                    ...v,
                    'rating': int.parse(currentRating),
                  }),
                ),
                if (own != null)
                  action('Hapus ulasan saya', () async {
                    if (await confirm('Hapus ulasan Anda?') && mounted) {
                      try {
                        await mutate(base, 'DELETE', {});
                      } catch (e) {
                        if (mounted) {
                          ScaffoldMessenger.of(
                            context,
                          ).showSnackBar(SnackBar(content: Text(e.toString())));
                        }
                      }
                    }
                  }),
              ],
            );
          }),
        if (activeRole == null)
          action(
            'Masuk untuk mengulas',
            () => context.push('/akun/login?ulasan=$id'),
          ),
        report('destination', id.toString()),
      ],
    );
  }

  Widget reportForm() => Column(
    children: [
      select('Kategori laporan', category, [
        'informasi',
        'spam',
        'tidak_pantas',
        'penyamaran',
        'hak_cipta',
        'duplikat',
        'kontak',
        'berbahaya',
        'lainnya',
      ], (v) => setState(() => category = v)),
      TravelerAction(
        label: 'Kirim laporan',
        fields: [accountField('description', 'Keterangan')],
        submit: (v) async {
          await mutate('me/reports', 'POST', {
            ...v,
            'category': category,
            'resource_type': widget.resourceType,
            'resource_id': widget.resourceId,
          });
          if (mounted) go('reports');
        },
      ),
    ],
  );
  Widget editorial() {
    final base = 'editorial/$kind';
    if (selected != null) {
      return load('$base/$selected', (r) {
        final d = r['data'];
        return Column(
          children: [
            Text(d['title'], style: Theme.of(context).textTheme.titleLarge),
            for (final key in [
              'summary',
              'body',
              'category',
              'start_at',
              'end_at',
              'event_status',
              'venue',
              'address',
              'organizer',
              'contact',
              'source',
              'author',
              'published_at',
              'source_url',
            ])
              if (d[key] != null) Text(d[key].toString()),
            if (d['maps_url'] != null)
              TravelerAction(
                label: 'Buka Google Maps',
                submit: (_) async {
                  if (!await launchUrl(
                    Uri.parse(d['maps_url']),
                    mode: LaunchMode.externalApplication,
                  )) {
                    throw const TravelerError('Peta tidak dapat dibuka.');
                  }
                },
              ),
            if ((d['gallery'] as List?)?.isNotEmpty == true)
              PublishedGallery(records(d['gallery'])),
            if (kind != 'faq') report(kind, selected.toString()),
            action('Kembali ke daftar', () => go('editorial')),
          ],
        );
      });
    }
    return Column(
      children: [
        if (kind == 'faq') ...[
          load(
            'help/contact',
            (r) => Text(
              r['data']['support_email'] ??
                  'Bantuan akun tersedia melalui Pengaduan saya.',
            ),
          ),
          const Text(
            'Wisatawan dapat mengatur perjalanan. Pokdarwis dan UMKM menerbitkan informasi mandiri. Gunakan pengaduan untuk meminta bantuan. Super Admin memeriksa laporan setelah publikasi. Harga dan kontak bersifat informasi. Pemesanan dan pembayaran tidak tersedia.',
          ),
        ],
        TextFormField(
          decoration: const InputDecoration(labelText: 'Cari judul'),
          onFieldSubmitted: (v) => setState(() {
            search = v;
            page = 1;
          }),
        ),
        TextFormField(
          decoration: const InputDecoration(labelText: 'Kategori publikasi'),
          onFieldSubmitted: (v) => setState(() {
            editorialCategory = v;
            page = 1;
          }),
        ),
        if (kind == 'event') ...[
          load(
            'regions',
            (r) => DropdownButtonFormField<String>(
              initialValue: region,
              decoration: const InputDecoration(labelText: 'Wilayah'),
              items: [
                const DropdownMenuItem(value: '', child: Text('Semua wilayah')),
                for (final row in records(r['data']))
                  DropdownMenuItem(
                    value: row['id'].toString(),
                    child: Text(row['name']),
                  ),
              ],
              onChanged: (v) => setState(() {
                region = v ?? '';
                page = 1;
              }),
            ),
          ),
          SwitchListTile(
            title: const Text('Event mendatang'),
            value: upcoming,
            onChanged: (v) => setState(() {
              upcoming = v;
              page = 1;
            }),
          ),
          action(day.isEmpty ? 'Kalender event' : day, () async {
            final date = await showDatePicker(
              context: context,
              firstDate: DateTime(1900),
              lastDate: DateTime(2200),
              initialDate: DateTime.now(),
            );
            if (date != null && mounted) {
              setState(() {
                day = date.toIso8601String().substring(0, 10);
                page = 1;
              });
            }
          }),
          if (day.isNotEmpty)
            action('Semua tanggal', () => setState(() => day = '')),
        ],
        list(
          editorialQuery.isEmpty ? base : '$base?$editorialQuery',
          (r) => ListTile(
            title: Text(r['title']),
            subtitle: Text(r['start_at'] ?? r['category']),
            onTap: () => go('editorial', id: r['id']),
          ),
        ),
      ],
    );
  }

  Widget tickets(bool admin) {
    final path = '${admin ? 'administration' : 'me'}/tickets';
    if (selected == null) {
      return Column(
        children: [
          if (!admin) ...[
            const Text('Jangan sertakan sandi, OTP atau token.'),
            select('Kategori pengaduan', category, [
              'akun',
              'login',
              'peran',
              'destinasi',
              'umkm',
              'media',
              'informasi',
              'moderasi',
              'teknis',
              'saran',
              'lainnya',
            ], (v) => setState(() => category = v)),
            TravelerAction(
              label: 'Kirim pengaduan',
              fields: [
                accountField('subject', 'Judul masalah'),
                accountField('description', 'Deskripsi'),
              ],
              submit: (v) => mutate(path, 'POST', {...v, 'category': category}),
            ),
          ],
          list(
            path,
            (r) => ListTile(
              title: Text(r['subject']),
              subtitle: Text(r['status']),
              onTap: () => go(mode, id: r['id']),
            ),
          ),
        ],
      );
    }
    return load('$path/$selected', (r) {
      final d = r['data'];
      final transitions =
          (admin
              ? {
                  'open': ['in_progress'],
                  'in_progress': ['awaiting_user', 'resolved'],
                  'awaiting_user': ['in_progress', 'resolved'],
                  'resolved': ['in_progress', 'closed'],
                }
              : {
                  'awaiting_user': ['in_progress'],
                  'resolved': ['open', 'closed'],
                })[d['status']] ??
          [];
      return Column(
        children: [
          Text(d['subject']),
          Text(d['number']),
          Text(d['description']),
          Text(d['status']),
          for (final u in records(r['updates']))
            Text('${u['status']} · ${u['message']}'),
          for (final status in transitions)
            TravelerAction(
              label: 'Ubah ke ${status.replaceAll('_', ' ')}',
              fields: [accountField('message', 'Tanggapan')],
              submit: (v) => mutate('$path/$selected/updates', 'POST', {
                ...v,
                'status': status,
              }),
            ),
          action('Kembali ke daftar', () => go(mode)),
        ],
      );
    });
  }

  Widget cases() {
    const path = 'administration/cases';
    if (selected == null) {
      return list(
        path,
        (r) => ListTile(
          title: Text('${r['resource_type']} #${r['resource_id']}'),
          subtitle: Text(r['status']),
          onTap: () => go(mode, id: r['id']),
        ),
      );
    }
    return load(
      '$path/$selected',
      (r) => Column(
        children: [
          Text(r['data']['status']),
          for (final v in records(r['reports']['data'])) Text(v['description']),
          if (['open', 'under_review'].contains(r['data']['status']))
            for (final e in {
              'inspect': 'Periksa',
              'note': 'Catat',
              'hide': 'Sembunyikan',
              'restore': 'Pulihkan',
              'resolve': 'Selesaikan',
              'dismiss': 'Tutup tanpa tindakan',
            }.entries)
              TravelerAction(
                label: e.value,
                fields: [accountField('reason', 'Alasan')],
                submit: (v) async {
                  if (await confirm('${e.value}?')) {
                    await mutate('$path/$selected/${e.key}', 'POST', v);
                  }
                },
              ),
          action('Kembali ke kasus', () => go(mode)),
        ],
      ),
    );
  }

  Widget statistics() => Column(
    children: [
      select('Jumlah hari', period, [
        '1',
        '7',
        '30',
      ], (v) => setState(() => period = v)),
      load(
        '${widget.orgPath ?? 'administration/overview'}?days=$period',
        (r) => Column(
          children: [
            for (final entry in r.entries)
              if (entry.key != 'period') ...metric(entry.key, entry.value),
          ],
        ),
      ),
    ],
  );
  List<Widget> metric(String key, dynamic value) {
    const labels = {
      'period': 'Periode',
      'organization_regions': 'Mitra per wilayah',
      'organization_status': 'Status organisasi',
      'destination_regions': 'Destinasi per wilayah',
      'destination_categories': 'Kategori destinasi',
      'hidden_destinations': 'Destinasi tersembunyi',
      'hidden_entries': 'Profil dan produk tersembunyi',
      'profiles': 'Profil usaha',
      'product_count': 'Jumlah produk',
      'destination_count': 'Jumlah destinasi',
      'report_states': 'Status laporan',
      'moderation_actions': 'Tindakan moderasi',
      'roles': 'Peran aktif',
      'product_actions': 'Aktivitas produk',
      'profile_actions': 'Aktivitas profil',
      'top_products': 'Produk paling aktif',
      'users': 'Jumlah akun',
      'new_users': 'Akun baru',
      'account_status': 'Status akun',
      'organizations': 'Organisasi',
      'destinations': 'Destinasi',
      'operations': 'Status operasional',
      'products': 'Produk',
      'media': 'Media',
      'ratings': 'Distribusi rating',
      'favorites': 'Favorit',
      'itineraries': 'Itinerary',
      'tickets': 'Pengaduan',
      'cases': 'Kasus',
      'reports': 'Laporan',
      'editorial': 'Publikasi',
      'editorial_views': 'Tayangan publikasi',
      'destination_activity': 'Aktivitas destinasi',
      'business_activity': 'Aktivitas usaha',
      'states': 'Status publikasi',
      'reviews': 'Jumlah ulasan',
      'average_rating': 'Rata-rata rating',
      'actions': 'Aktivitas',
      'top': 'Interaksi tertinggi',
      'trend': 'Tren harian',
    };
    final label = labels[key] ?? key;
    if (value is Map) {
      return [
        Text(label),
        for (final e in value.entries) ...metric(e.key, e.value),
      ];
    }
    if (value is List) {
      return [
        Text(label),
        if (value.isEmpty) const Text('Belum ada data.'),
        for (final row in value)
          Text(
            '${row['label'] ?? row['resource_id'] ?? row['day']} · ${row['total']}',
          ),
      ];
    }
    return [Text('$label · ${value ?? 'Belum tersedia'}')];
  }
}
