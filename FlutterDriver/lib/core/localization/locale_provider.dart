import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../network/api_client.dart';
import '../storage/token_storage.dart';

class LocaleNotifier extends StateNotifier<Locale> {
  final TokenStorage _storage;

  LocaleNotifier(this._storage) : super(Locale(_storage.getLocale()));

  Future<void> setLocale(String code) async {
    state = Locale(code);
    await _storage.saveLocale(code);
  }
}

final localeProvider = StateNotifierProvider<LocaleNotifier, Locale>((ref) {
  return LocaleNotifier(ref.watch(sharedPreferencesProvider));
});
