import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:tjtech_mobile/data/api_client.dart';

ApiClient _clientReturning(
  Map<String, dynamic> payload, {
  int status = 200,
  void Function(http.Request request)? onRequest,
}) {
  return ApiClient(
    baseUrl: 'https://example.test',
    client: MockClient((request) async {
      onRequest?.call(request);
      return http.Response(
        jsonEncode(payload),
        status,
        headers: {'content-type': 'application/json'},
      );
    }),
  );
}

void main() {
  test('login mem-parsing token dan profil pengguna', () async {
    final api = _clientReturning({
      'success': true,
      'message': 'Login berhasil.',
      'data': {
        'token': 'token-uji',
        'expires_at': '2027-01-01T00:00:00+00:00',
        'user': {
          'id': 7,
          'name': 'Admin TJTech',
          'email': 'admin@tjtech.test',
          'role': 'admin',
          'company': 'TJTech Network',
        },
      },
    });

    final session = await api.login(
      email: 'admin@tjtech.test',
      password: 'rahasia',
    );

    expect(session.token, 'token-uji');
    expect(session.user.name, 'Admin TJTech');
    expect(session.user.company, 'TJTech Network');
    expect(session.user.roleLabel, 'Admin');
  });

  test('pesan kesalahan server diteruskan sebagai ApiException', () async {
    final api = _clientReturning({
      'success': false,
      'message': 'Email atau password salah.',
    }, status: 401);

    expect(
      () => api.login(email: 'admin@tjtech.test', password: 'salah'),
      throwsA(
        isA<ApiException>()
            .having((error) => error.statusCode, 'status', 401)
            .having(
              (error) => error.message,
              'message',
              'Email atau password salah.',
            ),
      ),
    );
  });

  test('daftar pelanggan dipetakan ke model Customer', () async {
    final api = _clientReturning({
      'success': true,
      'data': [
        {
          'id': '12',
          'name': 'Budi',
          'phone': '0812',
          'internet_number': 'TJ-12',
          'monthly_price': 250000,
          'is_active': true,
          'pppoe_username': 'budi12',
          'profile': 'Home 20 Mbps',
          'address': 'Jl. Melati',
          'joined_at': '2026-01-02T03:04:05+00:00',
        },
      ],
    });

    final customers = await api.customers('token-uji');

    expect(customers, hasLength(1));
    expect(customers.first.id, '12');
    expect(customers.first.monthlyPrice, 250000);
    expect(customers.first.isActive, isTrue);
  });

  test('token dikirim melalui header Authorization', () async {
    String? authorization;

    final api = _clientReturning(
      {
        'success': true,
        'data': [
          {
            'id': '1',
            'customer_id': '12',
            'customer_name': 'Budi',
            'due_date': '2026-12-10',
            'price': 250000,
            'status': 'unpaid',
            'paid_amount': 0,
            'paid_at': null,
          },
        ],
      },
      onRequest: (request) {
        authorization = request.headers['Authorization'];
      },
    );

    final invoices = await api.invoices('token-uji');

    expect(authorization, 'Bearer token-uji');
    expect(invoices.single.customerName, 'Budi');
    expect(invoices.single.isPaid, isFalse);
  });

  test('statistik koneksi dipetakan ke model ConnectionStats', () async {
    final api = _clientReturning({
      'success': true,
      'data': {
        'total_customers': 120,
        'connected_customers': 98,
        'disconnected_customers': 22,
        'router_connected': true,
        'source': 'router',
      },
    });

    final stats = await api.connectionStats('token-uji');

    expect(stats.totalCustomers, 120);
    expect(stats.connectedCustomers, 98);
    expect(stats.disconnectedCustomers, 22);
    expect(stats.routerConnected, isTrue);
    expect(stats.isLive, isTrue);
  });

  test('status notifikasi WhatsApp ikut dibaca saat tagihan lunas', () async {
    final api = _clientReturning({
      'success': true,
      'data': {
        'invoice': {
          'id': '1',
          'customer_id': '12',
          'customer_name': 'Budi',
          'due_date': '2026-12-10',
          'price': 250000,
          'status': 'paid',
          'paid_amount': 250000,
          'paid_at': '2026-12-14T08:00:00+00:00',
        },
        'whatsapp': {'sent': true, 'message': 'Notifikasi WhatsApp terkirim.'},
      },
    });

    final result = await api.setInvoicePaid('token-uji', '1', paid: true);

    expect(result.invoice.isPaid, isTrue);
    expect(result.whatsappSent, isTrue);
    expect(result.whatsappMessage, 'Notifikasi WhatsApp terkirim.');
  });

  test('ringkasan monitor dipetakan ke MonitorOverview', () async {
    final api = _clientReturning({
      'success': true,
      'data': {
        'router_connected': true,
        'pppoe_active': 12,
        'dhcp_leases': 8,
        'static_users': 5,
        'simple_queues': 3,
        'updated_at': '2026-12-14T09:15:00+00:00',
      },
    });

    final overview = await api.monitorOverview('token-uji');

    expect(overview.routerConnected, isTrue);
    expect(overview.pppoeActive, 12);
    expect(overview.dhcpLeases, 8);
    expect(overview.staticUsers, 5);
    expect(overview.simpleQueues, 3);
    expect(overview.updatedAt, isNotNull);
  });

  test('daftar sesi PPPoE dipetakan ke model PppoeSession', () async {
    final api = _clientReturning({
      'success': true,
      'data': {
        'router_connected': true,
        'total': 1,
        'updated_at': '2026-12-14T09:15:00+00:00',
        'items': [
          {
            'id': '*A',
            'name': 'budi01',
            'customer_name': 'Budi',
            'status': 'online',
            'address': '10.10.0.20',
            'caller_id': 'AA:BB:CC:DD:EE:FF',
            'uptime': '1d02:03:04',
            'service': 'pppoe',
            'profile': 'Home 20 Mbps',
            'bytes_in': 734003200,
            'bytes_out': 104857600,
            'comment': 'Budi (BN-0001)',
            'disabled': false,
          },
        ],
      },
    });

    final result = await api.pppoeSessions('token-uji');

    expect(result.routerConnected, isTrue);
    expect(result.total, 1);
    expect(result.items.single.customerName, 'Budi');
    expect(result.items.single.isOnline, isTrue);
    expect(result.items.single.uptime, '1d02:03:04');
    expect(result.items.single.bytesIn, 734003200);
  });

  test('daftar simple queue memuat rate dan limit', () async {
    final api = _clientReturning({
      'success': true,
      'data': {
        'router_connected': true,
        'total': 1,
        'items': [
          {
            'id': '*1',
            'name': 'q-budi01',
            'target': '10.10.0.20/32',
            'max_limit': '5M/10M',
            'rate_up': 1200000,
            'rate_down': 5400000,
            'bytes_up': 104857600,
            'bytes_down': 734003200,
            'comment': 'Budi',
            'disabled': false,
          },
        ],
      },
    });

    final result = await api.simpleQueues('token-uji');
    final queue = result.items.single;

    expect(queue.name, 'q-budi01');
    expect(queue.maxLimit, '5M/10M');
    expect(queue.rateTotal, 6600000);
    expect(queue.bytesDown, 734003200);
  });
}
