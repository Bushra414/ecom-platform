import 'dart:convert';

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
import 'package:shaabyati_customer/features/cart/providers/cart_provider.dart';
import 'package:shaabyati_customer/features/checkout/screens/checkout_screen.dart';
import 'package:shaabyati_customer/features/negotiations/screens/negotiations_screen.dart';
import 'package:shaabyati_customer/features/orders/screens/order_detail_screen.dart';

class _MemStorage extends TokenStorage {
  String? _token;

  _MemStorage({required super.prefs});

  @override
  Future<void> saveToken(String token) async => _token = token;

  @override
  Future<String?> getToken() async => _token;

  @override
  Future<void> deleteToken() async => _token = null;
}

class _CompletionMockAdapter implements HttpClientAdapter {
  bool weightEligible = true;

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

    if (path == '/me' && method == 'GET') {
      return _json({
        'data': {
          'id': 1,
          'name': 'Karim Adel',
          'first_name': 'Karim',
          'last_name': 'Adel',
          'email': 'karim@shaabyati.test',
        },
      });
    }

    if ((path == '/customer/cart' || path == '/customer/cart/items') &&
        (method == 'GET' || method == 'POST')) {
      return _json({
        'data': {
          'stores': [
            {
              'store_id': 'st-1',
              'store_name_ar': 'متجر النيل',
              'store_name_en': 'Nile Tech',
              'items': [
                {
                  'id': 10,
                  'listing_id': 'lst-1',
                  'product_slug': 'laptop-x',
                  'product_name_ar': 'لابتوب X',
                  'product_name_en': 'Laptop X',
                  'unit_price': 10000,
                  'quantity': 1,
                  'stock_available': 5,
                },
              ],
            },
          ],
        },
      });
    }

    if (path == '/customer/addresses' && method == 'GET') {
      return _json({
        'data': [
          {
            'id': 5,
            'title': 'Home',
            'recipient_name': 'Karim Adel',
            'phone': '01001122334',
            'street_address': '15 Tahrir Square',
            'governorate': {'name_en': 'Cairo', 'name_ar': 'القاهرة'},
            'city': {'name_en': 'Downtown', 'name_ar': 'وسط البلد'},
            'latitude': 30.05,
            'longitude': 31.23,
            'is_default': true,
          },
        ],
      });
    }

    if (path == '/customer/checkout/quote' && method == 'POST') {
      return _json({
        'data': {
          'subtotal': 10000,
          'shipping_fee': 25,
          'total_amount': 10025,
          'delivery_distance_km': 4.1,
          'rate_per_km': 11,
          'gross_delivery_cost': 45,
          'platform_subsidy': 20,
          'courier_weight_kg': weightEligible ? 3.5 : 24.0,
          'max_weight_kg': 20,
          'weight_eligible': weightEligible,
          'weight_violation_message': weightEligible
              ? null
              : 'Weight limit exceeded: Please split into separate orders or choose In-Store Pickup.',
          'requires_shipping_address': true,
          'allowed_payment_methods': [
            {'value': 'cash_on_delivery', 'label': 'Cash on Delivery'},
          ],
          'stores': [
            {'store_id': 'st-1', 'shipping_fee': 25},
          ],
        },
      });
    }

    if (path == '/customer/negotiations/neg-1' && method == 'GET') {
      return _json({
        'data': {
          'id': 'neg-1',
          'status': 'accepted',
          'status_label': 'Agreed',
          'quantity': 2,
          'accepted_total': 18000,
          'order': {'id': 'ord-1', 'order_number': 'ORD-2026-100'},
          'suborder': {'id': 'sub-1', 'status': 'pending'},
          'store': {'id': 'st-1', 'name_en': 'Nile Tech', 'name_ar': 'النيل تيك'},
          'messages': [
            {
              'id': 'm-1',
              'sender_role': 'customer',
              'body': 'Can we agree on 18000 EGP total?',
              'attached_order': {'id': 'ord-1', 'order_number': 'ORD-PRIOR-1'},
            },
          ],
        },
      });
    }

    if (path == '/customer/negotiations/neg-1/attachables' && method == 'GET') {
      return _json({
        'data': {
          'orders': [
            {'id': 'ord-1', 'order_number': 'ORD-PRIOR-1'},
          ],
          'listings': [
            {'id': 'lst-1', 'product_name_en': 'Laptop X', 'product_name_ar': 'لابتوب'},
          ],
        },
      });
    }

    if (path == '/customer/orders/ord-1' && method == 'GET') {
      return _json({
        'data': {
          'id': 'ord-1',
          'order_number': 'ORD-2026-100',
          'status': 'delivered',
          'status_label': 'Delivered',
          'payment_method': 'cash_on_delivery',
          'subtotal': 1000,
          'shipping_fee': 22,
          'delivery_distance_km': 2.0,
          'platform_delivery_subsidy': 10,
          'total_amount': 1022,
          'suborders': [
            {
              'id': 'sub-1',
              'suborder_number': 'SUB-100',
              'status': 'pending',
              'status_label': 'Pending',
              'subtotal': 1000,
              'can_cancel': true,
              'can_request_return': false,
              'active_negotiation': {
                'id': 'neg-1',
                'status': 'pending',
                'status_label': 'Pending',
                'proposed_total': 900,
              },
              'has_open_refund': false,
              'store': {'id': 'st-1', 'name_en': 'Nile Tech', 'name_ar': 'النيل تيك'},
              'items': [
                {
                  'id': 55,
                  'product_name_en': 'Mechanical Keyboard',
                  'product_name_ar': 'لوحة مفاتيح',
                  'quantity': 1,
                  'total_price': 1000,
                  'can_review': true,
                },
              ],
            },
          ],
        },
      });
    }

    return _json({'data': {}});
  }

  ResponseBody _json(Map<String, dynamic> data) {
    return ResponseBody.fromString(
      jsonEncode(data),
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }
}

void main() {
  Future<({TokenStorage storage, Dio dio, _CompletionMockAdapter adapter})>
      createDeps({bool weightEligible = true}) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final storage = _MemStorage(prefs: prefs);
    await storage.saveToken('test-token');
    await storage.saveUserRaw(jsonEncode({'id': 1, 'name': 'Karim Adel'}));

    final adapter = _CompletionMockAdapter()..weightEligible = weightEligible;
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'));
    dio.httpClientAdapter = adapter;
    return (storage: storage, dio: dio, adapter: adapter);
  }

  Widget wrap(TokenStorage storage, Dio dio, Widget child) {
    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(storage),
        dioProvider.overrideWithValue(dio),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(storage)..state = const Locale('en', 'US'),
        ),
      ],
      child: MaterialApp(
        theme: AppTheme.lightTheme,
        locale: const Locale('en', 'US'),
        supportedLocales: const [Locale('en', 'US'), Locale('ar', 'EG')],
        localizationsDelegates: const [
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        home: child,
      ),
    );
  }

  testWidgets('CheckoutScreen shows distance breakdown and blocks >20kg courier weight',
      (tester) async {
    final deps = await createDeps(weightEligible: false);
    final router = GoRouter(
      initialLocation: '/home',
      routes: [
        GoRoute(path: '/home', builder: (_, _) => const SizedBox(key: Key('seed-home'))),
        GoRoute(path: '/checkout', builder: (_, _) => const CheckoutScreen()),
      ],
    );
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(deps.storage),
          dioProvider.overrideWithValue(deps.dio),
          localeProvider.overrideWith(
            (ref) => LocaleNotifier(deps.storage)..state = const Locale('en', 'US'),
          ),
        ],
        child: MaterialApp.router(
          theme: AppTheme.lightTheme,
          locale: const Locale('en', 'US'),
          supportedLocales: const [Locale('en', 'US'), Locale('ar', 'EG')],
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

    final container = ProviderScope.containerOf(
      tester.element(find.byKey(const Key('seed-home'))),
    );
    await container.read(cartProvider.notifier).addItem(
          const CartLineItem(
            listingId: 'lst-1',
            productSlug: 'laptop-x',
            nameAr: 'لابتوب X',
            nameEn: 'Laptop X',
            storeId: 'st-1',
            storeName: 'Nile Tech',
            unitPrice: 10000,
            quantity: 1,
            maxStock: 5,
          ),
        );
    router.push('/checkout');
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
    await tester.pumpAndSettle();

    await tester.drag(find.byType(ListView), const Offset(0, -500));
    await tester.pumpAndSettle();
    expect(find.textContaining('Est. straight-line distance'), findsOneWidget);
    expect(find.textContaining('24.0 / 20 kg'), findsOneWidget);
    expect(find.textContaining('Weight limit exceeded'), findsOneWidget);

    final submitBtn = tester.widget<ElevatedButton>(
      find.widgetWithText(ElevatedButton, 'Place Order'),
    );
    expect(submitBtn.onPressed, isNull);
  });

  testWidgets('NegotiationThreadScreen renders agreed deal CTA and attached order badge',
      (tester) async {
    final deps = await createDeps();
    await tester.pumpWidget(
      wrap(deps.storage, deps.dio, const NegotiationThreadScreen(negotiationId: 'neg-1')),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('Order Total Updated:'), findsOneWidget);
    expect(find.text('View Order'), findsOneWidget);
    expect(find.textContaining('ORD-PRIOR-1'), findsWidgets);
  });

  testWidgets('OrderDetailScreen renders subsidy, Write Review CTA, and Negotiate Price button',
      (tester) async {
    final deps = await createDeps();
    await tester.pumpWidget(
      wrap(deps.storage, deps.dio, const OrderDetailScreen(orderId: 'ord-1')),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('Shaabyati Subsidy'), findsOneWidget);
    expect(find.text('Write Review'), findsOneWidget);
    expect(find.text('Open Chat'), findsOneWidget);
  });
}
