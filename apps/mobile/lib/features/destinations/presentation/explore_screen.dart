import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../domain/catalog.dart';
import '../data/catalog_repository.dart';
import '../../../shared/async_panel.dart';

class ExploreScreen extends ConsumerStatefulWidget {
  const ExploreScreen({super.key});
  @override
  ConsumerState<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends ConsumerState<ExploreScreen> {
  final searchController = TextEditingController();
  String search = '';
  int? regionId;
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
      category: category,
      status: status,
      page: page,
    );
    final result = ref.watch(destinationPageProvider(filter));
    return Scaffold(
      appBar: AppBar(title: const Text('Jelajah destinasi')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            TextField(
              controller: searchController,
              maxLength: 120,
              decoration: InputDecoration(
                labelText: 'Cari nama destinasi',
                counterText: '',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(
                  tooltip: 'Cari',
                  onPressed: () =>
                      update(() => search = searchController.text.trim()),
                  icon: const Icon(Icons.arrow_forward),
                ),
              ),
              textInputAction: TextInputAction.search,
              onSubmitted: (value) => update(() => search = value.trim()),
            ),
            const SizedBox(height: 12),
            ref
                .watch(regionsProvider)
                .when(
                  data: (regions) => DropdownButtonFormField<int>(
                    initialValue: regionId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Wilayah'),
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
            const SizedBox(height: 12),
            ref
                .watch(categoriesProvider)
                .when(
                  data: (categories) => DropdownButtonFormField<String>(
                    initialValue: category,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Kategori'),
                    items: [
                      const DropdownMenuItem<String>(
                        value: null,
                        child: Text('Semua kategori'),
                      ),
                      ...categories.map(
                        (c) => DropdownMenuItem(
                          value: c.slug,
                          child: Text(c.name),
                        ),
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
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: status,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Status operasional',
              ),
              items: [
                const DropdownMenuItem<String>(
                  value: null,
                  child: Text('Semua status'),
                ),
                ...['OPEN', 'TEMPORARILY_CLOSED', 'UNDER_MAINTENANCE'].map(
                  (s) =>
                      DropdownMenuItem(value: s, child: Text(statusLabel(s))),
                ),
              ],
              onChanged: (value) => update(() => status = value),
            ),
            const SizedBox(height: 24),
            result.when(
              loading: () => const LoadingPanel(),
              error: (_, _) => MessagePanel(
                'Tidak dapat memuat destinasi. Periksa koneksi Anda.',
                onRetry: () => ref.invalidate(destinationPageProvider(filter)),
              ),
              data: (data) {
                if (data.items.isEmpty) {
                  return const MessagePanel(
                    'Belum ada destinasi yang sesuai. Coba ubah pencarian atau filter.',
                    icon: Icons.search_off,
                  );
                }
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      '${data.total} destinasi',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 8),
                    ...data.items.map(
                      (d) => Card(
                        child: InkWell(
                          borderRadius: BorderRadius.circular(12),
                          onTap: () => context.push('/destinations/${d.id}'),
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Icon(
                                      Icons.landscape_outlined,
                                      color: Theme.of(
                                        context,
                                      ).colorScheme.primary,
                                    ),
                                    const SizedBox(width: 8),
                                    Expanded(child: Text(d.category.name)),
                                    if (d.isDemo)
                                      const Chip(label: Text('DEMO')),
                                  ],
                                ),
                                Text(
                                  d.name,
                                  style: Theme.of(context).textTheme.titleLarge,
                                ),
                                const SizedBox(height: 8),
                                Text(d.region.name),
                                const SizedBox(height: 8),
                                Text(d.summary),
                                const SizedBox(height: 12),
                                Text(
                                  statusLabel(d.status),
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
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
                        Text('Halaman ${data.page} / ${data.lastPage}'),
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
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: 1,
        onDestinationSelected: (i) {
          if (i == 0) context.go('/');
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.explore_outlined),
            label: 'Jelajah',
          ),
        ],
      ),
    );
  }
}
