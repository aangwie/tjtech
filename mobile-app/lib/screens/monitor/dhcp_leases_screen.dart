import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../models/monitor_data.dart';
import '../../widgets/monitor_rows.dart';
import 'monitor_list_screen.dart';

class DhcpLeasesScreen extends StatelessWidget {
  const DhcpLeasesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);

    return MonitorListScreen<DhcpLease>(
      title: 'DHCP Leases',
      subtitle: 'IP address yang dipinjamkan DHCP server',
      icon: Icons.lan_rounded,
      loader: store.dhcpLeases,
      searchHint: 'Cari IP, MAC, atau hostname',
      searchText: (lease) =>
          '${lease.address} ${lease.macAddress} ${lease.hostName} '
          '${lease.comment} ${lease.server}',
      emptyTitle: 'Belum ada DHCP lease',
      emptyMessage:
          'Lease akan muncul setelah DHCP server membagikan alamat IP '
          'ke perangkat pelanggan.',
      itemBuilder: (context, lease) => DhcpLeaseTile(lease: lease),
    );
  }
}
