import 'package:intl/intl.dart';

final NumberFormat _decimal = NumberFormat.decimalPattern('id_ID');
final DateFormat _dayMonth = DateFormat('d MMM yyyy', 'id_ID');
final DateFormat _fullDate = DateFormat('EEEE, d MMMM yyyy', 'id_ID');
final DateFormat _monthYear = DateFormat('MMMM yyyy', 'id_ID');
final DateFormat _monthShort = DateFormat('MMM yy', 'id_ID');

/// `Rp 250.000`
String formatRupiah(num value) => 'Rp ${_decimal.format(value)}';

/// `Rp 250 rb`, `Rp 1,2 jt`
String formatCompactRupiah(num value) {
  if (value >= 1000000) {
    final millions = value / 1000000;
    final text = millions == millions.roundToDouble()
        ? millions.toStringAsFixed(0)
        : millions.toStringAsFixed(1).replaceAll('.', ',');
    return 'Rp $text jt';
  }
  if (value >= 1000) {
    return 'Rp ${(value / 1000).round()} rb';
  }
  return formatRupiah(value);
}

/// `12 Des 2026`
String formatDate(DateTime date) => _dayMonth.format(date);

/// `Sabtu, 12 Desember 2026`
String formatFullDate(DateTime date) => _fullDate.format(date);

/// `Desember 2026`
String formatMonthYear(DateTime date) => _monthYear.format(date);

/// `Des 26`
String formatMonthShort(DateTime date) => _monthShort.format(date);

/// Jumlah hari keterlambatan (0 jika belum lewat jatuh tempo).
int overdueDays(DateTime dueDate, DateTime now) {
  final due = DateTime(dueDate.year, dueDate.month, dueDate.day);
  final today = DateTime(now.year, now.month, now.day);
  final diff = today.difference(due).inDays;
  return diff > 0 ? diff : 0;
}

String initialsOf(String name) {
  final parts = name
      .trim()
      .split(RegExp(r'\s+'))
      .where((part) => part.isNotEmpty)
      .toList();
  if (parts.isEmpty) return '?';
  if (parts.length == 1) {
    return parts.first.substring(0, 1).toUpperCase();
  }
  return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
}

String monthKey(DateTime date) =>
    '${date.year}-${date.month.toString().padLeft(2, '0')}';
