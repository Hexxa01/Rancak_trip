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

final routerProvider = Provider<GoRouter>((ref) {
  final session = ref.watch(sessionProvider);
  final router = GoRouter(
    routes: [
      GoRoute(path: '/', builder: (_, _) => const HomeScreen()),
      GoRoute(path: '/explore', builder: (_, _) => const ExploreScreen()),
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
      GoRoute(
        path: '/dashboard/:role',
        redirect: (_, state) =>
            dashboardRedirect(session, state.pathParameters['role']),
        builder: (_, state) =>
            DashboardScreen(AppRole.fromCode(state.pathParameters['role'])!),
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
    theme: ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(
        seedColor: const Color(0xFF176B5A),
        brightness: Brightness.light,
      ),
      scaffoldBackgroundColor: const Color(0xFFF8FAF7),
      inputDecorationTheme: const InputDecorationTheme(
        border: OutlineInputBorder(),
      ),
    ),
    routerConfig: ref.watch(routerProvider),
  );
}
