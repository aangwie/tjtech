import '../models/customer.dart';
import '../models/invoice.dart';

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
      'TJ-0001',
      250000,
      'Home 20 Mbps',
      'Jl. Melati No. 12, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Siti Aminah',
      '0813-2211-3344',
      'TJ-0002',
      200000,
      'Home 10 Mbps',
      'Jl. Kenanga No. 8, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Agus Setiawan',
      '0857-8899-1122',
      'TJ-0003',
      350000,
      'Gaming 50 Mbps',
      'Jl. Anggrek No. 21, Cendana',
      true,
    ),
    _CustomerSeed(
      'Dewi Lestari',
      '0821-4455-6677',
      'TJ-0004',
      250000,
      'Home 20 Mbps',
      'Jl. Mawar No. 5, Cendana',
      true,
    ),
    _CustomerSeed(
      'Rizky Pratama',
      '0819-7788-9900',
      'TJ-0005',
      500000,
      'Bisnis 100 Mbps',
      'Jl. Raya Utama No. 45, Kota',
      true,
    ),
    _CustomerSeed(
      'Nur Hidayah',
      '0852-1122-3344',
      'TJ-0006',
      150000,
      'Home 10 Mbps',
      'Jl. Dahlia No. 3, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Joko Susilo',
      '0812-9090-1212',
      'TJ-0007',
      300000,
      'Home 30 Mbps',
      'Jl. Flamboyan No. 17, Cendana',
      true,
    ),
    _CustomerSeed(
      'Rina Wati',
      '0856-3344-5566',
      'TJ-0008',
      200000,
      'Home 20 Mbps',
      'Jl. Cempaka No. 9, Kota',
      true,
    ),
    _CustomerSeed(
      'Andi Saputra',
      '0813-6677-8899',
      'TJ-0009',
      250000,
      'Home 20 Mbps',
      'Jl. Kamboja No. 14, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Maya Sari',
      '0822-5566-7788',
      'TJ-0010',
      350000,
      'Bisnis 50 Mbps',
      'Jl. Pahlawan No. 2, Kota',
      true,
    ),
    _CustomerSeed(
      'Hendra Gunawan',
      '0851-2233-4455',
      'TJ-0011',
      150000,
      'Home 10 Mbps',
      'Jl. Teratai No. 30, Cendana',
      true,
    ),
    _CustomerSeed(
      'Putri Anjani',
      '0817-9988-7766',
      'TJ-0012',
      300000,
      'Home 30 Mbps',
      'Jl. Seroja No. 11, Sukamaju',
      true,
    ),
    _CustomerSeed(
      'Fajar Nugroho',
      '0812-1234-5678',
      'TJ-0013',
      200000,
      'Home 20 Mbps',
      'Jl. Bougenville No. 6, Cendana',
      false,
    ),
    _CustomerSeed(
      'Lina Marlina',
      '0858-7766-5544',
      'TJ-0014',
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
