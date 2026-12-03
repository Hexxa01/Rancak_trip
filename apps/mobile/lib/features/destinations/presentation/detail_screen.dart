import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../domain/catalog.dart';
import '../data/catalog_repository.dart';
import '../../../shared/async_panel.dart';
import '../../../shared/design/components.dart';
import '../../../shared/design/theme.dart';
import 'status_panel.dart';
import '../../business/gallery.dart';
import '../../traveler/traveler_api.dart';
import '../../traveler/trips_screen.dart';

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
        icon: const Icon(RancakIcon.back),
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
      top: false,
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
            data: (d) => RancakPageList(
              children: [
                if (d.isDemo)
                  const Align(
                    alignment: Alignment.centerLeft,
                    child: RancakTag(
                      'DEMO · Data fiktif',
                      background: RancakColor.goldTint,
                      foreground: RancakColor.goldInk,
                    ),
                  ),
                const SizedBox(height: RancakSpace.lg),
                Text(d.name, style: Theme.of(context).textTheme.headlineMedium),
                const SizedBox(height: RancakSpace.sm),
                Text('${d.region.name} · ${d.category.name}'),
                const SizedBox(height: RancakSpace.lg),
                StatusPanel(d),
                const SizedBox(height: RancakSpace.lg),
                Text(d.description),
                const SizedBox(height: RancakSpace.xl),
                Text('Alamat', style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: RancakSpace.sm),
                Text(d.address),
                Text(
                  d.price == null
                      ? 'Harga belum diketahui'
                      : 'Harga informatif Rp ${d.price}',
                ),
                if (d.additionalCosts != null) Text(d.additionalCosts!),
                if (d.latitude != null && d.longitude != null)
                  RancakButton(
                    label: 'Petunjuk arah',
                    onPressed: () => openMaps(
                      context,
                      'https://www.google.com/maps/dir/?api=1&destination=${d.latitude},${d.longitude}',
                    ),
                  ),
                if (d.contact != null)
                  RancakButton(
                    label: 'Hubungi pengelola',
                    onPressed: () async {
                      final messenger = ScaffoldMessenger.of(context);
                      try {
                        await ref
                            .read(travelerApiProvider)
                            .request(
                              'destinations/$id/contact',
                              method: 'POST',
                              authorized: false,
                            );
                        if (!await launchUrl(
                          Uri(
                            scheme: 'tel',
                            path: d.contact!.replaceAll(RegExp('[^+0-9]'), ''),
                          ),
                        )) {
                          throw StateError('telepon');
                        }
                      } catch (_) {
                        messenger.showSnackBar(
                          const SnackBar(
                            content: Text('Kontak belum dapat dibuka.'),
                          ),
                        );
                      }
                    },
                  ),
                if (isAllowedMapsUrl(d.mapsUrl)) ...[
                  const SizedBox(height: RancakSpace.lg),
                  RancakButton(
                    onPressed: () => openMaps(context, d.mapsUrl!),
                    icon: RancakIcon.map,
                    label: 'Buka Google Maps',
                  ),
                ],
                const SizedBox(height: RancakSpace.lg),
                if (ref.watch(accountProvider).value?.role == 'WISATAWAN')
                  FavoriteActions(d, key: ValueKey(d.id))
                else if (ref.watch(accountProvider).value == null)
                  RancakButton(
                    label: 'Masuk untuk menyimpan favorit',
                    outlined: true,
                    onPressed: () => context.push('/akun/login'),
                  ),
                const SizedBox(height: RancakSpace.xl),
                Text('Jam buka', style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: RancakSpace.sm),
                if (d.openingHours.isEmpty)
                  const Text('Jam buka belum tersedia.')
                else
                  ...d.openingHours.map((h) => Text(h.label)),
                const SizedBox(height: RancakSpace.xl),
                Text(
                  'Fasilitas',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: RancakSpace.sm),
                if (d.facilities.isEmpty)
                  const Text('Fasilitas belum tersedia.')
                else
                  Wrap(
                    spacing: RancakSpace.sm,
                    runSpacing: RancakSpace.xs,
                    children: d.facilities
                        .map((f) => Chip(label: Text(f)))
                        .toList(),
                  ),
                const SizedBox(height: RancakSpace.xl),
                RancakButton(
                  label: 'Ulasan wisatawan',
                  onPressed: () => context.push('/ulasan/$id'),
                ),
                PublishedGallery(d.media),
                RancakButton(
                  label: 'UMKM di wilayah ini',
                  onPressed: () =>
                      context.push('/usaha/katalog?region_id=${d.region.id}'),
                ),
              ],
            ),
          ),
    ),
  );
}
