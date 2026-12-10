import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/app.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/features/auth/screens/login_screen.dart';
import 'package:shaabyati_merchant/features/shell/screens/merchant_shell_screen.dart';

class _FakeMerchantApiAdapter implements HttpClientAdapter {
  bool returnCustomerOnly = false;
  int logoutCalls = 0;

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<List<int>>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.uri.path;

    if (path.endsWith('/auth/login')) {
      final roles = returnCustomerOnly ? '["customer"]' : '["customer","merchant"]';
      return ResponseBody.fromString(
        '{"data":{"token":"tok-123","user":{"id":"u-1","first_name":"Ahmed","last_name":"Ali","name":"Ahmed Ali","email":"merchant@shaabyati.test","locale":"en","roles":$roles}}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/auth/logout')) {
      logoutCalls++;
      return ResponseBody.fromString(
        '{"data":{"revoked":true}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses')) {
      return ResponseBody.fromString(
        '{"data":[{"id":"biz-1","display_name":"Al-Basha Tech","legal_name":"Al-Basha LLC","business_type":"retail","verification_status":"approved","status":"active"}]}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    if (path.endsWith('/merchant/businesses/biz-1/stores')) {
      return ResponseBody.fromString(
        '{"data":[{"id":"st-1","merchant_id":"biz-1","name_ar":"فرع عبد العزيز","name_en":"Abdel Aziz Branch","slug":"abdel-aziz-branch","status":"active","visibility":"public"},{"id":"st-2","merchant_id":"biz-1","name_ar":"فرع البستان","name_en":"El Bustan Branch","slug":"el-bustan-branch","status":"active","visibility":"public"}]}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }

    return ResponseBody.fromString('{}', 404);
  }
}

Future<Widget> _buildTestApp(_FakeMerchantApiAdapter adapter) async {
  SharedPreferences.setMockInitialValues({'merchant_app_locale': 'en'});
  FlutterSecureStorage.setMockInitialValues({});
  final prefs = await SharedPreferences.getInstance();
  final storage = TokenStorage(prefs: prefs);
  final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'))
    ..httpClientAdapter = adapter;

  return ProviderScope(
    overrides: [
      sharedPreferencesProvider.overrideWithValue(storage),
      dioProvider.overrideWithValue(dio),
    ],
    child: const ShaabyatiMerchantApp(),
  );
}

void main() {
  testWidgets(
      'should route unauthenticated merchant to LoginScreen and toggle AR/EN',
      (tester) async {
    final adapter = _FakeMerchantApiAdapter();
    await tester.pumpWidget(await _buildTestApp(adapter));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.text('Merchant Sign In'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey<String>('login-locale-toggle')));
    await tester.pumpAndSettle();

    expect(find.text('تسجيل دخول التاجر'), findsOneWidget);
  });

  testWidgets(
      'should reject customer-only user on login and revoke token',
      (tester) async {
    final adapter = _FakeMerchantApiAdapter()..returnCustomerOnly = true;
    await tester.pumpWidget(await _buildTestApp(adapter));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const ValueKey<String>('login-identifier-field')),
      'customer@shaabyati.test',
    );
    await tester.enterText(
      find.byKey(const ValueKey<String>('login-password-field')),
      'Secret123!',
    );
    await tester.tap(find.byKey(const ValueKey<String>('login-submit-btn')));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(adapter.logoutCalls, equals(1));
    expect(find.textContaining('customer access only'), findsOneWidget);
  });

  testWidgets(
      'should sign in merchant, load 5-tab shell, and switch active store across tabs',
      (tester) async {
    final adapter = _FakeMerchantApiAdapter();
    await tester.pumpWidget(await _buildTestApp(adapter));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const ValueKey<String>('login-identifier-field')),
      'merchant@shaabyati.test',
    );
    await tester.enterText(
      find.byKey(const ValueKey<String>('login-password-field')),
      'Secret123!',
    );
    await tester.tap(find.byKey(const ValueKey<String>('login-submit-btn')));
    await tester.pumpAndSettle();

    expect(find.byType(MerchantShellScreen), findsOneWidget);
    expect(find.text('Al-Basha Tech'), findsWidgets);
    expect(find.text('Abdel Aziz Branch'), findsWidgets);

    // Switch store via header switcher to El Bustan Branch
    await tester.tap(
      find.byKey(const ValueKey<String>('merchant-store-switcher')),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('El Bustan Branch'));
    await tester.pumpAndSettle();

    // Navigate to Orders tab and confirm selected store persists
    await tester.tap(find.byKey(const ValueKey<String>('merchant-nav-orders')));
    await tester.pumpAndSettle();

    expect(find.text('Active Store: El Bustan Branch'), findsOneWidget);
  });
}
