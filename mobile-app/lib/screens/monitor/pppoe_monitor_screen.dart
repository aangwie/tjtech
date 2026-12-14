import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../models/monitor_data.dart';
import '../../widgets/monitor_rows.dart';
import 'monitor_list_screen.dart';

class PppoeMonitorScreen extends StatelessWidget {
  const PppoeMonitorScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);

    return MonitorListScreen<PppoeSession>(
      title: 'PPPoE Monitoring',
      subtitle: 'Status online & offline pelanggan',
      icon: Icons.wifi_rounded,
      autoRefresh: const Duration(seconds: 5),
      loader: store.pppoeSessions,
      searchHint: 'Cari nama, username, atau IP',
      searchText: (session) =>
          '${session.customerName} ${session.name} ${session.address} '
          '${session.profile} ${session.callerId} ${session.status}',
      emptyTitle: 'Belum ada data PPPoE',
      emptyMessage:
          'Data pelanggan akan muncul di sini setelah router terhubung.',
      itemBuilder: (context, session) => PppoeSessionTile(session: session),
    );
  }
}
