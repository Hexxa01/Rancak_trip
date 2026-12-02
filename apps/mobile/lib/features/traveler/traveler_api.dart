import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../destinations/data/catalog_repository.dart';

typedef Json = Map<String, dynamic>;

class TravelerError implements Exception {
  const TravelerError(this.message, [this.status]);
  final String message;
  final int? status;
  @override
  String toString() => message;
}

class Account {
  const Account(this.data);
  final Json data;
  String get name => data['name'] as String;
  String get email => data['email'] as String;
  String? get role => data['active_role'] as String?;
  bool get verified => data['email_verified'] as bool;
  List<Json> get roles => records(data['roles']);
}

List<Json> records(dynamic data) => (data as List).cast<Json>();

class TravelerApi {
  TravelerApi(this.dio, this.storage);
  final Dio dio;
  final FlutterSecureStorage storage;
  static const key = 'rancak_trip_access_token';
  String? token;
  void Function()? onExpired;

  Future<Json> request(
    String path, {
    String method = 'GET',
    Json? body,
    Json? query,
    bool authorized = true,
  }) async {
    final sent = authorized ? token : null;
    try {
      final response = await dio.request<Json>(
        path,
        data: body,
        queryParameters: query,
        options: Options(
          method: method,
          followRedirects: false,
          headers: {if (sent != null) 'Authorization': 'Bearer $sent'},
        ),
      );
      return response.data ?? {};
    } on DioException catch (error) {
      final response = error.response;
      if (response?.statusCode == 401 && sent != null && sent == token) {
        try {
          await clear();
        } finally {
          if (token == null) onExpired?.call();
        }
      }
      final payload = response?.data;
      final fields = payload is Map ? payload['errors'] : null;
      final detail = fields is Map && fields.isNotEmpty
          ? fields.values.whereType<List>().expand((field) => field).join(' ')
          : '';
      throw TravelerError(
        detail.isNotEmpty
            ? detail
            : (payload is Map ? payload['message'] as String? : null) ??
                  'Koneksi bermasalah. Coba lagi.',
        response?.statusCode,
      );
    }
  }

  Future<void> restore() async => token = await storage.read(key: key);

  Future<void> save(String value) async {
    token = value;
    try {
      await storage.write(key: key, value: value);
    } catch (_) {
      if (token == value) token = null;
      rethrow;
    }
  }

  Future<void> clear() async {
    token = null;
    await storage.delete(key: key);
  }
}

final travelerApiProvider = Provider<TravelerApi>(
  (ref) => TravelerApi(
    ref.watch(apiClientProvider),
    const FlutterSecureStorage(
      iOptions: IOSOptions(
        accessibility: KeychainAccessibility.unlocked_this_device,
      ),
    ),
  ),
);

final accountProvider = AsyncNotifierProvider<AccountState, Account?>(
  AccountState.new,
);

class AccountState extends AsyncNotifier<Account?> {
  TravelerApi get api => ref.read(travelerApiProvider);

  @override
  Future<Account?> build() async {
    final client = ref.watch(travelerApiProvider);
    client.onExpired = () => state = const AsyncData(null);
    ref.onDispose(() => client.onExpired = null);
    // Widget tests and first launch use the same empty-storage path.
    await client.restore();
    if (client.token == null) return null;
    try {
      return Account((await client.request('auth/me'))['data'] as Json);
    } on TravelerError catch (error) {
      if (error.status == 401) return null;
      rethrow;
    }
  }

  Future<Json> action(
    String endpoint,
    Json form, {
    String method = 'POST',
    bool guest = false,
    bool updateAccount = false,
  }) async {
    final response = await api.request(
      'auth/$endpoint',
      method: method,
      body: form,
      authorized: !guest,
    );
    final result = response['data'] as Json? ?? {};
    if (result['access_token'] case final String token) {
      await api.save(token);
    }
    if (updateAccount) state = AsyncData(Account(result));
    return result;
  }

  Future<void> logout() async {
    try {
      await action('logout', {});
    } on TravelerError catch (error) {
      if (error.status != 401) rethrow;
    }
    await api.clear();
    state = const AsyncData(null);
  }
}
