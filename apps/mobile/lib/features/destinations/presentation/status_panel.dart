import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../../shared/design/theme.dart';
import '../domain/catalog.dart';
import 'destination_card.dart';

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
        padding: const EdgeInsets.all(RancakSpace.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            OperationalStatus(d.status),
            if (d.reason != null) ...[
              const SizedBox(height: RancakSpace.sm),
              Text(d.reason!),
            ],
            const SizedBox(height: RancakSpace.sm),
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
