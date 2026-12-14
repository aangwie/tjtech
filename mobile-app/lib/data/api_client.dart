import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../models/app_user.dart';
import '../models/connection_stats.dart';
import '../models/customer.dart';
import '../models/invoice.dart';
import '../models/monitor_data.dart';

/// Kegagalan yang berasal dari server atau koneksi.
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors = const {}});

  final String message;
  final int? statusCode;
  final Map<String, dynamic> errors;

  @override
  String toString() => message;
}

/// Hasil login: token akses dan profil pengguna.
class AuthSession {
  const AuthSession({required this.token, required this.user, this.expiresAt});

  final String token;
  final AppUser user;
  final DateTime? expiresAt;
}

/// Hasil perubahan status tagihan beserta status notifikasi WhatsApp.
class InvoicePaymentResult {
  const InvoicePaymentResult({
    required this.invoice,
    this.whatsappSent = false,
    this.whatsappMessage,
  });

  final Invoice invoice;
  final bool whatsappSent;
  final String? whatsappMessage;
}

/// Klien HTTP untuk API mobile BillNet.
///
/// Semua endpoint mengembalikan bentuk:
/// `{ "success": bool, "message": string, "data": ... }`.
class ApiClient {
  ApiClient({
    String? baseUrl,
    http.Client? client,
    this.timeout = const Duration(seconds: 20),
  }) : baseUrl = (baseUrl ?? defaultBaseUrl).replaceAll(RegExp(r'/+$'), ''),
       _client = client ?? http.Client();

  /// Server Laravel BillNet.
  static const String defaultBaseUrl = 'https://pay.mufind.net';

  final String baseUrl;
  final http.Client _client;
  final Duration timeout;

  Uri _uri(String path, [Map<String, String?>? query]) {
    final uri = Uri.parse('$baseUrl$path');

    if (query == null) return uri;

    final filtered = <String, String>{};
    for (final entry in query.entries) {
      final value = entry.value;
      if (value != null && value.isNotEmpty) filtered[entry.key] = value;
    }

    return filtered.isEmpty ? uri : uri.replace(queryParameters: filtered);
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    String? token,
    Map<String, dynamic>? body,
    Map<String, String?>? query,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };

    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }

    http.Response response;

    try {
      final request = http.Request(method, _uri(path, query))
        ..headers.addAll(headers);

      if (body != null) {
        request.body = jsonEncode(body);
      }

      final streamed = await _client.send(request).timeout(timeout);
      response = await http.Response.fromStream(streamed).timeout(timeout);
    } on TimeoutException {
      throw ApiException(
        'Server tidak merespons. Periksa koneksi internet Anda lalu coba lagi.',
      );
    } on http.ClientException {
      throw ApiException(
        'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.',
      );
    } catch (_) {
      throw ApiException(
        'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.',
      );
    }

    Map<String, dynamic> payload;

    try {
      final decoded = jsonDecode(utf8.decode(response.bodyBytes));
      payload = decoded is Map<String, dynamic>
          ? decoded
          : <String, dynamic>{'data': decoded};
    } catch (_) {
      throw ApiException(
        response.statusCode == 404
            ? 'Layanan mobile belum tersedia di server. Hubungi administrator.'
            : 'Respons server tidak dikenali (${response.statusCode}).',
        statusCode: response.statusCode,
      );
    }

    final success = payload['success'] == true;
    final status = response.statusCode;

    if (!success || status >= 400) {
      final message = (payload['message'] as String?)?.trim();
      final errors = payload['errors'];

      throw ApiException(
        message?.isNotEmpty == true
            ? message!
            : status == 401
            ? 'Sesi Anda telah berakhir. Silakan masuk kembali.'
            : 'Permintaan gagal diproses ($status).',
        statusCode: status,
        errors: errors is Map<String, dynamic> ? errors : const {},
      );
    }

    return payload;
  }

  dynamic _data(Map<String, dynamic> payload) => payload['data'];

  List<dynamic> _list(dynamic data) {
    if (data is List) return data;
    throw ApiException('Format data dari server tidak sesuai.');
  }

  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
    final payload = await _request(
      'POST',
      '/api/login',
      body: {'email': email.trim(), 'password': password},
    );
    final data = _data(payload);

    if (data is! Map<String, dynamic>) {
      throw ApiException('Respons login tidak valid.');
    }

    final token = (data['token'] as String?)?.trim();
    final user = data['user'];

    if (token == null || token.isEmpty || user is! Map<String, dynamic>) {
      throw ApiException('Respons login tidak valid.');
    }

    return AuthSession(
      token: token,
      user: AppUser.fromJson(user),
      expiresAt: DateTime.tryParse((data['expires_at'] as String?) ?? ''),
    );
  }

  Future<AppUser> me(String token) async {
    final payload = await _request('GET', '/api/me', token: token);
    final data = _data(payload);
    final user = data is Map<String, dynamic> ? data['user'] : null;

    if (user is! Map<String, dynamic>) {
      throw ApiException('Respons profil tidak valid.');
    }

    return AppUser.fromJson(user);
  }

  Future<void> logout(String token) async {
    await _request('POST', '/api/logout', token: token);
  }

  /// Statistik koneksi pelanggan (tersambung / putus) dari server.
  Future<ConnectionStats> connectionStats(String token) async {
    final payload = await _request('GET', '/api/stats', token: token);
    final data = _data(payload);

    if (data is! Map<String, dynamic>) {
      throw ApiException('Respons statistik koneksi tidak valid.');
    }

    return ConnectionStats.fromJson(data);
  }

  Future<List<Customer>> customers(
    String token, {
    String? search,
    String? status,
  }) async {
    final payload = await _request(
      'GET',
      '/api/customers',
      token: token,
      query: {'search': search, 'status': status},
    );

    return _list(_data(payload))
        .whereType<Map<String, dynamic>>()
        .map(Customer.fromJson)
        .toList();
  }

  Future<Customer> createCustomer(
    String token, {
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
    final payload = await _request(
      'POST',
      '/api/customers',
      token: token,
      body: {
        'name': name.trim(),
        'phone': phone.trim(),
        'internet_number': internetNumber.trim(),
        'monthly_price': monthlyPrice,
        'is_active': isActive,
        'pppoe_username': pppoeUsername.trim(),
        'pppoe_password': pppoePassword,
        'profile': profile.trim(),
        'address': address.trim(),
      },
    );
    final data = _data(payload);
    final customer = data is Map<String, dynamic> ? data['customer'] : null;

    if (customer is! Map<String, dynamic>) {
      throw ApiException('Respons tambah pelanggan tidak valid.');
    }

    return Customer.fromJson(customer);
  }

  Future<Customer> updateCustomer(
    String token, {
    required String id,
    required String name,
    required String phone,
    required String internetNumber,
    required int monthlyPrice,
    required bool isActive,
    required String profile,
    required String address,
  }) async {
    final payload = await _request(
      'PUT',
      '/api/customers/$id',
      token: token,
      body: {
        'name': name.trim(),
        'phone': phone.trim(),
        'internet_number': internetNumber.trim(),
        'monthly_price': monthlyPrice,
        'is_active': isActive,
        'profile': profile.trim(),
        'address': address.trim(),
      },
    );
    final data = _data(payload);
    final customer = data is Map<String, dynamic> ? data['customer'] : null;

    if (customer is! Map<String, dynamic>) {
      throw ApiException('Respons ubah pelanggan tidak valid.');
    }

    return Customer.fromJson(customer);
  }

  Future<void> deleteCustomer(String token, String id) async {
    await _request('DELETE', '/api/customers/$id', token: token);
  }

  Future<List<Invoice>> invoices(String token, {String? status}) async {
    final payload = await _request(
      'GET',
      '/api/invoices',
      token: token,
      query: {'status': status},
    );

    return _list(_data(payload))
        .whereType<Map<String, dynamic>>()
        .map(Invoice.fromJson)
        .toList();
  }

  Future<InvoicePaymentResult> setInvoicePaid(
    String token,
    String id, {
    required bool paid,
  }) async {
    final payload = await _request(
      'PATCH',
      '/api/invoices/$id/paid',
      token: token,
      body: {'paid': paid},
    );
    final data = _data(payload);
    final invoice = data is Map<String, dynamic> ? data['invoice'] : null;

    if (invoice is! Map<String, dynamic>) {
      throw ApiException('Respons status tagihan tidak valid.');
    }

    final whatsapp = data is Map<String, dynamic> ? data['whatsapp'] : null;

    return InvoicePaymentResult(
      invoice: Invoice.fromJson(invoice),
      whatsappSent:
          whatsapp is Map<String, dynamic> && whatsapp['sent'] == true,
      whatsappMessage: whatsapp is Map<String, dynamic>
          ? (whatsapp['message'] as String?)?.trim()
          : null,
    );
  }

  /// Ringkasan jumlah data pada menu Monitor.
  Future<MonitorOverview> monitorOverview(String token) async {
    final payload = await _request('GET', '/api/monitor', token: token);
    final data = _data(payload);

    if (data is! Map<String, dynamic>) {
      throw ApiException('Respons ringkasan monitor tidak valid.');
    }

    return MonitorOverview.fromJson(data);
  }

  /// Sesi PPPoE yang sedang online.
  Future<MonitorResult<PppoeSession>> pppoeSessions(String token) async {
    return _monitorList(token, '/api/monitor/pppoe', PppoeSession.fromJson);
  }

  /// Daftar DHCP lease.
  Future<MonitorResult<DhcpLease>> dhcpLeases(String token) async {
    return _monitorList(token, '/api/monitor/dhcp-leases', DhcpLease.fromJson);
  }

  /// Daftar static user hotspot.
  Future<MonitorResult<HotspotUser>> staticUsers(String token) async {
    return _monitorList(
      token,
      '/api/monitor/static-users',
      HotspotUser.fromJson,
    );
  }

  /// Daftar simple queue beserta trafik realtime.
  Future<MonitorResult<SimpleQueue>> simpleQueues(String token) async {
    return _monitorList(
      token,
      '/api/monitor/simple-queues',
      SimpleQueue.fromJson,
    );
  }

  Future<MonitorResult<T>> _monitorList<T>(
    String token,
    String path,
    T Function(Map<String, dynamic>) parse,
  ) async {
    final payload = await _request('GET', path, token: token);
    final data = _data(payload);

    if (data is! Map<String, dynamic>) {
      throw ApiException('Respons data monitor tidak valid.');
    }

    return MonitorResult<T>.fromJson(data, parse);
  }
}
