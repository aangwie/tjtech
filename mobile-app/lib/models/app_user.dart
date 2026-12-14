/// Pengguna yang sedang masuk ke aplikasi.
class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    required this.company,
    this.isDemo = false,
  });

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?)?.trim() ?? '',
      email: (json['email'] as String?)?.trim() ?? '',
      role: (json['role'] as String?)?.trim() ?? '',
      company: (json['company'] as String?)?.trim().isNotEmpty == true
          ? json['company'] as String
          : 'BillNet',
    );
  }

  factory AppUser.demo() => const AppUser(
    id: 0,
    name: 'Mode Demo',
    email: 'demo@billnet.local',
    role: 'demo',
    company: 'BillNet',
    isDemo: true,
  );

  final int id;
  final String name;
  final String email;
  final String role;
  final String company;
  final bool isDemo;

  String get roleLabel => switch (role) {
    'superadmin' => 'Super Admin',
    'admin' => 'Admin',
    'operator' => 'Operator',
    'demo' => 'Demo',
    _ => role.isEmpty ? 'Pengguna' : role,
  };

  String get initials {
    final parts = name
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty)
        .toList();
    if (parts.isEmpty) return 'TJ';
    if (parts.length == 1) {
      final single = parts.first;
      return single.substring(0, single.length > 1 ? 2 : 1).toUpperCase();
    }
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1))
        .toUpperCase();
  }
}
