import '../ecosystem/ecosystem_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'location_picker.dart';
import '../business/gallery.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../traveler/traveler_api.dart';
import '../traveler/account_screen.dart';
import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';

const _root = 'partner/organizations';
const _orgFields = {
  'name': 'Nama organisasi',
  'description': 'Deskripsi',
  'address': 'Alamat',
  'contact_name': 'Penanggung jawab',
  'contact': 'Telepon organisasi',
};
const _destinationFields = {
  'name': 'Nama destinasi',
  'summary': 'Ringkasan',
  'description': 'Deskripsi lengkap',
  'address': 'Alamat',
  'latitude': 'Lintang',
  'longitude': 'Bujur',
  'google_maps_url': 'Tautan Google Maps',
  'additional_costs': 'Biaya tambahan',
  'indicative_price_idr': 'Harga informatif (Rp)',
  'contact': 'Telepon',
};
const _statuses = {
  'OPEN': 'Buka',
  'TEMPORARILY_CLOSED': 'Tutup sementara',
  'UNDER_MAINTENANCE': 'Dalam perawatan',
};
final _load = FutureProvider.autoDispose.family<Json, String>((ref, path) {
  ref.watch(accountProvider);
  return ref.watch(travelerApiProvider).request(path);
});

class PartnerScreen extends ConsumerStatefulWidget {
  const PartnerScreen(this.mode, {super.key});
  final String mode;
  @override
  ConsumerState<PartnerScreen> createState() => _PartnerState();
}

class _PartnerState extends ConsumerState<PartnerScreen> {
  int? org, id;
  String admin = 'organizations';
  bool profile = false, notifications = false;
  int page = 1;
  String query = '';
  int? detailId;
  TravelerApi get api => ref.read(travelerApiProvider);
  Widget loaded(String path, Widget Function(Json) render) => ref
      .watch(_load(path))
      .when(
        data: render,
        loading: () => const LoadingPanel(),
        error: (e, _) => MessagePanel(
          e.toString(),
          onRetry: () => ref.invalidate(_load(path)),
        ),
      );
  Widget action(String label, VoidCallback press) =>
      OutlinedButton(onPressed: press, child: Text(label));
  Future<bool> confirm(String label) async =>
      await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(label),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text('Lanjutkan'),
            ),
          ],
        ),
      ) ??
      false;
  @override
  Widget build(BuildContext context) {
    final role = ref.watch(accountProvider).value?.role;
    final valid = widget.mode == 'notifikasi'
        ? ref.watch(accountProvider).value != null
        : role ==
              ({
                'daftar': 'WISATAWAN',
                'kelola': 'POKDARWIS',
                'moderasi': 'SUPER_ADMIN',
              }[widget.mode]);
    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.mode == 'notifikasi'
              ? 'Notifikasi'
              : widget.mode == 'moderasi'
              ? 'Moderasi'
              : 'Pokdarwis',
        ),
      ),
      body: !valid
          ? const MessagePanel('Akses tidak tersedia.')
          : RancakPageList(
              children: [
                if (widget.mode == 'notifikasi')
                  notificationList()
                else if (widget.mode == 'daftar')
                  orgForm(null)
                else if (widget.mode == 'moderasi')
                  adminPanel()
                else ...[
                  Wrap(
                    children: [
                      action(
                        'Dashboard',
                        () => setState(() {
                          id = null;
                          profile = false;
                          notifications = false;
                          page = 1;
                        }),
                      ),
                      action(
                        'Profil organisasi',
                        () => setState(() {
                          profile = true;
                          notifications = false;
                        }),
                      ),
                      action(
                        'Notifikasi',
                        () => setState(() => notifications = true),
                      ),
                    ],
                  ),
                  if (notifications)
                    notificationList()
                  else
                    loaded(_root, (result) {
                      final orgs = records(result['data']);
                      if (orgs.isEmpty) {
                        return const Text('Belum ada organisasi aktif.');
                      }
                      final o = orgs.firstWhere(
                        (o) => o['id'] == org,
                        orElse: () => orgs.first,
                      );
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          action(
                            'Statistik destinasi',
                            () => Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) => EcosystemScreen(
                                  mode: 'statistics',
                                  orgPath:
                                      "partner/organizations/${o['id']}/statistics",
                                ),
                              ),
                            ),
                          ),
                          for (final item in orgs)
                            action(
                              item['name'],
                              () => setState(() {
                                org = item['id'];
                                id = null;
                                page = 1;
                              }),
                            ),
                          if (profile) orgForm(o) else destinations(o),
                        ],
                      );
                    }),
                ],
              ],
            ),
    );
  }

  Widget orgForm(Json? o) => loaded(
    'regions',
    (regions) => PartnerForm(
      key: ValueKey(o?['id'] ?? 'baru'),
      labels: _orgFields,
      initial: o ?? {},
      choices: {'region_id': ('Wilayah', records(regions['data']))},
      label: o == null ? 'Aktifkan Pokdarwis' : 'Simpan profil',
      submit: (v) async {
        await api.request(
          o == null ? 'partner/onboarding' : '$_root/${o['id']}',
          method: o == null ? 'POST' : 'PATCH',
          body: v,
        );
        if (o == null) {
          await ref.read(accountProvider.notifier).action('select-role', {
            'role': 'POKDARWIS',
          }, updateAccount: true);
          if (mounted) context.go('/mitra/kelola');
        } else {
          ref.invalidate(_load(_root));
          if (mounted) setState(() => profile = false);
        }
      },
    ),
  );
  Widget pagination(Json list) => Wrap(
    children: [
      if (page > 1) action('Sebelumnya', () => setState(() => page--)),
      if (page < (list['last_page'] ?? 1))
        action('Berikutnya', () => setState(() => page++)),
    ],
  );
  Widget destinations(Json o) {
    final base = '$_root/${o['id']}/destinations', list = '$base?page=$page';
    if (id == null) {
      return loaded(
        list,
        (data) => Column(
          children: [
            TravelerAction(
              label: 'Buat draf',
              fields: [accountField('name', 'Nama destinasi')],
              submit: (v) async {
                final res = await api.request(
                  base,
                  method: 'POST',
                  body: {'content': v},
                );
                ref.invalidate(_load(list));
                if (mounted) setState(() => id = res['data']['id']);
              },
            ),
            if (records(data['data']).isEmpty)
              const Text('Belum ada destinasi.'),
            for (final row in records(data['data']))
              ListTile(
                title: Text(row['draft_content']?['name'] ?? row['name']),
                subtitle: Text(row['publication_status']),
                onTap: () => setState(() => id = row['id']),
              ),
            pagination(data),
          ],
        ),
      );
    }
    final path = '$base/$id';
    return loaded(path, (payload) {
      final d = payload['data']['destination'] as Json,
          v = payload['data']['content'] as Json;
      Future<void> change(String act, [Json? content]) async {
        await api.request(
          '$path/$act',
          method: 'POST',
          body: {'version': d['edit_version'], 'content': ?content},
        );
        ref.invalidate(_load(path));
        ref.invalidate(_load(list));
      }

      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(v['name'] ?? 'Draf'),
          if (d['moderation_reason'] != null)
            Text('Disembunyikan oleh admin · ${d['moderation_reason']}'),
          loaded(
            'regions',
            (r) => loaded(
              'categories',
              (c) => loaded(
                'facilities',
                (f) => PartnerForm(
                  key: ValueKey('$path/${d['edit_version']}'),
                  initial: v,
                  labels: _destinationFields,
                  choices: {
                    'category_id': ('Kategori', records(c['data'])),
                    'region_id': ('Wilayah', records(r['data'])),
                  },
                  facilities: records(f['data']),
                  label: 'Simpan draf',
                  submit: (value) => change('draft', value),
                ),
              ),
            ),
          ),
          Text(
            'Pratinjau · ${v['summary'] ?? ''}\n${v['address'] ?? ''}\n${v['latitude'] ?? ''}, ${v['longitude'] ?? ''}',
          ),
          for (final cmd in {
            'publish': 'Terbitkan draf tersimpan',
            'archive': 'Arsipkan destinasi',
          }.entries)
            TravelerAction(
              label: cmd.value,
              submit: (_) async {
                if (await confirm(cmd.value)) await change(cmd.key);
              },
            ),
          PartnerForm(
            initial: d,
            labels: const {
              'status_reason': 'Alasan perubahan',
              'estimated_reopen_at':
                  'Estimasi buka (contoh 2026-12-31T09:00:00+07:00)',
            },
            choices: {
              'operation_status': (
                'Status operasional',
                [
                  for (final e in _statuses.entries)
                    {'id': e.key, 'name': e.value},
                ],
              ),
            },
            label: 'Simpan status operasional',
            submit: (value) async {
              await api.request('$path/status', method: 'PUT', body: value);
              ref.invalidate(_load(path));
            },
          ),
          MediaEditor(
            key: ValueKey('$path/${d['edit_version']}'),
            target: 'organizations/${o['id']}/destinations/$id/media',
            gallery: records(v['gallery'] ?? []),
            save: (gallery) => change('draft', {'gallery': gallery}),
          ),
          const Text('Histori'),
          for (final rev in records(payload['data']['history']))
            Text('Versi ${rev['version']} · ${rev['created_at']}'),
          for (final e in records(payload['data']['events']))
            Text('${e['action']} · ${e['created_at']}'),
        ],
      );
    });
  }

  Widget notificationList() => loaded(
    'notifications?page=$page',
    (n) => Column(
      children: [
        Text("${n['unread']} belum dibaca"),
        TravelerAction(
          label: 'Tandai semua dibaca',
          submit: (_) async {
            await api.request('notifications/read-all', method: 'PUT');
            ref.invalidate(_load('notifications?page=$page'));
          },
        ),
        if (page > 1) action('Sebelumnya', () => setState(() => page--)),
        if (page < n['data']['last_page'])
          action('Berikutnya', () => setState(() => page++)),
        if (records(n['data']['data']).isEmpty)
          const Text('Belum ada notifikasi.'),
        for (final item in records(n['data']['data']))
          ListTile(
            onTap: () {
              final type = item['category'];
              final admin =
                  ref.read(accountProvider).value?.role == 'SUPER_ADMIN';
              final mode = type == 'ticket'
                  ? (admin ? 'adminTickets' : 'tickets')
                  : type == 'report'
                  ? 'reports'
                  : type == 'case' && admin
                  ? 'cases'
                  : null;
              if (mode != null) {
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => EcosystemScreen(
                      mode: mode,
                      id: type == 'report'
                          ? null
                          : int.tryParse(item['resource_id'].toString()),
                    ),
                  ),
                );
              }
            },
            title: Text(item['action']),
            subtitle: Text(
              [
                item['reason'],
                item['created_at'],
              ].whereType<String>().join(' · '),
            ),
            trailing: item['read_at'] != null
                ? null
                : IconButton(
                    tooltip: 'Tandai dibaca',
                    icon: const Icon(Icons.done),
                    onPressed: () async {
                      try {
                        await api.request(
                          'notifications/${item['id']}/read',
                          method: 'PUT',
                        );
                        ref.invalidate(_load('notifications?page=$page'));
                      } catch (e) {
                        if (mounted) {
                          ScaffoldMessenger.of(
                            context,
                          ).showSnackBar(SnackBar(content: Text('$e')));
                        }
                      }
                    },
                  ),
          ),
      ],
    ),
  );

  Widget adminPanel() {
    final path = 'moderation/$admin?page=$page$query';
    return Column(
      children: [
        Wrap(
          children: [
            for (final t in {
              'organizations': 'Organisasi',
              'destinations': 'Destinasi',
              'catalog/assets': 'Media',
              'catalog/entries': 'Profil dan produk',
              'audit': 'Audit',
            }.entries)
              action(
                t.value,
                () => setState(() {
                  admin = t.key;
                  detailId = null;
                  page = 1;
                  query = '';
                }),
              ),
          ],
        ),
        if (admin != 'audit' && !admin.startsWith('catalog/'))
          loaded(
            'regions',
            (r) => PartnerForm(
              labels: const {'q': 'Cari nama'},
              initial: const {},
              choices: {'region_id': ('Wilayah', records(r['data']))},
              label: 'Cari',
              submit: (v) async {
                setState(() {
                  query =
                      '&${Uri(queryParameters: v.map((k, x) => MapEntry(k, x.toString()))).query}';
                  page = 1;
                });
              },
            ),
          ),
        loaded(
          path,
          (data) => Column(
            children: [
              if (records(data['data']).isEmpty) const Text('Belum ada data.'),
              for (final row in records(data['data']))
                Card(
                  child: Column(
                    children: [
                      Text(
                        row['name'] ??
                            row['action'] ??
                            row['draft']?['name'] ??
                            '${row['format']} · ${row['id']}',
                      ),
                      Text(
                        row['moderation_reason'] ??
                            row['verification_status'] ??
                            row['publication_status'] ??
                            row['created_at'],
                      ),
                      if (admin != 'audit' && !admin.startsWith('catalog/'))
                        action(
                          'Lihat detail',
                          () => setState(() => detailId = row['id']),
                        ),
                      if (admin != 'audit' && detailId == row['id'])
                        loaded(
                          'moderation/$admin/$detailId',
                          (detail) => Column(
                            children: [
                              Text(detail['data']['description'] ?? ''),
                              for (final m in records(detail['members'] ?? []))
                                Text(
                                  'Akun ${m['id']} · ${m['is_active'] ? 'Aktif' : 'Ditangguhkan'}',
                                ),
                              for (final r in records(detail['history'] ?? []))
                                Text(
                                  'Versi ${r['version']} · ${r['created_at']}',
                                ),
                              for (final e in records(detail['events'] ?? []))
                                Text('${e['action']} · ${e['created_at']}'),
                            ],
                          ),
                        ),
                      if (admin != 'audit')
                        TravelerAction(
                          label: row['moderation_reason'] != null
                              ? 'Pulihkan'
                              : admin == 'organizations'
                              ? 'Tangguhkan'
                              : 'Sembunyikan',
                          fields: [accountField('reason', 'Alasan tindakan')],
                          submit: (v) async {
                            if (!await confirm('Terapkan tindakan moderasi?')) {
                              return;
                            }
                            await api.request(
                              'moderation/$admin/${row['id']}/${row['moderation_reason'] == null ? 'restrict' : 'restore'}',
                              method: 'POST',
                              body: v,
                            );
                            ref.invalidate(_load(path));
                          },
                        ),
                    ],
                  ),
                ),
              pagination(data),
            ],
          ),
        ),
      ],
    );
  }
}

class PartnerForm extends ConsumerStatefulWidget {
  const PartnerForm({
    required this.labels,
    required this.initial,
    required this.choices,
    required this.label,
    required this.submit,
    this.facilities,
    this.allowClear = false,
    super.key,
  });
  final Map<String, String> labels;
  final Json initial;
  final Map<String, (String, List<Json>)> choices;
  final String label;
  final Submit submit;
  final List<Json>? facilities;
  final bool allowClear;
  @override
  ConsumerState<PartnerForm> createState() => _FormState();
}

class _FormState extends ConsumerState<PartnerForm> {
  late final Json values = {
    for (final k in [...widget.labels.keys, ...widget.choices.keys])
      if (widget.initial[k] != null) k: widget.initial[k],
  };
  int coordinateVersion = 0;
  late final selected = Set<int>.from(widget.initial['facility_ids'] ?? []);
  late final hours = {
    for (final h in records(widget.initial['opening_hours'] ?? []))
      h['weekday'] as int: Map<String, dynamic>.of(h),
  };
  @override
  Widget build(BuildContext context) => Column(
    children: [
      for (final e in widget.labels.entries)
        TextFormField(
          key: ValueKey(
            ['latitude', 'longitude'].contains(e.key)
                ? '${e.key}-$coordinateVersion'
                : e.key,
          ),
          decoration: InputDecoration(labelText: e.value),
          initialValue: values[e.key]?.toString(),
          onChanged: (v) {
            if (v.isEmpty) {
              if (widget.facilities != null || widget.allowClear) {
                values[e.key] = null;
              } else {
                values.remove(e.key);
              }
            } else {
              values[e.key] = v;
            }
          },
        ),
      for (final e in widget.choices.entries)
        DropdownButtonFormField<String>(
          isExpanded: true,
          initialValue: values[e.key]?.toString(),
          decoration: InputDecoration(labelText: e.value.$1),
          items: [
            for (final o in e.value.$2)
              DropdownMenuItem(
                value: o['id'].toString(),
                child: Text(o['name']),
              ),
          ],
          onChanged: (v) => values[e.key] = v,
        ),
      if (widget.facilities != null) ...[
        OutlinedButton(
          onPressed: () => openLocationMap(
            context,
            ref.read(travelerApiProvider).dio.options.baseUrl,
            pick: true,
            latitude: values['latitude'],
            longitude: values['longitude'],
          ),
          child: const Text('Pilih pin lokasi'),
        ),
        TravelerAction(
          label: 'Tempel koordinat',
          submit: (_) async {
            final text = (await Clipboard.getData(Clipboard.kTextPlain))?.text;
            final parts = text?.split(',');
            final x = double.tryParse(parts?.first.trim() ?? ''),
                y = double.tryParse(parts?.last.trim() ?? '');
            if (parts?.length != 2 ||
                x == null ||
                y == null ||
                !x.isFinite ||
                !y.isFinite ||
                x.abs() > 90 ||
                y.abs() > 180) {
              throw const TravelerError(
                'Salin koordinat lintang dan bujur dari peta.',
              );
            }
            if (mounted) {
              setState(() {
                values['latitude'] = x;
                values['longitude'] = y;
                coordinateVersion++;
              });
            }
          },
        ),
        for (final f in widget.facilities!)
          CheckboxListTile(
            title: Text(f['name']),
            value: selected.contains(f['id']),
            onChanged: (v) => setState(() {
              if (v == true) {
                selected.add(f['id']);
              } else {
                selected.remove(f['id']);
              }
            }),
          ),
        for (final (i, day) in [
          'Senin',
          'Selasa',
          'Rabu',
          'Kamis',
          'Jumat',
          'Sabtu',
          'Minggu',
        ].indexed)
          ExpansionTile(
            title: Text('$day (WIB)'),
            children: [
              CheckboxListTile(
                title: const Text('Libur'),
                value: hours[i + 1]?['is_closed'] == true,
                onChanged: (v) => setState(
                  () => (hours[i + 1] ??= {'weekday': i + 1})['is_closed'] = v,
                ),
              ),
              for (final e in {
                'opens_at': 'Buka (HH:mm)',
                'closes_at': 'Tutup (HH:mm)',
              }.entries)
                TextFormField(
                  initialValue: hours[i + 1]?[e.key],
                  key: ValueKey(
                    ['latitude', 'longitude'].contains(e.key)
                        ? '${e.key}-$coordinateVersion'
                        : e.key,
                  ),
                  decoration: InputDecoration(labelText: e.value),
                  onChanged: (v) => (hours[i + 1] ??= {
                    'weekday': i + 1,
                    'is_closed': false,
                  })[e.key] = v.isEmpty ? null : v,
                ),
            ],
          ),
      ],
      TravelerAction(
        label: widget.label,
        submit: (_) => widget.submit({
          ...values,
          if (widget.facilities != null) 'facility_ids': selected.toList(),
          if (widget.facilities != null) 'opening_hours': hours.values.toList(),
        }),
      ),
    ],
  );
}
