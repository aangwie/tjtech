import 'package:material_ui/material_ui.dart';

import '../../data/api_client.dart';
import '../../data/app_scope.dart';
import '../../models/invoice.dart';
import '../../theme/app_colors.dart';
import '../../utils/formatters.dart';
import '../../widgets/app_sheet.dart';
import '../../widgets/badges.dart';
import '../../widgets/common.dart';

Future<void> showInvoiceDetailSheet(BuildContext context, String invoiceId) {
  return showAppSheet<void>(
    context,
    builder: (context) => _InvoiceDetailSheet(invoiceId: invoiceId),
  );
}

class _InvoiceDetailSheet extends StatelessWidget {
  const _InvoiceDetailSheet({required this.invoiceId});

  final String invoiceId;

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final invoice = store.invoiceById(invoiceId);

    if (invoice == null) {
      return AppSheet(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.receipt_long_rounded, size: 40),
              const SizedBox(height: 12),
              const Text('Tagihan tidak ditemukan'),
              const SizedBox(height: 16),
              OutlinedButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('Tutup'),
              ),
            ],
          ),
        ),
      );
    }

    final customer = store.customerById(invoice.customerId);
    final now = DateTime.now();
    final overdue = invoice.isOverdueAt(now);
    final lateDays = overdue ? overdueDays(invoice.dueDate, now) : 0;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return AppSheet(
      maxHeightFactor: 0.92,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(0, 2, 0, 28),
        children: [
          SheetHeader(title: 'Detail Tagihan', subtitle: invoice.id),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: isDark
                        ? scheme.surfaceContainerLow
                        : AppColors.emerald50,
                    borderRadius: BorderRadius.circular(22),
                  ),
                  child: Column(
                    children: [
                      Container(
                        width: 48,
                        height: 48,
                        decoration: BoxDecoration(
                          color: scheme.surface,
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          invoice.isPaid
                              ? Icons.check_rounded
                              : Icons.receipt_long_rounded,
                          color: invoice.isPaid
                              ? AppColors.emerald600
                              : scheme.onSurfaceVariant,
                          size: 24,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        formatRupiah(invoice.price),
                        style: const TextStyle(
                          fontSize: 28,
                          fontWeight: FontWeight.w800,
                          letterSpacing: -1,
                          height: 1.1,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        invoice.customerName,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      if (customer != null) ...[
                        const SizedBox(height: 2),
                        Text(
                          '${customer.internetNumber} • ${customer.phone}',
                          style: TextStyle(
                            fontSize: 11,
                            color: scheme.onSurfaceVariant,
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),
                      InvoiceBadge(isPaid: invoice.isPaid, isOverdue: overdue),
                    ],
                  ),
                ),
                if (overdue) ...[
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.rose900 : AppColors.rose50,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.error_outline_rounded,
                          size: 18,
                          color: isDark ? AppColors.rose200 : AppColors.rose600,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Tagihan terlambat $lateDays hari. Segera '
                            'ingatkan pelanggan untuk melakukan pembayaran.',
                            style: TextStyle(
                              fontSize: 11.5,
                              height: 1.4,
                              color: isDark
                                  ? AppColors.rose200
                                  : AppColors.rose700,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                const Text(
                  'Rincian Tagihan',
                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                InfoRow(
                  icon: Icons.tag_rounded,
                  label: 'Nomor tagihan',
                  value: invoice.id,
                ),
                InfoRow(
                  icon: Icons.person_outline_rounded,
                  label: 'Pelanggan',
                  value: invoice.customerName,
                ),
                InfoRow(
                  icon: Icons.calendar_month_outlined,
                  label: 'Periode',
                  value: formatMonthYear(invoice.dueDate),
                ),
                InfoRow(
                  icon: Icons.event_outlined,
                  label: 'Jatuh tempo',
                  value: formatDate(invoice.dueDate),
                ),
                InfoRow(
                  icon: Icons.flag_outlined,
                  label: 'Status pembayaran',
                  value: invoice.isPaid
                      ? 'Lunas'
                      : overdue
                      ? 'Terlambat $lateDays hari'
                      : 'Belum dibayar',
                ),
                if (invoice.isPaid && invoice.paidAt != null)
                  InfoRow(
                    icon: Icons.verified_outlined,
                    label: 'Dibayar pada',
                    value: formatDate(invoice.paidAt!),
                  ),
                InfoRow(
                  icon: Icons.account_balance_wallet_outlined,
                  label: invoice.isPaid ? 'Nominal dibayar' : 'Sisa tagihan',
                  value: formatRupiah(
                    invoice.isPaid ? invoice.paidAmount : invoice.remaining,
                  ),
                ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  child: invoice.isPaid
                      ? OutlinedButton.icon(
                          onPressed: () => _markUnpaid(context, invoice),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: scheme.error,
                          ),
                          icon: const Icon(Icons.undo_rounded, size: 18),
                          label: const Text('Batalkan Pembayaran'),
                        )
                      : FilledButton.icon(
                          onPressed: () => _markPaid(context, invoice),
                          icon: const Icon(
                            Icons.check_circle_outline_rounded,
                            size: 19,
                          ),
                          label: const Text('Tandai Lunas'),
                        ),
                ),
                const SizedBox(height: 8),
                Center(
                  child: Text(
                    store.isDemo
                        ? 'Perubahan status hanya tersimpan di perangkat (mode demo).'
                        : 'Perubahan status akan disimpan ke server BillNet.',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 10,
                      color: scheme.onSurfaceVariant,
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

  Future<void> _markPaid(BuildContext context, Invoice invoice) async {
    final store = AppScope.of(context);
    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);

    try {
      final result = await store.markInvoicePaid(invoice.id);
      if (!navigator.mounted) return;
      navigator.pop();

      final whatsapp = result.whatsappSent
          ? ' Notifikasi WhatsApp terkirim.'
          : (result.whatsappMessage?.isNotEmpty == true
                ? ' WhatsApp: ${result.whatsappMessage}'
                : '');

      messenger.showSnackBar(
        SnackBar(
          content: Text(
            'Tagihan ${invoice.customerName} ditandai lunas.$whatsapp',
          ),
        ),
      );
    } on ApiException catch (error) {
      messenger.showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  Future<void> _markUnpaid(BuildContext context, Invoice invoice) async {
    final store = AppScope.of(context);
    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);

    try {
      await store.markInvoiceUnpaid(invoice.id);
      if (!navigator.mounted) return;
      navigator.pop();
      messenger.showSnackBar(
        SnackBar(
          content: Text('Pembayaran ${invoice.customerName} dibatalkan.'),
        ),
      );
    } on ApiException catch (error) {
      messenger.showSnackBar(SnackBar(content: Text(error.message)));
    }
  }
}
