import 'package:flutter/material.dart';

import 'design/components.dart';
import 'design/theme.dart';

class LoadingPanel extends StatelessWidget {
  const LoadingPanel({super.key});

  @override
  Widget build(BuildContext context) => Semantics(
    liveRegion: true,
    child: const Center(
      child: Padding(
        padding: EdgeInsets.all(RancakSpace.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: RancakSpace.md),
            Text('Memuat data…'),
          ],
        ),
      ),
    ),
  );
}

class MessagePanel extends StatelessWidget {
  final String message;
  final VoidCallback? onRetry;
  final IconData icon;
  const MessagePanel(
    this.message, {
    super.key,
    this.onRetry,
    this.icon = RancakIcon.info,
  });

  @override
  Widget build(BuildContext context) {
    final isError = onRetry != null;
    return Semantics(
      liveRegion: true,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Padding(
            padding: const EdgeInsets.all(RancakSpace.lg),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  isError ? RancakIcon.error : icon,
                  color: isError ? RancakColor.error : RancakColor.primary,
                  size: 32,
                ),
                const SizedBox(height: RancakSpace.sm),
                Text(message, textAlign: TextAlign.center),
                if (onRetry != null) ...[
                  const SizedBox(height: RancakSpace.md),
                  RancakButton(
                    label: 'Coba lagi',
                    icon: RancakIcon.retry,
                    onPressed: onRetry,
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class EmptyPanel extends StatelessWidget {
  const EmptyPanel(this.message, {this.icon = RancakIcon.empty, super.key});
  final String message;
  final IconData icon;

  @override
  Widget build(BuildContext context) => MessagePanel(message, icon: icon);
}
