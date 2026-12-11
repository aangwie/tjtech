import 'package:flutter/widgets.dart';

import 'app_store.dart';

/// Menyediakan [AppStore] ke seluruh widget tree dan membangun ulang
/// widget yang bergantung pada data ketika terjadi perubahan.
class AppScope extends InheritedNotifier<AppStore> {
  const AppScope({super.key, required AppStore store, required super.child})
    : super(notifier: store);

  static AppStore of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<AppScope>();
    assert(scope != null, 'AppScope tidak ditemukan di widget tree.');
    return scope!.notifier!;
  }
}
