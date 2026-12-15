import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TokenStorage {
  static const _tokenKey = 'driver_sanctum_token';
  static const _localeKey = 'driver_locale';
  static const _themeKey = 'driver_theme_mode';
  static const _apiUrlKey = 'driver_api_base_url';

  final SharedPreferences prefs;
  final FlutterSecureStorage _secureStorage;

  TokenStorage({
    required this.prefs,
    FlutterSecureStorage? secureStorage,
  }) : _secureStorage = secureStorage ?? const FlutterSecureStorage();

  Future<String?> getToken() async {
    try {
      return await _secureStorage.read(key: _tokenKey);
    } catch (_) {
      return prefs.getString(_tokenKey);
    }
  }

  Future<void> saveToken(String token) async {
    try {
      await _secureStorage.write(key: _tokenKey, value: token);
    } catch (_) {
      await prefs.setString(_tokenKey, token);
    }
  }

  Future<void> deleteToken() async {
    try {
      await _secureStorage.delete(key: _tokenKey);
    } catch (_) {}
    await prefs.remove(_tokenKey);
  }

  String getLocale() => prefs.getString(_localeKey) ?? 'ar';
  Future<void> saveLocale(String code) => prefs.setString(_localeKey, code);

  String getThemeMode() => prefs.getString(_themeKey) ?? 'system';
  Future<void> saveThemeMode(String mode) => prefs.setString(_themeKey, mode);

  String? getApiBaseUrlOverride() => prefs.getString(_apiUrlKey);
  Future<void> saveApiBaseUrlOverride(String url) =>
      prefs.setString(_apiUrlKey, url);
}
