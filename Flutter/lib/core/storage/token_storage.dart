import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TokenStorage {
  static const String _tokenKey = 'sanctum_auth_token';
  static const String _userKey = 'cached_user_json';
  static const String _localeKey = 'app_locale';
  static const String _themeKey = 'app_theme_mode';
  static const String _dealNotificationsKey = 'deal_notifications_enabled';
  static const String _apiUrlOverrideKey = 'debug_api_url_override';
  static const String _recentSearchesKey = 'recent_searches_list';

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
    return await _secureStorage.read(key: _tokenKey);
  }

  Future<void> deleteToken() async {
    await _secureStorage.delete(key: _tokenKey);
    await prefs.remove(_userKey);
  }

  Future<void> saveUserRaw(String jsonString) async {
    await prefs.setString(_userKey, jsonString);
  }

  String? getUserRaw() {
    return prefs.getString(_userKey);
  }

  Future<void> setLocale(String languageCode) async {
    await prefs.setString(_localeKey, languageCode);
  }

  String getLocale() {
    return prefs.getString(_localeKey) ?? 'ar';
  }

  Future<void> setThemeMode(String mode) async {
    await prefs.setString(_themeKey, mode);
  }

  String getThemeMode() {
    return prefs.getString(_themeKey) ?? 'dark';
  }

  Future<void> setDealNotificationsEnabled(bool enabled) async {
    await prefs.setBool(_dealNotificationsKey, enabled);
  }

  bool getDealNotificationsEnabled() {
    return prefs.getBool(_dealNotificationsKey) ?? true;
  }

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

  List<String> getRecentSearches() {
    return prefs.getStringList(_recentSearchesKey) ?? const [];
  }

  Future<void> addRecentSearch(String query) async {
    final clean = query.trim();
    if (clean.length < 2) return;
    final current = List<String>.from(getRecentSearches())
      ..removeWhere((e) => e.toLowerCase() == clean.toLowerCase())
      ..insert(0, clean);
    if (current.length > 6) {
      current.removeRange(6, current.length);
    }
    await prefs.setStringList(_recentSearchesKey, current);
  }

  Future<void> clearRecentSearches() async {
    await prefs.remove(_recentSearchesKey);
  }
}
