import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tjtech_mobile/app.dart';
import 'package:tjtech_mobile/widgets/customer_tile.dart';
import 'package:tjtech_mobile/widgets/invoice_tile.dart';
import 'package:tjtech_mobile/widgets/monitor_rows.dart';

Future<void> _openDemoMode(WidgetTester tester) async {
  final demoButton = find.text('Coba mode demo');
  await tester.ensureVisible(demoButton);
  await tester.pumpAndSettle();
  await tester.tap(demoButton);
  await tester.pumpAndSettle();
}

void main() {
  setUpAll(() async {
    Intl.defaultLocale = 'id_ID';
    await initializeDateFormatting('id_ID');
  });

  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('menampilkan halaman masuk dengan alamat server BillNet', (
    tester,
  ) async {
    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();

    expect(find.text('Masuk ke akun Anda'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
    expect(find.text('pay.mufind.net'), findsOneWidget);
    expect(find.text('Coba mode demo'), findsOneWidget);
  });

  testWidgets('validasi form masuk berjalan', (tester) async {
    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();

    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(find.text('Email wajib diisi'), findsOneWidget);
    expect(find.text('Password wajib diisi'), findsOneWidget);
  });

  testWidgets('mode demo menampilkan empat menu utama BillNet', (tester) async {
    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();

    await _openDemoMode(tester);

    expect(find.text('Dashboard'), findsWidgets);
    expect(find.text('Pelanggan'), findsWidgets);
    expect(find.text('Tagihan'), findsWidgets);
    expect(find.text('Monitor'), findsWidgets);
  });

  testWidgets('navigasi, detail pelanggan, dan detail tagihan berjalan', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();
    await _openDemoMode(tester);

    expect(find.text('Dashboard'), findsWidgets);

    await tester.tap(find.text('Pelanggan'));
    await tester.pumpAndSettle();
    expect(find.text('Manajemen Pelanggan'), findsOneWidget);
    expect(find.byType(CustomerTile), findsWidgets);

    await tester.tap(find.byType(CustomerTile).first);
    await tester.pumpAndSettle();
    expect(find.text('Detail Pelanggan'), findsOneWidget);
    expect(find.text('Informasi Pelanggan'), findsOneWidget);

    await tester.tap(find.byTooltip('Tutup'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Tagihan').first);
    await tester.pumpAndSettle();
    expect(find.byType(InvoiceTile), findsWidgets);

    await tester.tap(find.byType(InvoiceTile).first);
    await tester.pumpAndSettle();
    expect(find.text('Detail Tagihan'), findsOneWidget);
    expect(find.text('Rincian Tagihan'), findsOneWidget);
  });

  testWidgets('form tambah pelanggan terbuka', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();
    await _openDemoMode(tester);

    await tester.tap(find.text('Pelanggan'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Tambah'));
    await tester.pumpAndSettle();
    expect(find.text('Tambah Pelanggan'), findsOneWidget);
    expect(find.text('Nama lengkap'), findsOneWidget);

    await tester.scrollUntilVisible(
      find.text('Simpan Pelanggan'),
      220,
      scrollable: find.byType(Scrollable).last,
    );
    expect(find.text('Simpan Pelanggan'), findsOneWidget);
  });

  testWidgets('menu Monitor menampilkan empat pemantauan jaringan', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(const BillNetApp());
    await tester.pumpAndSettle();
    await _openDemoMode(tester);

    await tester.tap(find.text('Monitor').first);
    await tester.pumpAndSettle();

    expect(find.text('Pemantauan Jaringan'), findsOneWidget);
    expect(find.text('PPPoE Monitoring'), findsOneWidget);
    expect(find.text('DHCP Leases'), findsOneWidget);
    expect(find.text('Static User'), findsOneWidget);
    expect(find.text('Simple Queue'), findsOneWidget);

    await tester.tap(find.text('PPPoE Monitoring'));
    await tester.pumpAndSettle();

    expect(find.text('Status online & offline pelanggan'), findsOneWidget);
    expect(find.byType(PppoeSessionTile), findsWidgets);
  });
}
