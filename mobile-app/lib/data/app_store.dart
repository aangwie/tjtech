import 'package:flutter/foundation.dart';

import '../models/customer.dart';
import '../models/invoice.dart';
import '../utils/formatters.dart';
import 'demo_data.dart';

/// Sumber data tunggal untuk seluruh layar.
class AppStore extends ChangeNotifier {
  AppStore({DateTime? now}) : _now = now ?? DateTime.now() {
    final seed = DemoData.build(now: _now);
    _customers = List.of(seed.customers);
    _invoices = List.of(seed.invoices);
  }

  final DateTime _now;
  late List<Customer> _customers;
  late List<Invoice> _invoices;

  DateTime get now => _now;

  List<Customer> get customers => List.unmodifiable(_customers);
  List<Invoice> get invoices => List.unmodifiable(_invoices);

  Customer? customerById(String id) {
    for (final customer in _customers) {
      if (customer.id == id) return customer;
    }
    return null;
  }

  List<Invoice> invoicesForCustomer(String customerId) {
    final result =
        _invoices.where((invoice) => invoice.customerId == customerId).toList()
          ..sort((a, b) => b.dueDate.compareTo(a.dueDate));
    return result;
  }

  int get totalCustomers => _customers.length;

  int get activeCustomers =>
      _customers.where((customer) => customer.isActive).length;

  int get inactiveCustomers => totalCustomers - activeCustomers;

  List<Invoice> get unpaidInvoices =>
      _invoices.where((invoice) => !invoice.isPaid).toList();

  int get unpaidCount => unpaidInvoices.length;

  int get unpaidAmount =>
      unpaidInvoices.fold(0, (total, invoice) => total + invoice.remaining);

  List<Invoice> get currentMonthInvoices {
    return _invoices.where((invoice) {
      return invoice.dueDate.year == _now.year &&
          invoice.dueDate.month == _now.month;
    }).toList();
  }

  int get monthlyBilledAmount =>
      currentMonthInvoices.fold(0, (total, invoice) => total + invoice.price);

  int get monthlyPaidAmount => currentMonthInvoices
      .where((invoice) => invoice.isPaid)
      .fold(0, (total, invoice) => total + invoice.paidAmount);

  int get monthlyPaidCount =>
      currentMonthInvoices.where((invoice) => invoice.isPaid).length;

  double get collectionRate {
    if (currentMonthInvoices.isEmpty) return 0;
    return monthlyPaidCount / currentMonthInvoices.length;
  }

  List<Invoice> get recentInvoices {
    final sorted = List<Invoice>.of(_invoices)
      ..sort((a, b) => b.dueDate.compareTo(a.dueDate));
    return sorted.take(5).toList();
  }

  List<Customer> get recentCustomers {
    final sorted = List<Customer>.of(_customers)
      ..sort((a, b) => b.joinedAt.compareTo(a.joinedAt));
    return sorted.take(4).toList();
  }

  double get averageMonthlyBill {
    if (_customers.isEmpty) return 0;
    final total = _customers.fold(
      0,
      (sum, customer) => sum + customer.monthlyPrice,
    );
    return total / _customers.length;
  }

  Customer addCustomer({
    required String name,
    required String phone,
    required String internetNumber,
    required int monthlyPrice,
    required bool isActive,
    required String pppoeUsername,
    required String profile,
    required String address,
  }) {
    final customer = Customer(
      id: 'c${DateTime.now().microsecondsSinceEpoch}',
      name: name.trim(),
      phone: phone.trim(),
      internetNumber: internetNumber.trim(),
      monthlyPrice: monthlyPrice,
      isActive: isActive,
      pppoeUsername: pppoeUsername.trim(),
      profile: profile.trim(),
      address: address.trim(),
      joinedAt: DateTime.now(),
    );
    _customers = [..._customers, customer];
    notifyListeners();
    return customer;
  }

  void updateCustomer(Customer updated) {
    _customers = [
      for (final customer in _customers)
        if (customer.id == updated.id) updated else customer,
    ];
    _invoices = [
      for (final invoice in _invoices)
        if (invoice.customerId == updated.id)
          Invoice(
            id: invoice.id,
            customerId: invoice.customerId,
            customerName: updated.name,
            dueDate: invoice.dueDate,
            price: invoice.price,
            status: invoice.status,
            paidAmount: invoice.paidAmount,
            paidAt: invoice.paidAt,
          )
        else
          invoice,
    ];
    notifyListeners();
  }

  void deleteCustomer(String id) {
    _customers = _customers.where((customer) => customer.id != id).toList();
    _invoices = _invoices.where((invoice) => invoice.customerId != id).toList();
    notifyListeners();
  }

  void markInvoicePaid(String invoiceId) {
    _invoices = [
      for (final invoice in _invoices)
        if (invoice.id == invoiceId)
          invoice.markAsPaid(DateTime.now())
        else
          invoice,
    ];
    notifyListeners();
  }

  void markInvoiceUnpaid(String invoiceId) {
    _invoices = [
      for (final invoice in _invoices)
        if (invoice.id == invoiceId) invoice.markAsUnpaid() else invoice,
    ];
    notifyListeners();
  }

  Invoice? invoiceById(String id) {
    for (final invoice in _invoices) {
      if (invoice.id == id) return invoice;
    }
    return null;
  }

  /// Label periode tagihan, contoh `Desember 2026`.
  static String periodLabel(Invoice invoice) =>
      formatMonthYear(invoice.dueDate);
}
