import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:tjtech_mobile/app.dart';
import 'package:tjtech_mobile/widgets/customer_tile.dart';
import 'package:tjtech_mobile/widgets/invoice_tile.dart';

void main() {
  setUpAll(() async {
    Intl.defaultLocale = 'id_ID';
    await initializeDateFormatting('id_ID');
  });

  testWidgets('menampilkan tiga menu utama TJTech', (tester) async {
    await tester.pumpWidget(const TjTechApp());
    await tester.pumpAndSettle();

    expect(find.text('Dashboard'), findsWidgets);
    expect(find.text('Pelanggan'), findsWidgets);
    expect(find.text('Tagihan'), findsWidgets);
    expect(find.textContaining('Versi 26.12.1'), findsNothing);
  });

  testWidgets('navigasi, detail pelanggan, dan detail tagihan berjalan', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(const TjTechApp());
    await tester.pumpAndSettle();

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

    await tester.pumpWidget(const TjTechApp());
    await tester.pumpAndSettle();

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
}
