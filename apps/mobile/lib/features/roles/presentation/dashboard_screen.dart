import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../shared/design/components.dart';
import '../../../shared/design/theme.dart';
import '../domain/app_role.dart';

extension on AppRole {
  IconData get icon => switch (this) {
    AppRole.traveler => Icons.person_outline,
    AppRole.pokdarwis => RancakIcon.terrain,
    AppRole.umkm => Icons.storefront_outlined,
    AppRole.guide => RancakIcon.explore,
    AppRole.cs => Icons.support_agent_outlined,
    AppRole.regionalAdmin => RancakIcon.map,
    AppRole.superAdmin => Icons.admin_panel_settings_outlined,
    AppRole.auditor => Icons.fact_check_outlined,
  };
}

class RolePreviewScreen extends StatelessWidget {
  const RolePreviewScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Pratinjau dashboard')),
    body: RancakPageList(
      children: [
        const Text(
          'Pratinjau struktur UI fase 1. Tidak memberikan role, akses data, atau kewenangan administratif.',
        ),
        const SizedBox(height: RancakSpace.lg),
        for (final role in AppRole.values)
          Padding(
            padding: const EdgeInsets.only(bottom: RancakSpace.sm),
            child: Card(
              child: ListTile(
                leading: Icon(role.icon, color: RancakColor.primary),
                title: Text(role.label),
                trailing: const Icon(RancakIcon.next),
                onTap: () => context.push('/preview/roles/${role.code}'),
              ),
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
    body: RancakPageList(
      children: [
        if (preview) ...[
          const Card(
            child: ListTile(
              leading: Icon(RancakIcon.info, color: RancakColor.primary),
              title: Text(
                'PRATINJAU · Belum terhubung ke autentikasi atau data role.',
              ),
            ),
          ),
          const SizedBox(height: RancakSpace.lg),
        ],
        Text(
          'Ruang ${role.label}',
          style: Theme.of(context).textTheme.headlineMedium,
        ),
        const SizedBox(height: RancakSpace.sm),
        Text(
          role == AppRole.auditor
              ? 'Baca saja. Fitur audit tersedia pada fase berikutnya.'
              : 'Kerangka navigasi mobile. Fitur pengelolaan tersedia pada fase berikutnya.',
        ),
        const SizedBox(height: RancakSpace.lg),
        for (final section in role.sections)
          Padding(
            padding: const EdgeInsets.only(bottom: RancakSpace.sm),
            child: Card(
              child: ListTile(
                leading: Icon(role.icon, color: RancakColor.primary),
                title: Text(section),
                subtitle: const Text('Belum tersedia pada fase 1'),
                trailing: const Icon(RancakIcon.lock),
              ),
            ),
          ),
      ],
    ),
  );
}
