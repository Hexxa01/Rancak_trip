// Explicit opt-in: requires a running, seeded local API. Not part of offline tests.
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rancak_trip/features/destinations/data/catalog_repository.dart';
import 'package:rancak_trip/features/destinations/domain/catalog.dart';

void main() {
  test(
    'Dio repository reads real PostgreSQL catalog through Laravel HTTP API',
    () async {
      final container = ProviderContainer(retry: (_, _) => null);
      addTearDown(container.dispose);
      final repository = container.read(catalogRepositoryProvider);
      final regions = await repository.regions();
      expect(regions.length, 19);
      final categories = await repository.categories();
      expect(categories, isNotEmpty);
      final page = await repository.destinations(const CatalogFilter());
      expect(page.items, isNotEmpty);
      expect(page.items.every((d) => d.isDemo), isTrue);
      final detail = await repository.destination(page.items.first.id);
      expect(detail.name, startsWith('[DEMO]'));
      expect(detail.openingHours.length, 7);
      expect(detail.mapsUrl, isNull);
      final filtered = await repository.destinations(
        CatalogFilter(
          regionId: detail.region.id,
          category: detail.category.slug,
          status: detail.status,
          search: detail.name,
        ),
      );
      expect(filtered.items.map((d) => d.id), contains(detail.id));
    },
  );
}
