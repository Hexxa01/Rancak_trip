import 'dart:async';
import 'package:rancak_trip/features/destinations/data/catalog_repository.dart';
import 'package:rancak_trip/features/destinations/domain/catalog.dart';

Destination demoDestination({
  String? mapsUrl,
  String status = 'OPEN',
  int id = 1,
}) => Destination.fromJson({
  'id': id,
  'name': '[DEMO] Taman Imajinasi',
  'summary': '[DEMO] Ringkasan fiktif',
  'description': '[DEMO] Bukan tempat wisata nyata.',
  'address': '[DEMO] Alamat contoh',
  'region': {'id': 1, 'name': 'Kota Padang'},
  'category': {'slug': 'alam', 'name': 'Alam'},
  'operation_status': status,
  'status_updated_at': '2026-11-16T00:00:00Z',
  'status_updated_by_role': 'POKDARWIS',
  'status_reason': status == 'OPEN' ? null : '[DEMO] Penataan fasilitas',
  'is_demo': true,
  'google_maps_url': mapsUrl,
  'facilities': [],
  'opening_hours': [],
});

class FakeCatalog implements CatalogRepository {
  final List<CatalogFilter> queries = [];
  bool fail = false, empty = false;
  int lastPage = 1;
  Completer<DestinationPage>? pending;
  Destination detail = demoDestination();
  @override
  Future<List<Region>> regions() async => const [
    Region(1, 'Kota Padang'),
    Region(2, 'Kabupaten Agam'),
  ];
  @override
  Future<List<Category>> categories() async => const [
    Category('alam', 'Alam'),
    Category('budaya', 'Budaya'),
  ];
  @override
  Future<DestinationPage> destinations(CatalogFilter filter) async {
    queries.add(filter);
    if (pending != null) return pending!.future;
    if (fail) throw const CatalogException('Koneksi gagal');
    return DestinationPage(
      empty ? [] : [demoDestination(id: filter.page)],
      page: filter.page,
      lastPage: lastPage,
      total: empty ? 0 : lastPage,
    );
  }

  @override
  Future<Destination> destination(int id) async {
    if (fail) {
      throw const CatalogException(
        'Destinasi tidak ditemukan atau belum dipublikasikan.',
      );
    }
    return detail;
  }
}
