import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../data/api_client.dart';
import '../../models/monitor_data.dart';
import '../../theme/app_colors.dart';
import '../../utils/formatters.dart';
import '../../widgets/common.dart';

typedef MonitorLoader<T> = Future<MonitorResult<T>> Function();
typedef MonitorItemBuilder<T> = Widget Function(BuildContext context, T item);
typedef MonitorSearchText<T> = String Function(T item);

/// Kerangka layar daftar Monitor (PPPoE, DHCP, Static User, Queue).
///
/// Menangani pemuatan data, pencarian, penarikan untuk muat ulang, serta
/// pembaruan otomatis bila [autoRefresh] diisi.
class MonitorListScreen<T> extends StatefulWidget {
  const MonitorListScreen({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.loader,
    required this.itemBuilder,
    required this.emptyTitle,
    required this.emptyMessage,
    this.searchHint,
    this.searchText,
    this.autoRefresh,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final MonitorLoader<T> loader;
  final MonitorItemBuilder<T> itemBuilder;
  final String emptyTitle;
  final String emptyMessage;
  final String? searchHint;
  final MonitorSearchText<T>? searchText;
  final Duration? autoRefresh;

  @override
  State<MonitorListScreen<T>> createState() => _MonitorListScreenState<T>();
}

class _MonitorListScreenState<T> extends State<MonitorListScreen<T>> {
  final TextEditingController _search = TextEditingController();

  List<T> _items = const [];
  bool _loading = true;
  bool _routerConnected = false;
  String? _error;
  DateTime? _updatedAt;
  Timer? _timer;
  bool _started = false;

  @override
  void initState() {
    super.initState();
    _search.addListener(_onSearchChanged);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_started) return;
    _started = true;
    _load();

    final interval = widget.autoRefresh;
    if (interval != null) {
      _timer = Timer.periodic(interval, (_) => _load(silent: true));
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _search
      ..removeListener(_onSearchChanged)
      ..dispose();
    super.dispose();
  }

  void _onSearchChanged() => setState(() {});

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }

    try {
      final result = await widget.loader();
      if (!mounted) return;

      setState(() {
        _items = result.items;
        _routerConnected = result.routerConnected;
        _updatedAt = result.updatedAt ?? DateTime.now();
        _error = null;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Tidak dapat memuat data monitor.';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final query = _search.text.trim().toLowerCase();
    final searchText = widget.searchText;
    final visible = searchText == null || query.isEmpty
        ? _items
        : _items
              .where((item) => searchText(item).toLowerCase().contains(query))
              .toList();

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 68,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(widget.title),
            const SizedBox(height: 2),
            Text(
              widget.subtitle,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w400,
                color: scheme.onSurfaceVariant,
              ),
            ),
          ],
        ),
        actions: [
          if (widget.autoRefresh != null)
            const Padding(
              padding: EdgeInsets.only(right: 2),
              child: _LiveBadge(),
            ),
          IconButton(
            onPressed: () => _load(),
            tooltip: 'Muat ulang data',
            icon: const Icon(Icons.refresh_rounded, size: 22),
          ),
        ],
      ),
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            if (_error != null)
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                child: _ErrorBanner(message: _error!, onRetry: () => _load()),
              ),
            if (!_routerConnected && !_loading && _error == null)
              const Padding(
                padding: EdgeInsets.fromLTRB(20, 8, 20, 0),
                child: _RouterOfflineBanner(),
              ),
            if (widget.searchHint != null)
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 0),
                child: TextField(
                  controller: _search,
                  textInputAction: TextInputAction.search,
                  decoration: InputDecoration(
                    hintText: widget.searchHint,
                    prefixIcon: const Icon(Icons.search_rounded, size: 21),
                    suffixIcon: query.isEmpty
                        ? null
                        : IconButton(
                            onPressed: _search.clear,
                            tooltip: 'Hapus pencarian',
                            icon: const Icon(Icons.close_rounded, size: 18),
                          ),
                  ),
                ),
              ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 6),
              child: Row(
                children: [
                  Text(
                    '${visible.length} data',
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: scheme.onSurfaceVariant,
                    ),
                  ),
                  const Spacer(),
                  Flexible(
                    child: Text(
                      _updatedAt == null
                          ? 'Memuat...'
                          : 'Diperbarui ${formatClock(_updatedAt!)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.end,
                      style: TextStyle(
                        fontSize: 10.5,
                        color: scheme.onSurfaceVariant.withValues(alpha: 0.85),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: RefreshIndicator(
                onRefresh: () => _load(silent: true),
                child: _loading && _items.isEmpty
                    ? ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        children: const [
                          Padding(
                            padding: EdgeInsets.only(top: 72),
                            child: Center(
                              child: CircularProgressIndicator(
                                strokeWidth: 2.4,
                              ),
                            ),
                          ),
                        ],
                      )
                    : visible.isEmpty
                    ? ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(20, 0, 20, 32),
                        children: [
                          EmptyState(
                            icon: widget.icon,
                            title: query.isEmpty
                                ? widget.emptyTitle
                                : 'Data tidak ditemukan',
                            message: query.isEmpty
                                ? widget.emptyMessage
                                : 'Coba kata kunci lain.',
                          ),
                        ],
                      )
                    : ListView.separated(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(20, 4, 20, 32),
                        itemCount: visible.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) =>
                            widget.itemBuilder(context, visible[index]),
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _LiveBadge extends StatelessWidget {
  const _LiveBadge();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: AppColors.rose50,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: AppColors.rose100),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: const [
          Icon(Icons.circle, size: 7, color: AppColors.rose500),
          SizedBox(width: 4),
          Text(
            'Live',
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: AppColors.rose600,
            ),
          ),
        ],
      ),
    );
  }
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.fromLTRB(14, 12, 8, 12),
      decoration: BoxDecoration(
        color: scheme.errorContainer,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: scheme.error.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.cloud_off_rounded, size: 18, color: scheme.error),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 11.5,
                height: 1.4,
                color: scheme.onErrorContainer,
              ),
            ),
          ),
          TextButton(
            onPressed: onRetry,
            style: TextButton.styleFrom(
              foregroundColor: scheme.error,
              visualDensity: VisualDensity.compact,
            ),
            child: const Text('Coba lagi'),
          ),
        ],
      ),
    );
  }
}

class _RouterOfflineBanner extends StatelessWidget {
  const _RouterOfflineBanner();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.rose50,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.rose100),
      ),
      child: Row(
        children: [
          const Icon(Icons.router_outlined, size: 18, color: AppColors.rose600),
          const SizedBox(width: 10),
          const Expanded(
            child: Text(
              'Router tidak terhubung. Data monitor belum dapat dibaca '
              'dari Mikrotik.',
              style: TextStyle(
                fontSize: 11.5,
                height: 1.4,
                color: AppColors.rose700,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
