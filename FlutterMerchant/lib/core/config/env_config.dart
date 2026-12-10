import 'package:flutter/foundation.dart';

class EnvConfig {
  static const String _defaultApiUrl = String.fromEnvironment(
    'API_URL',
    defaultValue: '',
  );

  /// Resolves the API base URL based on platform and `--dart-define=API_URL=...`.
  static String get apiBaseUrl {
    if (_defaultApiUrl.isNotEmpty) {
      return _defaultApiUrl;
    }

    if (kIsWeb) {
      return 'http://localhost:8000/api/v1';
    }

    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        // Physical device over USB with `adb reverse tcp:8000 tcp:8000`,
        // or configurable in-app via Server URL settings.
        return 'http://127.0.0.1:8000/api/v1';
      case TargetPlatform.windows:
      case TargetPlatform.macOS:
      case TargetPlatform.linux:
      case TargetPlatform.iOS:
      default:
        return 'http://localhost:8000/api/v1';
    }
  }

  static const String appName = 'شعبياتي للتجار | Shaabyati Merchant';
  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
}
