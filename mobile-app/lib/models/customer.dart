/// Data pelanggan BillNet.
class Customer {
  const Customer({
    required this.id,
    required this.name,
    required this.phone,
    required this.internetNumber,
    required this.monthlyPrice,
    required this.isActive,
    required this.pppoeUsername,
    required this.profile,
    required this.address,
    required this.joinedAt,
  });

  factory Customer.fromJson(Map<String, dynamic> json) {
    return Customer(
      id: '${json['id'] ?? ''}',
      name: (json['name'] as String?)?.trim() ?? '',
      phone: (json['phone'] as String?)?.trim() ?? '',
      internetNumber: (json['internet_number'] as String?)?.trim() ?? '',
      monthlyPrice: (json['monthly_price'] as num?)?.toInt() ?? 0,
      isActive: json['is_active'] == true,
      pppoeUsername: (json['pppoe_username'] as String?)?.trim() ?? '',
      profile: (json['profile'] as String?)?.trim() ?? '',
      address: (json['address'] as String?)?.trim() ?? '',
      joinedAt:
          DateTime.tryParse('${json['joined_at'] ?? ''}') ?? DateTime.now(),
    );
  }

  final String id;
  final String name;
  final String phone;
  final String internetNumber;
  final int monthlyPrice;
  final bool isActive;
  final String pppoeUsername;
  final String profile;
  final String address;
  final DateTime joinedAt;

  Customer copyWith({
    String? name,
    String? phone,
    String? internetNumber,
    int? monthlyPrice,
    bool? isActive,
    String? pppoeUsername,
    String? profile,
    String? address,
    DateTime? joinedAt,
  }) {
    return Customer(
      id: id,
      name: name ?? this.name,
      phone: phone ?? this.phone,
      internetNumber: internetNumber ?? this.internetNumber,
      monthlyPrice: monthlyPrice ?? this.monthlyPrice,
      isActive: isActive ?? this.isActive,
      pppoeUsername: pppoeUsername ?? this.pppoeUsername,
      profile: profile ?? this.profile,
      address: address ?? this.address,
      joinedAt: joinedAt ?? this.joinedAt,
    );
  }
}
