import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../models/monitor_data.dart';
import '../../widgets/monitor_rows.dart';
import 'monitor_list_screen.dart';

class StaticUsersScreen extends StatelessWidget {
  const StaticUsersScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);

    return MonitorListScreen<HotspotUser>(
      title: 'Static User',
      subtitle: 'Daftar user hotspot terdaftar',
      icon: Icons.person_pin_rounded,
      loader: store.staticUsers,
      searchHint: 'Cari username, profile, atau komentar',
      searchText: (user) => '${user.name} ${user.profile} ${user.comment}',
      emptyTitle: 'Belum ada static user',
      emptyMessage:
          'User hotspot yang dibuat di router akan tampil di halaman ini.',
      itemBuilder: (context, user) => HotspotUserTile(user: user),
    );
  }
}
