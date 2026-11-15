import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../domain/catalog.dart';
import '../data/catalog_repository.dart';
import '../../../shared/async_panel.dart';
import 'status_panel.dart';

class DetailScreen extends ConsumerWidget {
  final int id;
  const DetailScreen(this.id, {super.key});
  Future<void> openMaps(BuildContext context, String url) async {
    try {
      final opened = await launchUrl(
        Uri.parse(url),
        mode: LaunchMode.externalApplication,
      );
      if (opened || !context.mounted) return;
    } catch (_) {
      if (!context.mounted) return;
    }
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Google Maps belum dapat dibuka. Coba lagi nanti.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) => Scaffold(
    appBar: AppBar(
      title: const Text('Detail destinasi'),
      leading: IconButton(
        tooltip: 'Kembali ke jelajah',
        icon: const Icon(Icons.arrow_back),
        onPressed: () {
          if (context.canPop()) {
            context.pop();
          } else {
            context.go('/explore');
          }
        },
      ),
    ),
    body: SafeArea(
      child: ref
          .watch(destinationProvider(id))
          .when(
            loading: () => const LoadingPanel(),
            error: (error, _) => MessagePanel(
              error is CatalogException
                  ? error.message
                  : 'Tidak dapat memuat detail destinasi.',
              onRetry: () => ref.invalidate(destinationProvider(id)),
            ),
            data: (d) => ListView(
              padding: const EdgeInsets.all(20),
              children: [
                if (d.isDemo) const Chip(label: Text('DEMO · Data fiktif')),
                const SizedBox(height: 16),
                Text(d.name, style: Theme.of(context).textTheme.headlineMedium),
                const SizedBox(height: 8),
                Text('${d.region.name} · ${d.category.name}'),
                const SizedBox(height: 20),
                StatusPanel(d),
                const SizedBox(height: 20),
                Text(d.description),
                const SizedBox(height: 24),
                Text('Alamat', style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: 8),
                Text(d.address),
                if (isAllowedMapsUrl(d.mapsUrl)) ...[
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: () => openMaps(context, d.mapsUrl!),
                    icon: const Icon(Icons.map_outlined),
                    label: const Text('Buka Google Maps'),
                  ),
                ],
                const SizedBox(height: 24),
                Text('Jam buka', style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: 8),
                if (d.openingHours.isEmpty)
                  const Text('Jam buka belum tersedia.')
                else
                  ...d.openingHours.map((h) => Text(h.label)),
                const SizedBox(height: 24),
                Text(
                  'Fasilitas',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: 8),
                if (d.facilities.isEmpty)
                  const Text('Fasilitas belum tersedia.')
                else
                  Wrap(
                    spacing: 8,
                    children: d.facilities
                        .map((f) => Chip(label: Text(f)))
                        .toList(),
                  ),
                const SizedBox(height: 24),
                const MessagePanel(
                  'Belum ada media yang dipublikasikan.',
                  icon: Icons.photo_library_outlined,
                ),
              ],
            ),
          ),
    ),
  );
}
