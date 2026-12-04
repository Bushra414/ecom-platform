import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/app.dart';
import 'package:shaabyati_customer/core/localization/locale_provider.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/core/theme/theme_provider.dart';
import 'package:shaabyati_customer/features/account/screens/account_screen.dart';
import 'package:shaabyati_customer/features/auth/providers/auth_provider.dart';
import 'package:shaabyati_customer/features/home/providers/home_provider.dart';
import 'package:shaabyati_customer/features/home/widgets/shaabyati_bottom_nav.dart';
import 'package:shaabyati_customer/features/settings/screens/settings_screen.dart';

class _MemoryTokenStorage extends TokenStorage {
  String? _token;

  _MemoryTokenStorage({required super.prefs});

  @override
  Future<void> saveToken(String token) async {
    _token = token;
  }

  @override
  Future<String?> getToken() async => _token;

  @override
  Future<void> deleteToken() async {
    _token = null;
    await prefs.remove('cached_user_json');
  }
}

class _FakeBackendAdapter implements HttpClientAdapter {
  final List<Map<String, dynamic>> patchMePayloads = [];
  String serverLocale = 'en';

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<List<int>>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.path;
    final method = options.method.toUpperCase();

    Map<String, dynamic> body = {};
    if (options.data is Map<String, dynamic>) {
      body = options.data as Map<String, dynamic>;
    }

    if (path == '/me' && method == 'GET') {
      return _json({
        'data': {
          'id': 1,
          'name': 'Mona Hassan',
          'email': 'mona@shaabyati.test',
          'phone': '01000000001',
          'locale': serverLocale,
          'roles': ['customer'],
        },
      });
    }

    if (path == '/me' && method == 'PATCH') {
      patchMePayloads.add(Map<String, dynamic>.from(body));
      final nextLocale = body['locale']?.toString() ?? serverLocale;
      serverLocale = nextLocale;
      return _json({
        'data': {
          'id': 1,
          'name': 'Mona Hassan',
          'email': 'mona@shaabyati.test',
          'phone': '01000000001',
          'locale': nextLocale,
          'roles': ['customer'],
        },
        'message': 'Profile updated successfully.',
      });
    }

    if (path == '/auth/login' && method == 'POST') {
      return _json({
        'data': {
          'token': 'token-123',
          'user': {
            'id': 1,
            'name': 'Mona Hassan',
            'email': 'mona@shaabyati.test',
            'locale': serverLocale,
            'roles': ['customer'],
          },
        },
      });
    }

    if (path == '/home' && method == 'GET') {
      return _json({
        'data': {
          'districts': [],
          'categories': [],
          'best_deals': [],
          'popular_products': [],
          'compare_offers': [],
          'picked_for_you': [],
          'nearby_stores': [],
        },
      });
    }

    if (path == '/categories' && method == 'GET') {
      return _json({'data': []});
    }

    if (path == '/markets' && method == 'GET') {
      return _json({
        'data': [
          {
            'id': 1,
            'slug': 'ataba',
            'name_ar': 'سوق العتبة',
            'name_en': 'Ataba Market',
            'city': 'Cairo',
          },
        ],
      });
    }

    if (path == '/customer/wishlist' && method == 'GET') {
      return _json({'data': []});
    }

    if (path == '/customer/addresses' && method == 'GET') {
      return _json({'data': []});
    }

    if (path == '/customer/cart' && method == 'GET') {
      return _json({'data': {'items': []}});
    }

    if (path == '/customer/orders' && method == 'GET') {
      return _json({'data': []});
    }

    if (path == '/customer/orders/ord-99' && method == 'GET') {
      return _json({
        'data': {
          'id': 'ord-99',
          'order_number': 'SHB-0099',
          'status': 'pending',
          'status_label': 'Pending',
          'payment_method': 'cash_on_delivery',
          'payment_status': 'pending',
          'subtotal': 100,
          'shipping_fee': 20,
          'total_amount': 120,
          'created_at': '2026-01-01T10:00:00Z',
          'suborders': [],
        },
      });
    }

    if (path == '/products/sample-item' && method == 'GET') {
      return _json({
        'data': {
          'product': {
            'id': 42,
            'slug': 'sample-item',
            'name_ar': 'منتج تجريبي',
            'name_en': 'Sample Item',
          },
          'offers': [],
          'reviews': [],
        },
      });
    }

    return _json({'data': {}});
  }

  ResponseBody _json(Map<String, dynamic> payload, {int status = 200}) {
    return ResponseBody.fromString(
      jsonEncode(payload),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }
}

Future<({
  _MemoryTokenStorage storage,
  _FakeBackendAdapter adapter,
  Dio dio,
})> _setupDeps({
  bool authenticated = true,
  String initialLocale = 'en',
  String initialTheme = 'light',
}) async {
  SharedPreferences.setMockInitialValues({
    'app_locale': initialLocale,
    'app_theme_mode': initialTheme,
  });
  FlutterSecureStorage.setMockInitialValues({});
  final prefs = await SharedPreferences.getInstance();
  final storage = _MemoryTokenStorage(prefs: prefs);
  if (authenticated) {
    await storage.saveToken('token-abc');
    await storage.saveUserRaw(
      jsonEncode({
        'id': 1,
        'name': 'Mona Hassan',
        'email': 'mona@shaabyati.test',
        'phone': '01000000001',
        'locale': initialLocale,
        'roles': ['customer'],
      }),
    );
  }

  final adapter = _FakeBackendAdapter()..serverLocale = initialLocale;
  final dio = Dio(BaseOptions(baseUrl: 'http://127.0.0.1:8000/api/v1'));
  dio.httpClientAdapter = adapter;
  return (storage: storage, adapter: adapter, dio: dio);
}

Future<void> _scrollAndTap(
  WidgetTester tester,
  Finder finder, {
  double delta = 200,
}) async {
  final accountScrollable = find.descendant(
    of: find.byType(AccountScreen),
    matching: find.byType(Scrollable),
  );
  await tester.scrollUntilVisible(
    finder,
    delta,
    scrollable: accountScrollable,
  );
  await tester.ensureVisible(finder);
  await tester.pumpAndSettle();
  await tester.tap(finder);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'AccountScreen removes dead clutter, renders inline Appearance, and persists Appearance & Notifications',
    (tester) async {
      final deps = await _setupDeps(
        authenticated: true,
        initialLocale: 'en',
        initialTheme: 'light',
      );

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(deps.storage),
            dioProvider.overrideWithValue(deps.dio),
          ],
          child: const ShaabyatiApp(),
        ),
      );
      await tester.pumpAndSettle();

      // Switch to Profile tab (index 4)
      final navFinder = find.byType(ShaabyatiBottomNav);
      expect(navFinder, findsOneWidget);
      await tester.tap(find.descendant(of: navFinder, matching: find.text('Profile')));
      await tester.pumpAndSettle();

      expect(find.byType(AccountScreen), findsOneWidget);

      // Dead / redundant items removed
      expect(find.text('Shaabyati Credits'), findsNothing);
      expect(find.text('Manage cards'), findsNothing);
      expect(find.text('Warranty claims'), findsNothing);
      expect(find.text('Country'), findsNothing);
      expect(find.text('Policies'), findsNothing);
      expect(find.text('Preferences'), findsNothing);
      expect(find.text('𝕏'), findsNothing);

      // Inline Appearance selector works & persists
      final container = ProviderScope.containerOf(
        tester.element(find.byType(AccountScreen)),
      );
      expect(container.read(themeModeProvider), ThemeMode.light);

      await _scrollAndTap(tester, find.text('System'));
      expect(container.read(themeModeProvider), ThemeMode.system);
      expect(deps.storage.getThemeMode(), 'system');

      // Notifications toggle persists to TokenStorage
      expect(container.read(dealNotificationsEnabledProvider), isTrue);
      await _scrollAndTap(tester, find.text('Notifications'));
      expect(container.read(dealNotificationsEnabledProvider), isFalse);
      expect(deps.storage.getDealNotificationsEnabled(), isFalse);
    },
  );

  testWidgets(
    'AccountScreen language toggle syncs PATCH /me when authenticated',
    (tester) async {
      final deps = await _setupDeps(
        authenticated: true,
        initialLocale: 'en',
        initialTheme: 'light',
      );

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(deps.storage),
            dioProvider.overrideWithValue(deps.dio),
          ],
          child: const ShaabyatiApp(),
        ),
      );
      await tester.pumpAndSettle();

      final container = ProviderScope.containerOf(
        tester.element(find.byType(ShaabyatiApp)),
      );

      // Go to Profile tab
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();

      // Switch to Arabic
      await _scrollAndTap(tester, find.text('العربية'));

      expect(container.read(localeProvider).languageCode, 'ar');
      expect(deps.adapter.patchMePayloads, isNotEmpty);
      expect(deps.adapter.patchMePayloads.last['locale'], 'ar');

      // Tapping already-active Arabic does not trigger a redundant PATCH /me
      final countBefore = deps.adapter.patchMePayloads.length;
      await _scrollAndTap(tester, find.text('العربية'));
      expect(deps.adapter.patchMePayloads.length, countBefore);
    },
  );

  testWidgets(
    'AccountScreen guest language toggle updates local locale without PATCH /me',
    (tester) async {
      final deps = await _setupDeps(
        authenticated: false,
        initialLocale: 'en',
        initialTheme: 'light',
      );

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(deps.storage),
            dioProvider.overrideWithValue(deps.dio),
          ],
          child: const ShaabyatiApp(),
        ),
      );
      await tester.pumpAndSettle();

      final container = ProviderScope.containerOf(
        tester.element(find.byType(ShaabyatiApp)),
      );
      container.read(authProvider.notifier).continueAsGuest();
      container.read(routerProvider).go('/home');
      await tester.pumpAndSettle();

      await tester.tap(
        find.descendant(
          of: find.byType(ShaabyatiBottomNav),
          matching: find.text('Profile'),
        ),
      );
      await tester.pumpAndSettle();

      await _scrollAndTap(tester, find.text('العربية'));
      expect(container.read(localeProvider).languageCode, 'ar');
      expect(deps.adapter.patchMePayloads, isEmpty);
    },
  );

  test(
    'AuthNotifier syncs user.locale on checkAuth() and login()',
    () async {
      final deps = await _setupDeps(
        authenticated: true,
        initialLocale: 'ar',
        initialTheme: 'light',
      );
      deps.adapter.serverLocale = 'en';

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(deps.storage),
          dioProvider.overrideWithValue(deps.dio),
        ],
      );
      addTearDown(container.dispose);

      // Trigger checkAuth() via reading authProvider
      container.read(authProvider);
      await Future<void>.delayed(const Duration(milliseconds: 50));
      expect(container.read(localeProvider).languageCode, 'en');
      expect(deps.storage.getLocale(), 'en');

      // Logout, change server locale to 'ar', and login
      await container.read(authProvider.notifier).logout();
      deps.adapter.serverLocale = 'ar';
      final ok = await container
          .read(authProvider.notifier)
          .login('mona@shaabyati.test', 'password123');
      expect(ok, isTrue);
      expect(container.read(localeProvider).languageCode, 'ar');
      expect(deps.storage.getLocale(), 'ar');
    },
  );

  testWidgets(
    'AccountScreen quick actions & ShaabyatiBottomNav persist across pushed routes',
    (tester) async {
      final deps = await _setupDeps(
        authenticated: true,
        initialLocale: 'en',
        initialTheme: 'light',
      );

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(deps.storage),
            dioProvider.overrideWithValue(deps.dio),
          ],
          child: const ShaabyatiApp(),
        ),
      );
      await tester.pumpAndSettle();

      final container = ProviderScope.containerOf(
        tester.element(find.byType(ShaabyatiApp)),
      );

      // Go to Profile tab
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();
      expect(container.read(activeNavIndexProvider), 4);

      // My Orders quick action -> Orders tab (index 3)
      await tester.tap(find.text('My Orders'));
      await tester.pumpAndSettle();
      expect(container.read(activeNavIndexProvider), 3);

      // Back to Profile tab, tap Returns -> Orders tab (index 3)
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();
      await _scrollAndTap(tester, find.text('Returns'));
      expect(container.read(activeNavIndexProvider), 3);

      // Back to Profile tab, tap My Wishlist -> /wishlist with bottom nav visible
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();
      await _scrollAndTap(tester, find.text('My Wishlist'), delta: -200);
      expect(find.byType(ShaabyatiBottomNav), findsOneWidget);

      // Tap Explore tab from pushed /wishlist -> returns to /home at index 0
      await tester.tap(find.text('Explore'));
      await tester.pumpAndSettle();
      expect(container.read(activeNavIndexProvider), 0);
      expect(find.byType(ShaabyatiBottomNav), findsOneWidget);

      // Back to Profile tab, tap Browse Markets -> /markets with bottom nav visible
      await tester.tap(
        find.descendant(
          of: find.byType(ShaabyatiBottomNav),
          matching: find.text('Profile'),
        ),
      );
      await tester.pumpAndSettle();
      expect(container.read(activeNavIndexProvider), 4);
      await _scrollAndTap(tester, find.text('Browse Markets'), delta: -200);
      expect(find.byType(ShaabyatiBottomNav), findsOneWidget);

      // Return to Profile tab, tap Addresses -> /addresses with bottom nav visible
      await tester.tap(
        find.descendant(
          of: find.byType(ShaabyatiBottomNav),
          matching: find.text('Profile'),
        ),
      );
      await tester.pumpAndSettle();
      await _scrollAndTap(tester, find.text('Addresses'));
      expect(find.byType(ShaabyatiBottomNav), findsOneWidget);

      // Push /products/sample-item, /orders/ord-99 -> bottom nav stays visible
      final router = container.read(routerProvider);
      for (final path in [
        '/products/sample-item',
        '/orders/ord-99',
      ]) {
        router.push(path);
        await tester.pumpAndSettle();
        expect(
          find.byType(ShaabyatiBottomNav),
          findsOneWidget,
          reason: 'Bottom nav should be visible on $path',
        );
      }

      // /checkout stays full-screen without ShaabyatiBottomNav
      router.push('/checkout');
      await tester.pumpAndSettle();
      expect(find.byType(ShaabyatiBottomNav), findsNothing);
    },
  );
}
