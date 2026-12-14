import 'package:shared_preferences/shared_preferences.dart';

/// Penyimpanan token dan preferensi sesi di perangkat.
class TokenStore {
  static const String _tokenKey = 'billnet_api_token';
  static const String _demoKey = 'billnet_demo_mode';

  Future<String?> readToken() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey)?.trim();
    return token == null || token.isEmpty ? null : token;
  }

  Future<void> saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    await prefs.setBool(_demoKey, false);
  }

  Future<bool> readDemo() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_demoKey) ?? false;
  }

  Future<void> setDemo(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_demoKey, enabled);
    if (enabled) await prefs.remove(_tokenKey);
  }

  Future<void> clear() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_demoKey);
  }
}
