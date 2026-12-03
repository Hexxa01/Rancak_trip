import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rancak_trip/app.dart';
import 'package:rancak_trip/features/destinations/data/catalog_repository.dart';
import 'package:rancak_trip/features/destinations/domain/catalog.dart';
import 'package:rancak_trip/features/roles/domain/app_role.dart';
import 'support/fake_catalog.dart';

Future<void> open(
  WidgetTester tester,
  FakeCatalog repo,
  String path, {
  bool settle = true,
}) async {
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [catalogRepositoryProvider.overrideWithValue(repo)],
      child: const RancakApp(),
    ),
  );
  final container = ProviderScope.containerOf(
    tester.element(find.byType(RancakApp)),
  );
  container.read(routerProvider).go(path);
  if (settle) {
    await tester.pumpAndSettle();
  } else {
    await tester.pump();
  }
}

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));
  testWidgets('guest home explains DEMO and navigates to catalog', (
    tester,
  ) async {
    final repo = FakeCatalog();
    await open(tester, repo, '/');
    expect(find.text('Tamu'), findsOneWidget);
    expect(find.text('Lingkungan DEMO'), findsOneWidget);
    await tester.tap(find.text('Jelajahi destinasi'));
    await tester.pumpAndSettle();
    expect(find.text('[DEMO] Taman Imajinasi'), findsOneWidget);
    await tester.ensureVisible(find.text('[DEMO] Taman Imajinasi'));
    await tester.tap(find.text('[DEMO] Taman Imajinasi'));
    await tester.pumpAndSettle();
    expect(find.text('Detail destinasi'), findsOneWidget);
  });
  testWidgets('Beranda ringkas mendukung teks besar dan label bantuan', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 600);
    tester.platformDispatcher.textScaleFactorTestValue = 2;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    await open(tester, FakeCatalog(), '/');
    expect(find.byTooltip('Informasi dan bantuan'), findsOneWidget);
    final button = find.text('Jelajahi destinasi');
    await tester.ensureVisible(button);
    await tester.pumpAndSettle();
    await tester.tap(button);
    await tester.pumpAndSettle();
    expect(find.text('Jelajah destinasi'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
  testWidgets('catalog exposes loading state', (tester) async {
    final repo = FakeCatalog()..pending = Completer<DestinationPage>();
    await open(tester, repo, '/explore', settle: false);
    await tester.pump();
    expect(find.text('Memuat data…'), findsOneWidget);
    repo.pending!.complete(const DestinationPage([]));
    await tester.pumpAndSettle();
  });
  testWidgets('catalog empty state explains how to recover', (tester) async {
    await open(tester, FakeCatalog()..empty = true, '/explore');
    expect(
      find.textContaining('Belum ada destinasi yang sesuai'),
      findsOneWidget,
    );
  });
  testWidgets('catalog error supports an actual retry', (tester) async {
    final repo = FakeCatalog()..fail = true;
    await open(tester, repo, '/explore');
    expect(find.textContaining('Tidak dapat memuat destinasi'), findsOneWidget);
    repo.fail = false;
    await tester.ensureVisible(find.text('Coba lagi'));
    await tester.tap(find.text('Coba lagi'));
    await tester.pumpAndSettle();
    expect(find.text('[DEMO] Taman Imajinasi'), findsOneWidget);
    expect(repo.queries.length, 2);
  });
  testWidgets('search submits API filter and pagination requests next page', (
    tester,
  ) async {
    final repo = FakeCatalog()..lastPage = 2;
    await open(tester, repo, '/explore');
    await tester.enterText(find.byType(TextField), 'Imajinasi');
    await tester.testTextInput.receiveAction(TextInputAction.search);
    await tester.pumpAndSettle();
    expect(repo.queries.last.search, 'Imajinasi');
    tester.testTextInput.hide();
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.byTooltip('Halaman berikutnya'));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Halaman berikutnya'));
    await tester.pumpAndSettle();
    expect(repo.queries.last.page, 2);
    expect(repo.queries.last.search, 'Imajinasi');
  });
  testWidgets('detail shows manual timestamp and hides missing Maps', (
    tester,
  ) async {
    await open(
      tester,
      FakeCatalog()..detail = demoDestination(status: 'TEMPORARILY_CLOSED'),
      '/destinations/1',
    );
    expect(find.text('Tutup Sementara'), findsOneWidget);
    expect(find.text('Diperbarui manual oleh pengelola'), findsOneWidget);
    expect(find.textContaining('16 Nov 2026'), findsOneWidget);
    expect(find.text('Buka Google Maps'), findsNothing);
  });
  testWidgets('detail offers approved allowlisted Maps button', (tester) async {
    await open(
      tester,
      FakeCatalog()
        ..detail = demoDestination(
          mapsUrl: 'https://www.google.com/maps?q=demo',
        ),
      '/destinations/1',
    );
    expect(find.text('Buka Google Maps'), findsOneWidget);
  });
  testWidgets('detail hides unsafe Maps and reports missing content', (
    tester,
  ) async {
    final repo = FakeCatalog()
      ..detail = demoDestination(mapsUrl: 'https://evilgoogle.com/maps');
    await open(tester, repo, '/destinations/1');
    expect(find.text('Buka Google Maps'), findsNothing);
    final container = ProviderScope.containerOf(
      tester.element(find.byType(RancakApp)),
    );
    repo.fail = true;
    container.invalidate(destinationProvider(1));
    await tester.pumpAndSettle();
    expect(find.textContaining('belum dipublikasikan'), findsOneWidget);
  });
  testWidgets('guest cannot navigate to privileged dashboard', (tester) async {
    await open(tester, FakeCatalog(), '/dashboard/SUPER_ADMIN');
    expect(find.textContaining('memerlukan akun dan role'), findsOneWidget);
  });
  testWidgets('catalog remains usable on a 360dp mobile screen', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await open(tester, FakeCatalog(), '/explore');
    expect(tester.takeException(), isNull);
    await tester.ensureVisible(find.text('[DEMO] Taman Imajinasi'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('[DEMO] Taman Imajinasi'));
    await tester.pumpAndSettle();
    expect(find.text('Detail destinasi'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
  for (final (size, platform) in [
    (const Size(320, 568), 'potret ringkas'),
    (const Size(844, 390), 'lanskap'),
    (const Size(1024, 768), 'tablet'),
  ]) {
    testWidgets('layar $platform dapat digulir dengan teks diperbesar', (
      tester,
    ) async {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.textScaleFactorTestValue = 1.6;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);

      await open(tester, FakeCatalog(), '/');
      final explore = find.text('Jelajahi destinasi');
      await tester.scrollUntilVisible(
        explore,
        100,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();
      await tester.tap(explore);
      await tester.pumpAndSettle();
      expect(find.text('Jelajah destinasi'), findsOneWidget);
      expect(tester.takeException(), isNull);

      final destination = find.text('[DEMO] Taman Imajinasi');
      await tester.scrollUntilVisible(
        destination,
        150,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();
      await tester.tap(destination);
      await tester.pumpAndSettle();
      expect(find.text('Detail destinasi'), findsOneWidget);
      await tester.scrollUntilVisible(
        find.text('Fasilitas'),
        150,
        scrollable: find.byType(Scrollable).first,
      );
      expect(tester.takeException(), isNull);
    });
  }
  for (final role in AppRole.values) {
    testWidgets('${role.label} mobile shell is explicitly preview only', (
      tester,
    ) async {
      await open(tester, FakeCatalog(), '/preview/roles/${role.code}');
      expect(find.text('Dashboard ${role.label}'), findsOneWidget);
      expect(find.textContaining('PRATINJAU'), findsOneWidget);
      for (final section in role.sections) {
        expect(find.text(section), findsOneWidget);
      }
    });
  }
}
