import 'package:flutter_riverpod/flutter_riverpod.dart';

enum AppRole {
  traveler('WISATAWAN', 'Wisatawan', ['Favorit', 'Itinerary', 'Profil']),
  pokdarwis('POKDARWIS', 'Pokdarwis', [
    'Destinasi Saya',
    'Status Operasional',
    'Histori Publikasi',
  ]),
  umkm('UMKM', 'Mitra UMKM', ['Profil Usaha', 'Katalog Informasi']),
  guide('GUIDE', 'Pemandu Wisata', ['Profil Pemandu', 'Informasi Jasa']),
  cs('CS', 'Operator CS', ['Antrean Bantuan', 'Eskalasi']),
  regionalAdmin('REGIONAL_ADMIN', 'Admin Wilayah', [
    'Ringkasan Wilayah',
    'Antrean Review',
  ]),
  superAdmin('SUPER_ADMIN', 'Super Admin', [
    'Master Data',
    'Akun dan Peran',
    'Audit',
  ]),
  auditor('AUDITOR', 'Auditor', ['Audit Baca Saja', 'Laporan Ringkas']);

  final String code, label;
  final List<String> sections;
  const AppRole(this.code, this.label, this.sections);
  static AppRole? fromCode(String? code) {
    for (final role in values) {
      if (role.code == code) {
        return role;
      }
    }
    return null;
  }
}

class AppSession {
  final bool authenticated;
  final Set<AppRole> roles;
  final AppRole? activeRole;
  const AppSession({
    this.authenticated = false,
    this.roles = const {},
    this.activeRole,
  });
  bool canAccess(AppRole? role) =>
      authenticated &&
      role != null &&
      activeRole == role &&
      roles.contains(role);
}

// Authentication and backend-issued grants are intentionally deferred to phase 2.
final sessionProvider = Provider<AppSession>((ref) => const AppSession());
String? dashboardRedirect(AppSession session, String? roleCode) =>
    session.canAccess(AppRole.fromCode(roleCode)) ? null : '/access-denied';
