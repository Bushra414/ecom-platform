import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/api_client.dart';
import '../../../core/storage/token_storage.dart';
import '../models/driver_models.dart';

enum DriverAuthStatus {
  initial,
  loading,
  authenticated,
  unauthenticated,
}

class DriverAuthState {
  final DriverAuthStatus status;
  final String? token;
  final DriverProfile? driver;
  final String? userName;
  final String? userPhone;
  final String? errorMessage;

  const DriverAuthState({
    required this.status,
    this.token,
    this.driver,
    this.userName,
    this.userPhone,
    this.errorMessage,
  });

  bool get isAuthenticated =>
      status == DriverAuthStatus.authenticated && token != null;

  DriverAuthState copyWith({
    DriverAuthStatus? status,
    String? token,
    DriverProfile? driver,
    String? userName,
    String? userPhone,
    String? errorMessage,
  }) {
    return DriverAuthState(
      status: status ?? this.status,
      token: token ?? this.token,
      driver: driver ?? this.driver,
      userName: userName ?? this.userName,
      userPhone: userPhone ?? this.userPhone,
      errorMessage: errorMessage,
    );
  }
}

class DriverAuthNotifier extends StateNotifier<DriverAuthState> {
  final Dio _dio;
  final TokenStorage _storage;

  DriverAuthNotifier(this._dio, this._storage)
      : super(const DriverAuthState(status: DriverAuthStatus.initial));

  Future<void> checkAuth() async {
    final token = await _storage.getToken();
    if (token == null || token.isEmpty) {
      state = const DriverAuthState(status: DriverAuthStatus.unauthenticated);
      return;
    }

    state = DriverAuthState(status: DriverAuthStatus.loading, token: token);
    try {
      final res = await _dio.get(ApiEndpoints.me);
      final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
      final user = data['user'] as Map<String, dynamic>?;
      final driverJson = data['driver'] as Map<String, dynamic>?;
      state = DriverAuthState(
        status: DriverAuthStatus.authenticated,
        token: token,
        driver: driverJson != null ? DriverProfile.fromJson(driverJson) : null,
        userName: user?['name']?.toString(),
        userPhone: user?['phone']?.toString(),
      );
    } on DioException catch (e) {
      if (e.response?.statusCode == 401 || e.response?.statusCode == 403) {
        await _storage.deleteToken();
        state = const DriverAuthState(status: DriverAuthStatus.unauthenticated);
      } else {
        state = DriverAuthState(
          status: DriverAuthStatus.authenticated,
          token: token,
          errorMessage: e.message,
        );
      }
    }
  }

  Future<String?> sendOtp(String phone) async {
    try {
      final res = await _dio.post(
        ApiEndpoints.sendOtp,
        data: {'phone': phone.trim()},
      );
      final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
      return (data['phone'] ?? phone.trim()).toString();
    } on DioException catch (e) {
      final msg = _extractError(e);
      state = state.copyWith(errorMessage: msg);
      return null;
    }
  }

  Future<bool> verifyOtp(String phone, String otpCode) async {
    state = state.copyWith(status: DriverAuthStatus.loading, errorMessage: null);
    try {
      final res = await _dio.post(
        ApiEndpoints.verifyOtp,
        data: {
          'phone': phone.trim(),
          'otp_code': otpCode.trim(),
          'device_name': 'shaabyati-driver-mobile',
        },
      );
      final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
      final token = data['token']?.toString();
      if (token == null || token.isEmpty) {
        state = state.copyWith(
          status: DriverAuthStatus.unauthenticated,
          errorMessage: 'Missing auth token.',
        );
        return false;
      }

      await _storage.saveToken(token);
      final user = data['user'] as Map<String, dynamic>?;
      final driverJson = data['driver'] as Map<String, dynamic>?;
      state = DriverAuthState(
        status: DriverAuthStatus.authenticated,
        token: token,
        driver: driverJson != null ? DriverProfile.fromJson(driverJson) : null,
        userName: user?['name']?.toString(),
        userPhone: user?['phone']?.toString(),
      );
      return true;
    } on DioException catch (e) {
      state = DriverAuthState(
        status: DriverAuthStatus.unauthenticated,
        errorMessage: _extractError(e),
      );
      return false;
    }
  }

  void setDriverProfile(DriverProfile profile) {
    state = state.copyWith(driver: profile);
  }

  Future<void> logout() async {
    try {
      await _dio.post(ApiEndpoints.logout);
    } catch (_) {}
    await _storage.deleteToken();
    state = const DriverAuthState(status: DriverAuthStatus.unauthenticated);
  }

  String _extractError(DioException e) {
    final data = e.response?.data;
    if (data is Map<String, dynamic>) {
      if (data['errors'] is Map) {
        final errs = data['errors'] as Map;
        if (errs.isNotEmpty) {
          final first = errs.values.first;
          if (first is List && first.isNotEmpty) return first.first.toString();
        }
      }
      if (data['message'] != null) return data['message'].toString();
    }
    return e.message ?? 'Network error';
  }
}

final driverAuthProvider =
    StateNotifierProvider<DriverAuthNotifier, DriverAuthState>((ref) {
  return DriverAuthNotifier(
    ref.watch(dioProvider),
    ref.watch(sharedPreferencesProvider),
  );
});
