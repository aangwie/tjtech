import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';

/// Inisial pelanggan pada lingkaran berwarna.
class InitialsAvatar extends StatelessWidget {
  const InitialsAvatar({
    super.key,
    required this.name,
    this.size = 48,
    this.active = true,
  });

  final String name;
  final double size;
  final bool active;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final background = active
        ? scheme.primaryContainer
        : scheme.surfaceContainerHigh;
    final foreground = active
        ? scheme.onPrimaryContainer
        : scheme.onSurfaceVariant;

    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(color: background, shape: BoxShape.circle),
      alignment: Alignment.center,
      child: Text(
        _initials(name),
        style: TextStyle(
          color: foreground,
          fontWeight: FontWeight.w700,
          fontSize: size * 0.34,
          letterSpacing: 0.2,
        ),
      ),
    );
  }

  static String _initials(String name) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty)
        .toList();
    if (parts.isEmpty) return '?';
    if (parts.length == 1) return parts.first[0].toUpperCase();
    return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
  }
}

/// Badge status pelanggan aktif / nonaktif.
class ActiveBadge extends StatelessWidget {
  const ActiveBadge({super.key, required this.isActive, this.compact = false});

  final bool isActive;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final background = isActive
        ? scheme.primaryContainer
        : scheme.surfaceContainerHigh;
    final foreground = isActive
        ? scheme.onPrimaryContainer
        : scheme.onSurfaceVariant;

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: compact ? 8 : 10,
        vertical: compact ? 3 : 5,
      ),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        isActive ? 'Aktif' : 'Nonaktif',
        style: TextStyle(
          color: foreground,
          fontWeight: FontWeight.w700,
          fontSize: compact ? 10 : 11,
        ),
      ),
    );
  }
}

/// Badge status tagihan (Lunas / Belum dibayar / Terlambat).
class InvoiceBadge extends StatelessWidget {
  const InvoiceBadge({
    super.key,
    required this.isPaid,
    this.isOverdue = false,
    this.compact = false,
  });

  final bool isPaid;
  final bool isOverdue;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    late final Color background;
    late final Color foreground;
    late final String label;

    if (isPaid) {
      background = scheme.primaryContainer;
      foreground = scheme.onPrimaryContainer;
      label = 'Lunas';
    } else if (isOverdue) {
      background = AppColors.rose100;
      foreground = AppColors.rose700;
      label = 'Terlambat';
    } else {
      background = scheme.surfaceContainerHigh;
      foreground = scheme.onSurfaceVariant;
      label = 'Belum dibayar';
    }

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: compact ? 8 : 10,
        vertical: compact ? 3 : 5,
      ),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: foreground,
          fontWeight: FontWeight.w700,
          fontSize: compact ? 10 : 11,
        ),
      ),
    );
  }
}
