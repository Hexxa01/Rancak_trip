import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show kReleaseMode;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../domain/catalog.dart';

abstract interface class CatalogRepository {
  Future<List<Region>> regions();
  Future<List<Category>> categories();
  Future<DestinationPage> destinations(CatalogFilter filter);
  Future<Destination> destination(int id);
}

class CatalogException implements Exception {
  final String message;
  const CatalogException(this.message);
  @override
  String toString() => message;
}

class ApiCatalogRepository implements CatalogRepository {
  final Dio dio;
  ApiCatalogRepository(this.dio);
  Future<Map<String, dynamic>> _get(
    String path, [
    Map<String, dynamic>? query,
  ]) async {
    try {
      final response = await dio.get<Map<String, dynamic>>(
        path,
        queryParameters: query,
      );
      if (response.data == null) {
        throw const CatalogException('Respons server kosong.');
      }
      return response.data!;
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) {
        throw const CatalogException(
          'Destinasi tidak ditemukan atau belum dipublikasikan.',
        );
      }
      throw const CatalogException(
        'Tidak dapat memuat data. Periksa koneksi lalu coba lagi.',
      );
    } on FormatException {
      throw const CatalogException('Format data belum dapat dibaca.');
    }
  }

  @override
  Future<List<Region>> regions() async =>
      ((await _get('regions'))['data'] as List)
          .map((r) => Region.fromJson(r as Map<String, dynamic>))
          .toList();
  @override
  Future<List<Category>> categories() async =>
      ((await _get('categories'))['data'] as List)
          .map((r) => Category.fromJson(r as Map<String, dynamic>))
          .toList();
  @override
  Future<DestinationPage> destinations(CatalogFilter filter) async {
    final json = await _get('destinations', filter.query);
    final meta = json['meta'] as Map<String, dynamic>;
    return DestinationPage(
      (json['data'] as List)
          .map((r) => Destination.fromJson(r as Map<String, dynamic>))
          .toList(),
      page: meta['current_page'] as int,
      lastPage: meta['last_page'] as int,
      total: meta['total'] as int,
    );
  }

  @override
  Future<Destination> destination(int id) async => Destination.fromJson(
    (await _get('destinations/$id'))['data'] as Map<String, dynamic>,
  );
}

final apiClientProvider = Provider<Dio>((ref) {
  const base = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8000/api/v1',
  );
  final uri = Uri.parse(base);
  if (!uri.hasAuthority ||
      (uri.scheme != 'https' && (kReleaseMode || uri.scheme != 'http'))) {
    throw const CatalogException(
      'API_BASE_URL harus berupa URL HTTPS pada rilis.',
    );
  }
  final dio = Dio(
    BaseOptions(
      baseUrl: '${base.replaceFirst(RegExp(r'/+$'), '')}/',
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 15),
      headers: {'Accept': 'application/json'},
    ),
  );
  ref.onDispose(() => dio.close());
  return dio;
});
final catalogRepositoryProvider = Provider<CatalogRepository>(
  (ref) => ApiCatalogRepository(ref.watch(apiClientProvider)),
);
final regionsProvider = FutureProvider.autoDispose<List<Region>>(
  (ref) => ref.watch(catalogRepositoryProvider).regions(),
);
final categoriesProvider = FutureProvider.autoDispose<List<Category>>(
  (ref) => ref.watch(catalogRepositoryProvider).categories(),
);
final destinationPageProvider = FutureProvider.autoDispose
    .family<DestinationPage, CatalogFilter>(
      (ref, filter) =>
          ref.watch(catalogRepositoryProvider).destinations(filter),
    );
final destinationProvider = FutureProvider.autoDispose.family<Destination, int>(
  (ref, id) => ref.watch(catalogRepositoryProvider).destination(id),
);
