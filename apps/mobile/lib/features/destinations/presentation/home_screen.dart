import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../traveler/traveler_api.dart';
import 'package:go_router/go_router.dart';

import '../../../shared/design/components.dart';
import '../../../shared/design/theme.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => Scaffold(
    appBar: AppBar(
      title: const Text('Rancak Trip'),
      actions: [
        IconButton(
          tooltip: 'Informasi dan bantuan',
          icon: const Icon(Icons.help_outline),
          onPressed: () => context.push('/informasi'),
        ),
        Padding(
          padding: const EdgeInsets.only(right: RancakSpace.lg),
          child: RancakTag(
            ref.watch(accountProvider).value == null ? 'Tamu' : 'Akun',
          ),
        ),
      ],
    ),
    body: RancakPageList(
      children: [
        const _WelcomeCard(),
        RancakButton(
          label: 'UMKM lokal',
          onPressed: () => context.push('/usaha/katalog'),
        ),
        const SizedBox(height: RancakSpace.xl),
        Text(
          '19 kabupaten dan kota',
          style: Theme.of(context).textTheme.titleLarge,
        ),
        const SizedBox(height: RancakSpace.sm),
        const Text(
          'Cari berdasarkan wilayah, kategori, dan status operasional yang diperbarui manual oleh pengelola.',
        ),
        const SizedBox(height: RancakSpace.xl),
        const Card(
          child: Padding(
            padding: EdgeInsets.all(RancakSpace.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                RancakTag(
                  'Lingkungan DEMO',
                  background: RancakColor.goldTint,
                  foreground: RancakColor.goldInk,
                ),
                SizedBox(height: RancakSpace.sm),
                Text(
                  'Seluruh destinasi awal adalah data fiktif untuk pengujian.',
                ),
              ],
            ),
          ),
        ),
        if (kDebugMode) ...[
          const SizedBox(height: RancakSpace.lg),
          RancakButton(
            outlined: true,
            onPressed: () => context.push('/preview/roles'),
            label: 'Pratinjau dashboard fase 1',
          ),
        ],
      ],
    ),
    bottomNavigationBar: const GuestNavigation(0),
  );
}

class _WelcomeCard extends StatelessWidget {
  const _WelcomeCard();

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: const BoxDecoration(
      color: RancakColor.primary,
      borderRadius: RancakRadius.hero,
    ),
    child: Padding(
      padding: const EdgeInsets.all(RancakSpace.xl),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const CustomPaint(size: Size(104, 24), painter: _GonjongLine()),
          const SizedBox(height: RancakSpace.md),
          Text(
            'Kenali ranah Minang',
            style: Theme.of(
              context,
            ).textTheme.headlineLarge?.copyWith(color: Colors.white),
          ),
          const SizedBox(height: RancakSpace.sm),
          Text(
            'Jelajahi informasi destinasi di seluruh Sumatera Barat.',
            style: Theme.of(
              context,
            ).textTheme.bodyMedium?.copyWith(color: Colors.white),
          ),
          const SizedBox(height: RancakSpace.lg),
          Theme(
            data: Theme.of(context).copyWith(
              colorScheme: Theme.of(context).colorScheme.copyWith(
                primary: RancakColor.accent,
                onPrimary: RancakColor.ink,
              ),
            ),
            child: RancakButton(
              onPressed: () => context.go('/explore'),
              icon: RancakIcon.explore,
              label: 'Jelajahi destinasi',
            ),
          ),
        ],
      ),
    ),
  );
}

class _GonjongLine extends CustomPainter {
  const _GonjongLine();

  @override
  void paint(Canvas canvas, Size size) {
    final path = Path()
      ..moveTo(1, 2)
      ..quadraticBezierTo(13, 23, 35, 16)
      ..quadraticBezierTo(46, 12, 52, 3)
      ..quadraticBezierTo(58, 12, 69, 16)
      ..quadraticBezierTo(91, 23, 103, 2);
    canvas.drawPath(
      path,
      Paint()
        ..color = RancakColor.accent
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2
        ..strokeCap = StrokeCap.round,
    );
  }

  @override
  bool shouldRepaint(_GonjongLine oldDelegate) => false;
}
