import 'package:flutter/material.dart';

abstract final class RancakColor {
  static const primary = Color(0xFF176B4D);
  static const background = Color(0xFFF7F4EC);
  static const accent = Color(0xFFD9A441);
  static const ink = Color(0xFF22312D);
  static const muted = Color(0xFF52615B);
  static const surface = Color(0xFFFFFDF7);
  static const line = Color(0xFFDADDD1);
  static const greenTint = Color(0xFFDCECE2);
  static const goldTint = Color(0xFFF7E9C5);
  static const goldInk = Color(0xFF674601);
  static const error = Color(0xFF9D332A);
  static const errorTint = Color(0xFFFCE5E0);
}

abstract final class RancakSpace {
  static const xs = 4.0;
  static const sm = 8.0;
  static const md = 12.0;
  static const lg = 16.0;
  static const xl = 24.0;
  static const xxl = 32.0;
  static const tap = 48.0;
  static const contentWidth = 760.0;
  static const wide = 600.0;
}

abstract final class RancakRadius {
  static const control = BorderRadius.all(Radius.circular(12));
  static const card = BorderRadius.all(Radius.circular(20));
  static const hero = BorderRadius.all(Radius.circular(28));
  static const pill = BorderRadius.all(Radius.circular(100));
}

abstract final class RancakIcon {
  static const home = Icons.home_outlined;
  static const explore = Icons.explore_outlined;
  static const terrain = Icons.landscape_outlined;
  static const place = Icons.location_on_outlined;
  static const search = Icons.search;
  static const arrow = Icons.arrow_forward;
  static const next = Icons.chevron_right;
  static const back = Icons.arrow_back;
  static const info = Icons.info_outline;
  static const error = Icons.error_outline;
  static const retry = Icons.refresh;
  static const empty = Icons.search_off;
  static const gallery = Icons.photo_library_outlined;
  static const time = Icons.schedule_outlined;
  static const map = Icons.map_outlined;
  static const open = Icons.check_circle_outline;
  static const closed = Icons.do_not_disturb_on_outlined;
  static const maintenance = Icons.build_outlined;
  static const lock = Icons.lock_outline;
}

ThemeData rancakTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: RancakColor.primary).copyWith(
    primary: RancakColor.primary,
    onPrimary: Colors.white,
    primaryContainer: RancakColor.greenTint,
    onPrimaryContainer: RancakColor.ink,
    tertiary: RancakColor.accent,
    onTertiary: RancakColor.ink,
    surface: RancakColor.surface,
    onSurface: RancakColor.ink,
    onSurfaceVariant: RancakColor.muted,
    outline: RancakColor.muted,
    outlineVariant: RancakColor.line,
    error: RancakColor.error,
    errorContainer: RancakColor.errorTint,
    onErrorContainer: RancakColor.error,
  );
  final base = ThemeData(
    useMaterial3: true,
    fontFamily: 'Plus Jakarta Sans',
    visualDensity: VisualDensity.standard,
    materialTapTargetSize: MaterialTapTargetSize.padded,
    colorScheme: scheme,
    scaffoldBackgroundColor: RancakColor.background,
  );
  const buttonShape = RoundedRectangleBorder(
    borderRadius: RancakRadius.control,
  );
  const border = OutlineInputBorder(borderRadius: RancakRadius.control);
  final text = base.textTheme.apply(
    bodyColor: RancakColor.ink,
    displayColor: RancakColor.ink,
  );

  return base.copyWith(
    textTheme: text.copyWith(
      headlineLarge: text.headlineLarge?.copyWith(
        fontSize: 34,
        height: 1.2,
        fontWeight: FontWeight.w700,
      ),
      headlineMedium: text.headlineMedium?.copyWith(
        fontSize: 28,
        height: 1.24,
        fontWeight: FontWeight.w700,
      ),
      titleLarge: text.titleLarge?.copyWith(
        fontSize: 20,
        fontWeight: FontWeight.w700,
      ),
      titleMedium: text.titleMedium?.copyWith(fontWeight: FontWeight.w600),
      bodyMedium: text.bodyMedium?.copyWith(height: 1.5),
      bodyLarge: text.bodyLarge?.copyWith(height: 1.5),
      labelLarge: text.labelLarge?.copyWith(fontWeight: FontWeight.w700),
    ),
    appBarTheme: const AppBarTheme(
      backgroundColor: RancakColor.background,
      foregroundColor: RancakColor.ink,
      centerTitle: false,
    ),
    cardTheme: const CardThemeData(
      color: RancakColor.surface,
      elevation: 0,
      margin: EdgeInsets.zero,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: RancakRadius.card,
        side: BorderSide(color: RancakColor.line),
      ),
    ),
    inputDecorationTheme: const InputDecorationTheme(
      filled: true,
      fillColor: RancakColor.surface,
      border: border,
      enabledBorder: OutlineInputBorder(
        borderRadius: RancakRadius.control,
        borderSide: BorderSide(color: RancakColor.muted),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: RancakRadius.control,
        borderSide: BorderSide(color: RancakColor.primary, width: 2),
      ),
      contentPadding: EdgeInsets.symmetric(
        horizontal: RancakSpace.lg,
        vertical: RancakSpace.md,
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(0, RancakSpace.tap),
        shape: buttonShape,
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(0, RancakSpace.tap),
        shape: buttonShape,
      ),
    ),
    iconButtonTheme: IconButtonThemeData(
      style: IconButton.styleFrom(
        minimumSize: const Size.square(RancakSpace.tap),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      backgroundColor: RancakColor.surface,
      indicatorColor: RancakColor.greenTint,
      elevation: 0,
    ),
    chipTheme: base.chipTheme.copyWith(shape: buttonShape),
  );
}
