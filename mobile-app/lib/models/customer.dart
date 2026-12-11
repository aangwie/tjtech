/// Data pelanggan TJTech.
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
