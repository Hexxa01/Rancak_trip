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
      await restored.read(accountProvider.notifier).logout();
      expect(
        await const FlutterSecureStorage().read(key: TravelerApi.key),
        isNull,
      );
    },
  );
}
