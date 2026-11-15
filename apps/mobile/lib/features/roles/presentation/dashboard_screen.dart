import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../domain/app_role.dart';

class RolePreviewScreen extends StatelessWidget {
  const RolePreviewScreen({super.key});
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Pratinjau dashboard')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text(
          'Pratinjau struktur UI fase 1. Tidak memberikan role, akses data, atau kewenangan administratif.',
        ),
        const SizedBox(height: 16),
        ...AppRole.values.map(
          (role) => ListTile(
            title: Text(role.label),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => context.push('/preview/roles/${role.code}'),
          ),
        ),
      ],
    ),
  );
}

class DashboardScreen extends StatelessWidget {
  final AppRole role;
  final bool preview;
  const DashboardScreen(this.role, {super.key, this.preview = false});
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text('Dashboard ${role.label}')),
    body: ListView(
      padding: const EdgeInsets.all(20),
      children: [
        if (preview)
          const Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Text(
                'PRATINJAU · Belum terhubung ke autentikasi atau data role.',
              ),
            ),
          ),
        Text(
          'Ruang ${role.label}',
          style: Theme.of(context).textTheme.headlineMedium,
        ),
        const SizedBox(height: 12),
        Text(
          role == AppRole.auditor
              ? 'Baca saja. Fitur audit tersedia pada fase berikutnya.'
              : 'Kerangka navigasi mobile. Fitur pengelolaan tersedia pada fase berikutnya.',
        ),
        const SizedBox(height: 24),
        ...role.sections.map(
          (section) => Card(
            child: ListTile(
              leading: const Icon(Icons.lock_outline),
              title: Text(section),
              subtitle: const Text('Belum tersedia pada fase 1'),
            ),
          ),
        ),
      ],
    ),
  );
}
