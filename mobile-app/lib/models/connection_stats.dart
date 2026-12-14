/// Ringkasan koneksi pelanggan yang dikirim server.
class ConnectionStats {
  const ConnectionStats({
    required this.totalCustomers,
    required this.connectedCustomers,
    required this.disconnectedCustomers,
    required this.routerConnected,
    this.source = 'database',
  });

  factory ConnectionStats.fromJson(Map<String, dynamic> json) {
    return ConnectionStats(
      totalCustomers: (json['total_customers'] as num?)?.toInt() ?? 0,
      connectedCustomers: (json['connected_customers'] as num?)?.toInt() ?? 0,
      disconnectedCustomers:
          (json['disconnected_customers'] as num?)?.toInt() ?? 0,
      routerConnected: json['router_connected'] == true,
      source: (json['source'] as String?)?.trim() ?? 'database',
    );
  }

  final int totalCustomers;
  final int connectedCustomers;
  final int disconnectedCustomers;
  final bool routerConnected;
  final String source;

  /// True bila angka koneksi berasal langsung dari sesi PPPoE Mikrotik.
  bool get isLive => routerConnected && source == 'router';
}
