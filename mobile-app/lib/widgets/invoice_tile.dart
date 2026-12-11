import 'package:material_ui/material_ui.dart';

import '../models/invoice.dart';
import '../theme/app_colors.dart';
import '../utils/formatters.dart';
import 'badges.dart';

class InvoiceTile extends StatelessWidget {
  const InvoiceTile({
    super.key,
    required this.invoice,
    this.onTap,
    this.showChevron = false,
  });

  final Invoice invoice;
  final VoidCallback? onTap;
  final bool showChevron;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final now = DateTime.now();
    final overdue = invoice.isOverdueAt(now);
    final lateDays = overdue ? overdueDays(invoice.dueDate, now) : 0;

    final iconBackground = invoice.isPaid
        ? scheme.primaryContainer
        : overdue
        ? (Theme.of(context).brightness == Brightness.dark
              ? AppColors.rose900
              : AppColors.rose100)
        : scheme.surfaceContainerHigh;
    final iconColor = invoice.isPaid
        ? scheme.onPrimaryContainer
        : overdue
        ? (Theme.of(context).brightness == Brightness.dark
              ? AppColors.rose200
              : AppColors.rose600)
        : scheme.onSurfaceVariant;

    return Material(
      color: scheme.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: scheme.outlineVariant),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 14, 12),
          child: Row(
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: iconBackground,
                  borderRadius: BorderRadius.circular(13),
                ),
                child: Icon(
                  invoice.isPaid ? Icons.check_rounded : Icons.schedule_rounded,
                  size: 21,
                  color: iconColor,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      invoice.customerName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        letterSpacing: -0.2,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'Jatuh tempo ${formatDate(invoice.dueDate)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 11.5,
                        color: overdue
                            ? (Theme.of(context).brightness == Brightness.dark
                                  ? AppColors.rose300
                                  : AppColors.rose600)
                            : scheme.onSurfaceVariant,
                      ),
                    ),
                    if (overdue) ...[
                      const SizedBox(height: 2),
                      Text(
                        'Terlambat $lateDays hari',
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: Theme.of(context).brightness == Brightness.dark
                              ? AppColors.rose300
                              : AppColors.rose600,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    formatRupiah(invoice.price),
                    style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: -0.2,
                    ),
                  ),
                  const SizedBox(height: 5),
                  InvoiceBadge(
                    isPaid: invoice.isPaid,
                    isOverdue: overdue,
                    compact: true,
                  ),
                ],
              ),
              if (showChevron) ...[
                const SizedBox(width: 4),
                Icon(
                  Icons.chevron_right_rounded,
                  size: 20,
                  color: scheme.onSurfaceVariant,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
