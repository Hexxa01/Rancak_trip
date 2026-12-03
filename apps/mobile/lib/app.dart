import 'features/ecosystem/ecosystem_screen.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'features/destinations/presentation/home_screen.dart';
import 'features/destinations/presentation/explore_screen.dart';
import 'features/destinations/presentation/detail_screen.dart';
import 'features/roles/domain/app_role.dart';
import 'features/roles/presentation/dashboard_screen.dart';
import 'shared/async_panel.dart';
import 'features/destinations/domain/catalog.dart';
import 'features/traveler/account_screen.dart';
import 'features/partner/partner_screen.dart';
import 'features/business/business_screen.dart';
import 'features/traveler/traveler_api.dart';
import 'features/traveler/trips_screen.dart';
import 'features/traveler/recommendations_screen.dart';
import 'shared/design/theme.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier(0);
  ref.listen(accountProvider, (_, _) => refresh.value++);
  ref.onDispose(refresh.dispose);
  final router = GoRouter(
    refreshListenable: refresh,
    routes: [
      GoRoute(path: '/', builder: (_, _) => const HomeScreen()),
      GoRoute(path: '/explore', builder: (_, _) => const ExploreScreen()),
      GoRoute(
        path: '/rekomendasi',
        builder: (_, _) => const RecommendationsScreen(),
      ),
      GoRoute(
        path: '/destinations/:id',
        builder: (_, state) {
          final id = int.tryParse(state.pathParameters['id'] ?? '');
          return id != null && id > 0
              ? DetailScreen(id)
              : const Scaffold(
                  body: MessagePanel('Destinasi tidak ditemukan.'),
                );
        },
      ),
      GoRoute(
        path: '/access-denied',
        builder: (_, _) => const Scaffold(
          body: SafeArea(
            child: MessagePanel(
              'Akses dashboard memerlukan akun dan role yang sesuai.',
            ),
          ),
        ),
      ),
      for (final mode in AccountScreen.labels.keys)
        GoRoute(path: '/akun/$mode', builder: (_, _) => AccountScreen(mode)),
      for (final mode in ['daftar', 'kelola', 'moderasi', 'notifikasi'])
        GoRoute(
          path: '/mitra/$mode',
          builder: (_, _) => PartnerScreen(mode, key: ValueKey(mode)),
        ),
      for (final mode in ['daftar', 'kelola', 'katalog'])
        GoRoute(
          path: '/usaha/$mode',
          builder: (_, s) => BusinessScreen(
            mode,
            key: ValueKey(mode),
            region: s.uri.queryParameters['region_id'],
          ),
        ),
      GoRoute(path: '/informasi', builder: (_, _) => const EcosystemScreen()),
      GoRoute(
        path: '/ulasan/:id',
        builder: (_, s) => EcosystemScreen(
          mode: 'reviews',
          id: int.tryParse(s.pathParameters['id']!),
        ),
      ),
      GoRoute(path: '/profil', builder: (_, _) => const ProfileScreen()),
      GoRoute(
        path: '/favorit',
        builder: (_, _) =>
            const TravelerGate(child: TravelerListScreen(favorites: true)),
      ),
      GoRoute(
        path: '/pilih-destinasi',
        builder: (_, state) => TravelerGate(
          child: PickDestinationScreen(favorite: state.extra == true),
        ),
      ),
      GoRoute(
        path: '/perjalanan',
        builder: (_, state) => TravelerGate(
          child: TravelerListScreen(add: state.extra as Destination?),
        ),
      ),
      GoRoute(
        path: '/perjalanan/baru',
        builder: (_, state) =>
            TravelerGate(child: TripScreen(add: state.extra as Destination?)),
      ),
      GoRoute(
        path: '/perjalanan/:id',
        builder: (_, state) {
          final id = int.tryParse(state.pathParameters['id'] ?? '');
          return id == null || id < 1
              ? const Scaffold(
                  body: MessagePanel('Perjalanan tidak ditemukan.'),
                )
              : TravelerGate(
                  child: TripScreen(
                    key: ValueKey(id),
                    id: id,
                    add: state.extra as Destination?,
                  ),
                );
        },
      ),
      GoRoute(
        path: '/dashboard/:role',
        redirect: (_, state) {
          final account = ref.read(accountProvider).value;
          final target = AppRole.fromCode(state.pathParameters['role']);
          return (account != null &&
                  target != null &&
                  account.role == target.code)
              ? null
              : '/access-denied';
        },
        builder: (_, state) => switch (state.pathParameters['role']) {
          'UMKM' => const BusinessScreen('kelola'),
          'POKDARWIS' => const PartnerScreen('kelola'),
          'SUPER_ADMIN' => const PartnerScreen('moderasi'),
          _ => DashboardScreen(AppRole.fromCode(state.pathParameters['role'])!),
        },
      ),
      if (kDebugMode) ...[
        GoRoute(
          path: '/preview/roles',
          builder: (_, _) => const RolePreviewScreen(),
        ),
        GoRoute(
          path: '/preview/roles/:role',
          builder: (_, state) {
            final role = AppRole.fromCode(state.pathParameters['role']);
            return role == null
                ? const Scaffold(body: MessagePanel('Role tidak ditemukan.'))
                : DashboardScreen(role, preview: true);
          },
        ),
      ],
    ],
    errorBuilder: (_, _) => const Scaffold(
      body: SafeArea(child: MessagePanel('Halaman tidak ditemukan.')),
    ),
  );
  ref.onDispose(router.dispose);
  return router;
});

class RancakApp extends ConsumerWidget {
  const RancakApp({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) => MaterialApp.router(
    title: 'Rancak Trip',
    debugShowCheckedModeBanner: false,
    locale: const Locale('id', 'ID'),
    supportedLocales: const [Locale('id', 'ID')],
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    theme: rancakTheme(),
    routerConfig: ref.watch(routerProvider),
  );
}
