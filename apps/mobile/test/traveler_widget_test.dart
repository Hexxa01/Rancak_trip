import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rancak_trip/app.dart';
import 'package:rancak_trip/features/destinations/data/catalog_repository.dart';
import 'package:rancak_trip/features/traveler/traveler_api.dart';

import 'support/fake_catalog.dart';

class TestTraveler {
  final dio = Dio(BaseOptions(baseUrl: 'https://example.test/api/v1/'));
  final calls = <(String, String)>[];
  var role = 'WISATAWAN';
  var favorite = false;
  var unavailable = false;
  Json? plan;

  TestTraveler() {
    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          calls.add((options.method, options.path));
          if (unavailable) {
            handler.reject(DioException(requestOptions: options));
            return;
          }
          final headers = options.headers;
          final path = options.path;
          if (path != 'auth/login' &&
              path != 'regions' &&
              !path.startsWith('businesses') &&
              !path.startsWith('editorial/') &&
              headers['Authorization'] != 'Bearer unit-session') {
            handler.reject(
              DioException(
                requestOptions: options,
                response: Response(
                  requestOptions: options,
                  statusCode: 401,
                  data: {'message': 'Silakan masuk.'},
                ),
              ),
            );
            return;
          }
          final account = {
            'id': 1,
            'name': 'Wisatawan Uji',
            'email': 'uji@example.test',
            'active_role': role,
            'email_verified': true,
            'roles': [
              {'code': 'WISATAWAN', 'name': 'Wisatawan'},
              {'code': 'UMKM', 'name': 'Mitra UMKM'},
            ],
          };
          final data = switch ((options.method, path)) {
            ('POST', 'auth/login') => {
              'data': {...account, 'access_token': 'unit-session'},
            },
            ('POST', 'auth/select-role') => {
              'data': {
                ...account,
                'active_role': role = (options.data as Json)['role'] as String,
              },
            },
            ('GET', 'regions') => {
              'data': [
                {'id': 1, 'name': 'Kota Padang'},
              ],
            },
            ('POST', 'partner/onboarding') => {
              'data': {'id': 7},
            },
            ('GET', 'partner/organizations') => {
              'data': [
                {'id': 7, 'name': 'Kelompok Uji'},
              ],
            },
            ('GET', 'partner/organizations/7/destinations?page=1') => {
              'data': <Json>[],
              'last_page': 1,
            },
            ('GET', 'umkm/organizations') => {
              'data': [
                {'id': 7, 'name': 'Usaha DEMO'},
              ],
            },
            ('GET', 'umkm/organizations/7/analytics') => {
              'products': [
                {'state': 'draft', 'total': 1},
              ],
              'data': <Json>[],
            },
            ('GET', 'umkm/organizations/7/entries?page=1') => {
              'data': [
                {
                  'id': 3,
                  'state': 'draft',
                  'draft': {'name': 'Produk DEMO'},
                },
              ],
              'last_page': 1,
            },
            ('GET', 'businesses?page=1') => {
              'data': [
                {'id': 2, 'category': 'kuliner', 'name': 'Usaha DEMO'},
              ],
              'last_page': 1,
            },
            ('GET', 'businesses/2') => {
              'data': {
                'kind': 'profile',
                'category': 'kuliner',
                'name': 'Usaha DEMO',
                'description': 'Katalog uji',
                'gallery': <Json>[],
              },
              'contact': {'telephone': '08110000000'},
            },
            ('GET', 'editorial/news?page=1') => {
              'data': [
                {'id': 4, 'title': 'Berita DEMO', 'category': 'Informasi'},
              ],
              'last_page': 1,
            },
            ('GET', 'editorial/news/4') => {
              'data': {
                'title': 'Berita DEMO',
                'body': 'Isi berita untuk pengunjung',
                'author': 'Redaksi',
              },
            },
            ('GET', 'me/tickets?page=1') => {
              'data': [
                {'id': 5, 'subject': 'Permintaan pribadi', 'status': 'open'},
              ],
              'last_page': 1,
            },
            ('GET', 'me/tickets/5') => {
              'data': {
                'id': 5,
                'subject': 'Permintaan pribadi',
                'number': 'T-5',
                'description': 'Isi pengaduan pribadi',
                'status': 'open',
              },
              'updates': [],
            },
            ('GET', 'administration/cases?page=1') => {
              'data': [
                {
                  'id': 9,
                  'resource_type': 'review',
                  'resource_id': '8',
                  'status': 'open',
                },
              ],
              'last_page': 1,
            },
            ('GET', 'administration/cases/9') => {
              'data': {'status': 'open'},
              'reports': {
                'data': [
                  {'description': 'Laporan pengujian'},
                ],
              },
            },
            ('GET', 'auth/me') => {'data': account},
            ('GET', 'me/favorites/1') => {
              'data': {'favorite': favorite},
            },
            ('PUT', 'me/favorites/1') => {
              'data': {'favorite': favorite = true},
            },
            ('GET', 'me/favorites') => {
              'data': favorite ? [destination] : [],
              'meta': {'last_page': 1},
            },
            ('GET', 'me/itineraries') => {
              'data': plan == null ? [] : [plan],
              'last_page': 1,
            },
            ('POST', 'me/itineraries') => {
              'data': plan = {
                ...(options.data as Json),
                'id': 42,
                'version': 1,
                'warnings': [],
                'known_cost_idr': null,
                'unknown_price_count': 0,
                'days': [
                  {'date': '2026-12-10', 'stops': <Json>[]},
                  {'date': '2026-12-11', 'stops': <Json>[]},
                ],
              },
            },
            ('GET', 'me/itineraries/42') => {'data': plan},
            ('POST', 'auth/logout') => <String, dynamic>{},
            _ => throw StateError(
              'Permintaan pengujian tidak dikenali: ${options.method} $path',
            ),
          };
          handler.resolve(
            Response(requestOptions: options, statusCode: 200, data: data),
          );
        },
      ),
    );
  }

  static const destination = {
    'id': 1,
    'name': '[DEMO] Taman Imajinasi',
    'slug': 'demo',
    'summary': 'Ringkasan uji',
    'is_demo': true,
    'region': {
      'id': 1,
      'name': 'Kota Padang',
      'regency_code': '1371',
      'type': 'CITY',
      'province_code': '13',
    },
    'category': {'id': 1, 'name': 'Alam', 'slug': 'alam'},
    'operation_status': 'OPEN',
  };
}

Future<void> launch(
  WidgetTester tester,
  TestTraveler server,
  String path, {
  bool signedIn = false,
}) async {
  FlutterSecureStorage.setMockInitialValues(
    signedIn ? {TravelerApi.key: 'unit-session'} : {},
  );
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        apiClientProvider.overrideWithValue(server.dio),
        catalogRepositoryProvider.overrideWithValue(FakeCatalog()),
      ],
      child: const RancakApp(),
    ),
  );
  final container = ProviderScope.containerOf(
    tester.element(find.byType(RancakApp)),
  );
  container.read(routerProvider).go(path);
  await tester.pumpAndSettle();
}

Future<void> tap(WidgetTester tester, String text) async {
  final target = find.text(text).last;
  await tester.ensureVisible(target);
  await tester.pumpAndSettle();
  await tester.tap(target);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('Tamu membaca berita dari daftar hingga detail', (tester) async {
    await launch(tester, TestTraveler(), '/informasi');
    expect(find.text('Kasus moderasi'), findsNothing);
    await tap(tester, 'Berita pariwisata');
    await tap(tester, 'Berita DEMO');
    expect(find.text('Isi berita untuk pengunjung'), findsOneWidget);
  });
  testWidgets('Wisatawan membuka pengaduan pribadi', (tester) async {
    await launch(tester, TestTraveler(), '/informasi', signedIn: true);
    await tap(tester, 'Pengaduan saya');
    await tap(tester, 'Permintaan pribadi');
    expect(find.text('Isi pengaduan pribadi'), findsOneWidget);
  });
  testWidgets('Super Admin membaca laporan pada kasus moderasi', (
    tester,
  ) async {
    await launch(
      tester,
      TestTraveler()..role = 'SUPER_ADMIN',
      '/informasi',
      signedIn: true,
    );
    await tap(tester, 'Kasus moderasi');
    await tap(tester, 'review #8');
    expect(find.text('Laporan pengujian'), findsOneWidget);
    expect(find.text('Sembunyikan'), findsOneWidget);
  });
  testWidgets('Tamu membuka katalog dan detail usaha pada layar ponsel', (
    tester,
  ) async {
    await launch(tester, TestTraveler(), '/usaha/katalog');
    await tap(tester, 'Usaha DEMO');
    expect(find.text('Katalog uji'), findsOneWidget);
    expect(find.text('Belum ada media yang dipublikasikan.'), findsOneWidget);
    expect(find.text('Telepon'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
  testWidgets('Pemilik UMKM melihat draf dan ringkasan organisasinya', (
    tester,
  ) async {
    await launch(
      tester,
      TestTraveler()..role = 'UMKM',
      '/usaha/kelola',
      signedIn: true,
    );
    expect(find.text('Produk DEMO'), findsOneWidget);
    expect(find.text('Produk draft · 1'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'Tamu ditolak, masuk, ganti peran, lalu keluar dan hapus sesi lokal',
    (tester) async {
      final server = TestTraveler();
      await launch(tester, server, '/perjalanan');
      expect(find.text('Akses Wisatawan'), findsOneWidget);
      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      final fields = find.byType(TextFormField);
      await tester.enterText(fields.at(0), 'uji@example.test');
      await tester.enterText(fields.at(1), 'Sandi pengujian lokal');
      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      expect(find.text('Peran aktif: WISATAWAN'), findsOneWidget);
      expect(
        server.calls.where((call) => call.$2 == 'auth/login'),
        hasLength(1),
      );
      await tap(tester, 'Aktifkan Mitra UMKM');
      expect(find.text('Peran aktif: UMKM'), findsOneWidget);
      await tap(tester, 'Keluar');
      expect(find.text('Tamu'), findsOneWidget);
      expect(
        await const FlutterSecureStorage().read(key: TravelerApi.key),
        isNull,
      );
    },
  );

  testWidgets(
    'Pokdarwis mendaftar melalui profil dan membuka daftar destinasi organisasi',
    (tester) async {
      final server = TestTraveler();
      await launch(tester, server, '/profil', signedIn: true);
      await tap(tester, 'Daftar Pokdarwis');
      final inputs = find.byType(TextFormField);
      for (var i = 0; i < 5; i++) {
        await tester.ensureVisible(inputs.at(i));
        await tester.enterText(
          inputs.at(i),
          [
            'Kelompok Uji',
            'Wisata lokal',
            'Alamat uji',
            'Penanggung jawab',
            '08110000000',
          ][i],
        );
      }
      await tap(tester, 'Wilayah');
      await tap(tester, 'Kota Padang');
      await tap(tester, 'Aktifkan Pokdarwis');
      expect(server.calls, contains(('POST', 'partner/onboarding')));
      expect(server.role, 'POKDARWIS');
      expect(find.text('Belum ada destinasi.'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('Sesi pulih, status favorit berubah dan muncul dalam daftar', (
    tester,
  ) async {
    final server = TestTraveler();
    await launch(tester, server, '/destinations/1', signedIn: true);
    expect(server.calls, contains(('GET', 'auth/me')));
    await tap(tester, 'Simpan sebagai favorit');
    expect(find.text('Hapus dari favorit'), findsOneWidget);
    final container = ProviderScope.containerOf(
      tester.element(find.byType(RancakApp)),
    );
    container.read(routerProvider).go('/favorit');
    await tester.pumpAndSettle();
    expect(find.text('[DEMO] Taman Imajinasi'), findsOneWidget);
  });

  testWidgets('Itinerary dua hari dapat dibuat dan dimuat kembali', (
    tester,
  ) async {
    final server = TestTraveler();
    await launch(tester, server, '/perjalanan', signedIn: true);
    await tap(tester, 'Buat perjalanan');
    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'Jelajah dua hari');
    await tester.enterText(fields.at(1), '2026-12-10');
    await tester.enterText(fields.at(2), '2026-12-11');
    await tap(tester, 'Simpan perjalanan');
    expect(server.plan?['name'], 'Jelajah dua hari');
    expect(find.text('Detail perjalanan'), findsOneWidget);
    expect(find.widgetWithText(Card, '2026-12-11'), findsOneWidget);
  });

  testWidgets('Galat jaringan saat memulihkan sesi dapat dicoba ulang', (
    tester,
  ) async {
    final server = TestTraveler()..unavailable = true;
    await launch(tester, server, '/profil', signedIn: true);
    expect(find.text('Sesi belum dapat dipulihkan.'), findsOneWidget);
    server.unavailable = false;
    await tap(tester, 'Coba lagi');
    expect(find.text('Peran aktif: WISATAWAN'), findsOneWidget);
  });
}
