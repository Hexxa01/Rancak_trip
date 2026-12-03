import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../domain/catalog.dart';
import '../data/catalog_repository.dart';
import '../../../shared/async_panel.dart';
import '../../../shared/design/components.dart';
import '../../../shared/design/theme.dart';
import 'destination_card.dart';
import '../../partner/location_picker.dart';

class ExploreScreen extends ConsumerStatefulWidget {
  const ExploreScreen({super.key});
  @override
  ConsumerState<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends ConsumerState<ExploreScreen> {
  final searchController = TextEditingController();
  String search = '';
  int? regionId, minRating;
  String? category, status;
  int page = 1;
  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  void update(VoidCallback change) => setState(() {
    change();
    page = 1;
  });
  @override
  Widget build(BuildContext context) {
    final filter = CatalogFilter(
      search: search,
      regionId: regionId,
      minRating: minRating,
      category: category,
      status: status,
      page: page,
    );
    final result = ref.watch(destinationPageProvider(filter));
    return Scaffold(
      appBar: AppBar(
        title: const Text('Jelajah destinasi'),
        actions: [
          PopupMenuButton<int>(
            tooltip: 'Rating minimum',
            icon: Icon(minRating == null ? Icons.star_outline : Icons.star),
            initialValue: minRating ?? 0,
            onSelected: (value) =>
                update(() => minRating = value == 0 ? null : value),
            itemBuilder: (_) => [
              const PopupMenuItem(value: 0, child: Text('Semua rating')),
              for (var rating = 1; rating <= 5; rating++)
                PopupMenuItem(
                  value: rating,
                  child: Text('Minimal $rating dari 5'),
                ),
            ],
          ),
          IconButton(
            tooltip: 'Peta destinasi',
            icon: const Icon(Icons.map_outlined),
            onPressed: () => openLocationMap(
              context,
              ref.read(apiClientProvider).options.baseUrl,
            ),
          ),
          IconButton(
            tooltip: 'Rekomendasi destinasi',
            icon: const Icon(Icons.auto_awesome_outlined),
            onPressed: () => context.push('/rekomendasi'),
          ),
        ],
      ),
      body: RancakPageList(
        children: [
          RancakSearchField(
            controller: searchController,
            onSearch: (value) => update(() => search = value.trim()),
          ),
          const SizedBox(height: RancakSpace.md),
          ref
              .watch(regionsProvider)
              .when(
                data: (regions) => RancakSelect<int>(
                  value: regionId,
                  label: 'Wilayah',
                  items: [
                    const DropdownMenuItem<int>(
                      value: null,
                      child: Text('Semua wilayah'),
                    ),
                    ...regions.map(
                      (r) => DropdownMenuItem(
                        value: r.id,
                        child: Text(r.name, overflow: TextOverflow.ellipsis),
                      ),
                    ),
                  ],
                  onChanged: (id) => update(() => regionId = id),
                ),
                loading: () => const LinearProgressIndicator(
                  semanticsLabel: 'Memuat wilayah',
                ),
                error: (_, _) => MessagePanel(
                  'Filter wilayah belum tersedia.',
                  onRetry: () => ref.invalidate(regionsProvider),
                ),
              ),
          const SizedBox(height: RancakSpace.md),
          ref
              .watch(categoriesProvider)
              .when(
                data: (categories) => RancakSelect<String>(
                  value: category,
                  label: 'Kategori',
                  items: [
                    const DropdownMenuItem<String>(
                      value: null,
                      child: Text('Semua kategori'),
                    ),
                    ...categories.map(
                      (c) =>
                          DropdownMenuItem(value: c.slug, child: Text(c.name)),
                    ),
                  ],
                  onChanged: (value) => update(() => category = value),
                ),
                loading: () => const LinearProgressIndicator(
                  semanticsLabel: 'Memuat kategori',
                ),
                error: (_, _) => MessagePanel(
                  'Filter kategori belum tersedia.',
                  onRetry: () => ref.invalidate(categoriesProvider),
                ),
              ),
          const SizedBox(height: RancakSpace.md),
          RancakSelect<String>(
            value: status,
            label: 'Status operasional',
            items: [
              const DropdownMenuItem<String>(
                value: null,
                child: Text('Semua status'),
              ),
              ...['OPEN', 'TEMPORARILY_CLOSED', 'UNDER_MAINTENANCE'].map(
                (s) => DropdownMenuItem(value: s, child: Text(statusLabel(s))),
              ),
            ],
            onChanged: (value) => update(() => status = value),
          ),
          const SizedBox(height: RancakSpace.xl),
          result.when(
            loading: () => const LoadingPanel(),
            error: (_, _) => MessagePanel(
              'Tidak dapat memuat destinasi. Periksa koneksi Anda.',
              onRetry: () => ref.invalidate(destinationPageProvider(filter)),
            ),
            data: (data) {
              if (data.items.isEmpty) {
                return const EmptyPanel(
                  'Belum ada destinasi yang sesuai. Coba ubah pencarian atau filter.',
                );
              }
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    '${data.total} destinasi',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  const SizedBox(height: RancakSpace.sm),
                  ...data.items.map(
                    (d) => Padding(
                      padding: const EdgeInsets.only(bottom: RancakSpace.sm),
                      child: DestinationCard(
                        d,
                        onTap: () => context.push('/destinations/${d.id}'),
                      ),
                    ),
                  ),
                  const SizedBox(height: RancakSpace.md),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      IconButton(
                        tooltip: 'Halaman sebelumnya',
                        onPressed: data.page > 1
                            ? () => setState(() => page--)
                            : null,
                        icon: const Icon(Icons.chevron_left),
                      ),
                      Flexible(
                        child: Text(
                          'Halaman ${data.page} / ${data.lastPage}',
                          textAlign: TextAlign.center,
                        ),
                      ),
                      IconButton(
                        tooltip: 'Halaman berikutnya',
                        onPressed: data.page < data.lastPage
                            ? () => setState(() => page++)
                            : null,
                        icon: const Icon(Icons.chevron_right),
                      ),
                    ],
                  ),
                ],
              );
            },
          ),
        ],
      ),
      bottomNavigationBar: const GuestNavigation(1),
    );
  }
}
