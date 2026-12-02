import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/traveler/traveler_api.dart';

import 'theme.dart';

class RancakButton extends StatelessWidget {
  const RancakButton({
    required this.label,
    required this.onPressed,
    this.icon,
    this.outlined = false,
    super.key,
  });

  final String label;
  final VoidCallback? onPressed;
  final IconData? icon;
  final bool outlined;

  @override
  Widget build(BuildContext context) {
    final content = Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (icon case final symbol?) ...[
          Icon(symbol, size: 18),
          const SizedBox(width: RancakSpace.sm),
        ],
        Flexible(child: Text(label, textAlign: TextAlign.center)),
      ],
    );
    return outlined
        ? OutlinedButton(onPressed: onPressed, child: content)
        : FilledButton(onPressed: onPressed, child: content);
  }
}

class RancakTag extends StatelessWidget {
  const RancakTag(
    this.label, {
    this.icon,
    this.background = RancakColor.greenTint,
    this.foreground = RancakColor.ink,
    super.key,
  });

  final String label;
  final IconData? icon;
  final Color background;
  final Color foreground;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: background,
      borderRadius: RancakRadius.pill,
    ),
    child: Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: RancakSpace.md,
        vertical: RancakSpace.xs,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon case final symbol?) ...[
            Icon(symbol, size: 16, color: foreground),
            const SizedBox(width: RancakSpace.xs),
          ],
          Flexible(
            child: Text(
              label,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                color: foreground,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    ),
  );
}

class RancakSearchField extends StatelessWidget {
  const RancakSearchField({
    required this.controller,
    required this.onSearch,
    super.key,
  });
  final TextEditingController controller;
  final ValueChanged<String> onSearch;

  @override
  Widget build(BuildContext context) => TextField(
    controller: controller,
    maxLength: 120,
    decoration: InputDecoration(
      labelText: 'Cari nama destinasi',
      counterText: '',
      prefixIcon: const Icon(RancakIcon.search),
      suffixIcon: IconButton(
        tooltip: 'Cari',
        onPressed: () => onSearch(controller.text),
        icon: const Icon(RancakIcon.arrow),
      ),
    ),
    textInputAction: TextInputAction.search,
    onSubmitted: onSearch,
  );
}

class RancakSelect<T> extends StatelessWidget {
  const RancakSelect({
    required this.label,
    required this.value,
    required this.items,
    required this.onChanged,
    super.key,
  });
  final String label;
  final T? value;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?> onChanged;

  @override
  Widget build(BuildContext context) => DropdownButtonFormField<T>(
    initialValue: value,
    isExpanded: true,
    decoration: InputDecoration(labelText: label),
    items: items,
    onChanged: onChanged,
  );
}

class RancakPageList extends StatelessWidget {
  const RancakPageList({required this.children, super.key});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => SafeArea(
    top: false,
    child: LayoutBuilder(
      builder: (context, constraints) {
        final gutter = constraints.maxWidth >= RancakSpace.wide
            ? RancakSpace.xl
            : RancakSpace.lg;
        final centered = (constraints.maxWidth - RancakSpace.contentWidth) / 2;
        return ListView(
          padding: EdgeInsets.fromLTRB(
            centered > gutter ? centered : gutter,
            RancakSpace.lg,
            centered > gutter ? centered : gutter,
            RancakSpace.xl,
          ),
          children: children,
        );
      },
    ),
  );
}

class GuestNavigation extends ConsumerWidget {
  const GuestNavigation(this.selectedIndex, {super.key});
  final int selectedIndex;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final account = ref.watch(accountProvider).value;
    final traveler = account?.role == 'WISATAWAN';
    final paths = [
      '/',
      '/explore',
      if (traveler) ...['/perjalanan', '/favorit'],
      '/profil',
    ];
    return NavigationBar(
      selectedIndex: traveler
          ? selectedIndex
          : selectedIndex > 1
          ? 2
          : selectedIndex,
      labelBehavior: traveler
          ? NavigationDestinationLabelBehavior.onlyShowSelected
          : null,
      onDestinationSelected: (index) => context.go(paths[index]),
      destinations: [
        const NavigationDestination(
          icon: Icon(RancakIcon.home),
          selectedIcon: Icon(Icons.home),
          label: 'Beranda',
        ),
        NavigationDestination(
          icon: const Icon(RancakIcon.explore),
          selectedIcon: const Icon(Icons.explore),
          label: traveler ? 'Eksplorasi' : 'Jelajah',
        ),
        if (traveler) ...const [
          NavigationDestination(
            icon: Icon(Icons.event_note_outlined),
            label: 'Trip Planner',
          ),
          NavigationDestination(
            icon: Icon(Icons.favorite_border),
            label: 'Favorit',
          ),
        ],
        NavigationDestination(
          icon: const Icon(Icons.person_outline),
          label: account == null ? 'Masuk' : 'Profil',
        ),
      ],
    );
  }
}
