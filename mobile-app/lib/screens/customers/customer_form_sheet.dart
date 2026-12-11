import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import '../../data/app_scope.dart';
import '../../models/customer.dart';
import '../../theme/app_colors.dart';
import '../../widgets/app_sheet.dart';

Future<Customer?> showCustomerFormSheet(
  BuildContext context, {
  Customer? customer,
}) {
  return showAppSheet<Customer>(
    context,
    builder: (context) => _CustomerFormSheet(customer: customer),
  );
}

class _CustomerFormSheet extends StatefulWidget {
  const _CustomerFormSheet({this.customer});

  final Customer? customer;

  @override
  State<_CustomerFormSheet> createState() => _CustomerFormSheetState();
}

class _CustomerFormSheetState extends State<_CustomerFormSheet> {
  final _formKey = GlobalKey<FormState>();

  late final TextEditingController _name;
  late final TextEditingController _phone;
  late final TextEditingController _internetNumber;
  late final TextEditingController _price;
  late final TextEditingController _pppoe;
  late final TextEditingController _profile;
  late final TextEditingController _address;
  late bool _isActive;

  bool get _isEditing => widget.customer != null;

  @override
  void initState() {
    super.initState();
    final customer = widget.customer;
    _name = TextEditingController(text: customer?.name ?? '');
    _phone = TextEditingController(text: customer?.phone ?? '');
    _internetNumber = TextEditingController(
      text: customer?.internetNumber ?? '',
    );
    _price = TextEditingController(
      text: customer == null ? '' : '${customer.monthlyPrice}',
    );
    _pppoe = TextEditingController(text: customer?.pppoeUsername ?? '');
    _profile = TextEditingController(text: customer?.profile ?? '');
    _address = TextEditingController(text: customer?.address ?? '');
    _isActive = customer?.isActive ?? true;
  }

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _internetNumber.dispose();
    _price.dispose();
    _pppoe.dispose();
    _profile.dispose();
    _address.dispose();
    super.dispose();
  }

  void _submit() {
    if (!_formKey.currentState!.validate()) return;

    final store = AppScope.of(context);
    final price = int.tryParse(_price.text.replaceAll(RegExp(r'\D'), '')) ?? 0;

    final Customer saved;
    if (_isEditing) {
      saved = widget.customer!.copyWith(
        name: _name.text.trim(),
        phone: _phone.text.trim(),
        internetNumber: _internetNumber.text.trim(),
        monthlyPrice: price,
        isActive: _isActive,
        pppoeUsername: _pppoe.text.trim(),
        profile: _profile.text.trim(),
        address: _address.text.trim(),
      );
      store.updateCustomer(saved);
    } else {
      saved = store.addCustomer(
        name: _name.text,
        phone: _phone.text,
        internetNumber: _internetNumber.text,
        monthlyPrice: price,
        isActive: _isActive,
        pppoeUsername: _pppoe.text,
        profile: _profile.text,
        address: _address.text,
      );
    }

    Navigator.of(context).pop(saved);
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return AppSheet(
      maxHeightFactor: 0.94,
      child: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 2, 20, 24),
          children: [
            SheetHeader(
              title: _isEditing ? 'Edit Pelanggan' : 'Tambah Pelanggan',
              subtitle: _isEditing
                  ? 'Perbarui data pelanggan TJTech.'
                  : 'Lengkapi data pelanggan baru.',
            ),
            const SizedBox(height: 6),
            TextFormField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Nama lengkap',
                hintText: 'Contoh: Budi Santoso',
                prefixIcon: Icon(Icons.person_outline_rounded, size: 20),
              ),
              validator: (value) {
                if (value == null || value.trim().length < 3) {
                  return 'Nama minimal 3 karakter';
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _phone,
              keyboardType: TextInputType.phone,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Nomor HP',
                hintText: '0812-3456-7890',
                prefixIcon: Icon(Icons.phone_outlined, size: 20),
              ),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _internetNumber,
              textCapitalization: TextCapitalization.characters,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Nomor internet',
                hintText: 'TJ-0015',
                prefixIcon: Icon(Icons.tag_rounded, size: 20),
              ),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return 'Nomor internet wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _price,
              keyboardType: TextInputType.number,
              textInputAction: TextInputAction.next,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: const InputDecoration(
                labelText: 'Tagihan bulanan',
                hintText: '250000',
                prefixIcon: Icon(Icons.payments_outlined, size: 20),
                prefixText: 'Rp ',
              ),
              validator: (value) {
                final price = int.tryParse(value ?? '') ?? 0;
                if (price <= 0) return 'Tagihan bulanan wajib diisi';
                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _profile,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Paket / profil',
                hintText: 'Home 20 Mbps',
                prefixIcon: Icon(Icons.wifi_rounded, size: 20),
              ),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _pppoe,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Username PPPoE',
                hintText: 'budi01',
                prefixIcon: Icon(Icons.router_outlined, size: 20),
              ),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _address,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.done,
              minLines: 1,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Alamat',
                hintText: 'Jl. Melati No. 12, Sukamaju',
                prefixIcon: Icon(Icons.location_on_outlined, size: 20),
              ),
            ),
            const SizedBox(height: 16),
            Material(
              color: scheme.surfaceContainerLow,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: scheme.outlineVariant),
              ),
              clipBehavior: Clip.antiAlias,
              child: SwitchListTile(
                value: _isActive,
                onChanged: (value) => setState(() => _isActive = value),
                activeThumbColor: scheme.onPrimary,
                activeTrackColor: scheme.primary,
                title: const Text(
                  'Pelanggan aktif',
                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
                ),
                subtitle: Text(
                  _isActive
                      ? 'Pelanggan terhubung dan ditagih bulanan.'
                      : 'Pelanggan tidak ditagih bulan ini.',
                  style: TextStyle(
                    fontSize: 11.5,
                    color: scheme.onSurfaceVariant,
                  ),
                ),
                secondary: Icon(
                  _isActive ? Icons.person_rounded : Icons.person_off_rounded,
                  color: _isActive
                      ? AppColors.emerald600
                      : scheme.onSurfaceVariant,
                ),
              ),
            ),
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: _submit,
                icon: const Icon(Icons.check_rounded, size: 20),
                label: Text(
                  _isEditing ? 'Simpan Perubahan' : 'Simpan Pelanggan',
                ),
              ),
            ),
            const SizedBox(height: 8),
            Center(
              child: Text(
                'Data hanya tersimpan di perangkat (mode demo).',
                style: TextStyle(
                  fontSize: 10.5,
                  color: scheme.onSurfaceVariant,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
