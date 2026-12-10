import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:pretty_dio_logger/pretty_dio_logger.dart';

import '../config/env_config.dart';
import '../storage/token_storage.dart';
import 'auth_interceptor.dart';

final sharedPreferencesProvider = Provider<TokenStorage>((ref) {
  throw UnimplementedError('Initialize with override in main.dart');
});

final apiBaseUrlProvider = StateProvider<String>((ref) {
  final storage = ref.watch(sharedPreferencesProvider);
  return storage.getApiBaseUrlOverride() ?? EnvConfig.apiBaseUrl;
});

final unauthorizedEventProvider = StateProvider<int>((ref) => 0);

final dioProvider = Provider<Dio>((ref) {
  final tokenStorage = ref.watch(sharedPreferencesProvider);
  final baseUrl = ref.watch(apiBaseUrlProvider);

  final dio = Dio(
    BaseOptions(
      baseUrl: baseUrl,
      connectTimeout: EnvConfig.connectTimeout,
      receiveTimeout: EnvConfig.receiveTimeout,
      headers: {
        'Accept': 'application/json',
      },
    ),
  );

  dio.interceptors.add(
    AuthInterceptor(
      tokenStorage,
      onUnauthorized: () {
        ref.read(unauthorizedEventProvider.notifier).state++;
      },
    ),
  );

  if (kDebugMode) {
    dio.interceptors.add(
      PrettyDioLogger(
        requestHeader: true,
        requestBody: true,
        responseBody: false,
        responseHeader: false,
        error: true,
        compact: true,
      ),
    );
  }

  return dio;
});
