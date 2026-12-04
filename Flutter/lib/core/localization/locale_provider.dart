import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../network/api_client.dart';
import '../storage/token_storage.dart';

class LocaleNotifier extends StateNotifier<Locale> {
  final TokenStorage _storage;

  LocaleNotifier(this._storage)
      : super(
          _storage.getLocale() == 'en'
              ? const Locale('en', 'US')
              : const Locale('ar', 'EG'),
        );

  Future<void> toggleLocale() async {
    final nextCode = state.languageCode == 'ar' ? 'en' : 'ar';
    await _storage.setLocale(nextCode);
    state = nextCode == 'en' ? const Locale('en', 'US') : const Locale('ar', 'EG');
  }

  Future<void> setLocale(String languageCode) async {
    await _storage.setLocale(languageCode);
    state = languageCode == 'en' ? const Locale('en', 'US') : const Locale('ar', 'EG');
  }
}

final localeProvider = StateNotifierProvider<LocaleNotifier, Locale>((ref) {
  final storage = ref.watch(sharedPreferencesProvider);
  return LocaleNotifier(storage);
});
