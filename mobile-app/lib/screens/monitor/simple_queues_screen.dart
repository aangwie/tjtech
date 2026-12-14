import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../models/monitor_data.dart';
import '../../widgets/monitor_rows.dart';
import 'monitor_list_screen.dart';

class SimpleQueuesScreen extends StatelessWidget {
  const SimpleQueuesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);

    return MonitorListScreen<SimpleQueue>(
      title: 'Simple Queue',
      subtitle: 'Limitasi bandwidth user secara realtime',
      icon: Icons.speed_rounded,
      autoRefresh: const Duration(seconds: 5),
      loader: store.simpleQueues,
      searchHint: 'Cari nama queue atau target',
      searchText: (queue) => '${queue.name} ${queue.target} ${queue.comment}',
      emptyTitle: 'Belum ada simple queue',
      emptyMessage:
          'Queue akan tampil di sini setelah dibuat pada router Mikrotik.',
      itemBuilder: (context, queue) => SimpleQueueTile(queue: queue),
    );
  }
}
