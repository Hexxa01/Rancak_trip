import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../domain/catalog.dart';

class StatusPanel extends StatelessWidget {
  final Destination destination;
  const StatusPanel(this.destination, {super.key});
  @override
  Widget build(BuildContext context) {
    final d = destination;
    final time = d.updatedAt == null
        ? 'Waktu pembaruan belum tersedia'
        : DateFormat(
            'dd MMM yyyy, HH:mm',
            'id_ID',
          ).format(d.updatedAt!.toLocal());
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              statusLabel(d.status),
              style: Theme.of(context).textTheme.titleMedium,
            ),
            if (d.reason != null) ...[
              const SizedBox(height: 8),
              Text(d.reason!),
            ],
            const SizedBox(height: 8),
            const Text('Diperbarui manual oleh pengelola'),
            Text(time),
            if (d.estimatedReopenAt != null)
              Text(
                'Perkiraan buka: ${DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(d.estimatedReopenAt!.toLocal())}',
              ),
          ],
        ),
      ),
    );
  }
}
