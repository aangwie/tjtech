import 'package:material_ui/material_ui.dart';

import '../../core/app_info.dart';
import 'customers/customers_screen.dart';
import 'dashboard/dashboard_screen.dart';
import 'invoices/invoices_screen.dart';
import 'monitor/monitor_screen.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  void _select(int index) {
    if (index == _index) return;
    setState(() => _index = index);
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    final pages = <Widget>[
      DashboardScreen(
        onOpenInvoices: () => _select(2),
        onOpenCustomers: () => _select(1),
      ),
      const CustomersScreen(),
      const InvoicesScreen(),
      const MonitorScreen(),
    ];

    return LayoutBuilder(
      builder: (context, constraints) {
        final showRail = constraints.maxWidth >= 900;
        final extendedRail = constraints.maxWidth >= 1180;

        if (showRail) {
          return Scaffold(
            body: Row(
              children: [
                SafeArea(
                  right: false,
                  child: NavigationRail(
                    selectedIndex: _index,
                    onDestinationSelected: _select,
                    extended: extendedRail,
                    minExtendedWidth: 216,
                    backgroundColor: scheme.surface,
                    indicatorColor: scheme.primaryContainer,
                    useIndicator: true,
                    selectedIconTheme: IconThemeData(
                      color: scheme.onPrimaryContainer,
                    ),
                    unselectedIconTheme: IconThemeData(
                      color: scheme.onSurfaceVariant,
                    ),
                    selectedLabelTextStyle: TextStyle(
                      color: scheme.onPrimaryContainer,
                      fontWeight: FontWeight.w700,
                      fontSize: 12,
                    ),
                    unselectedLabelTextStyle: TextStyle(
                      color: scheme.onSurfaceVariant,
                      fontWeight: FontWeight.w500,
                      fontSize: 12,
                    ),
                    leading: Padding(
                      padding: const EdgeInsets.symmetric(vertical: 18),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              color: scheme.primary,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Icon(
                              Icons.bolt_rounded,
                              color: scheme.onPrimary,
                              size: 24,
                            ),
                          ),
                          if (extendedRail) ...[
                            const SizedBox(width: 10),
                            const Text(
                              AppInfo.company,
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w800,
                                letterSpacing: -0.4,
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    destinations: const [
                      NavigationRailDestination(
                        icon: Icon(Icons.space_dashboard_outlined),
                        selectedIcon: Icon(Icons.space_dashboard_rounded),
                        label: Text('Dashboard'),
                      ),
                      NavigationRailDestination(
                        icon: Icon(Icons.people_alt_outlined),
                        selectedIcon: Icon(Icons.people_alt_rounded),
                        label: Text('Pelanggan'),
                      ),
                      NavigationRailDestination(
                        icon: Icon(Icons.receipt_long_outlined),
                        selectedIcon: Icon(Icons.receipt_long_rounded),
                        label: Text('Tagihan'),
                      ),
                      NavigationRailDestination(
                        icon: Icon(Icons.monitor_heart_outlined),
                        selectedIcon: Icon(Icons.monitor_heart_rounded),
                        label: Text('Monitor'),
                      ),
                    ],
                  ),
                ),
                VerticalDivider(width: 1, color: scheme.outlineVariant),
                Expanded(
                  child: IndexedStack(index: _index, children: pages),
                ),
              ],
            ),
          );
        }

        return Scaffold(
          body: IndexedStack(index: _index, children: pages),
          bottomNavigationBar: DecoratedBox(
            decoration: BoxDecoration(
              color: scheme.surface,
              border: Border(top: BorderSide(color: scheme.outlineVariant)),
            ),
            child: NavigationBar(
              selectedIndex: _index,
              onDestinationSelected: _select,
              destinations: const [
                NavigationDestination(
                  icon: Icon(Icons.space_dashboard_outlined),
                  selectedIcon: Icon(Icons.space_dashboard_rounded),
                  label: 'Dashboard',
                ),
                NavigationDestination(
                  icon: Icon(Icons.people_alt_outlined),
                  selectedIcon: Icon(Icons.people_alt_rounded),
                  label: 'Pelanggan',
                ),
                NavigationDestination(
                  icon: Icon(Icons.receipt_long_outlined),
                  selectedIcon: Icon(Icons.receipt_long_rounded),
                  label: 'Tagihan',
                ),
                NavigationDestination(
                  icon: Icon(Icons.monitor_heart_outlined),
                  selectedIcon: Icon(Icons.monitor_heart_rounded),
                  label: 'Monitor',
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
