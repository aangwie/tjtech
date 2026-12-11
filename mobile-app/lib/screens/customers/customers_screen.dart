import 'package:material_ui/material_ui.dart';

import '../../data/app_scope.dart';
import '../../models/customer.dart';
import '../../widgets/common.dart';
import '../../widgets/customer_tile.dart';
import 'customer_detail_sheet.dart';
import 'customer_form_sheet.dart';

enum _CustomerFilter { all, active, inactive }

class CustomersScreen extends StatefulWidget {
  const CustomersScreen({super.key});

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  final _search = TextEditingController();
  _CustomerFilter _filter = _CustomerFilter.all;

  @override
  void initState() {
    super.initState();
    _search.addListener(_onSearchChanged);
  }

  @override
  void dispose() {
    _search
      ..removeListener(_onSearchChanged)
      ..dispose();
    super.dispose();
  }

  void _onSearchChanged() => setState(() {});

  List<Customer> _filtered(List<Customer> customers) {
    final query = _search.text.trim().toLowerCase();
    return customers.where((customer) {
      final matchFilter = switch (_filter) {
        _CustomerFilter.all => true,
        _CustomerFilter.active => customer.isActive,
        _CustomerFilter.inactive => !customer.isActive,
      };
      if (!matchFilter) return false;
      if (query.isEmpty) return true;
      return customer.name.toLowerCase().contains(query) ||
          customer.internetNumber.toLowerCase().contains(query) ||
          customer.phone.toLowerCase().contains(query) ||
          customer.profile.toLowerCase().contains(query);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final store = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final filtered = _filtered(store.customers);
    final hasQuery = _search.text.trim().isNotEmpty;

    return Scaffold(
      appBar: AppBar(title: const Text('Manajemen Pelanggan')),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'customers_fab',
        onPressed: _addCustomer,
        icon: const Icon(Icons.person_add_alt_1_rounded, size: 20),
        label: const Text('Tambah'),
      ),
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
              child: TextField(
                controller: _search,
                textInputAction: TextInputAction.search,
                decoration: InputDecoration(
                  hintText: 'Cari nama, nomor internet, atau HP',
                  prefixIcon: const Icon(Icons.search_rounded, size: 21),
                  suffixIcon: hasQuery
                      ? IconButton(
                          onPressed: _search.clear,
                          tooltip: 'Hapus pencarian',
                          icon: const Icon(Icons.close_rounded, size: 18),
                        )
                      : null,
                ),
              ),
            ),
            const SizedBox(height: 12),
            SizedBox(
              height: 34,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 20),
                children: [
                  _FilterPill(
                    label: 'Semua',
                    count: store.totalCustomers,
                    selected: _filter == _CustomerFilter.all,
                    onTap: () => setState(() => _filter = _CustomerFilter.all),
                  ),
                  const SizedBox(width: 8),
                  _FilterPill(
                    label: 'Aktif',
                    count: store.activeCustomers,
                    selected: _filter == _CustomerFilter.active,
                    onTap: () =>
                        setState(() => _filter = _CustomerFilter.active),
                  ),
                  const SizedBox(width: 8),
                  _FilterPill(
                    label: 'Nonaktif',
                    count: store.inactiveCustomers,
                    selected: _filter == _CustomerFilter.inactive,
                    onTap: () =>
                        setState(() => _filter = _CustomerFilter.inactive),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 6),
              child: Row(
                children: [
                  Text(
                    '${filtered.length} pelanggan',
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: scheme.onSurfaceVariant,
                    ),
                  ),
                  const Spacer(),
                  Flexible(
                    child: Text(
                      'Kelola data & paket',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.end,
                      style: TextStyle(
                        fontSize: 10.5,
                        color: scheme.onSurfaceVariant.withValues(alpha: 0.8),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: filtered.isEmpty
                  ? EmptyState(
                      icon: Icons.person_search_rounded,
                      title: hasQuery
                          ? 'Pelanggan tidak ditemukan'
                          : 'Belum ada pelanggan',
                      message: hasQuery
                          ? 'Coba kata kunci lain atau ubah filter status.'
                          : 'Tambahkan pelanggan baru untuk mulai menagih.',
                      action: hasQuery
                          ? OutlinedButton(
                              onPressed: () {
                                _search.clear();
                                setState(() => _filter = _CustomerFilter.all);
                              },
                              child: const Text('Reset filter'),
                            )
                          : FilledButton.icon(
                              onPressed: _addCustomer,
                              icon: const Icon(Icons.add_rounded, size: 18),
                              label: const Text('Tambah pelanggan'),
                            ),
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.fromLTRB(20, 4, 20, 110),
                      itemCount: filtered.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (context, index) {
                        final customer = filtered[index];
                        return CustomerTile(
                          customer: customer,
                          onTap: () =>
                              showCustomerDetailSheet(context, customer.id),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _addCustomer() async {
    final result = await showCustomerFormSheet(context);
    if (!mounted || result == null) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('${result.name} berhasil ditambahkan.')),
    );
  }
}

class _FilterPill extends StatelessWidget {
  const _FilterPill({
    required this.label,
    required this.count,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final int count;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return FilterChip(
      selected: selected,
      onSelected: (_) => onTap(),
      showCheckmark: false,
      label: Text('$label · $count'),
      labelStyle: TextStyle(
        fontSize: 11.5,
        fontWeight: FontWeight.w600,
        color: selected ? scheme.onPrimaryContainer : scheme.onSurfaceVariant,
      ),
      backgroundColor: scheme.surface,
      selectedColor: scheme.primaryContainer,
      side: BorderSide(
        color: selected ? scheme.primaryContainer : scheme.outlineVariant,
      ),
      shape: const StadiumBorder(),
      padding: const EdgeInsets.symmetric(horizontal: 4),
      materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
      visualDensity: VisualDensity.compact,
    );
  }
}
