import 'package:material_ui/material_ui.dart';

import '../models/monitor_data.dart';
import '../theme/app_colors.dart';
import '../utils/formatters.dart';

/// Kerangka kartu baris untuk seluruh daftar monitor.
class _MonitorCard extends StatelessWidget {
  const _MonitorCard({
    required this.icon,
    required this.accent,
    required this.title,
    this.subtitle,
    this.footer,
    this.trailing,
  });

  final IconData icon;
  final Color accent;
  final Widget title;
  final Widget? subtitle;
  final Widget? footer;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Material(
      color: scheme.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: scheme.outlineVariant),
      ),
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 12, 14, 12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: accent.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, size: 20, color: accent),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  title,
                  if (subtitle != null) ...[
                    const SizedBox(height: 3),
                    subtitle!,
                  ],
                  if (footer != null) ...[const SizedBox(height: 4), footer!],
                ],
              ),
            ),
            if (trailing != null) ...[const SizedBox(width: 10), trailing!],
          ],
        ),
      ),
    );
  }
}

/// Satu sesi PPPoE yang sedang online.
class PppoeSessionTile extends StatelessWidget {
  const PppoeSessionTile({super.key, required this.session});

  final PppoeSession session;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final title = session.customerName.isEmpty
        ? session.name
        : session.customerName;

    return _MonitorCard(
      icon: Icons.wifi_rounded,
      accent: session.isOnline ? AppColors.emerald600 : AppColors.zinc400,
      title: Text(
        title,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          letterSpacing: -0.2,
        ),
      ),
      subtitle: Text(
        '${session.name} • ${session.address.isEmpty ? '-' : session.address}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 11.5,
          fontFamily: 'monospace',
          color: scheme.onSurfaceVariant,
        ),
      ),
      footer: Text(
        session.isOnline
            ? 'Uptime ${session.uptime.isEmpty ? '-' : session.uptime}'
                  '${session.profile.isEmpty ? '' : ' • ${session.profile}'}'
            : 'Belum tersambung'
                  '${session.profile.isEmpty ? '' : ' • ${session.profile}'}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(fontSize: 10.5, color: scheme.onSurfaceVariant),
      ),
      trailing: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          _StatusPill(
            label: session.isOnline ? 'Online' : 'Offline',
            positive: session.isOnline,
          ),
          const SizedBox(height: 5),
          _TrafficText(
            icon: Icons.arrow_downward_rounded,
            value: formatBytes(session.bytesIn),
            color: AppColors.emerald600,
          ),
          const SizedBox(height: 3),
          _TrafficText(
            icon: Icons.arrow_upward_rounded,
            value: formatBytes(session.bytesOut),
            color: AppColors.rose500,
          ),
        ],
      ),
    );
  }
}

/// Satu DHCP lease.
class DhcpLeaseTile extends StatelessWidget {
  const DhcpLeaseTile({super.key, required this.lease});

  final DhcpLease lease;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return _MonitorCard(
      icon: Icons.lan_rounded,
      accent: AppColors.zinc500,
      title: Text(
        lease.address.isEmpty ? '-' : lease.address,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(
          fontSize: 13.5,
          fontWeight: FontWeight.w700,
          fontFamily: 'monospace',
        ),
      ),
      subtitle: Text(
        '${lease.macAddress.isEmpty ? '-' : lease.macAddress}'
        '${lease.hostName.isEmpty ? '' : ' • ${lease.hostName}'}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 11,
          fontFamily: 'monospace',
          color: scheme.onSurfaceVariant,
        ),
      ),
      footer: Text(
        lease.expiresAfter.isEmpty
            ? 'Expires -'
            : 'Expires ${lease.expiresAfter}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(fontSize: 10.5, color: scheme.onSurfaceVariant),
      ),
      trailing: _StatusPill(
        label: lease.status.isEmpty ? 'unknown' : lease.status,
        positive: lease.isBound,
      ),
    );
  }
}

/// Satu static user hotspot.
class HotspotUserTile extends StatelessWidget {
  const HotspotUserTile({super.key, required this.user});

  final HotspotUser user;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return _MonitorCard(
      icon: Icons.person_pin_rounded,
      accent: AppColors.emerald500,
      title: Text(
        user.name.isEmpty ? '-' : user.name,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          letterSpacing: -0.2,
        ),
      ),
      subtitle: Row(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
            decoration: BoxDecoration(
              color: scheme.surfaceContainerHigh,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Text(
              user.profile.isEmpty ? '-' : user.profile,
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: scheme.onSurfaceVariant,
              ),
            ),
          ),
          if (user.comment.isNotEmpty) ...[
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                user.comment,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 10.5,
                  color: scheme.onSurfaceVariant,
                ),
              ),
            ),
          ],
        ],
      ),
      footer: Text(
        'Uptime ${user.uptime.isEmpty ? '0' : user.uptime}',
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(fontSize: 10.5, color: scheme.onSurfaceVariant),
      ),
      trailing: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          _TrafficText(
            icon: Icons.arrow_downward_rounded,
            value: formatBytes(user.bytesIn),
            color: AppColors.emerald600,
          ),
          const SizedBox(height: 4),
          _TrafficText(
            icon: Icons.arrow_upward_rounded,
            value: formatBytes(user.bytesOut),
            color: AppColors.rose500,
          ),
        ],
      ),
    );
  }
}

/// Satu simple queue dengan trafik realtime.
class SimpleQueueTile extends StatelessWidget {
  const SimpleQueueTile({super.key, required this.queue});

  final SimpleQueue queue;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return _MonitorCard(
      icon: Icons.speed_rounded,
      accent: AppColors.emerald700,
      title: Text(
        queue.name.isEmpty ? '-' : queue.name,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          letterSpacing: -0.2,
        ),
      ),
      subtitle: Text(
        queue.target.isEmpty ? '-' : queue.target,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 11,
          fontFamily: 'monospace',
          color: scheme.onSurfaceVariant,
        ),
      ),
      footer: Wrap(
        spacing: 6,
        runSpacing: 4,
        children: [
          _RateChip(
            icon: Icons.arrow_upward_rounded,
            label: formatBits(queue.rateUp),
            color: AppColors.rose500,
          ),
          _RateChip(
            icon: Icons.arrow_downward_rounded,
            label: formatBits(queue.rateDown),
            color: AppColors.emerald600,
          ),
        ],
      ),
      trailing: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Text(
            formatBits(queue.rateTotal),
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 4),
          Text(
            queue.maxLimit.isEmpty ? '-' : queue.maxLimit,
            style: TextStyle(
              fontSize: 10,
              fontFamily: 'monospace',
              color: scheme.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }
}

class _TrafficText extends StatelessWidget {
  const _TrafficText({
    required this.icon,
    required this.value,
    required this.color,
  });

  final IconData icon;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 11, color: color),
        const SizedBox(width: 2),
        Text(
          value,
          style: TextStyle(
            fontSize: 10.5,
            fontWeight: FontWeight.w600,
            color: color,
          ),
        ),
      ],
    );
  }
}

class _RateChip extends StatelessWidget {
  const _RateChip({
    required this.icon,
    required this.label,
    required this.color,
  });

  final IconData icon;
  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 11, color: color),
          const SizedBox(width: 2),
          Text(
            label,
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}

class _StatusPill extends StatelessWidget {
  const _StatusPill({required this.label, required this.positive});

  final String label;
  final bool positive;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final background = positive
        ? scheme.primaryContainer
        : scheme.surfaceContainerHigh;
    final foreground = positive
        ? scheme.onPrimaryContainer
        : scheme.onSurfaceVariant;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: foreground,
        ),
      ),
    );
  }
}
