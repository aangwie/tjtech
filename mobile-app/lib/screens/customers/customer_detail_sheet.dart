import 'package:material_ui/material_ui.dart';

import '../../data/api_client.dart';
import '../../data/app_scope.dart';
import '../../models/customer.dart';
import '../../utils/formatters.dart';
import '../../widgets/app_sheet.dart';
import '../../widgets/badges.dart';
import '../../widgets/common.dart';
import '../../widgets/invoice_tile.dart';
import '../invoices/invoice_detail_sheet.dart';
import 'customer_form_sheet.dart';

Future<void> showCustomerDetailSheet(BuildContext context, String customerId) {
  return showAppSheet<void>(
    context,
    builder: (context) => _CustomerDetailSheet(customerId: customerId),
  );
}

class _CustomerDetailSheet extends StatelessWidget {
  const _CustomerDetailSheet({required this.customerId});

  final String customerId;

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final customer = store.customerById(customerId);

    if (customer == null) {
      return AppSheet(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.person_off_rounded, size: 40),
              const SizedBox(height: 12),
              const Text('Data pelanggan tidak ditemukan'),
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

    final invoices = store.invoicesForCustomer(customer.id);

    return AppSheet(
      maxHeightFactor: 0.92,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(0, 2, 0, 28),
        children: [
          SheetHeader(
            title: 'Detail Pelanggan',
            subtitle: customer.internetNumber,
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    InitialsAvatar(
                      name: customer.name,
                      size: 58,
                      active: customer.isActive,
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            customer.name,
                            style: const TextStyle(
                              fontSize: 19,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -0.4,
                            ),
                          ),
                          const SizedBox(height: 5),
                          Row(
                            children: [
                              ActiveBadge(isActive: customer.isActive),
                              const SizedBox(width: 8),
                              Flexible(
                                child: Text(
                                  customer.profile.isEmpty
                                      ? 'Tanpa paket'
                                      : customer.profile,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    color: scheme.onSurfaceVariant,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () => _edit(context, customer),
                        icon: const Icon(Icons.edit_outlined, size: 18),
                        label: const Text('Edit'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _delete(context, customer),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: scheme.error,
                        ),
                        icon: const Icon(
                          Icons.delete_outline_rounded,
                          size: 19,
                        ),
                        label: const Text('Hapus'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                const Divider(),
                const SizedBox(height: 14),
                const Text(
                  'Informasi Pelanggan',
                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                InfoRow(
                  icon: Icons.phone_outlined,
                  label: 'Nomor HP',
                  value: customer.phone,
                ),
                InfoRow(
                  icon: Icons.wifi_rounded,
                  label: 'Paket / profil',
                  value: customer.profile,
                ),
                InfoRow(
                  icon: Icons.router_outlined,
                  label: 'Username PPPoE',
                  value: customer.pppoeUsername,
                ),
                InfoRow(
                  icon: Icons.payments_outlined,
                  label: 'Tagihan bulanan',
                  value: formatRupiah(customer.monthlyPrice),
                ),
                InfoRow(
                  icon: Icons.location_on_outlined,
                  label: 'Alamat',
                  value: customer.address,
                ),
                InfoRow(
                  icon: Icons.event_outlined,
                  label: 'Terdaftar sejak',
                  value: formatDate(customer.joinedAt),
                ),
                const SizedBox(height: 14),
                const Divider(),
                const SizedBox(height: 14),
                Row(
                  children: [
                    const Expanded(
                      child: Text(
                        'Riwayat Tagihan',
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                    Text(
                      '${invoices.length} tagihan',
                      style: TextStyle(
                        fontSize: 11,
                        color: scheme.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                if (invoices.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    child: Text(
                      'Belum ada tagihan untuk pelanggan ini.',
                      style: TextStyle(
                        fontSize: 12,
                        color: scheme.onSurfaceVariant,
                      ),
                    ),
                  )
                else
                  for (final invoice in invoices.take(4)) ...[
                    InvoiceTile(
                      invoice: invoice,
                      onTap: () => showInvoiceDetailSheet(context, invoice.id),
                    ),
                    const SizedBox(height: 10),
                  ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _edit(BuildContext context, Customer customer) async {
    final updated = await showCustomerFormSheet(context, customer: customer);
    if (!context.mounted || updated == null) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Data ${updated.name} berhasil diperbarui.')),
    );
  }

  Future<void> _delete(BuildContext context, Customer customer) async {
    final store = AppScope.of(context);
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) {
        final scheme = Theme.of(context).colorScheme;
        return AlertDialog(
          title: const Text('Hapus pelanggan?'),
          content: Text(
            'Data ${customer.name} beserta seluruh riwayat tagihannya akan '
            'dihapus dari aplikasi ini.',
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
              child: const Text('Hapus'),
            ),
          ],
        );
      },
    );

    if (confirm != true || !context.mounted) return;
    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);

    try {
      await store.deleteCustomer(customer.id);
      navigator.pop();
      messenger.showSnackBar(
        SnackBar(content: Text('${customer.name} telah dihapus.')),
      );
    } on ApiException catch (error) {
      messenger.showSnackBar(SnackBar(content: Text(error.message)));
    }
  }
}
