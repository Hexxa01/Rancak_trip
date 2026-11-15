import 'package:flutter_test/flutter_test.dart';
import 'package:rancak_trip/features/destinations/domain/catalog.dart';
import 'package:rancak_trip/features/roles/domain/app_role.dart';
import 'support/fake_catalog.dart';

void main() {
  test('status labels are manual information with unknown fallback', () {
    expect(statusLabel('OPEN'), 'Buka');
    expect(statusLabel('TEMPORARILY_CLOSED'), 'Tutup Sementara');
    expect(statusLabel('UNDER_MAINTENANCE'), 'Dalam Perawatan');
    expect(statusLabel('unknown'), 'Status belum tersedia');
  });
  test('destination parses UTC timestamp and nullable maps', () {
    final d = demoDestination();
    expect(d.updatedAt!.isUtc, isTrue);
    expect(d.mapsUrl, isNull);
    expect(d.isDemo, isTrue);
  });
  test('filter equality and API parameters are stable', () {
    const a = CatalogFilter(
      search: 'DEMO',
      regionId: 1,
      category: 'alam',
      status: 'OPEN',
      page: 2,
    );
    expect(
      a,
      const CatalogFilter(
        search: 'DEMO',
        regionId: 1,
        category: 'alam',
        status: 'OPEN',
        page: 2,
      ),
    );
    expect(a.query, {
      'search': 'DEMO',
      'region_id': 1,
      'category': 'alam',
      'status': 'OPEN',
      'page': 2,
      'per_page': 12,
    });
  });
  test('external Maps links reject schemes, lookalikes and credentials', () {
    for (final url in [
      'https://maps.google.com/?q=demo',
      'https://www.google.com/maps/place/demo',
      'https://goo.gl/maps/demo',
      'https://maps.app.goo.gl/demo',
    ]) {
      expect(isAllowedMapsUrl(url), isTrue, reason: url);
    }
    for (final url in [
      null,
      'http://maps.google.com',
      'javascript:alert(1)',
      'https://evilgoogle.com/maps',
      'https://maps.google.com.evil.test',
      'https://www.google.com/maps.evil',
      'https://user@maps.google.com',
      'https://maps.google.com:8080',
      'https://maps.google.com/ bad',
      r'https://maps.google.com\@evil.test',
    ]) {
      expect(isAllowedMapsUrl(url), isFalse, reason: url);
    }
  });
  test('every role requires backend authentication, grant AND active role', () {
    for (final role in AppRole.values) {
      expect(
        dashboardRedirect(const AppSession(), role.code),
        '/access-denied',
      );
      expect(
        dashboardRedirect(
          AppSession(authenticated: true, activeRole: role),
          role.code,
        ),
        '/access-denied',
      );
      expect(
        dashboardRedirect(
          AppSession(authenticated: true, roles: {role}),
          role.code,
        ),
        '/access-denied',
      );
      expect(
        dashboardRedirect(
          AppSession(authenticated: true, roles: {role}, activeRole: role),
          role.code,
        ),
        isNull,
      );
    }
    expect(
      dashboardRedirect(const AppSession(authenticated: true), 'UNKNOWN'),
      '/access-denied',
    );
  });
}
