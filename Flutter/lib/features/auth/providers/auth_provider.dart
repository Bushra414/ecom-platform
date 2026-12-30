import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_sign_in/google_sign_in.dart';
import '../../../core/constants/api_endpoints.dart';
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
  guest,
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

  bool get isAuthenticated => status == AuthStatus.authenticated && token != null;
  bool get isGuest => status == AuthStatus.guest;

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
  final Future<void> Function()? onBeforeLogout;

  AuthNotifier(
    this._dio,
    this._storage, {
    this.onLocaleSynced,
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
        cachedUser = UserModel.fromJson(jsonDecode(rawUser) as Map<String, dynamic>);
      } catch (_) {}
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
        await _storage.saveUserRaw(jsonEncode(freshUser.toJson()));
        if (userMap['locale'] == 'ar' || userMap['locale'] == 'en') {
          await _syncLocaleFromUser(freshUser);
        }
        if (!mounted) return;
        state = state.copyWith(user: freshUser);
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
          'device_name': 'flutter-mobile-app',
        },
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final userMap = data['user'] as Map<String, dynamic>;
      final user = UserModel.fromJson(userMap);

      await _storage.saveToken(token);
      await _storage.saveUserRaw(jsonEncode(user.toJson()));
      if (userMap['locale'] == 'ar' || userMap['locale'] == 'en') {
        await _syncLocaleFromUser(user);
      }

      state = AuthState(
        status: AuthStatus.authenticated,
        token: token,
        user: user,
      );
      return true;
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(e, isArabic: isAr);
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: apiErr.fieldErrors.isEmpty ? apiErr.message : null,
        fieldErrors: apiErr.fieldErrors,
      );
      return false;
    } catch (_) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: isAr
            ? 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى.'
            : 'An unexpected error occurred. Please try again.',
      );
      return false;
    }
  }

  Future<bool> register({
    String? name,
    String? firstName,
    String? lastName,
    String? email,
    String? phone,
    required String password,
    required String passwordConfirmation,
    bool inAppOrders = true,
    bool emailUpdates = false,
    bool inAppDeals = false,
  }) async {
    final locale = _storage.getLocale();
    final isAr = locale == 'ar';
    state = state.copyWith(
      status: AuthStatus.loading,
      errorMessage: null,
      fieldErrors: const {},
    );

    try {
      final fName = (firstName ?? '').trim();
      final lName = (lastName ?? '').trim();
      final combinedName = (name ?? '$fName $lName').trim();
      final payload = <String, dynamic>{
        'name': combinedName,
        if (fName.isNotEmpty) 'first_name': fName,
        if (lName.isNotEmpty) 'last_name': lName,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'locale': locale,
        'role': 'customer',
        'device_name': 'flutter-mobile-app',
        'in_app_orders': inAppOrders,
        'email_updates': emailUpdates,
        'in_app_deals': inAppDeals,
      };
      if (email != null && email.trim().isNotEmpty) {
        payload['email'] = email.trim();
      }
      if (phone != null && phone.trim().isNotEmpty) {
        payload['phone'] = phone.trim();
      }

      final response = await _dio.post(
        ApiEndpoints.register,
        data: payload,
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final userMap = data['user'] as Map<String, dynamic>;
      final user = UserModel.fromJson(userMap);

      await _storage.saveToken(token);
      await _storage.saveUserRaw(jsonEncode(user.toJson()));
      if (userMap['locale'] == 'ar' || userMap['locale'] == 'en') {
        await _syncLocaleFromUser(user);
      }

      state = AuthState(
        status: AuthStatus.authenticated,
        token: token,
        user: user,
      );
      return true;
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(e, isArabic: isAr);
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: apiErr.fieldErrors.isEmpty ? apiErr.message : null,
        fieldErrors: apiErr.fieldErrors,
      );
      return false;
    } catch (_) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: isAr
            ? 'حدث خطأ أثناء إنشاء الحساب.'
            : 'An error occurred while creating your account.',
      );
      return false;
    }
  }

  void continueAsGuest() {
    state = const AuthState(status: AuthStatus.guest);
  }

  void clearErrors() {
    if (state.errorMessage != null || state.fieldErrors.isNotEmpty) {
      state = state.copyWith(errorMessage: null, fieldErrors: const {});
    }
  }

  Future<void> updateUser(UserModel updatedUser) async {
    await _storage.saveUserRaw(jsonEncode(updatedUser.toJson()));
    state = state.copyWith(user: updatedUser);
  }

  Future<void> syncLocaleToServer(String languageCode) async {
    if (!state.isAuthenticated) return;
    try {
      final res = await _dio.patch(
        ApiEndpoints.me,
        data: {'locale': languageCode},
      );
      if (res.statusCode == 200 && res.data['data'] != null) {
        final updatedUser = UserModel.fromJson(
          res.data['data'] as Map<String, dynamic>,
        );
        await _storage.saveUserRaw(jsonEncode(updatedUser.toJson()));
        state = state.copyWith(user: updatedUser);
      }
    } catch (_) {
      // Keep local locale selection if server sync fails
    }
  }

  Future<void> logout() async {
    try {
      await onBeforeLogout?.call();
    } catch (_) {}
    try {
      await _dio.post(ApiEndpoints.logout);
    } catch (_) {}

    await _storage.deleteToken();
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  Future<({String? debugCode, String? channel})> requestPasswordReset(
    String identifier,
  ) async {
    final res = await _dio.post(
      ApiEndpoints.forgotPassword,
      data: {'identifier': identifier.trim()},
    );
    final data = res.data['data'] as Map<String, dynamic>? ?? const {};
    return (
      debugCode: data['debug_code'] as String?,
      channel: data['channel'] as String?,
    );
  }

  Future<String> verifyResetCode(String identifier, String code) async {
    final res = await _dio.post(
      ApiEndpoints.verifyResetCode,
      data: {
        'identifier': identifier.trim(),
        'code': code.trim(),
      },
    );
    final data = res.data['data'] as Map<String, dynamic>;
    return data['reset_token'] as String;
  }

  Future<void> resetPassword({
    required String identifier,
    required String resetToken,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _dio.post(
      ApiEndpoints.resetPassword,
      data: {
        'identifier': identifier.trim(),
        'reset_token': resetToken,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
  }

  Future<void> deleteAccount({
    String? currentPassword,
    required String confirmation,
  }) async {
    await _dio.delete(
      ApiEndpoints.me,
      data: {
        if (currentPassword != null && currentPassword.isNotEmpty)
          'current_password': currentPassword,
        'confirmation': confirmation.trim(),
      },
    );

    await _storage.deleteToken();
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  Future<bool> signInWithGoogle() async {
    final isAr = _storage.getLocale() == 'ar';
    state = state.copyWith(
      status: AuthStatus.loading,
      errorMessage: null,
      fieldErrors: const {},
    );

    try {
      const serverClientId = String.fromEnvironment(
        'GOOGLE_SERVER_CLIENT_ID',
        defaultValue: '',
      );
      final googleSignIn = GoogleSignIn(
        scopes: const ['email', 'profile'],
        serverClientId: serverClientId.isEmpty ? null : serverClientId,
      );
      final account = await googleSignIn.signIn();
      if (account == null) {
        if (!mounted) return false;
        state = state.copyWith(status: AuthStatus.unauthenticated);
        return false;
      }

      final auth = await account.authentication;
      final idToken = auth.idToken;
      final accessToken = auth.accessToken;
      if ((idToken == null || idToken.isEmpty) &&
          (accessToken == null || accessToken.isEmpty)) {
        if (!mounted) return false;
        state = state.copyWith(
          status: AuthStatus.unauthenticated,
          errorMessage: isAr
              ? 'تعذر الحصول على رمز التحقق من Google.'
              : 'Could not retrieve Google authentication token.',
        );
        return false;
      }

      final response = await _dio.post(
        ApiEndpoints.googleAuth,
        data: {
          if (idToken != null && idToken.isNotEmpty) 'id_token': idToken,
          if (accessToken != null && accessToken.isNotEmpty)
            'access_token': accessToken,
          'device_name': 'flutter-mobile-app',
          'locale': isAr ? 'ar' : 'en',
        },
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final token = data['token'] as String;
      final userMap = data['user'] as Map<String, dynamic>;
      final user = UserModel.fromJson(userMap);

      await _storage.saveToken(token);
      await _storage.saveUserRaw(jsonEncode(user.toJson()));
      await _syncLocaleFromUser(user);

      if (!mounted) return true;
      state = AuthState(
        status: AuthStatus.authenticated,
        token: token,
        user: user,
      );
      return true;
    } on DioException catch (e) {
      if (!mounted) return false;
      final apiErr = ApiException.fromDioException(e, isArabic: isAr);
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: apiErr.message,
        fieldErrors: apiErr.fieldErrors,
      );
      return false;
    } catch (e) {
      if (!mounted) return false;
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        errorMessage: isAr
            ? 'تعذر تسجيل الدخول عبر Google: $e'
            : 'Google sign-in failed: $e',
      );
      return false;
    }
  }

  Future<void> handleSessionExpired() async {
    await _storage.deleteToken();
    if (state.status == AuthStatus.unauthenticated) return;
    final isAr = _storage.getLocale() == 'ar';
    state = AuthState(
      status: AuthStatus.unauthenticated,
      errorMessage: isAr
          ? 'انتهت صلاحية الجلسة. يرجى تسجيل الدخول مرة أخرى.'
          : 'Your session has expired. Please sign in again.',
    );
  }
}

class AuthFormDraft {
  final String identifier;
  final String name;
  final String email;
  final String phone;

  const AuthFormDraft({
    this.identifier = '',
    this.name = '',
    this.email = '',
    this.phone = '',
  });

  AuthFormDraft copyWith({
    String? identifier,
    String? name,
    String? email,
    String? phone,
  }) {
    return AuthFormDraft(
      identifier: identifier ?? this.identifier,
      name: name ?? this.name,
      email: email ?? this.email,
      phone: phone ?? this.phone,
    );
  }
}

final authFormDraftProvider =
    StateProvider<AuthFormDraft>((ref) => const AuthFormDraft());

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  final dio = ref.watch(dioProvider);
  final storage = ref.watch(sharedPreferencesProvider);
  final pushService = ref.watch(pushNotificationServiceProvider);
  final notifier = AuthNotifier(
    dio,
    storage,
    onLocaleSynced: (code) => ref.read(localeProvider.notifier).setLocale(code),
    onBeforeLogout: () => pushService.unregisterCurrentDevice(),
  );
  ref.listen<int>(unauthorizedEventProvider, (previous, next) {
    if (previous != null && next > previous) {
      notifier.handleSessionExpired();
    }
  });
  return notifier;
});
