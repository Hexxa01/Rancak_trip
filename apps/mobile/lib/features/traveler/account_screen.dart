import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';
import '../../shared/design/theme.dart';
import 'traveler_api.dart';

typedef Submit = Future<void> Function(Json);

typedef AccountField = ({
  String key,
  String label,
  TextInputType? keyboard,
  bool secret,
  String? initial,
});

AccountField accountField(
  String key,
  String label, {
  TextInputType? keyboard,
  bool secret = false,
  String? initial,
}) => (
  key: key,
  label: label,
  keyboard: keyboard,
  secret: secret,
  initial: initial,
);

class TravelerAction extends StatefulWidget {
  const TravelerAction({
    required this.label,
    required this.submit,
    this.fields = const [],
    super.key,
  });
  final String label;
  final List<AccountField> fields;
  final Submit submit;

  @override
  State<TravelerAction> createState() => _TravelerActionState();
}

class _TravelerActionState extends State<TravelerAction> {
  final form = GlobalKey<FormState>();
  final values = <String, dynamic>{};
  bool busy = false;
  String? error;

  Future<void> submit() async {
    if (busy || !form.currentState!.validate()) return;
    form.currentState!.save();
    setState(() {
      busy = true;
      error = null;
    });
    try {
      await widget.submit(Map.of(values));
    } catch (e) {
      if (mounted) {
        setState(
          () => error = e is TravelerError
              ? e.message
              : 'Tindakan gagal. Coba lagi.',
        );
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Form(
    key: form,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (final field in widget.fields) ...[
          TextFormField(
            initialValue: field.initial,
            obscureText: field.secret,
            autocorrect: !field.secret,
            enableSuggestions: !field.secret,
            keyboardType: field.keyboard,
            enabled: !busy,
            decoration: InputDecoration(labelText: field.label),
            validator: (value) =>
                value == null || value.trim().isEmpty ? 'Wajib diisi.' : null,
            onSaved: (value) =>
                values[field.key] = field.secret ? value : value?.trim(),
          ),
          const SizedBox(height: RancakSpace.md),
        ],
        if (error case final message?)
          Semantics(
            liveRegion: true,
            child: Text(
              message,
              style: const TextStyle(color: RancakColor.error),
            ),
          ),
        RancakButton(
          label: busy ? 'Memproses…' : widget.label,
          onPressed: busy ? null : submit,
        ),
      ],
    ),
  );
}

class AccountScreen extends ConsumerWidget {
  const AccountScreen(this.mode, {super.key});
  final String mode;

  static const labels = {
    'login': 'Masuk',
    'register': 'Daftar',
    'forgot-password': 'Lupa sandi',
    'reset-password': 'Atur ulang sandi',
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = labels[mode]!;
    final register = mode == 'register';
    final reset = mode == 'reset-password';
    final forgot = mode == 'forgot-password';
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: RancakPageList(
        children: [
          TravelerAction(
            key: ValueKey(mode),
            label: title,
            fields: [
              if (register) accountField('name', 'Nama'),
              accountField(
                'email',
                'Email',
                keyboard: TextInputType.emailAddress,
              ),
              if (reset) accountField('code', 'Kode dari email'),
              if (!forgot) accountField('password', 'Sandi', secret: true),
              if (register || reset)
                accountField(
                  'password_confirmation',
                  'Ulangi sandi',
                  secret: true,
                ),
            ],
            submit: (values) async {
              await ref
                  .read(accountProvider.notifier)
                  .action(
                    mode,
                    values,
                    guest: true,
                    updateAccount: !forgot && !reset,
                  );
              if (!context.mounted) return;
              if (forgot || reset) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(
                      forgot
                          ? 'Jika akun tersedia, petunjuk akan dikirim.'
                          : 'Sandi diperbarui. Silakan masuk.',
                    ),
                  ),
                );
              }
              final reviewId = int.tryParse(
                GoRouterState.of(context).uri.queryParameters['ulasan'] ?? '',
              );
              context.go(
                forgot
                    ? '/akun/reset-password'
                    : reset
                    ? '/akun/login'
                    : mode == 'login' && reviewId != null && reviewId > 0
                    ? '/ulasan/$reviewId'
                    : '/profil',
              );
            },
          ),
          const SizedBox(height: RancakSpace.lg),
          for (final entry in labels.entries)
            if (entry.key != mode)
              RancakButton(
                label: entry.value,
                outlined: true,
                onPressed: () => context.go('/akun/${entry.key}'),
              ),
          RancakButton(
            label: 'Lanjut sebagai Tamu',
            outlined: true,
            onPressed: () => context.go('/'),
          ),
        ],
      ),
    );
  }
}

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final account = ref.watch(accountProvider);
    final actions = ref.read(accountProvider.notifier);
    return Scaffold(
      appBar: AppBar(title: const Text('Profil')),
      body: account.when(
        loading: () => const LoadingPanel(),
        error: (_, _) => MessagePanel(
          'Sesi belum dapat dipulihkan.',
          onRetry: () => ref.invalidate(accountProvider),
        ),
        data: (user) => RancakPageList(
          children: [
            if (user == null)
              RancakButton(
                label: 'Masuk',
                onPressed: () => context.go('/akun/login'),
              )
            else ...[
              RancakButton(
                label: 'Notifikasi akun',
                outlined: true,
                onPressed: () => context.push('/mitra/notifikasi'),
              ),
              Text(user.email, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: RancakSpace.lg),
              TravelerAction(
                key: ValueKey(user.name),
                label: 'Simpan profil',
                fields: [accountField('name', 'Nama', initial: user.name)],
                submit: (values) async {
                  await actions.action(
                    'me',
                    values,
                    method: 'PATCH',
                    updateAccount: true,
                  );
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Profil disimpan.')),
                    );
                  }
                },
              ),
              const SizedBox(height: RancakSpace.lg),
              if (!user.verified) ...[
                Text(
                  'Verifikasi email',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                TravelerAction(
                  label: 'Verifikasi',
                  fields: [accountField('code', 'Kode dari email')],
                  submit: (values) => actions.action(
                    'verify-email',
                    values,
                    updateAccount: true,
                  ),
                ),
                TravelerAction(
                  label: 'Kirim ulang kode',
                  submit: (_) async {
                    await actions.action('send-verification', {});
                    if (context.mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Kode baru diminta.')),
                      );
                    }
                  },
                ),
              ] else ...[
                Text('Peran aktif: ${user.role ?? 'Belum dipilih'}'),
                if (user.role == 'WISATAWAN' &&
                    !user.roles.any((r) => r['code'] == 'POKDARWIS'))
                  RancakButton(
                    label: 'Daftar Pokdarwis',
                    onPressed: () => context.push('/mitra/daftar'),
                  ),
                if (user.role == 'POKDARWIS')
                  RancakButton(
                    label: 'Dashboard Pokdarwis',
                    onPressed: () => context.push('/mitra/kelola'),
                  ),
                if (user.role == 'SUPER_ADMIN')
                  RancakButton(
                    label: 'Moderasi',
                    onPressed: () => context.push('/mitra/moderasi'),
                  ),
                if (user.role == 'WISATAWAN' &&
                    !user.roles.any((r) => r['code'] == 'UMKM'))
                  RancakButton(
                    label: 'Daftar UMKM',
                    onPressed: () => context.push('/usaha/daftar'),
                  ),
                if (user.role == 'UMKM')
                  RancakButton(
                    label: 'Usaha saya',
                    onPressed: () => context.push('/usaha/kelola'),
                  ),
                for (final role in user.roles)
                  if (role['code'] != user.role ||
                      role['code'] == 'SUPER_ADMIN')
                    TravelerAction(
                      key: ValueKey(role['code']),
                      label: 'Aktifkan ${role['name']}',
                      fields: [
                        if (role['code'] == 'SUPER_ADMIN')
                          accountField(
                            'mfa_code',
                            'Kode autentikator',
                            keyboard: TextInputType.number,
                          ),
                      ],
                      submit: (values) => actions.action('select-role', {
                        ...values,
                        'role': role['code'],
                      }, updateAccount: true),
                    ),
              ],
              const SizedBox(height: RancakSpace.lg),
              TravelerAction(
                label: 'Perbarui sesi',
                fields: [
                  accountField(
                    'password',
                    'Sandi untuk memperbarui sesi',
                    secret: true,
                  ),
                ],
                submit: (values) async {
                  await actions.action('renew', values, updateAccount: true);
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Sesi diperbarui.')),
                    );
                  }
                },
              ),
              TravelerAction(
                label: 'Keluar',
                submit: (_) async {
                  await actions.logout();
                  if (context.mounted) context.go('/');
                },
              ),
            ],
          ],
        ),
      ),
      bottomNavigationBar: const GuestNavigation(4),
    );
  }
}
