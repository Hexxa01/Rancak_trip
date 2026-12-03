import 'package:flutter/material.dart';

import '../../../shared/design/components.dart';
import '../../../shared/design/theme.dart';
import '../domain/catalog.dart';

class DestinationCard extends StatelessWidget {
  const DestinationCard(this.destination, {required this.onTap, super.key});
  final Destination destination;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final d = destination;
    final text = Theme.of(context).textTheme;
    return Card(
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(RancakSpace.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Wrap(
                spacing: RancakSpace.sm,
                runSpacing: RancakSpace.xs,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  RancakTag(d.category.name, icon: RancakIcon.terrain),
                  if (d.isDemo)
                    const RancakTag(
                      'DEMO',
                      background: RancakColor.goldTint,
                      foreground: RancakColor.goldInk,
                    ),
                ],
              ),
              const SizedBox(height: RancakSpace.sm),
              Text(d.name, style: text.titleLarge),
              const SizedBox(height: RancakSpace.xs),
              Text(
                d.region.name,
                style: text.bodyMedium?.copyWith(color: RancakColor.muted),
              ),
              const SizedBox(height: RancakSpace.sm),
              Text(d.summary),
              Text(
                d.ratingCount == 0
                    ? 'Belum ada ulasan.'
                    : '${d.ratingAverage} / 5 · ${d.ratingCount} ulasan',
              ),
              const SizedBox(height: RancakSpace.md),
              OperationalStatus(d.status),
            ],
          ),
        ),
      ),
    );
  }
}

class OperationalStatus extends StatelessWidget {
  const OperationalStatus(this.status, {super.key});
  final String status;

  @override
  Widget build(BuildContext context) {
    final (icon, background, foreground) = switch (status) {
      'OPEN' => (RancakIcon.open, RancakColor.greenTint, RancakColor.primary),
      'TEMPORARILY_CLOSED' => (
        RancakIcon.closed,
        RancakColor.errorTint,
        RancakColor.error,
      ),
      'UNDER_MAINTENANCE' => (
        RancakIcon.maintenance,
        RancakColor.goldTint,
        RancakColor.goldInk,
      ),
      _ => (RancakIcon.info, RancakColor.background, RancakColor.ink),
    };
    return RancakTag(
      statusLabel(status),
      icon: icon,
      background: background,
      foreground: foreground,
    );
  }
}
