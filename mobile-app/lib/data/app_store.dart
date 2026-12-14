import 'dart:async';
import 'dart:math';

import 'package:flutter/foundation.dart';

import '../models/app_user.dart';
import '../models/connection_stats.dart';
import '../models/customer.dart';
import '../models/invoice.dart';
import '../models/monitor_data.dart';
import '../utils/formatters.dart';
import 'api_client.dart';
import 'demo_data.dart';
import 'token_store.dart';

/// Sumber data tunggal untuk seluruh layar.
///
/// Dua mode didukung:
/// - **Server**: seluruh data dibaca dan ditulis ke API BillNet.
/// - **Demo**: data contoh lokal, berguna saat server belum dapat dijangkau.
class AppStore extends ChangeNotifier {
  AppStore({ApiClient? api, TokenStore? tokens, DateTime? now})
    : _api = api ?? ApiClient(),
      _tokens = tokens ?? TokenStore(),
      _now = now ?? DateTime.now();

  final ApiClient _api;
  final TokenStore _tokens;
  final DateTime _now;
  final Random _random = Random.secure();

  List<Customer> _customers = const [];
  List<Invoice> _invoices = const [];
  ConnectionStats? _stats;

  AppUser? _user;
  String? _token;
  bool _demo = false;
  bool _restoring = true;
  bool _busy = false;
  bool _loaded = false;
  String? _error;

  DateTime get now => _now;

  AppUser? get user => _user;
  String? get token => _token;
  bool get isDemo => _demo;
  bool get isRestoring => _restoring;
  bool get isBusy => _busy;
  bool get isLoaded => _loaded;
  bool get isAuthenticated => _user != null;
  String? get error => _error;
  String get baseUrl => _api.baseUrl;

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

  /// Statistik koneksi pelanggan dari server. Bila endpoint belum tersedia,
  /// status aktif pelanggan dipakai sebagai perkiraan.
  ConnectionStats get connectionStats =>
      _stats ??
      ConnectionStats(
        totalCustomers: totalCustomers,
        connectedCustomers: activeCustomers,
        disconnectedCustomers: inactiveCustomers,
        routerConnected: false,
      );

  int get connectedCustomers => connectionStats.connectedCustomers;

  int get disconnectedCustomers => connectionStats.disconnectedCustomers;

  bool get routerConnected => connectionStats.routerConnected;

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

  /// Memulihkan sesi tersimpan saat aplikasi dibuka.
  Future<void> restoreSession() async {
    try {
      final token = await _tokens.readToken();

      if (token != null) {
        try {
          final user = await _api.me(token);
          _token = token;
          _user = user;
          await _loadData();
        } on ApiException catch (error) {
          if (error.statusCode == 401 || error.statusCode == 403) {
            await _tokens.clear();
          } else {
            _error = error.message;
          }
        }
      } else if (await _tokens.readDemo()) {
        _enterDemoState();
      }
    } finally {
      _restoring = false;
      notifyListeners();
    }
  }

  Future<bool> login({required String email, required String password}) async {
    _busy = true;
    _error = null;
    notifyListeners();

    try {
      final session = await _api.login(email: email, password: password);
      _token = session.token;
      _user = session.user;
      _demo = false;
      await _tokens.saveToken(session.token);

      try {
        await _loadData();
      } on ApiException catch (error) {
        _error = error.message;
      }

      return true;
    } on ApiException catch (error) {
      _error = error.message;
      return false;
    } finally {
      _busy = false;
      notifyListeners();
    }
  }

  Future<void> enterDemoMode() async {
    _error = null;
    _enterDemoState();
    await _tokens.setDemo(true);
    notifyListeners();
  }

  Future<void> logout() async {
    final token = _token;

    _user = null;
    _token = null;
    _demo = false;
    _loaded = false;
    _error = null;
    _customers = const [];
    _invoices = const [];
    _stats = null;
    notifyListeners();

    await _tokens.clear();

    if (token != null) {
      unawaited(_api.logout(token).catchError((_) {}));
    }
  }

  Future<void> refresh() async {
    if (_demo || _token == null) return;

    _error = null;
    notifyListeners();

    try {
      await _loadData();
    } on ApiException catch (error) {
      _error = error.message;
      notifyListeners();
    }
  }

  void clearError() {
    if (_error == null) return;
    _error = null;
    notifyListeners();
  }

  Future<Customer> addCustomer({
    required String name,
    required String phone,
    required String internetNumber,
    required int monthlyPrice,
    required bool isActive,
    required String pppoeUsername,
    required String pppoePassword,
    required String profile,
    required String address,
  }) async {
    if (_demo) {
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

    return _guard(() async {
      final customer = await _api.createCustomer(
        _requireToken(),
        name: name,
        phone: phone,
        internetNumber: internetNumber,
        monthlyPrice: monthlyPrice,
        isActive: isActive,
        pppoeUsername: pppoeUsername,
        pppoePassword: pppoePassword,
        profile: profile,
        address: address,
      );
      _customers = [..._customers, customer];
      notifyListeners();
      return customer;
    });
  }

  Future<Customer> updateCustomer(Customer updated) async {
    if (_demo) {
      _replaceCustomer(updated);
      return updated;
    }

    return _guard(() async {
      final customer = await _api.updateCustomer(
        _requireToken(),
        id: updated.id,
        name: updated.name,
        phone: updated.phone,
        internetNumber: updated.internetNumber,
        monthlyPrice: updated.monthlyPrice,
        isActive: updated.isActive,
        profile: updated.profile,
        address: updated.address,
      );
      _replaceCustomer(customer);
      return customer;
    });
  }

  Future<void> deleteCustomer(String id) async {
    if (_demo) {
      _removeCustomer(id);
      return;
    }

    await _guard(() async {
      await _api.deleteCustomer(_requireToken(), id);
      _removeCustomer(id);
    });
  }

  Future<InvoicePaymentResult> markInvoicePaid(String invoiceId) async {
    return _setInvoicePaid(invoiceId, paid: true);
  }

  Future<InvoicePaymentResult> markInvoiceUnpaid(String invoiceId) async {
    return _setInvoicePaid(invoiceId, paid: false);
  }

  Future<InvoicePaymentResult> _setInvoicePaid(
    String invoiceId, {
    required bool paid,
  }) async {
    if (_demo) {
      final index = _invoices.indexWhere((invoice) => invoice.id == invoiceId);
      if (index < 0) {
        throw ApiException('Tagihan tidak ditemukan.');
      }
      final updated = paid
          ? _invoices[index].markAsPaid(DateTime.now())
          : _invoices[index].markAsUnpaid();
      _invoices = [
        for (final invoice in _invoices)
          if (invoice.id == invoiceId) updated else invoice,
      ];
      notifyListeners();
      return InvoicePaymentResult(
        invoice: updated,
        whatsappMessage: paid
            ? 'Mode demo: notifikasi WhatsApp tidak dikirim.'
            : null,
      );
    }

    return _guard(() async {
      final result = await _api.setInvoicePaid(
        _requireToken(),
        invoiceId,
        paid: paid,
      );
      final invoice = result.invoice;
      _invoices = [
        for (final item in _invoices)
          if (item.id == invoice.id) invoice else item,
      ];
      notifyListeners();
      return result;
    });
  }

  Invoice? invoiceById(String id) {
    for (final invoice in _invoices) {
      if (invoice.id == id) return invoice;
    }
    return null;
  }

  // --- Monitor ---

  Future<MonitorOverview> monitorOverview() async {
    if (_demo) {
      return MonitorOverview(
        routerConnected: true,
        pppoeActive: DemoData.pppoeSessions(_customers)
            .where((session) => session.isOnline)
            .length,
        dhcpLeases: DemoData.dhcpLeases(_customers).length,
        staticUsers: DemoData.staticUsers(_customers).length,
        simpleQueues: DemoData.simpleQueues(_customers).length,
        updatedAt: DateTime.now(),
      );
    }

    return _api.monitorOverview(_requireToken());
  }

  Future<MonitorResult<PppoeSession>> pppoeSessions() async {
    if (_demo) {
      return MonitorResult<PppoeSession>(
        routerConnected: true,
        items: DemoData.pppoeSessions(_customers),
        updatedAt: DateTime.now(),
      );
    }

    return _api.pppoeSessions(_requireToken());
  }

  Future<MonitorResult<DhcpLease>> dhcpLeases() async {
    if (_demo) {
      return MonitorResult<DhcpLease>(
        routerConnected: true,
        items: DemoData.dhcpLeases(_customers),
        updatedAt: DateTime.now(),
      );
    }

    return _api.dhcpLeases(_requireToken());
  }

  Future<MonitorResult<HotspotUser>> staticUsers() async {
    if (_demo) {
      return MonitorResult<HotspotUser>(
        routerConnected: true,
        items: DemoData.staticUsers(_customers),
        updatedAt: DateTime.now(),
      );
    }

    return _api.staticUsers(_requireToken());
  }

  Future<MonitorResult<SimpleQueue>> simpleQueues() async {
    if (_demo) {
      return MonitorResult<SimpleQueue>(
        routerConnected: true,
        items: DemoData.simpleQueues(_customers),
        updatedAt: DateTime.now(),
      );
    }

    return _api.simpleQueues(_requireToken());
  }

  /// Password PPPoE sementara untuk pelanggan baru bila pengguna tidak
  /// mengisinya sendiri.
  String generatePppoePassword() {
    const letters = 'abcdefghjkmnpqrstuvwxyz23456789';
    final buffer = StringBuffer('bn');
    for (var i = 0; i < 8; i++) {
      buffer.write(letters[_random.nextInt(letters.length)]);
    }
    return buffer.toString();
  }

  static String periodLabel(Invoice invoice) =>
      formatMonthYear(invoice.dueDate);

  Future<void> _loadData() async {
    final token = _requireToken();
    final results = await Future.wait<dynamic>([
      _api.customers(token),
      _api.invoices(token),
      _api
          .connectionStats(token)
          .then<ConnectionStats?>((stats) => stats)
          .catchError((_) => null),
    ]);

    _customers = results[0] as List<Customer>;
    _invoices = results[1] as List<Invoice>;
    _stats = (results[2] as ConnectionStats?) ?? _fallbackStats();
    _loaded = true;
    _error = null;
    notifyListeners();
  }

  ConnectionStats _fallbackStats() {
    final connected = _customers.where((customer) => customer.isActive).length;

    return ConnectionStats(
      totalCustomers: _customers.length,
      connectedCustomers: connected,
      disconnectedCustomers: _customers.length - connected,
      routerConnected: false,
    );
  }

  void _enterDemoState() {
    final seed = DemoData.build(now: _now);
    _customers = List.of(seed.customers);
    _invoices = List.of(seed.invoices);
    _stats = _fallbackStats();
    _demo = true;
    _user = AppUser.demo();
    _token = null;
    _loaded = true;
  }

  void _replaceCustomer(Customer updated) {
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

  void _removeCustomer(String id) {
    _customers = _customers.where((customer) => customer.id != id).toList();
    _invoices = _invoices.where((invoice) => invoice.customerId != id).toList();
    notifyListeners();
  }

  String _requireToken() {
    final token = _token;
    if (token == null) {
      throw ApiException('Sesi Anda telah berakhir. Silakan masuk kembali.');
    }
    return token;
  }

  Future<T> _guard<T>(Future<T> Function() action) async {
    _error = null;
    try {
      return await action();
    } on ApiException catch (error) {
      _error = error.message;
      notifyListeners();
      rethrow;
    }
  }
}
