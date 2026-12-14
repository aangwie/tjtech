import '../models/customer.dart';
import '../models/invoice.dart';
import '../models/monitor_data.dart';

class SeedData {
  const SeedData({required this.customers, required this.invoices});

  final List<Customer> customers;
  final List<Invoice> invoices;
}

/// Data contoh supaya aplikasi langsung bisa dipakai tanpa backend.
///
/// Nantinya data ini bisa diganti dengan hasil request ke API Laravel
/// (`/api/...`) tanpa harus mengubah tampilan.
abstract final class DemoData {
  static const List<_CustomerSeed> _customerSeeds = [
    _CustomerSeed(
      'Budi Santoso',
      '0812-3456-7890',
      'BN-0001',
      250000,
      'Home 20 Mbps',
      'Jl. Melati No. 12, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Siti Aminah',
      '0813-2211-3344',
      'BN-0002',
      200000,
      'Home 10 Mbps',
      'Jl. Kenanga No. 8, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Agus Setiawan',
      '0857-8899-1122',
      'BN-0003',
      350000,
      'Gaming 50 Mbps',
      'Jl. Anggrek No. 21, Cendana',
      true,
    ),
    _CustomerSeed(
      'Dewi Lestari',
      '0821-4455-6677',
      'BN-0004',
      250000,
      'Home 20 Mbps',
      'Jl. Mawar No. 5, Cendana',
      true,
    ),
    _CustomerSeed(
      'Rizky Pratama',
      '0819-7788-9900',
      'BN-0005',
      500000,
      'Bisnis 100 Mbps',
      'Jl. Raya Utama No. 45, Kota',
      true,
    ),
    _CustomerSeed(
      'Nur Hidayah',
      '0852-1122-3344',
      'BN-0006',
      150000,
      'Home 10 Mbps',
      'Jl. Dahlia No. 3, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Joko Susilo',
      '0812-9090-1212',
      'BN-0007',
      300000,
      'Home 30 Mbps',
      'Jl. Flamboyan No. 17, Cendana',
      true,
    ),
    _CustomerSeed(
      'Rina Wati',
      '0856-3344-5566',
      'BN-0008',
      200000,
      'Home 20 Mbps',
      'Jl. Cempaka No. 9, Kota',
      true,
    ),
    _CustomerSeed(
      'Andi Saputra',
      '0813-6677-8899',
      'BN-0009',
      250000,
      'Home 20 Mbps',
      'Jl. Kamboja No. 14, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Maya Sari',
      '0822-5566-7788',
      'BN-0010',
      350000,
      'Bisnis 50 Mbps',
      'Jl. Pahlawan No. 2, Kota',
      true,
    ),
    _CustomerSeed(
      'Hendra Gunawan',
      '0851-2233-4455',
      'BN-0011',
      150000,
      'Home 10 Mbps',
      'Jl. Teratai No. 30, Cendana',
      true,
    ),
    _CustomerSeed(
      'Putri Anjani',
      '0817-9988-7766',
      'BN-0012',
      300000,
      'Home 30 Mbps',
      'Jl. Seroja No. 11, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Fajar Nugroho',
      '0812-1234-5678',
      'BN-0013',
      200000,
      'Home 20 Mbps',
      'Jl. Bougenville No. 6, Cendana',
      false,
    ),
    _CustomerSeed(
      'Lina Marlina',
      '0858-7766-5544',
      'BN-0014',
      250000,
      'Home 20 Mbps',
      'Jl. Sekar No. 19, Kota',
      false,
    ),
  ];

  static SeedData build({DateTime? now}) {
    final today = now ?? DateTime.now();
    final customers = <Customer>[];
    final invoices = <Invoice>[];

    for (var i = 0; i < _customerSeeds.length; i++) {
      final seed = _customerSeeds[i];
      final id = 'c${(i + 1).toString().padLeft(3, '0')}';
      customers.add(
        Customer(
          id: id,
          name: seed.name,
          phone: seed.phone,
          internetNumber: seed.internetNumber,
          monthlyPrice: seed.price,
          isActive: seed.isActive,
          pppoeUsername: _pppoeOf(seed.name, i + 1),
          profile: seed.profile,
          address: seed.address,
          joinedAt: today.subtract(Duration(days: 420 - i * 27)),
        ),
      );

      final dueDay = 5 + (i % 5) * 5;

      invoices.add(
        Invoice(
          id: 'INV-${_stamp(DateTime(today.year, today.month - 1))}-$id',
          customerId: id,
          customerName: seed.name,
          dueDate: DateTime(today.year, today.month - 1, dueDay),
          price: seed.price,
          status: InvoiceStatus.paid,
          paidAmount: seed.price,
          paidAt: DateTime(
            today.year,
            today.month - 1,
            dueDay,
          ).subtract(const Duration(days: 2)),
        ),
      );

      if (!seed.isActive) continue;

      // Sebagian tagihan bulan ini masih belum dibayar.
      final paid = i < 8;
      invoices.add(
        Invoice(
          id: 'INV-${_stamp(DateTime(today.year, today.month))}-$id',
          customerId: id,
          customerName: seed.name,
          dueDate: DateTime(today.year, today.month, dueDay),
          price: seed.price,
          status: paid ? InvoiceStatus.paid : InvoiceStatus.unpaid,
          paidAmount: paid ? seed.price : 0,
          paidAt: paid
              ? DateTime(
                  today.year,
                  today.month,
                  dueDay,
                ).subtract(const Duration(days: 1))
              : null,
        ),
      );

      // Tunggakan lama untuk beberapa pelanggan, agar daftar tagihan
      // punya variasi status.
      if (i == 9 || i == 10) {
        invoices.add(
          Invoice(
            id: 'INV-${_stamp(DateTime(today.year, today.month - 2))}-$id',
            customerId: id,
            customerName: seed.name,
            dueDate: DateTime(today.year, today.month - 2, dueDay),
            price: seed.price,
            status: InvoiceStatus.unpaid,
          ),
        );
      }
    }

    return SeedData(customers: customers, invoices: invoices);
  }

  static String _pppoeOf(String name, int index) {
    final first = name.trim().split(' ').first.toLowerCase();
    return '$first${index.toString().padLeft(2, '0')}';
  }

  /// Status PPPoE contoh untuk seluruh pelanggan.
  static List<PppoeSession> pppoeSessions(List<Customer> customers) {
    return [
      for (var i = 0; i < customers.length; i++)
        PppoeSession(
          id: '*${(i + 1).toRadixString(16).toUpperCase()}',
          name: customers[i].pppoeUsername,
          customerName: customers[i].name,
          status: customers[i].isActive ? 'online' : 'offline',
          address: customers[i].isActive ? '10.10.0.${20 + i}' : '',
          callerId: customers[i].isActive
              ? 'AA:BB:CC:0${i % 10}:11:${20 + i}'
              : '',
          uptime: customers[i].isActive
              ? '${1 + i % 6}d${(i * 3) % 24}:${(i * 7) % 60}:11'
              : '',
          service: 'pppoe',
          profile: customers[i].profile,
          bytesIn: customers[i].isActive ? (i + 1) * 734003200 : 0,
          bytesOut: customers[i].isActive ? (i + 1) * 104857600 : 0,
          comment: '${customers[i].name} (${customers[i].internetNumber})',
          disabled: !customers[i].isActive,
        ),
    ];
  }

  /// DHCP lease contoh.
  static List<DhcpLease> dhcpLeases(List<Customer> customers) {
    final active = customers.where((customer) => customer.isActive).toList();

    return [
      for (var i = 0; i < active.length; i++)
        DhcpLease(
          id: '*${(i + 1).toRadixString(16).toUpperCase()}',
          address: '192.168.10.${10 + i}',
          macAddress: 'D4:CA:6D:0${i % 10}:A1:B${i % 10}',
          hostName: active[i].pppoeUsername,
          status: i % 5 == 0 ? 'waiting' : 'bound',
          expiresAfter: i % 5 == 0
              ? '00:02:11'
              : '23:${(59 - i).toString().padLeft(2, '0')}:00',
          server: 'dhcp-lan',
          comment: active[i].name,
          isDynamic: true,
          disabled: false,
        ),
    ];
  }

  /// Static user hotspot contoh.
  static List<HotspotUser> staticUsers(List<Customer> customers) {
    final active = customers.where((customer) => customer.isActive).toList();

    return [
      for (var i = 0; i < active.length; i++)
        HotspotUser(
          id: '*${(i + 1).toRadixString(16).toUpperCase()}',
          name: 'hs-${active[i].pppoeUsername}',
          profile: i.isEven ? '1-Day' : '7-Days',
          uptime: '${i % 4}d${(i * 5) % 24}:${(i * 11) % 60}:00',
          bytesIn: (i + 1) * 209715200,
          bytesOut: (i + 1) * 31457280,
          comment: active[i].name,
          limitUptime: i.isEven ? '1d' : '7d',
          disabled: false,
        ),
    ];
  }

  /// Simple queue contoh beserta rate realtime.
  static List<SimpleQueue> simpleQueues(List<Customer> customers) {
    final active = customers.where((customer) => customer.isActive).toList();

    return [
      for (var i = 0; i < active.length; i++)
        SimpleQueue(
          id: '*${(i + 1).toRadixString(16).toUpperCase()}',
          name: 'q-${active[i].pppoeUsername}',
          target: '10.10.0.${20 + i}/32',
          maxLimit: '${5 + i}M/${10 + i * 2}M',
          rateUp: (i * 370000) % 5000000,
          rateDown: (i * 810000) % 20000000,
          bytesUp: (i + 1) * 104857600,
          bytesDown: (i + 1) * 734003200,
          comment: active[i].name,
          disabled: false,
        ),
    ];
  }

  static String _stamp(DateTime date) =>
      '${date.year}${date.month.toString().padLeft(2, '0')}';
}

class _CustomerSeed {
  const _CustomerSeed(
    this.name,
    this.phone,
    this.internetNumber,
    this.price,
    this.profile,
    this.address,
    this.isActive,
  );

  final String name;
  final String phone;
  final String internetNumber;
  final int price;
  final String profile;
  final String address;
  final bool isActive;
}
