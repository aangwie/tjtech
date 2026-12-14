import 'package:material_ui/material_ui.dart';

import '../../core/app_info.dart';
import '../../data/app_scope.dart';
import '../../data/app_store.dart';
import '../../theme/app_colors.dart';
import '../../utils/formatters.dart';
import '../../widgets/common.dart';
import '../../widgets/customer_tile.dart';
import '../../widgets/invoice_tile.dart';
import '../../widgets/stat_card.dart';
import '../customers/customer_detail_sheet.dart';
import '../invoices/invoice_detail_sheet.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({
    super.key,
    required this.onOpenInvoices,
    required this.onOpenCustomers,
  });

  final VoidCallback onOpenInvoices;
  final VoidCallback onOpenCustomers;

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 68,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Dashboard'),
            const SizedBox(height: 2),
            Text(
              formatFullDate(store.now),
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
            onPressed: () => _refresh(context, store),
            tooltip: 'Muat ulang data',
            icon: const Icon(Icons.refresh_rounded, size: 22),
          ),
          PopupMenuButton<String>(
            tooltip: 'Akun',
            onSelected: (value) {
              if (value == 'refresh') {
                _refresh(context, store);
              } else if (value == 'about') {
                _showAbout(context);
              } else if (value == 'logout') {
                _confirmLogout(context);
              }
            },
            itemBuilder: (context) {
              final user = store.user;
              return [
                PopupMenuItem<String>(
                  enabled: false,
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 17,
                        backgroundColor: scheme.primaryContainer,
                        child: Text(
                          user?.initials ?? 'TJ',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: scheme.onPrimaryContainer,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              user?.name ?? 'Pengguna',
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            Text(
                              store.isDemo
                                  ? 'Mode demo'
                                  : '${user?.roleLabel ?? ''} • ${user?.company ?? AppInfo.company}',
                              style: TextStyle(
                                fontSize: 10.5,
                                color: scheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const PopupMenuDivider(),
                const PopupMenuItem<String>(
                  value: 'refresh',
                  child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    visualDensity: VisualDensity.compact,
                    leading: Icon(Icons.sync_rounded, size: 20),
                    title: Text('Muat ulang', style: TextStyle(fontSize: 13)),
                  ),
                ),
                const PopupMenuItem<String>(
                  value: 'about',
                  child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    visualDensity: VisualDensity.compact,
                    leading: Icon(Icons.info_outline_rounded, size: 20),
                    title: Text(
                      'Tentang aplikasi',
                      style: TextStyle(fontSize: 13),
                    ),
                  ),
                ),
                PopupMenuItem<String>(
                  value: 'logout',
                  child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    visualDensity: VisualDensity.compact,
                    leading: Icon(
                      Icons.logout_rounded,
                      size: 20,
                      color: scheme.error,
                    ),
                    title: Text(
                      'Keluar',
                      style: TextStyle(fontSize: 13, color: scheme.error),
                    ),
                  ),
                ),
              ];
            },
            child: Padding(
              padding: const EdgeInsets.only(right: 14, left: 4),
              child: CircleAvatar(
                radius: 17,
                backgroundColor: scheme.primaryContainer,
                child: Text(
                  store.user?.initials ?? 'TJ',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: scheme.onPrimaryContainer,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: store.refresh,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
          children: [
            if (store.error != null) ...[
              _SyncErrorBanner(
                message: store.error!,
                onRetry: () => _refresh(context, store),
                onDismiss: store.clearError,
              ),
              const SizedBox(height: 16),
            ],
            _RevenueHero(store: store),
            const SizedBox(height: 16),
            _StatsGrid(store: store, onOpenInvoices: onOpenInvoices),
            const SizedBox(height: 24),
            SectionHeader(
              title: 'Tagihan Terbaru',
              subtitle: 'Tagihan bulan ${formatMonthYear(store.now)}',
              actionLabel: 'Lihat semua',
              onAction: onOpenInvoices,
            ),
            const SizedBox(height: 12),
            if (store.recentInvoices.isEmpty)
              const EmptyState(
                icon: Icons.receipt_long_rounded,
                title: 'Belum ada tagihan',
                message: 'Tagihan akan muncul di sini setelah dibuat.',
              )
            else
              for (final invoice in store.recentInvoices) ...[
                InvoiceTile(
                  invoice: invoice,
                  onTap: () => showInvoiceDetailSheet(context, invoice.id),
                ),
                const SizedBox(height: 10),
              ],
            const SizedBox(height: 14),
            SectionHeader(
              title: 'Pelanggan Terbaru',
              actionLabel: 'Kelola',
              onAction: onOpenCustomers,
            ),
            const SizedBox(height: 12),
            for (final customer in store.recentCustomers) ...[
              CustomerTile(
                customer: customer,
                onTap: () => showCustomerDetailSheet(context, customer.id),
              ),
              const SizedBox(height: 10),
            ],
            const SizedBox(height: 18),
            Center(
              child: Text(
                '${AppInfo.name} • v${AppInfo.version} • '
                '${store.isDemo ? 'Mode Demo' : 'Server'}',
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

  void _showAbout(BuildContext context) {
    showDialog<void>(
      context: context,
      builder: (context) {
        final scheme = Theme.of(context).colorScheme;
        return AlertDialog(
          titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 0),
          contentPadding: const EdgeInsets.fromLTRB(24, 16, 24, 8),
          title: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: scheme.primary,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  Icons.bolt_rounded,
                  color: scheme.onPrimary,
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Text(
                  AppInfo.name,
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                AppInfo.tagline,
                style: TextStyle(
                  fontSize: 12.5,
                  color: scheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 5,
                ),
                decoration: BoxDecoration(
                  color: scheme.primaryContainer,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  'Versi ${AppInfo.version} • Build ${AppInfo.buildNumber}',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: scheme.onPrimaryContainer,
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                'Aplikasi mobile untuk memantau dashboard, data pelanggan, '
                'dan tagihan layanan internet BillNet.',
                style: TextStyle(
                  fontSize: 12.5,
                  height: 1.5,
                  color: scheme.onSurfaceVariant,
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('Tutup'),
            ),
          ],
        );
      },
    );
  }

  Future<void> _refresh(BuildContext context, AppStore store) async {
    await store.refresh();
    if (!context.mounted) return;

    final error = store.error;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(error ?? 'Data berhasil dimuat ulang.')),
    );
  }

  Future<void> _confirmLogout(BuildContext context) async {
    final store = AppScope.of(context);

    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) {
        final scheme = Theme.of(context).colorScheme;
        return AlertDialog(
          title: const Text('Keluar dari aplikasi?'),
          content: Text(
            store.isDemo
                ? 'Mode demo akan ditutup dan Anda kembali ke halaman masuk.'
                : 'Anda perlu masuk kembali untuk mengakses data BillNet.',
            style: TextStyle(
              fontSize: 13,
              height: 1.5,
              color: scheme.onSurfaceVariant,
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: const Text('Batal'),
            ),
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              style: TextButton.styleFrom(foregroundColor: scheme.error),
              child: const Text('Keluar'),
            ),
          ],
        );
      },
    );

    if (confirm == true) {
      await store.logout();
    }
  }
}

class _SyncErrorBanner extends StatelessWidget {
  const _SyncErrorBanner({
    required this.message,
    required this.onRetry,
    required this.onDismiss,
  });

  final String message;
  final VoidCallback onRetry;
  final VoidCallback onDismiss;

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
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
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
              IconButton(
                onPressed: onDismiss,
                visualDensity: VisualDensity.compact,
                tooltip: 'Tutup pesan',
                icon: Icon(Icons.close_rounded, size: 16, color: scheme.error),
              ),
            ],
          ),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: const Text('Coba lagi'),
              style: TextButton.styleFrom(
                foregroundColor: scheme.error,
                visualDensity: VisualDensity.compact,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _RevenueHero extends StatelessWidget {
  const _RevenueHero({required this.store});

  final AppStore store;

  @override
  Widget build(BuildContext context) {
    final percent = (store.collectionRate * 100).round();
    final total = store.currentMonthInvoices.length;

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(26),
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [AppColors.emerald700, AppColors.emerald500],
        ),
        boxShadow: [
          BoxShadow(
            color: AppColors.emerald600.withValues(alpha: 0.28),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Stack(
        children: [
          Positioned(
            right: -36,
            top: -46,
            child: Container(
              width: 150,
              height: 150,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.07),
              ),
            ),
          ),
          Positioned(
            right: 34,
            bottom: -62,
            child: Container(
              width: 124,
              height: 124,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                  color: Colors.white.withValues(alpha: 0.14),
                  width: 18,
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 6,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.16),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              Icons.trending_up_rounded,
                              size: 14,
                              color: Colors.white,
                            ),
                            SizedBox(width: 5),
                            Flexible(
                              child: Text(
                                'Pendapatan bulan ini',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Text(
                      '$percent%',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.5,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    formatRupiah(store.monthlyPaidAmount),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 32,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -1.2,
                      height: 1.1,
                    ),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '${store.monthlyPaidCount} dari $total tagihan lunas • '
                  'Total ${formatCompactRupiah(store.monthlyBilledAmount)}',
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.85),
                    fontSize: 11,
                  ),
                ),
                const SizedBox(height: 16),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: store.collectionRate,
                    minHeight: 6,
                    backgroundColor: Colors.white.withValues(alpha: 0.22),
                    valueColor: const AlwaysStoppedAnimation<Color>(
                      Colors.white,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _StatsGrid extends StatelessWidget {
  const _StatsGrid({required this.store, required this.onOpenInvoices});

  final AppStore store;
  final VoidCallback onOpenInvoices;

  @override
  Widget build(BuildContext context) {
    final activePercent = store.totalCustomers == 0
        ? 0
        : (store.activeCustomers / store.totalCustomers * 100).round();

    final cards = <Widget>[
      StatCard(
        label: 'Total Pelanggan',
        value: '${store.totalCustomers}',
        hint:
            '${store.activeCustomers} aktif • ${store.inactiveCustomers} nonaktif',
        icon: Icons.people_alt_rounded,
        accent: AppColors.emerald600,
      ),
      StatCard(
        label: 'Tersambung',
        value: '${store.connectedCustomers}',
        hint: store.connectionStats.isLive
            ? 'Sesi PPPoE online via Mikrotik'
            : 'Perkiraan dari status aktif pelanggan',
        icon: Icons.wifi_rounded,
        accent: AppColors.emerald500,
      ),
      StatCard(
        label: 'Putus',
        value: '${store.disconnectedCustomers}',
        hint: store.connectionStats.isLive
            ? 'Tidak ada sesi PPPoE aktif'
            : 'Perkiraan dari status nonaktif pelanggan',
        icon: Icons.wifi_off_rounded,
        accent: AppColors.rose500,
      ),
      StatCard(
        label: 'Pelanggan Aktif',
        value: '${store.activeCustomers}',
        hint: '$activePercent% dari total pelanggan',
        icon: Icons.person_rounded,
        accent: AppColors.emerald500,
      ),
      StatCard(
        label: 'Tagihan Belum Dibayar',
        value: '${store.unpaidCount}',
        hint: formatCompactRupiah(store.unpaidAmount),
        icon: Icons.receipt_long_rounded,
        accent: AppColors.rose500,
        onTap: onOpenInvoices,
      ),
      StatCard(
        label: 'Pendapatan Bulan Ini',
        value: formatCompactRupiah(store.monthlyPaidAmount),
        hint: 'Rata-rata ${formatCompactRupiah(store.averageMonthlyBill)}/bln',
        icon: Icons.payments_rounded,
        accent: AppColors.emerald700,
      ),
    ];

    return LayoutBuilder(
      builder: (context, constraints) {
        const gap = 12.0;

        Widget row(List<Widget> items) {
          return Row(
            children: [
              for (var i = 0; i < items.length; i++) ...[
                if (i > 0) const SizedBox(width: gap),
                Expanded(child: items[i]),
              ],
            ],
          );
        }

        if (constraints.maxWidth >= 720) {
          return Column(
            children: [
              row(cards.sublist(0, 3)),
              const SizedBox(height: gap),
              row(cards.sublist(3)),
            ],
          );
        }

        return Column(
          children: [
            row(cards.sublist(0, 2)),
            const SizedBox(height: gap),
            row(cards.sublist(2, 4)),
            const SizedBox(height: gap),
            row(cards.sublist(4, 6)),
          ],
        );
      },
    );
  }
}
