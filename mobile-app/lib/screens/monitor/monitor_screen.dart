import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../core/app_info.dart';
import '../../data/api_client.dart';
import '../../data/app_scope.dart';
import '../../data/app_store.dart';
import '../../models/monitor_data.dart';
import '../../theme/app_colors.dart';
import '../../utils/formatters.dart';
import '../../widgets/monitor_tile.dart';
import '../../widgets/stat_card.dart';
import 'dhcp_leases_screen.dart';
import 'pppoe_monitor_screen.dart';
import 'simple_queues_screen.dart';
import 'static_users_screen.dart';

/// Pusat menu Monitor: PPPoE, DHCP Leases, Static User, dan Simple Queue.
class MonitorScreen extends StatefulWidget {
  const MonitorScreen({super.key});

  @override
  State<MonitorScreen> createState() => _MonitorScreenState();
}

class _MonitorScreenState extends State<MonitorScreen> {
  static const Duration _refreshInterval = Duration(seconds: 15);

  MonitorOverview _overview = MonitorOverview.empty;
  bool _loading = true;
  String? _error;
  DateTime? _updatedAt;
  Timer? _timer;
  bool _started = false;
  late AppStore _store;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_started) return;
    _started = true;
    _store = AppScope.of(context);
    _load();
    _timer = Timer.periodic(_refreshInterval, (_) => _load(silent: true));
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }

    try {
      final overview = await _store.monitorOverview();
      if (!mounted) return;

      setState(() {
        _overview = overview;
        _updatedAt = overview.updatedAt ?? DateTime.now();
        _error = null;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Tidak dapat memuat ringkasan monitor.';
        _loading = false;
      });
    }
  }

  Future<void> _open(Widget screen) async {
    await Navigator.of(context)
        .push(MaterialPageRoute<void>(builder: (_) => screen));
    if (!mounted) return;
    await _load(silent: true);
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 68,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Monitor'),
            const SizedBox(height: 2),
            Text(
              'Jaringan, perangkat, dan bandwidth',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w400,
                color: scheme.onSurfaceVariant,
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            onPressed: () => _load(),
            tooltip: 'Muat ulang data',
            icon: const Icon(Icons.refresh_rounded, size: 22),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _load(silent: true),
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
          children: [
            if (_error != null) ...[
              _ErrorBanner(message: _error!, onRetry: () => _load()),
              const SizedBox(height: 14),
            ],
            _RouterStatusCard(
              connected: _overview.routerConnected,
              loading: _loading,
              updatedAt: _updatedAt,
            ),
            const SizedBox(height: 20),
            const SectionHeader(
              title: 'Pemantauan Jaringan',
              subtitle: 'Data langsung dari Mikrotik melalui server',
            ),
            const SizedBox(height: 12),
            MonitorTile(
              title: 'PPPoE Monitoring',
              subtitle: 'Sesi pelanggan yang sedang online beserta trafiknya.',
              icon: Icons.wifi_rounded,
              count: _overview.pppoeActive,
              accent: AppColors.emerald600,
              onTap: () => _open(const PppoeMonitorScreen()),
            ),
            const SizedBox(height: 10),
            MonitorTile(
              title: 'DHCP Leases',
              subtitle: 'Alamat IP yang dipinjamkan DHCP server ke perangkat.',
              icon: Icons.lan_rounded,
              count: _overview.dhcpLeases,
              accent: AppColors.zinc500,
              onTap: () => _open(const DhcpLeasesScreen()),
            ),
            const SizedBox(height: 10),
            MonitorTile(
              title: 'Static User',
              subtitle: 'Daftar user hotspot terdaftar di router.',
              icon: Icons.person_pin_rounded,
              count: _overview.staticUsers,
              accent: AppColors.emerald500,
              onTap: () => _open(const StaticUsersScreen()),
            ),
            const SizedBox(height: 10),
            MonitorTile(
              title: 'Simple Queue',
              subtitle: 'Limitasi bandwidth dan trafik realtime per user.',
              icon: Icons.speed_rounded,
              count: _overview.simpleQueues,
              accent: AppColors.emerald700,
              onTap: () => _open(const SimpleQueuesScreen()),
            ),
            const SizedBox(height: 20),
            Center(
              child: Text(
                'Pembaruan otomatis tiap 15 detik • ${AppInfo.name} '
                'v${AppInfo.version}',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 10.5,
                  color: scheme.onSurfaceVariant.withValues(alpha: 0.8),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _RouterStatusCard extends StatelessWidget {
  const _RouterStatusCard({
    required this.connected,
    required this.loading,
    required this.updatedAt,
  });

  final bool connected;
  final bool loading;
  final DateTime? updatedAt;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final accent = connected ? AppColors.emerald600 : AppColors.rose500;
    final background = connected
        ? (Theme.of(context).brightness == Brightness.dark
              ? scheme.surfaceContainerLow
              : AppColors.emerald50)
        : AppColors.rose50;
    final border = connected ? AppColors.emerald100 : AppColors.rose100;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: border),
      ),
      child: Row(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: scheme.surface,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Icon(
              connected ? Icons.router_rounded : Icons.router_outlined,
              size: 24,
              color: accent,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  loading
                      ? 'Menghubungkan ke router...'
                      : connected
                      ? 'Router terhubung'
                      : 'Router tidak terhubung',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.2,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  connected
                      ? 'Data monitor dibaca langsung dari Mikrotik.'
                      : 'Periksa koneksi VPN atau konfigurasi Mikrotik.',
                  style: TextStyle(
                    fontSize: 11,
                    height: 1.35,
                    color: scheme.onSurfaceVariant,
                  ),
                ),
                if (updatedAt != null) ...[
                  const SizedBox(height: 4),
                  Text(
                    'Diperbarui ${formatClock(updatedAt!)}',
                    style: TextStyle(
                      fontSize: 10,
                      color: scheme.onSurfaceVariant.withValues(alpha: 0.85),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(
              color: connected ? AppColors.emerald500 : AppColors.rose500,
              shape: BoxShape.circle,
            ),
          ),
        ],
      ),
    );
  }
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.fromLTRB(14, 12, 8, 12),
      decoration: BoxDecoration(
        color: scheme.errorContainer,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: scheme.error.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.cloud_off_rounded, size: 18, color: scheme.error),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 11.5,
                height: 1.4,
                color: scheme.onErrorContainer,
              ),
            ),
          ),
          TextButton(
            onPressed: onRetry,
            style: TextButton.styleFrom(
              foregroundColor: scheme.error,
              visualDensity: VisualDensity.compact,
            ),
            child: const Text('Coba lagi'),
          ),
        ],
      ),
    );
  }
}
