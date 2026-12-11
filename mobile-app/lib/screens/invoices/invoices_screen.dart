import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../data/app_store.dart';
import '../../models/invoice.dart';
import '../../theme/app_colors.dart';
import '../../utils/formatters.dart';
import '../../widgets/common.dart';
import '../../widgets/invoice_tile.dart';
import 'invoice_detail_sheet.dart';

enum _InvoiceFilter { all, unpaid, paid }

class InvoicesScreen extends StatefulWidget {
  const InvoicesScreen({super.key});

  @override
  State<InvoicesScreen> createState() => _InvoicesScreenState();
}

class _InvoicesScreenState extends State<InvoicesScreen> {
  _InvoiceFilter _filter = _InvoiceFilter.all;

  List<Invoice> _filtered(List<Invoice> invoices) {
    final result = invoices.where((invoice) {
      return switch (_filter) {
        _InvoiceFilter.all => true,
        _InvoiceFilter.unpaid => !invoice.isPaid,
        _InvoiceFilter.paid => invoice.isPaid,
      };
    }).toList();
    result.sort((a, b) => b.dueDate.compareTo(a.dueDate));
    return result;
  }

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final invoices = store.invoices;
    final filtered = _filtered(invoices);
    final paidCount = invoices.length - store.unpaidCount;

    final groups = <String, List<Invoice>>{};
    for (final invoice in filtered) {
      groups.putIfAbsent(monthKey(invoice.dueDate), () => []).add(invoice);
    }

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 68,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Tagihan'),
            const SizedBox(height: 2),
            Text(
              '${store.unpaidCount} tagihan belum dibayar • '
              '${formatMonthYear(store.now)}',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w400,
                color: scheme.onSurfaceVariant,
              ),
            ),
          ],
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
        children: [
          _SummaryCard(store: store),
          const SizedBox(height: 18),
          SizedBox(
            height: 34,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                _FilterPill(
                  label: 'Semua',
                  count: invoices.length,
                  selected: _filter == _InvoiceFilter.all,
                  onTap: () => setState(() => _filter = _InvoiceFilter.all),
                ),
                const SizedBox(width: 8),
                _FilterPill(
                  label: 'Belum dibayar',
                  count: store.unpaidCount,
                  selected: _filter == _InvoiceFilter.unpaid,
                  onTap: () => setState(() => _filter = _InvoiceFilter.unpaid),
                ),
                const SizedBox(width: 8),
                _FilterPill(
                  label: 'Lunas',
                  count: paidCount,
                  selected: _filter == _InvoiceFilter.paid,
                  onTap: () => setState(() => _filter = _InvoiceFilter.paid),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (filtered.isEmpty)
            const EmptyState(
              icon: Icons.receipt_long_rounded,
              title: 'Tidak ada tagihan',
              message: 'Tidak ada tagihan pada filter yang dipilih.',
            )
          else
            for (final entry in groups.entries) ...[
              _MonthHeader(invoices: entry.value),
              const SizedBox(height: 10),
              for (final invoice in entry.value) ...[
                InvoiceTile(
                  invoice: invoice,
                  showChevron: true,
                  onTap: () => showInvoiceDetailSheet(context, invoice.id),
                ),
                const SizedBox(height: 10),
              ],
              const SizedBox(height: 8),
            ],
        ],
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.store});

  final AppStore store;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final percent = (store.collectionRate * 100).round();

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? scheme.surfaceContainerLow : AppColors.emerald50,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
          color: isDark ? scheme.outlineVariant : AppColors.emerald100,
        ),
      ),
      child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: _Metric(
                  label: 'Belum dibayar',
                  value: formatCompactRupiah(store.unpaidAmount),
                  sub: '${store.unpaidCount} tagihan',
                  color: isDark ? AppColors.rose300 : AppColors.rose600,
                ),
              ),
              Container(
                width: 1,
                height: 40,
                color: isDark ? scheme.outlineVariant : AppColors.emerald100,
              ),
              Expanded(
                child: _Metric(
                  label: 'Lunas bulan ini',
                  value: formatCompactRupiah(store.monthlyPaidAmount),
                  sub: '${store.monthlyPaidCount} tagihan',
                  color: isDark ? AppColors.emerald300 : AppColors.emerald700,
                ),
              ),
              Container(
                width: 1,
                height: 40,
                color: isDark ? scheme.outlineVariant : AppColors.emerald100,
              ),
              Expanded(
                child: _Metric(
                  label: 'Total bulan ini',
                  value: formatCompactRupiah(store.monthlyBilledAmount),
                  sub: '${store.currentMonthInvoices.length} tagihan',
                  color: scheme.onSurface,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Text(
                'Tingkat pembayaran',
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w500,
                  color: scheme.onSurfaceVariant,
                ),
              ),
              const Spacer(),
              Text(
                '$percent%',
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 7),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: store.collectionRate,
              minHeight: 5,
              backgroundColor: isDark
                  ? scheme.surfaceContainerHigh
                  : AppColors.emerald100,
            ),
          ),
        ],
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({
    required this.label,
    required this.value,
    required this.sub,
    required this.color,
  });

  final String label;
  final String value;
  final String sub;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 10,
            fontWeight: FontWeight.w500,
            color: scheme.onSurfaceVariant,
          ),
        ),
        const SizedBox(height: 4),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: Alignment.centerLeft,
          child: Text(
            value,
            maxLines: 1,
            style: TextStyle(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.3,
              color: color,
            ),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          sub,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(fontSize: 9.5, color: scheme.onSurfaceVariant),
        ),
      ],
    );
  }
}

class _MonthHeader extends StatelessWidget {
  const _MonthHeader({required this.invoices});

  final List<Invoice> invoices;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final total = invoices.fold(0, (sum, invoice) => sum + invoice.price);

    return Row(
      children: [
        Expanded(
          child: Text.rich(
            TextSpan(
              children: [
                TextSpan(
                  text: formatMonthYear(invoices.first.dueDate),
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: scheme.onSurface,
                  ),
                ),
                TextSpan(
                  text: '  •  ${invoices.length} tagihan',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w500,
                    color: scheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
        const SizedBox(width: 10),
        Text(
          formatCompactRupiah(total),
          style: TextStyle(
            fontSize: 10.5,
            fontWeight: FontWeight.w600,
            color: scheme.onSurfaceVariant,
          ),
        ),
      ],
    );
  }
}

class _FilterPill extends StatelessWidget {
  const _FilterPill({
    required this.label,
    required this.count,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final int count;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return FilterChip(
      selected: selected,
      onSelected: (_) => onTap(),
      showCheckmark: false,
      label: Text('$label · $count'),
      labelStyle: TextStyle(
        fontSize: 11.5,
        fontWeight: FontWeight.w600,
        color: selected ? scheme.onPrimaryContainer : scheme.onSurfaceVariant,
      ),
      backgroundColor: scheme.surface,
      selectedColor: scheme.primaryContainer,
      side: BorderSide(
        color: selected ? scheme.primaryContainer : scheme.outlineVariant,
      ),
      shape: const StadiumBorder(),
      padding: const EdgeInsets.symmetric(horizontal: 4),
      materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
      visualDensity: VisualDensity.compact,
    );
  }
}
