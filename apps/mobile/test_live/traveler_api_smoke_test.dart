import 'dart:io';
import 'dart:math';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rancak_trip/features/traveler/traveler_api.dart';

Future<String> codeFor(String email) async {
  final mailbox = Directory(Platform.environment['RANCAK_TEST_MAILBOX']!);
  for (var attempt = 0; attempt < 50; attempt++) {
    if (await mailbox.exists()) {
      await for (final entry in mailbox.list()) {
        if (entry is! File) continue;
        final message = await entry.readAsString();
        if (message.startsWith('$email\nVerifikasi email Rancak Trip\n')) {
          return RegExp(r'[a-f0-9]{64}$').firstMatch(message)!.group(0)!;
        }
      }
    }
    await Future<void>.delayed(const Duration(milliseconds: 200));
  }
  throw StateError('Kode untuk akun uji tidak ditemukan di kotak lokal.');
}

void main() {
  test(
    'Flutter memulihkan sesi API dan menyimpan favorit serta perjalanan',
    () async {
      const base = String.fromEnvironment('API_BASE_URL');
      expect(
        Uri.parse(base).host,
        anyOf('rancak-fase2-web', 'localhost', '127.0.0.1'),
      );
      expect(Platform.environment['RANCAK_TEST_MAILBOX'], isNotNull);
      // Direktori test_live berisi uji opt-in, sehingga analyzer tidak mengenalinya sebagai test.
      // ignore: invalid_use_of_visible_for_testing_member
      FlutterSecureStorage.setMockInitialValues({});
      final initial = ProviderContainer(retry: (_, _) => null);
      final restored = ProviderContainer(retry: (_, _) => null);
      addTearDown(initial.dispose);
      addTearDown(restored.dispose);
      final id = Random.secure().nextInt(1 << 32).toRadixString(16);
      final email = 'uji-flutter-$id@example.test';
      final password = 'Uji perjalanan $id';
      await initial.read(accountProvider.future);
      final account = initial.read(accountProvider.notifier);
      await account.action(
        'register',
        {
          'name': 'Wisatawan Uji Flutter',
          'email': email,
          'password': password,
          'password_confirmation': password,
        },
        guest: true,
        updateAccount: true,
      );
      expect(initial.read(accountProvider).value!.verified, isFalse);
      await account.action('verify-email', {
        'code': await codeFor(email),
      }, updateAccount: true);
      expect(initial.read(accountProvider).value!.role, 'WISATAWAN');

      final user = await restored.read(accountProvider.future);
      expect(user!.email, email);
      final api = restored.read(travelerApiProvider);
      final choices = records(
        (await api.request(
          'destinations/recommendations',
          authorized: false,
        ))['data'],
      );
      final destination = choices.first['id'];
      await api.request('me/favorites/$destination', method: 'PUT');
      expect(
        records((await api.request('me/favorites'))['data']).single['id'],
        destination,
      );
      final itinerary =
          (await api.request(
                'me/itineraries',
                method: 'POST',
                body: {
                  'name': 'Perjalanan uji Flutter',
                  'start_date': '2026-12-10',
                  'end_date': '2026-12-11',
                  'days': [
                    {
                      'date': '2026-12-10',
                      'stops': [
                        {
                          'destination_id': destination,
                          'visit_time': '09:00',
                          'duration_minutes': 60,
                        },
                      ],
                    },
                  ],
                },
              ))['data']
              as Json;
      final saved =
          (await api.request('me/itineraries/${itinerary['id']}'))['data']
              as Json;
      expect(records(saved['days']), hasLength(2));
      expect(
        records(records(saved['days']).first['stops']).single['destination_id'],
        destination,
      );
      final region = records(
        (await api.request('regions'))['data'],
      ).first['id'];
      final category = records(
        (await api.request('categories'))['data'],
      ).first['id'];
      final result = await api.request(
        'partner/onboarding',
        method: 'POST',
        body: {
          'name': 'Pokdarwis Uji Flutter',
          'description': 'Pengujian lokal',
          'address': 'Alamat uji',
          'region_id': region,
          'contact_name': 'Pengelola uji',
          'contact': '08110000000',
        },
      );
      final org = result['data']['id'];
      await restored.read(accountProvider.notifier).action('select-role', {
        'role': 'POKDARWIS',
      }, updateAccount: true);
      final organizationDestinations =
          'partner/organizations/$org/destinations';
      final draft = await api.request(
        organizationDestinations,
        method: 'POST',
        body: {
          'content': {
            'name': 'Uji Flutter $id',
            'summary': 'Ringkasan uji',
            'description': 'Deskripsi uji',
            'address': 'Alamat uji',
            'region_id': region,
            'category_id': category,
            'latitude': -0.9,
            'longitude': 100.4,
          },
        },
      );
      final dest = draft['data']['id'];
      await api.request(
        '$organizationDestinations/$dest/publish',
        method: 'POST',
        body: {'version': 1},
      );
      expect(
        (await api.request(
          'destinations/$dest',
          authorized: false,
        ))['data']['name'],
        'Uji Flutter $id',
      );
      await api.request(
        '$organizationDestinations/$dest/draft',
        method: 'POST',
        body: {
          'version': 2,
          'content': {'latitude': -1.1},
        },
      );
      expect(
        (await api.request(
          'destinations/$dest',
          authorized: false,
        ))['data']['latitude'],
        -0.9,
      );
      await api.request(
        '$organizationDestinations/$dest/publish',
        method: 'POST',
        body: {'version': 3},
      );
      expect(
        (await api.request(
          'destinations/$dest',
          authorized: false,
        ))['data']['latitude'],
        -1.1,
      );
      await api.request(
        '$organizationDestinations/$dest/archive',
        method: 'POST',
        body: {'version': 4},
      );
      await restored.read(accountProvider.notifier).logout();
      expect(
        await const FlutterSecureStorage().read(key: TravelerApi.key),
        isNull,
      );
    },
  );
}
