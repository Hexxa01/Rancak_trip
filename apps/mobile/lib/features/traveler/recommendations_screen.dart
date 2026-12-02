import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';
import '../../shared/design/theme.dart';
import '../destinations/domain/catalog.dart';
import '../destinations/presentation/destination_card.dart';
import 'traveler_api.dart';

final _optionsProvider = FutureProvider.autoDispose((ref) {
  final api = ref.watch(travelerApiProvider);
  return Future.wait([
    for (final endpoint in ['regions', 'categories', 'facilities'])
      api.request(endpoint, authorized: false),
  ]);
});

class RecommendationsScreen extends ConsumerStatefulWidget {
  const RecommendationsScreen({super.key});

  @override
  ConsumerState<RecommendationsScreen> createState() =>
      _RecommendationsScreenState();
}

class _RecommendationsScreenState extends ConsumerState<RecommendationsScreen> {
  final filters = <String, dynamic>{};
  Json applied = {};
  var page = 1;
  late Future<Json> results;

  @override
  void initState() {
    super.initState();
    results = fetch();
  }

  Future<Json> fetch() => ref
      .read(travelerApiProvider)
      .request(
        'destinations/recommendations',
        authorized: false,
        query: {...applied, 'page': page},
      );

  Widget select(String key, String label, List<(String, String)> options) =>
      Padding(
        padding: const EdgeInsets.only(bottom: RancakSpace.md),
        child: RancakSelect<String>(
          label: label,
          value: filters[key] as String?,
          items: [
            const DropdownMenuItem(value: null, child: Text('Semua')),
            for (final (value, name) in options)
              DropdownMenuItem(
                value: value,
                child: Text(name, overflow: TextOverflow.ellipsis),
              ),
          ],
          onChanged: (value) => filters[key] = value,
        ),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Rekomendasi destinasi')),
    body: RancakPageList(
      children: [
        const Text(
          'Secara bawaan, rekomendasi hanya menampilkan destinasi yang berstatus Buka.',
        ),
        const SizedBox(height: RancakSpace.md),
        ref
            .watch(_optionsProvider)
            .when(
              loading: () => const LinearProgressIndicator(
                semanticsLabel: 'Memuat pilihan filter',
              ),
              error: (_, _) => MessagePanel(
                'Pilihan filter belum tersedia.',
                onRetry: () => ref.invalidate(_optionsProvider),
              ),
              data: (options) => Column(
                children: [
                  select('region_id', 'Wilayah', [
                    for (final row in records(options[0]['data']))
                      ('${row['id']}', '${row['name']}'),
                  ]),
                  select('category', 'Kategori', [
                    for (final row in records(options[1]['data']))
                      ('${row['slug']}', '${row['name']}'),
                  ]),
                  select('facility', 'Fasilitas', [
                    for (final row in records(options[2]['data']))
                      ('${row['slug']}', '${row['name']}'),
                  ]),
                  select('status', 'Status operasional', const [
                    ('OPEN', 'Buka'),
                    ('TEMPORARILY_CLOSED', 'Tutup Sementara'),
                    ('UNDER_MAINTENANCE', 'Dalam Perawatan'),
                  ]),
                ],
              ),
            ),
        for (final (key, label) in [
          ('min_price', 'Harga minimum (Rp)'),
          ('max_price', 'Harga maksimum (Rp)'),
          ('budget', 'Anggaran per destinasi (Rp)'),
        ])
          Padding(
            padding: const EdgeInsets.only(bottom: RancakSpace.md),
            child: TextField(
              decoration: InputDecoration(labelText: label),
              keyboardType: TextInputType.number,
              onChanged: (value) => filters[key] = value.trim(),
            ),
          ),
        RancakButton(
          label: 'Terapkan filter',
          onPressed: () => setState(() {
            applied = Json.fromEntries(
              filters.entries.where(
                (entry) => entry.value != null && entry.value != '',
              ),
            );
            page = 1;
            results = fetch();
          }),
        ),
        const SizedBox(height: RancakSpace.lg),
        FutureBuilder<Json>(
          future: results,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const LoadingPanel();
            }
            if (snapshot.hasError) {
              return MessagePanel(
                snapshot.error.toString(),
                onRetry: () => setState(() => results = fetch()),
              );
            }
            final data = snapshot.data!;
            final list = records(data['data']);
            final last = data['meta']['last_page'] as int;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (list.isEmpty)
                  const EmptyPanel('Belum ada rekomendasi yang sesuai.'),
                for (final entry in list)
                  Padding(
                    padding: const EdgeInsets.only(bottom: RancakSpace.lg),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        DestinationCard(
                          Destination.fromJson(entry),
                          onTap: () =>
                              context.push('/destinations/${entry['id']}'),
                        ),
                        Text(
                          entry['indicative_price_idr'] == null
                              ? 'Harga belum diketahui'
                              : 'Harga informatif Rp ${entry['indicative_price_idr']}',
                        ),
                      ],
                    ),
                  ),
                Wrap(
                  spacing: RancakSpace.sm,
                  children: [
                    if (page > 1)
                      RancakButton(
                        label: 'Sebelumnya',
                        onPressed: () => setState(() {
                          page--;
                          results = fetch();
                        }),
                      ),
                    if (page < last)
                      RancakButton(
                        label: 'Berikutnya',
                        onPressed: () => setState(() {
                          page++;
                          results = fetch();
                        }),
                      ),
                  ],
                ),
              ],
            );
          },
        ),
      ],
    ),
  );
}
