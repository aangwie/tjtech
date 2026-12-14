import 'dart:async';

import 'package:material_ui/material_ui.dart';

import 'core/app_info.dart';
import 'data/app_scope.dart';
import 'data/app_store.dart';
import 'screens/auth/login_screen.dart';
import 'screens/home_shell.dart';
import 'theme/app_colors.dart';
import 'theme/app_theme.dart';

class BillNetApp extends StatefulWidget {
  const BillNetApp({super.key});

  @override
  State<BillNetApp> createState() => _BillNetAppState();
}

class _BillNetAppState extends State<BillNetApp> {
  late final AppStore _store = AppStore();

  @override
  void initState() {
    super.initState();
    unawaited(_store.restoreSession());
  }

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
        home: const _AuthGate(),
      ),
    );
  }
}

class _AuthGate extends StatelessWidget {
  const _AuthGate();

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);

    final Widget child;
    if (store.isRestoring) {
      child = const _SplashScreen();
    } else if (store.isAuthenticated) {
      child = const HomeShell();
    } else {
      child = const LoginScreen();
    }

    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 260),
      switchInCurve: Curves.easeOut,
      switchOutCurve: Curves.easeIn,
      child: KeyedSubtree(
        key: ValueKey(
          store.isRestoring
              ? 'splash'
              : store.isAuthenticated
              ? 'home'
              : 'login',
        ),
        child: child,
      ),
    );
  }
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: scheme.primary,
                borderRadius: BorderRadius.circular(22),
              ),
              child: Icon(
                Icons.bolt_rounded,
                color: scheme.onPrimary,
                size: 40,
              ),
            ),
            const SizedBox(height: 20),
            const Text(
              AppInfo.name,
              style: TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.6,
              ),
            ),
            const SizedBox(height: 20),
            const SizedBox(
              width: 22,
              height: 22,
              child: CircularProgressIndicator(strokeWidth: 2.4),
            ),
            const SizedBox(height: 14),
            Text(
              'Menyiapkan sesi…',
              style: TextStyle(fontSize: 11.5, color: AppColors.zinc500),
            ),
          ],
        ),
      ),
    );
  }
}
