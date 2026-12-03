import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

Future<void> openLocationMap(
  BuildContext context,
  String apiBase, {
  bool pick = false,
  Object? latitude,
  Object? longitude,
}) async {
  final url = Uri.parse(apiBase)
      .resolve('/wisata/peta')
      .replace(
        queryParameters: {
          if (pick) 'mode': 'pilih',
          if (latitude != null && longitude != null) 'lat': latitude.toString(),
          if (latitude != null && longitude != null)
            'lng': longitude.toString(),
        },
      );
  try {
    if (await launchUrl(url, mode: LaunchMode.externalApplication)) return;
  } catch (_) {
    // Pengisian koordinat manual tetap tersedia.
  }
  if (context.mounted) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(const SnackBar(content: Text('Peta belum dapat dibuka.')));
  }
}
