/// Ringkasan jumlah data pada halaman Monitor.
class MonitorOverview {
  const MonitorOverview({
    required this.routerConnected,
    required this.pppoeActive,
    required this.dhcpLeases,
    required this.staticUsers,
    required this.simpleQueues,
    this.updatedAt,
  });

  factory MonitorOverview.fromJson(Map<String, dynamic> json) {
    return MonitorOverview(
      routerConnected: json['router_connected'] == true,
      pppoeActive: (json['pppoe_active'] as num?)?.toInt() ?? 0,
      dhcpLeases: (json['dhcp_leases'] as num?)?.toInt() ?? 0,
      staticUsers: (json['static_users'] as num?)?.toInt() ?? 0,
      simpleQueues: (json['simple_queues'] as num?)?.toInt() ?? 0,
      updatedAt: DateTime.tryParse('${json['updated_at'] ?? ''}'),
    );
  }

  static const MonitorOverview empty = MonitorOverview(
    routerConnected: false,
    pppoeActive: 0,
    dhcpLeases: 0,
    staticUsers: 0,
    simpleQueues: 0,
  );

  final bool routerConnected;
  final int pppoeActive;
  final int dhcpLeases;
  final int staticUsers;
  final int simpleQueues;
  final DateTime? updatedAt;
}

/// Hasil satu endpoint monitor: status router dan daftar datanya.
class MonitorResult<T> {
  const MonitorResult({
    required this.routerConnected,
    required this.items,
    this.updatedAt,
  });

  factory MonitorResult.fromJson(
    Map<String, dynamic> json,
    T Function(Map<String, dynamic>) parse,
  ) {
    final rawItems = json['items'];

    return MonitorResult<T>(
      routerConnected: json['router_connected'] == true,
      items: rawItems is List
          ? rawItems
                .whereType<Map<String, dynamic>>()
                .map(parse)
                .toList(growable: false)
          : const [],
      updatedAt: DateTime.tryParse('${json['updated_at'] ?? ''}'),
    );
  }

  final bool routerConnected;
  final List<T> items;
  final DateTime? updatedAt;

  int get total => items.length;
}

/// Sesi PPPoE pelanggan beserta status online/offline-nya.
class PppoeSession {
  const PppoeSession({
    required this.id,
    required this.name,
    required this.customerName,
    required this.status,
    required this.address,
    required this.callerId,
    required this.uptime,
    required this.service,
    required this.profile,
    required this.bytesIn,
    required this.bytesOut,
    required this.comment,
    required this.disabled,
  });

  factory PppoeSession.fromJson(Map<String, dynamic> json) {
    return PppoeSession(
      id: '${json['id'] ?? ''}',
      name: (json['name'] as String?)?.trim() ?? '',
      customerName: (json['customer_name'] as String?)?.trim() ?? '',
      status: (json['status'] as String?)?.trim() ?? 'offline',
      address: (json['address'] as String?)?.trim() ?? '',
      callerId: (json['caller_id'] as String?)?.trim() ?? '',
      uptime: (json['uptime'] as String?)?.trim() ?? '',
      service: (json['service'] as String?)?.trim() ?? '',
      profile: (json['profile'] as String?)?.trim() ?? '',
      bytesIn: (json['bytes_in'] as num?)?.toInt() ?? 0,
      bytesOut: (json['bytes_out'] as num?)?.toInt() ?? 0,
      comment: (json['comment'] as String?)?.trim() ?? '',
      disabled: json['disabled'] == true,
    );
  }

  final String id;
  final String name;
  final String customerName;
  final String status;
  final String address;
  final String callerId;
  final String uptime;
  final String service;
  final String profile;
  final int bytesIn;
  final int bytesOut;
  final String comment;
  final bool disabled;

  bool get isOnline => status.toLowerCase() == 'online';
}

/// Satu baris DHCP lease pada router.
class DhcpLease {
  const DhcpLease({
    required this.id,
    required this.address,
    required this.macAddress,
    required this.hostName,
    required this.status,
    required this.expiresAfter,
    required this.server,
    required this.comment,
    required this.isDynamic,
    required this.disabled,
  });

  factory DhcpLease.fromJson(Map<String, dynamic> json) {
    return DhcpLease(
      id: '${json['id'] ?? ''}',
      address: (json['address'] as String?)?.trim() ?? '',
      macAddress: (json['mac_address'] as String?)?.trim() ?? '',
      hostName: (json['host_name'] as String?)?.trim() ?? '',
      status: (json['status'] as String?)?.trim() ?? 'unknown',
      expiresAfter: (json['expires_after'] as String?)?.trim() ?? '',
      server: (json['server'] as String?)?.trim() ?? '',
      comment: (json['comment'] as String?)?.trim() ?? '',
      isDynamic: json['dynamic'] == true,
      disabled: json['disabled'] == true,
    );
  }

  final String id;
  final String address;
  final String macAddress;
  final String hostName;
  final String status;
  final String expiresAfter;
  final String server;
  final String comment;
  final bool isDynamic;
  final bool disabled;

  bool get isBound => status.toLowerCase() == 'bound';
}

/// User hotspot statis (Static User) pada router.
class HotspotUser {
  const HotspotUser({
    required this.id,
    required this.name,
    required this.profile,
    required this.uptime,
    required this.bytesIn,
    required this.bytesOut,
    required this.comment,
    required this.limitUptime,
    required this.disabled,
  });

  factory HotspotUser.fromJson(Map<String, dynamic> json) {
    return HotspotUser(
      id: '${json['id'] ?? ''}',
      name: (json['name'] as String?)?.trim() ?? '',
      profile: (json['profile'] as String?)?.trim() ?? '',
      uptime: (json['uptime'] as String?)?.trim() ?? '',
      bytesIn: (json['bytes_in'] as num?)?.toInt() ?? 0,
      bytesOut: (json['bytes_out'] as num?)?.toInt() ?? 0,
      comment: (json['comment'] as String?)?.trim() ?? '',
      limitUptime: (json['limit_uptime'] as String?)?.trim() ?? '',
      disabled: json['disabled'] == true,
    );
  }

  final String id;
  final String name;
  final String profile;
  final String uptime;
  final int bytesIn;
  final int bytesOut;
  final String comment;
  final String limitUptime;
  final bool disabled;
}

/// Simple queue beserta limit dan trafik realtime-nya.
class SimpleQueue {
  const SimpleQueue({
    required this.id,
    required this.name,
    required this.target,
    required this.maxLimit,
    required this.rateUp,
    required this.rateDown,
    required this.bytesUp,
    required this.bytesDown,
    required this.comment,
    required this.disabled,
  });

  factory SimpleQueue.fromJson(Map<String, dynamic> json) {
    return SimpleQueue(
      id: '${json['id'] ?? ''}',
      name: (json['name'] as String?)?.trim() ?? '',
      target: (json['target'] as String?)?.trim() ?? '',
      maxLimit: (json['max_limit'] as String?)?.trim() ?? '',
      rateUp: (json['rate_up'] as num?)?.toInt() ?? 0,
      rateDown: (json['rate_down'] as num?)?.toInt() ?? 0,
      bytesUp: (json['bytes_up'] as num?)?.toInt() ?? 0,
      bytesDown: (json['bytes_down'] as num?)?.toInt() ?? 0,
      comment: (json['comment'] as String?)?.trim() ?? '',
      disabled: json['disabled'] == true,
    );
  }

  final String id;
  final String name;
  final String target;
  final String maxLimit;
  final int rateUp;
  final int rateDown;
  final int bytesUp;
  final int bytesDown;
  final String comment;
  final bool disabled;

  int get rateTotal => rateUp + rateDown;
}
