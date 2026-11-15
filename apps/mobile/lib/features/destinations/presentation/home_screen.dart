import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Rancak Trip'),
      actions: [
        const Padding(
          padding: EdgeInsets.only(right: 16),
          child: Chip(label: Text('Tamu')),
        ),
      ],
    ),
    body: SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Theme.of(context).colorScheme.primaryContainer,
              borderRadius: BorderRadius.circular(24),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.landscape_outlined, size: 64),
                const SizedBox(height: 24),
                Text(
                  'Kenali ranah Minang',
                  style: Theme.of(context).textTheme.headlineLarge,
                ),
                const SizedBox(height: 12),
                const Text(
                  'Jelajahi informasi destinasi di seluruh Sumatera Barat.',
                ),
                const SizedBox(height: 24),
                FilledButton.icon(
                  onPressed: () => context.go('/explore'),
                  icon: const Icon(Icons.explore_outlined),
                  label: const Text('Jelajahi destinasi'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          Text(
            '19 kabupaten dan kota',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          const Text(
            'Cari berdasarkan wilayah, kategori, dan status operasional yang diperbarui manual oleh pengelola.',
          ),
          const SizedBox(height: 24),
          const Card(
            child: Padding(
              padding: EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Lingkungan DEMO',
                    style: TextStyle(fontWeight: FontWeight.bold),
                  ),
                  SizedBox(height: 8),
                  Text(
                    'Seluruh destinasi awal adalah data fiktif untuk pengujian. Bukan referensi perjalanan nyata.',
                  ),
                ],
              ),
            ),
          ),
          if (kDebugMode) ...[
            const SizedBox(height: 16),
            OutlinedButton(
              onPressed: () => context.push('/preview/roles'),
              child: const Text('Pratinjau dashboard fase 1'),
            ),
          ],
        ],
      ),
    ),
    bottomNavigationBar: NavigationBar(
      selectedIndex: 0,
      onDestinationSelected: (i) {
        if (i == 1) context.go('/explore');
      },
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.home_outlined),
          label: 'Beranda',
        ),
        NavigationDestination(
          icon: Icon(Icons.explore_outlined),
          label: 'Jelajah',
        ),
      ],
    ),
  );
}
