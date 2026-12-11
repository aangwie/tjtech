import 'package:material_ui/material_ui.dart';

import 'data/app_scope.dart';
import 'data/app_store.dart';
import 'core/app_info.dart';
import 'screens/home_shell.dart';
import 'theme/app_theme.dart';

class TjTechApp extends StatefulWidget {
  const TjTechApp({super.key});

  @override
  State<TjTechApp> createState() => _TjTechAppState();
}

class _TjTechAppState extends State<TjTechApp> {
  late final AppStore _store = AppStore();

  @override
  void dispose() {
    _store.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AppScope(
      store: _store,
      child: MaterialApp(
        title: AppInfo.name,
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light,
        darkTheme: AppTheme.dark,
        themeMode: ThemeMode.light,
        home: const HomeShell(),
      ),
    );
  }
}
