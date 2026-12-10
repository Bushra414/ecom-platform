import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TokenStorage {
  static const String _tokenKey = 'merchant_sanctum_auth_token';
  static const String _userKey = 'merchant_cached_user_json';
  static const String _localeKey = 'merchant_app_locale';
  static const String _themeKey = 'merchant_app_theme_mode';
  static const String _apiUrlOverrideKey = 'merchant_api_url_override';
  static const String _activeBusinessKey = 'merchant_active_business_id';
  static const String _activeStoreKey = 'merchant_active_store_id';

  final FlutterSecureStorage _secureStorage;
  final SharedPreferences prefs;

  TokenStorage({
    FlutterSecureStorage? secureStorage,
    required this.prefs,
  }) : _secureStorage = secureStorage ?? const FlutterSecureStorage();

  Future<void> saveToken(String token) async {
    await _secureStorage.write(key: _tokenKey, value: token);
  }

  Future<String?> getToken() async {
    return _secureStorage.read(key: _tokenKey);
  }

  Future<void> deleteToken() async {
    await _secureStorage.delete(key: _tokenKey);
    await prefs.remove(_userKey);
    await prefs.remove(_activeBusinessKey);
    await prefs.remove(_activeStoreKey);
  }

  Future<void> saveUserRaw(String jsonString) async {
    await prefs.setString(_userKey, jsonString);
  }

  String? getUserRaw() => prefs.getString(_userKey);

  Future<void> setLocale(String languageCode) async {
    await prefs.setString(_localeKey, languageCode);
  }

  String getLocale() => prefs.getString(_localeKey) ?? 'ar';

  Future<void> setThemeMode(String mode) async {
    await prefs.setString(_themeKey, mode);
  }

  String getThemeMode() => prefs.getString(_themeKey) ?? 'dark';

  Future<void> setApiBaseUrlOverride(String? url) async {
    final trimmed = url?.trim() ?? '';
    if (trimmed.isEmpty) {
      await prefs.remove(_apiUrlOverrideKey);
    } else {
      await prefs.setString(_apiUrlOverrideKey, trimmed);
    }
  }

  String? getApiBaseUrlOverride() {
    final val = prefs.getString(_apiUrlOverrideKey);
    if (val == null || val.trim().isEmpty) return null;
    return val.trim();
  }

  Future<void> setActiveBusinessId(String? businessId) async {
    if (businessId == null || businessId.isEmpty) {
      await prefs.remove(_activeBusinessKey);
    } else {
      await prefs.setString(_activeBusinessKey, businessId);
    }
  }

  String? getActiveBusinessId() => prefs.getString(_activeBusinessKey);

  Future<void> setActiveStoreId(String? storeId) async {
    if (storeId == null || storeId.isEmpty) {
      await prefs.remove(_activeStoreKey);
    } else {
      await prefs.setString(_activeStoreKey, storeId);
    }
  }

  String? getActiveStoreId() => prefs.getString(_activeStoreKey);
}
