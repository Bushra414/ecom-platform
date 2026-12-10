import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../network/api_client.dart';
import '../storage/token_storage.dart';

class LocaleNotifier extends StateNotifier<Locale> {
  final TokenStorage _storage;

  LocaleNotifier(this._storage) : super(_toLocale(_storage.getLocale()));

  static Locale _toLocale(String code) {
    return code == 'en' ? const Locale('en', 'US') : const Locale('ar', 'EG');
  }

  Future<void> setLocale(String code) async {
    final clean = code == 'en' ? 'en' : 'ar';
    await _storage.setLocale(clean);
    state = _toLocale(clean);
  }

  Future<void> toggleLocale() async {
    await setLocale(state.languageCode == 'ar' ? 'en' : 'ar');
  }
}

final localeProvider = StateNotifierProvider<LocaleNotifier, Locale>((ref) {
  return LocaleNotifier(ref.watch(sharedPreferencesProvider));
});
