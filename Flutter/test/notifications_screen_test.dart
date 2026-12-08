import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/core/localization/locale_provider.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/core/theme/app_theme.dart';
import 'package:shaabyati_customer/core/widgets/shaabyati_toast.dart';
import 'package:shaabyati_customer/features/auth/models/user_model.dart';
import 'package:shaabyati_customer/features/auth/providers/auth_provider.dart';
import 'package:shaabyati_customer/features/notifications/screens/notifications_screen.dart';

class _FakeAuthNotifier extends AuthNotifier {
  _FakeAuthNotifier(super.dio, super.storage, AuthState initial) {
    state = initial;
  }

  @override
  Future<void> checkAuth() async {}
}

class _FakeNotificationsAdapter implements HttpClientAdapter {
  int markReadCalls = 0;
  int markAllReadCalls = 0;
  int clearCalls = 0;

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<List<int>>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.uri.path;
    if (path.endsWith('/customer/notifications') && options.method == 'DELETE') {
      clearCalls++;
      return ResponseBody.fromString(
        '{"data":{"cleared":true},"meta":{"unread_count":0}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }
    if (path.endsWith('/customer/notifications')) {
      return ResponseBody.fromString(
        '{"data":[{"id":"notif-1","type":"order_status_updated","title_ar":"تم تأكيد طلبك #ORD-1","title_en":"Order #ORD-1 confirmed","body_ar":"تم التأكيد","body_en":"Confirmed by store","order_id":"ord-public-1","order_number":"ORD-1","suborder_id":"sub-1","new_status":"confirmed","is_read":false}],"meta":{"unread_count":1}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }
    if (path.endsWith('/customer/notifications/notif-1/read')) {
      markReadCalls++;
      return ResponseBody.fromString(
        '{"data":{"id":"notif-1","is_read":true},"meta":{"unread_count":0}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }
    if (path.endsWith('/customer/notifications/read-all')) {
      markAllReadCalls++;
      return ResponseBody.fromString(
        '{"data":{"marked_all_read":true},"meta":{"unread_count":0}}',
        200,
        headers: {
          Headers.contentTypeHeader: [Headers.jsonContentType],
        },
      );
    }
    return ResponseBody.fromString('{}', 404);
  }
}

void main() {
  testWidgets(
      'NotificationsScreen loads order notifications, marks read on tap, and navigates to order detail',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);
    final adapter = _FakeNotificationsAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'))
      ..httpClientAdapter = adapter;

    const user = UserModel(
      id: 'usr-1',
      name: 'Beshoy',
      email: 'beshoy@example.com',
      locale: 'en',
    );

    final router = GoRouter(
      initialLocation: '/notifications',
      routes: [
        GoRoute(
          path: '/notifications',
          builder: (_, _) => const NotificationsScreen(),
        ),
        GoRoute(
          path: '/orders/:id',
          builder: (_, state) => Scaffold(
            body: Text('Order Detail: ${state.pathParameters['id']}'),
          ),
        ),
      ],
    );

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(tokenStorage),
          dioProvider.overrideWithValue(dio),
          localeProvider.overrideWith(
            (ref) => LocaleNotifier(tokenStorage)..state = const Locale('en', 'US'),
          ),
          authProvider.overrideWith(
            (ref) => _FakeAuthNotifier(
              dio,
              tokenStorage,
              const AuthState(
                status: AuthStatus.authenticated,
                user: user,
                token: 'test-token',
              ),
            ),
          ),
        ],
        child: MaterialApp.router(
          theme: AppTheme.lightTheme,
          locale: const Locale('en', 'US'),
          supportedLocales: const [Locale('ar', 'EG'), Locale('en', 'US')],
          localizationsDelegates: const [
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          routerConfig: router,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Order #ORD-1 confirmed'), findsOneWidget);
    expect(find.text('Confirmed by store'), findsOneWidget);

    await tester.tap(find.text('Order #ORD-1 confirmed'));
    await tester.pumpAndSettle();

    expect(adapter.markReadCalls, 1);
    expect(find.text('Order Detail: ord-public-1'), findsOneWidget);
  });

  testWidgets(
      'NotificationsScreen clears all notifications when Clear button is tapped',
      (tester) async {
    addTearDown(ShaabyatiToast.dismiss);
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);
    final adapter = _FakeNotificationsAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'))
      ..httpClientAdapter = adapter;

    const user = UserModel(
      id: 'usr-1',
      name: 'Beshoy',
      email: 'beshoy@example.com',
      locale: 'en',
    );

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(tokenStorage),
          dioProvider.overrideWithValue(dio),
          localeProvider.overrideWith(
            (ref) => LocaleNotifier(tokenStorage)..state = const Locale('en', 'US'),
          ),
          authProvider.overrideWith(
            (ref) => _FakeAuthNotifier(
              dio,
              tokenStorage,
              const AuthState(
                status: AuthStatus.authenticated,
                user: user,
                token: 'test-token',
              ),
            ),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.darkTheme,
          locale: const Locale('en', 'US'),
          supportedLocales: const [Locale('ar', 'EG'), Locale('en', 'US')],
          localizationsDelegates: const [
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          home: const NotificationsScreen(),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Order #ORD-1 confirmed'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey<String>('notifications-clear-btn')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    expect(adapter.clearCalls, 1);
    expect(find.text('Order #ORD-1 confirmed'), findsNothing);
    expect(find.text('Notifications cleared'), findsOneWidget);

    ShaabyatiToast.dismiss();
    await tester.pumpAndSettle();
  });
}
