import '../ecosystem/ecosystem_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../partner/partner_screen.dart';
import '../traveler/account_screen.dart';
import '../traveler/traveler_api.dart';
import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';
import 'gallery.dart';

final categories = [
  for (final s in ['kuliner', 'oleh-oleh', 'kerajinan', 'lainnya'])
    {'id': s, 'name': s},
];

class BusinessScreen extends ConsumerStatefulWidget {
  const BusinessScreen(this.mode, {this.region, super.key});
  final String mode;
  final String? region;
  @override
  ConsumerState<BusinessScreen> createState() => _BusinessScreen();
}

class _BusinessScreen extends ConsumerState<BusinessScreen> {
  int page = 1;
  int? entry, organization;
  late Json filters = {if (widget.region != null) 'region_id': widget.region};
  TravelerApi get api => ref.read(travelerApiProvider);
  Widget fetch(String path, Widget Function(Json) build) => ref
      .watch(businessData(path))
      .when(
        data: build,
        error: (e, _) => MessagePanel(
          e.toString(),
          onRetry: () => ref.invalidate(businessData(path)),
        ),
        loading: () => const LoadingPanel(),
      );
  Widget pages(Json r) => Wrap(
    children: [
      if (page > 1)
        TextButton(
          onPressed: () => setState(() => page--),
          child: const Text('Sebelumnya'),
        ),
      if (page < r['last_page'])
        TextButton(
          onPressed: () => setState(() => page++),
          child: const Text('Berikutnya'),
        ),
    ],
  );
  @override
  Widget build(BuildContext context) {
    final role = ref.watch(accountProvider).value?.role;
    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.mode == 'daftar'
              ? 'Daftar UMKM'
              : widget.mode == 'kelola'
              ? 'Usaha saya'
              : 'UMKM lokal',
        ),
      ),
      body: RancakPageList(
        children: [
          if (widget.mode == 'daftar' && role == 'WISATAWAN')
            fetch(
              'regions',
              (r) => PartnerForm(
                labels: const {
                  'name': 'Nama usaha',
                  'description': 'Deskripsi',
                  'address': 'Alamat',
                  'contact_name': 'Penanggung jawab',
                  'contact': 'Nomor telepon',
                },
                initial: const {},
                choices: {
                  'region_id': ('Wilayah', records(r['data'])),
                  'category': ('Kategori usaha', categories),
                },
                label: 'Aktifkan UMKM',
                submit: (v) async {
                  await api.request('umkm/onboarding', method: 'POST', body: v);
                  await ref.read(accountProvider.notifier).action(
                    'select-role',
                    {'role': 'UMKM'},
                    updateAccount: true,
                  );
                  if (context.mounted) context.go('/usaha/kelola');
                },
              ),
            )
          else if (widget.mode == 'kelola' && role == 'UMKM')
            manage()
          else if (widget.mode == 'katalog')
            directory()
          else
            const Text('Akses tidak tersedia.'),
        ],
      ),
    );
  }

  Widget directory() {
    if (entry != null) {
      return fetch('businesses/$entry', (r) {
        final d = r['data'], contact = r['contact'];
        return Column(
          children: [
            Text(d['name'], style: Theme.of(context).textTheme.headlineSmall),
            Text(d['description']),
            Text(d['address'] ?? d['category']),
            PublishedGallery(records(d['gallery'] ?? [])),
            OutlinedButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => EcosystemScreen(
                    mode: 'report',
                    resourceType: d['kind'],
                    resourceId: d['id'].toString(),
                  ),
                ),
              ),
              child: const Text('Laporkan konten'),
            ),
            if (d['kind'] == 'product')
              Text(
                d['price_idr'] == null
                    ? 'Harga belum diketahui'
                    : 'Rp ${d['price_idr']} ${d['unit'] ?? ''}',
              ),
            if (d['availability'] != null)
              Text(d['availability'].toString().replaceAll('_', ' ')),
            if (d['hours'] != null) Text(d['hours']),
            if (d['kind'] == 'profile')
              TextButton(
                onPressed: () => setState(() {
                  filters = {
                    'kind': 'product',
                    'organization_id': d['organization_id'],
                  };
                  entry = null;
                  page = 1;
                }),
                child: const Text('Produk usaha'),
              ),
            for (final c in ['telephone', 'whatsapp'])
              if (contact[c] != null)
                TravelerAction(
                  label: c == 'telephone' ? 'Telepon' : 'WhatsApp',
                  submit: (_) async {
                    final result = await api.request(
                      'businesses/$entry/contact/$c',
                      method: 'POST',
                      authorized: false,
                    );
                    final uri = Uri.parse(result['data']['url']);
                    if (!await launchUrl(
                      uri,
                      mode: LaunchMode.externalApplication,
                    )) {
                      throw const TravelerError(
                        'Aplikasi kontak belum tersedia.',
                      );
                    }
                  },
                ),
            if (contact['maps_url'] != null)
              TravelerAction(
                label: 'Google Maps',
                submit: (_) async {
                  if (!await launchUrl(
                    Uri.parse(contact['maps_url']),
                    mode: LaunchMode.externalApplication,
                  )) {
                    throw const TravelerError('Peta belum tersedia.');
                  }
                },
              ),
            TextButton(
              onPressed: () => setState(() => entry = null),
              child: const Text('Kembali ke katalog'),
            ),
          ],
        );
      });
    }
    final query = Uri(
      queryParameters: {
        ...filters.map((k, v) => MapEntry(k, v.toString())),
        'page': '$page',
      },
    ).query;
    return Column(
      children: [
        fetch(
          'regions',
          (r) => PartnerForm(
            initial: filters,
            labels: const {
              'q': 'Cari nama',
              'min_price': 'Harga minimum',
              'max_price': 'Harga maksimum',
            },
            choices: {
              'kind': (
                'Tampilkan',
                [
                  {'id': 'profile', 'name': 'Usaha'},
                  {'id': 'product', 'name': 'Produk'},
                ],
              ),
              'region_id': ('Wilayah', records(r['data'])),
              'category': ('Kategori', categories),
            },
            label: 'Cari katalog',
            submit: (v) async {
              setState(() {
                filters = v;
                page = 1;
              });
            },
          ),
        ),
        fetch(
          'businesses?$query',
          (r) => Column(
            children: [
              if (records(r['data']).isEmpty) const Text('Belum ada hasil.'),
              for (final d in records(r['data']))
                ListTile(
                  title: Text(d['name']),
                  subtitle: Text(d['category']),
                  onTap: () => setState(() => entry = d['id']),
                ),
              pages(r),
            ],
          ),
        ),
      ],
    );
  }

  Widget manage() => fetch('umkm/organizations', (r) {
    final orgs = records(r['data']);
    if (orgs.isEmpty) return const Text('Belum ada usaha aktif.');
    final org = organization ?? orgs.first['id'];
    final base = 'umkm/organizations/$org/entries', list = '$base?page=$page';
    if (entry == null) {
      return Column(
        children: [
          OutlinedButton(
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(
                builder: (_) => EcosystemScreen(
                  mode: 'statistics',
                  orgPath: 'umkm/organizations/$org/statistics',
                ),
              ),
            ),
            child: const Text('Statistik usaha'),
          ),
          for (final o in orgs)
            OutlinedButton(
              onPressed: () => setState(() {
                organization = o['id'];
                page = 1;
              }),
              child: Text(o['name']),
            ),
          TravelerAction(
            label: 'Buat produk',
            fields: [accountField('name', 'Nama produk')],
            submit: (v) async {
              final result = await api.request(base, method: 'POST', body: v);
              ref.invalidate(businessData(list));
              setState(() => entry = result['data']['id']);
            },
          ),
          fetch(
            list,
            (r) => Column(
              children: [
                for (final item in records(r['data']))
                  ListTile(
                    title: Text(item['draft']['name']),
                    subtitle: Text(item['state']),
                    onTap: () => setState(() => entry = item['id']),
                  ),
                pages(r),
              ],
            ),
          ),
          fetch(
            'umkm/organizations/$org/analytics',
            (r) => Column(
              children: [
                for (final item in records(r['products']))
                  Text('Produk ${item['state']} · ${item['total']}'),
                for (final row in records(r['data']))
                  Text('${row['action']} · ${row['total']}'),
              ],
            ),
          ),
        ],
      );
    }
    final path = '$base/$entry';
    return fetch(path, (result) {
      final e = result['data'],
          d = e['draft'] as Json,
          profile = e['kind'] == 'profile';
      Future<void> change(String action, [Json? content]) async {
        await api.request(
          '$path/$action',
          method: 'POST',
          body: {'version': e['version'], 'content': ?content},
        );
        ref.invalidate(businessData(path));
        ref.invalidate(businessData(list));
        if (action == 'delete' && mounted) setState(() => entry = null);
      }

      return Column(
        children: [
          Text(d['name']),
          Text(e['moderation_reason'] ?? e['state']),
          fetch(
            'regions',
            (r) => PartnerForm(
              key: ValueKey('$path/${e['version']}'),
              initial: d,
              allowClear: true,
              labels: {
                'name': 'Nama',
                'description': 'Deskripsi',
                if (profile) ...{
                  'address': 'Alamat',
                  'telephone': 'Telepon',
                  'whatsapp': 'WhatsApp',
                  'maps_url': 'Tautan Google Maps',
                  'hours': 'Jam operasional',
                  'latitude': 'Lintang',
                  'longitude': 'Bujur',
                } else ...{
                  'price_idr': 'Harga informatif (Rp)',
                  'unit': 'Satuan harga',
                },
              },
              choices: {
                'category': ('Kategori', categories),
                if (profile)
                  'region_id': ('Wilayah', records(r['data']))
                else
                  'availability': (
                    'Ketersediaan',
                    [
                      {'id': 'tersedia', 'name': 'Tersedia'},
                      {
                        'id': 'sementara_tidak_tersedia',
                        'name': 'Sementara tidak tersedia',
                      },
                    ],
                  ),
              },
              label: 'Simpan draf',
              submit: (v) => change('draft', v),
            ),
          ),
          Text('Pratinjau · ${d['description'] ?? ''}'),
          MediaEditor(
            key: ValueKey(e['version']),
            target: 'organizations/$org/entries/$entry/media',
            gallery: records(d['gallery'] ?? []),
            save: (g) => change('draft', {'gallery': g}),
          ),
          for (final a in {
            'publish': 'Terbitkan',
            'archive': 'Arsipkan',
            if (!profile) 'delete': 'Hapus produk',
          }.entries)
            TravelerAction(
              label: a.value,
              submit: (_) async {
                if (await showDialog<bool>(
                      context: context,
                      builder: (c) => AlertDialog(
                        title: Text('${a.value}?'),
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
                    ) ==
                    true) {
                  await change(a.key);
                }
              },
            ),
          for (final rev in records(result['history']))
            Text('Versi ${rev['version']} · ${rev['created_at']}'),
          OutlinedButton(
            onPressed: () => setState(() => entry = null),
            child: const Text('Kembali ke usaha'),
          ),
        ],
      );
    });
  });
}
