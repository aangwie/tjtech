enum InvoiceStatus { unpaid, paid }

/// Tagihan bulanan pelanggan.
class Invoice {
  const Invoice({
    required this.id,
    required this.customerId,
    required this.customerName,
    required this.dueDate,
    required this.price,
    required this.status,
    this.paidAmount = 0,
    this.paidAt,
  });

  factory Invoice.fromJson(Map<String, dynamic> json) {
    final price = (json['price'] as num?)?.toInt() ?? 0;
    final paidAmount = (json['paid_amount'] as num?)?.toInt() ?? 0;
    final status = json['status'] == 'paid'
        ? InvoiceStatus.paid
        : InvoiceStatus.unpaid;

    return Invoice(
      id: '${json['id'] ?? ''}',
      customerId: '${json['customer_id'] ?? ''}',
      customerName: (json['customer_name'] as String?)?.trim() ?? '',
      dueDate: DateTime.tryParse('${json['due_date'] ?? ''}') ?? DateTime.now(),
      price: price,
      status: status,
      paidAmount: status == InvoiceStatus.paid && paidAmount <= 0
          ? price
          : paidAmount,
      paidAt: DateTime.tryParse('${json['paid_at'] ?? ''}'),
    );
  }

  final String id;
  final String customerId;
  final String customerName;
  final DateTime dueDate;
  final int price;
  final InvoiceStatus status;
  final int paidAmount;
  final DateTime? paidAt;

  bool get isPaid => status == InvoiceStatus.paid;
  int get remaining => price - paidAmount;
  bool isOverdueAt(DateTime now) => !isPaid && dueDate.isBefore(now);

  Invoice copyWith({
    DateTime? dueDate,
    int? price,
    InvoiceStatus? status,
    int? paidAmount,
    DateTime? paidAt,
  }) {
    return Invoice(
      id: id,
      customerId: customerId,
      customerName: customerName,
      dueDate: dueDate ?? this.dueDate,
      price: price ?? this.price,
      status: status ?? this.status,
      paidAmount: paidAmount ?? this.paidAmount,
      paidAt: paidAt ?? this.paidAt,
    );
  }

  Invoice markAsPaid(DateTime at) =>
      copyWith(status: InvoiceStatus.paid, paidAmount: price, paidAt: at);

  Invoice markAsUnpaid() => Invoice(
    id: id,
    customerId: customerId,
    customerName: customerName,
    dueDate: dueDate,
    price: price,
    status: InvoiceStatus.unpaid,
    paidAmount: 0,
  );
}
