import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/notifications/push_notification_service.dart';
import '../../../core/storage/token_storage.dart';
import '../models/user_model.dart';

enum AuthStatus {
  initial,
  loading,
  authenticated,
  unauthenticated,
}

class AuthState {
  final AuthStatus status;
  final UserModel? user;
  final String? token;
  final String? errorMessage;
  final Map<String, String> fieldErrors;

  const AuthState({
    required this.status,
    this.user,
    this.token,
    this.errorMessage,
    this.fieldErrors = const {},
  });

  bool get isAuthenticated =>
      status == AuthStatus.authenticated && token != null;

  AuthState copyWith({
    AuthStatus? status,
    UserModel? user,
    String? token,
    String? errorMessage,
    Map<String, String>? fieldErrors,
  }) {
    return AuthState(
      status: status ?? this.status,
      user: user ?? this.user,
      token: token ?? this.token,
      errorMessage: errorMessage,
      fieldErrors: fieldErrors ?? const {},
    );
  }
}

class AuthNotifier extends StateNotifier<AuthState> {
  final Dio _dio;
  final TokenStorage _storage;
  final Future<void> Function(String locale)? onLocaleSynced;
  final Future<void> Function(String locale)? onAuthenticated;
  final Future<void> Function()? onBeforeLogout;

  AuthNotifier(
    this._dio,
    this._storage, {
    this.onLocaleSynced,
    this.onAuthenticated,
    this.onBeforeLogout,
  }) : super(const AuthState(status: AuthStatus.initial)) {
    checkAuth();
  }

  Future<void> _syncLocaleFromUser(UserModel user) async {
    if (user.locale == 'ar' || user.locale == 'en') {
      await _storage.setLocale(user.locale);
      if (onLocaleSynced != null) {
        await onLocaleSynced!(user.locale);
      }
    }
  }

  Future<void> checkAuth() async {
    final token = await _storage.getToken();
    if (!mounted) return;
    if (token == null || token.isEmpty) {
      state = const AuthState(status: AuthStatus.unauthenticated);
      return;
    }

    final rawUser = _storage.getUserRaw();
    UserModel? cachedUser;
    if (rawUser != null) {
      try {
        cachedUser = UserModel.fromJson(
          jsonDecode(rawUser) as Map<String, dynamic>,
        );
      } catch (_) {}
    }

    if (cachedUser != null && !cachedUser.hasMerchantAccess) {
      await _storage.deleteToken();
      if (!mounted) return;
      state = const AuthState(status: AuthStatus.unauthenticated);
      return;
    }

    state = AuthState(
      status: AuthStatus.authenticated,
      token: token,
      user: cachedUser,
    );

    try {
      final res = await _dio.get(ApiEndpoints.me);
      if (!mounted) return;
      if (res.statusCode == 200 && res.data['data'] != null) {
        final userMap = res.data['data'] as Map<String, dynamic>;
        final freshUser = UserModel.fromJson(userMap);
        if (!freshUser.hasMerchantAccess) {
          await _storage.deleteToken();
          if (!mounted) return;
          state = AuthState(
            status: AuthStatus.unauthenticated,
            errorMessage:
                AppStrings(_storage.getLocale() == 'ar').merchantRoleRequiredError,
          );
          return;
        }
        await _storage.saveUserRaw(jsonEncode(freshUser.toJson()));
        if (userMap['locale'] == 'ar' || userMap['locale'] == 'en') {
          await _syncLocaleFromUser(freshUser);
        }
        if (!mounted) return;
        state = state.copyWith(user: freshUser);
        if (onAuthenticated != null) {
          await onAuthenticated!(freshUser.locale);
        }
      }
    } on DioException catch (e) {
      if (!mounted) return;
      if (e.response?.statusCode == 401) {
        await _storage.deleteToken();
        if (!mounted) return;
        state = const AuthState(status: AuthStatus.unauthenticated);
      }
    } catch (_) {
      // Keep cached session if offline
    }
  }

  Future<bool> login(String identifier, String password) async {
    final isAr = _storage.getLocale() == 'ar';
    state = state.copyWith(
      status: AuthStatus.loading,
      errorMessage: null,
      fieldErrors: const {},
    );

    try {
      final response = await _dio.post(
        ApiEndpoints.login,
        data: {
          'identifier': identifier.trim(),
          'password': password,
          'device_name': 'shaabyati-merchant-app',
        },
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);

      if (!user.hasMerchantAccess) {
        try {
          await _dio.post(
            ApiEndpoints.logout,
            options: Options(headers: {'Authorization': 'Bearer $token'}),
          );
        } catch (_) {}
        state = AuthState(
          status: AuthStatus.unauthenticated,
          errorMessage: AppStrings(isAr).merchantRoleRequiredError,
        );
        return false;
      }

      await _storage.saveToken(token);
      await _storage.saveUserRaw(jsonEncode(user.toJson()));
      await _syncLocaleFromUser(user);

      state = AuthState(
        status: AuthStatus.authenticated,
        user: user,
        token: token,
      );
      if (onAuthenticated != null) {
        await onAuthenticated!(user.locale);
      }
      return true;
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(e, isArabic: isAr);
      state = AuthState(
        status: AuthStatus.unauthenticated,
        errorMessage: apiErr.message,
        fieldErrors: apiErr.fieldErrors,
      );
      return false;
    } catch (_) {
      state = AuthState(
        status: AuthStatus.unauthenticated,
        errorMessage: isAr ? 'تعذر تسجيل الدخول' : 'Failed to sign in',
      );
      return false;
    }
  }

  Future<bool> register({
    required String firstName,
    required String lastName,
    required String phone,
    String? email,
    required String password,
    required String passwordConfirmation,
    required String locale,
  }) async {
    final isAr = _storage.getLocale() == 'ar';
    state = state.copyWith(
      status: AuthStatus.loading,
      errorMessage: null,
      fieldErrors: const {},
    );

    try {
      final cleanFirst = firstName.trim();
      final cleanLast = lastName.trim();
      final response = await _dio.post(
        ApiEndpoints.register,
        data: {
          'first_name': cleanFirst,
          'last_name': cleanLast,
          'name': '$cleanFirst $cleanLast'.trim(),
          'phone': phone.trim(),
          if (email != null && email.trim().isNotEmpty) 'email': email.trim(),
          'password': password,
          'password_confirmation': passwordConfirmation,
          'locale': locale,
          'role': 'merchant',
          'is_merchant': true,
          'device_name': 'shaabyati-merchant-app',
        },
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);

      await _storage.saveToken(token);
      await _storage.saveUserRaw(jsonEncode(user.toJson()));
      await _syncLocaleFromUser(user);

      state = AuthState(
        status: AuthStatus.authenticated,
        user: user,
        token: token,
      );
      if (onAuthenticated != null) {
        await onAuthenticated!(user.locale);
      }
      return true;
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(e, isArabic: isAr);
      state = AuthState(
        status: AuthStatus.unauthenticated,
        errorMessage: apiErr.message,
        fieldErrors: apiErr.fieldErrors,
      );
      return false;
    } catch (_) {
      state = AuthState(
        status: AuthStatus.unauthenticated,
        errorMessage: isAr ? 'تعذر إنشاء الحساب' : 'Failed to register',
      );
      return false;
    }
  }

  Future<void> syncLocaleToServer(String code) async {
    if (!state.isAuthenticated) return;
    try {
      final response = await _dio.patch(ApiEndpoints.me, data: {'locale': code});
      final data = response.data['data'] as Map<String, dynamic>?;
      if (data != null && mounted) {
        final updated = UserModel.fromJson(data);
        await _storage.saveUserRaw(jsonEncode(updated.toJson()));
        state = state.copyWith(user: updated);
      }
    } catch (_) {}
  }

  Future<void> logout() async {
    try {
      await onBeforeLogout?.call();
    } catch (_) {}
    try {
      await _dio.post(ApiEndpoints.logout);
    } catch (_) {}
    await _storage.deleteToken();
    if (!mounted) return;
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  Future<void> forceLogout() async {
    await _storage.deleteToken();
    if (!mounted) return;
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  void clearErrors() {
    state = state.copyWith(errorMessage: null, fieldErrors: const {});
  }
}

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  final pushService = ref.watch(pushNotificationServiceProvider);
  final notifier = AuthNotifier(
    ref.watch(dioProvider),
    ref.watch(sharedPreferencesProvider),
    onLocaleSynced: (code) async {
      await ref.read(localeProvider.notifier).setLocale(code);
    },
    onAuthenticated: (locale) async {
      await pushService.registerCurrentDevice(locale: locale);
    },
    onBeforeLogout: () async {
      await pushService.unregisterCurrentDevice();
    },
  );

  ref.listen<int>(unauthorizedEventProvider, (prev, next) {
    if (prev != null && next > prev) {
      notifier.forceLogout();
    }
  });

  return notifier;
});
