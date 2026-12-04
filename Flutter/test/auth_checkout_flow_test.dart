import 'dart:async';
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
import 'package:shaabyati_customer/features/auth/providers/auth_provider.dart';
import 'package:shaabyati_customer/features/auth/screens/login_screen.dart';
import 'package:shaabyati_customer/features/auth/screens/register_screen.dart';
import 'package:shaabyati_customer/features/cart/providers/cart_provider.dart';
import 'package:shaabyati_customer/features/cart/screens/cart_screen.dart';
import 'package:shaabyati_customer/features/checkout/screens/checkout_screen.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';
import 'package:shaabyati_customer/features/home/providers/home_provider.dart';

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

class _FakeHttpAdapter implements HttpClientAdapter {
  final List<Map<String, dynamic>> serverCartItems = [];
  final List<String> postedCartListingIds = [];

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

    if (path == '/auth/login' && method == 'POST') {
      return _json({
        'data': {
          'token': 'test-token-login',
          'user': {
            'id': 10,
            'name': 'Test Buyer',
            'email': 'buyer@shaabyati.test',
            'phone': '01012345678',
          },
        },
      });
    }

    if (path == '/auth/register' && method == 'POST') {
      return _json({
        'data': {
          'token': 'test-token-register',
          'user': {
            'id': 11,
            'name': body['name'] ?? 'New Buyer',
            'email': body['email'],
            'phone': body['phone'],
          },
        },
      });
    }

    if (path == '/auth/logout' && method == 'POST') {
      return _json({'message': 'Logged out'});
    }

    if (path == '/me' && method == 'GET') {
      return _json({
        'data': {
          'id': 10,
          'name': 'Test Buyer',
          'email': 'buyer@shaabyati.test',
          'phone': '01012345678',
        },
      });
    }

    if (path == '/customer/cart/items' && method == 'POST') {
      final listingId = body['listing_id']?.toString() ?? 'l-1';
      postedCartListingIds.add(listingId);
      serverCartItems.add({
        'id': serverCartItems.length + 1,
        'listing_id': listingId,
        'product_slug': 'samsung-a55',
        'product_name_ar': 'سامسونج A55',
        'product_name_en': 'Samsung A55',
        'unit_price': 18000,
        'quantity': body['quantity'] ?? 1,
      });
      return _json({'data': {'id': serverCartItems.length}});
    }

    if (path == '/customer/cart' && method == 'GET') {
      return _json({
        'data': {
          'stores': serverCartItems.isEmpty
              ? []
              : [
                  {
                    'store_id': 's-1',
                    'store_name_ar': 'النيل تيليكوم',
                    'store_name_en': 'El-Nile Telecom',
                    'items': serverCartItems,
                  },
                ],
        },
      });
    }

    if (path == '/customer/addresses' && method == 'GET') {
      return _json({
        'data': [
          {
            'id': 1,
            'label': 'Home',
            'recipient_name': 'Test Buyer',
            'phone': '01012345678',
            'city': 'Cairo',
            'street_address': '10 Tahrir St',
            'is_default': true,
          },
        ],
      });
    }

    if (path == '/customer/checkout/quote' && method == 'POST') {
      return _json({
        'data': {
          'subtotal': 18000,
          'shipping_fee': 50,
          'total_amount': 18050,
          'requires_shipping_address': true,
          'allowed_payment_methods': [
            {'value': 'cash_on_delivery', 'label': 'Cash on Delivery'},
          ],
          'stores': [
            {'store_id': 's-1', 'shipping_fee': 50},
          ],
        },
      });
    }

    return _json({'data': {}});
  }

  ResponseBody _json(Map<String, dynamic> data, {int statusCode = 200}) {
    return ResponseBody.fromString(
      jsonEncode(data),
      statusCode,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }
}

void main() {
  Future<({TokenStorage storage, Dio dio, _FakeHttpAdapter adapter})>
      createTestDeps({bool preAuthenticated = false}) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final storage = _MemoryTokenStorage(prefs: prefs);
    if (preAuthenticated) {
      await storage.saveToken('existing-token');
      await storage.saveUserRaw(jsonEncode({
        'id': 10,
        'name': 'Existing User',
        'email': 'existing@shaabyati.test',
      }));
    }

    final adapter = _FakeHttpAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'));
    dio.httpClientAdapter = adapter;

    return (storage: storage, dio: dio, adapter: adapter);
  }

  Widget buildApp({
    required TokenStorage storage,
    required Dio dio,
  }) {
    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(storage),
        dioProvider.overrideWithValue(dio),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(storage)..state = const Locale('en', 'US'),
        ),
        homeFeedProvider.overrideWith(
          (ref) async => const HomeFeedData(
            banners: [],
            districts: [],
            categories: [],
            flashDeals: [],
            popularProducts: [],
            offerComparisons: [],
            recommendedProducts: [],
            nearbyStores: [],
          ),
        ),
      ],
      child: const ShaabyatiApp(),
    );
  }

  const sampleCartItem = CartLineItem(
    listingId: 'l-1',
    productSlug: 'samsung-a55',
    nameAr: 'سامسونج A55',
    nameEn: 'Samsung A55',
    storeId: 's-1',
    storeName: 'El-Nile Telecom',
    unitPrice: 18000,
    quantity: 2,
  );

  Future<void> enterAsGuest(WidgetTester tester) async {
    final guestBtn = find.text('Continue as Guest');
    await tester.ensureVisible(guestBtn);
    await tester.tap(guestBtn);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
  }

  testWidgets('1. Guest opens Sign Up, preserves input, and navigates back to Sign In',
      (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pumpAndSettle();

    // Enter as guest
    await enterAsGuest(tester);

    // Go to Cart and tap Proceed to Checkout -> opens LoginScreen
    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    await container.read(cartProvider.notifier).addItem(sampleCartItem);
    container.read(activeNavIndexProvider.notifier).state = 2; // Cart tab
    await tester.pumpAndSettle();

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pumpAndSettle();
    expect(find.byType(LoginScreen), findsOneWidget);

    // Type email on Sign In, switch to Sign Up
    await tester.enterText(find.byType(TextFormField).first, 'guest@example.com');
    final createAccountBtn = find.text('Create Account');
    await tester.ensureVisible(createAccountBtn);
    await tester.tap(createAccountBtn);
    await tester.pumpAndSettle();

    expect(find.byType(RegisterScreen), findsOneWidget);
    expect(find.text('guest@example.com'), findsOneWidget);

    // Navigate back to Sign In via AppBar back button
    await tester.tap(find.byIcon(Icons.arrow_back));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.byType(RegisterScreen), findsNothing);
    expect(find.text('guest@example.com'), findsOneWidget);
  });

  testWidgets('2 & 3. Guest clicks Proceed to Checkout, signs in, and is redirected to Checkout with cart synced',
      (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pumpAndSettle();

    await enterAsGuest(tester);

    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    await container.read(cartProvider.notifier).addItem(sampleCartItem);
    container.read(activeNavIndexProvider.notifier).state = 2;
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.text('Sign in required to checkout'), findsOneWidget);
    expect(find.text('Create Account'), findsOneWidget);

    // Sign in
    await tester.enterText(find.byType(TextFormField).at(0), 'buyer@shaabyati.test');
    await tester.enterText(find.byType(TextFormField).at(1), 'Secret123!');
    final signInBtn = find.widgetWithText(ElevatedButton, 'Sign In');
    await tester.ensureVisible(signInBtn);
    await tester.tap(signInBtn);
    await tester.pumpAndSettle();

    // Redirected directly to CheckoutScreen with guest cart synced
    expect(find.byType(CheckoutScreen), findsOneWidget);
    expect(deps.adapter.postedCartListingIds, contains('l-1'));
    expect(container.read(cartProvider).items.length, 1);
    expect(container.read(cartProvider).items.first.quantity, 2);
  });

  testWidgets('4. Guest registers from Checkout auth prompt and is redirected to Checkout',
      (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pumpAndSettle();

    await enterAsGuest(tester);

    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    await container.read(cartProvider.notifier).addItem(sampleCartItem);
    container.read(activeNavIndexProvider.notifier).state = 2;
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pumpAndSettle();

    final createAccountBtn = find.text('Create Account');
    await tester.ensureVisible(createAccountBtn);
    await tester.tap(createAccountBtn);
    await tester.pumpAndSettle();
    expect(find.byType(RegisterScreen), findsOneWidget);
    expect(find.text('Sign in required to checkout'), findsOneWidget);

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'New Buyer');
    await tester.enterText(fields.at(1), 'new@shaabyati.test');
    await tester.enterText(fields.at(2), '01099998888');
    await tester.enterText(fields.at(3), 'Password123!');
    await tester.enterText(fields.at(4), 'Password123!');

    final registerBtn = find.widgetWithText(ElevatedButton, 'Create Account');
    await tester.ensureVisible(registerBtn);
    await tester.tap(registerBtn);
    await tester.pumpAndSettle();

    expect(find.byType(CheckoutScreen), findsOneWidget);
    expect(deps.adapter.postedCartListingIds, contains('l-1'));
  });

  testWidgets('5. Authenticated user proceeds directly to Checkout', (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pumpAndSettle();

    // Sign in first via UI
    await tester.enterText(find.byType(TextFormField).at(0), 'buyer@shaabyati.test');
    await tester.enterText(find.byType(TextFormField).at(1), 'Secret123!');
    final signInBtn = find.widgetWithText(ElevatedButton, 'Sign In');
    await tester.ensureVisible(signInBtn);
    await tester.tap(signInBtn);
    await tester.pumpAndSettle();

    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    unawaited(container.read(cartProvider.notifier).addItem(sampleCartItem));
    container.read(activeNavIndexProvider.notifier).state = 2;
    await tester.pumpAndSettle();

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pumpAndSettle();

    expect(find.byType(CheckoutScreen), findsOneWidget);
    expect(find.byType(LoginScreen), findsNothing);
  });

  testWidgets('6. Guest cancels authentication and returns to Cart without losing items',
      (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    await enterAsGuest(tester);

    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    await container.read(cartProvider.notifier).addItem(sampleCartItem);
    container.read(activeNavIndexProvider.notifier).state = 2;
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.byType(LoginScreen), findsOneWidget);

    // Tap Back on LoginScreen
    await tester.tap(find.byIcon(Icons.arrow_back_rounded));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.byType(CartScreen), findsOneWidget);
    expect(find.text('Samsung A55'), findsOneWidget);
    expect(container.read(cartProvider).items.length, 1);
  });

  testWidgets('7. User signs out during Checkout and is redirected to Sign In',
      (tester) async {
    final deps = await createTestDeps();
    await tester.pumpWidget(buildApp(storage: deps.storage, dio: deps.dio));
    await tester.pumpAndSettle();

    // Sign in via UI
    await tester.enterText(find.byType(TextFormField).at(0), 'buyer@shaabyati.test');
    await tester.enterText(find.byType(TextFormField).at(1), 'Secret123!');
    final signInBtn = find.widgetWithText(ElevatedButton, 'Sign In');
    await tester.ensureVisible(signInBtn);
    await tester.tap(signInBtn);
    await tester.pumpAndSettle();

    final container = ProviderScope.containerOf(tester.element(find.byType(ShaabyatiApp)));
    unawaited(container.read(cartProvider.notifier).addItem(sampleCartItem));
    container.read(activeNavIndexProvider.notifier).state = 2;
    await tester.pumpAndSettle();

    await tester.tap(find.text('Proceed to Checkout'));
    await tester.pumpAndSettle();
    expect(find.byType(CheckoutScreen), findsOneWidget);

    // Session expires / user signs out while on CheckoutScreen
    await container.read(authProvider.notifier).handleSessionExpired();
    await tester.pumpAndSettle();

    // Redirected to LoginScreen with checkout redirect preserved
    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.text('Sign in required to checkout'), findsOneWidget);
  });
}
