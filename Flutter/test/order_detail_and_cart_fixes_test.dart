import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/core/localization/locale_provider.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/core/theme/app_theme.dart';
import 'package:shaabyati_customer/features/cart/providers/cart_provider.dart';
import 'package:shaabyati_customer/features/cart/screens/cart_screen.dart';
import 'package:shaabyati_customer/features/orders/screens/order_detail_screen.dart';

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

class _AuditHttpAdapter implements HttpClientAdapter {
  bool refundSubmitted = false;
  String? submittedReason;
  String? submittedAmount;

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
          'id': 10,
          'name': 'Audit User',
          'email': 'audit@shaabyati.test',
        },
      });
    }

    if (path == '/customer/cart' && method == 'GET') {
      return _json({
        'data': {
          'stores': [
            {
              'store_id': 's-1',
              'store_name_ar': 'متجر النيل',
              'store_name_en': 'Nile Store',
              'items': [
                {
                  'id': 1,
                  'listing_id': 'l-1',
                  'product_slug': 'earbuds-pro',
                  'product_name_ar': 'سماعة برو',
                  'product_name_en': 'Earbuds Pro',
                  'selected_color': {'name': 'Midnight Black', 'hex': '#111827'},
                  'unit_price': 1200,
                  'quantity': 1,
                  'stock_available': 5,
                  'price_changed': true,
                  'has_issue': true,
                  'issue_message': 'Only 0 remaining in stock',
                },
              ],
            },
          ],
        },
      });
    }

    if (path == '/customer/orders/ord-1' && method == 'GET') {
      return _json({
        'data': {
          'id': 'ord-1',
          'order_number': 'ORD-9001',
          'status': 'completed',
          'status_label': 'Completed',
          'payment_method': 'cash_on_delivery',
          'subtotal': 900,
          'shipping_fee': 40,
          'total_amount': 940,
          'suborders': [
            {
              'id': 'sub-1',
              'suborder_number': 'SUB-9001-1',
              'status': 'delivered',
              'status_label': 'Delivered',
              'can_cancel': false,
              'can_request_return': !refundSubmitted,
              'has_open_refund': refundSubmitted,
              'remaining_refundable_amount': 500,
              'delivery_otp': '445566',
              'delivery_otp_verified_at': '2026-12-01T10:00:00Z',
              'store': {'name_ar': 'متجر أول', 'name_en': 'First Store'},
              'items': [
                {
                  'id': 1,
                  'product_name_ar': 'شاحن سريع',
                  'product_name_en': 'Fast Charger',
                  'selected_color': {'name': 'Midnight Black', 'hex': '#111827'},
                  'quantity': 1,
                  'total_price': 500,
                },
              ],
              'status_history': [
                {
                  'to_status': 'delivered',
                  'notes': 'Customer delivery OTP verified',
                  'created_at': '2026-12-01T10:00:00Z',
                },
              ],
              'refund_requests': const [],
            },
            {
              'id': 'sub-2',
              'suborder_number': 'SUB-9001-2',
              'status': 'disputed',
              'status_label': 'Disputed',
              'can_cancel': false,
              'can_request_return': false,
              'has_open_refund': true,
              'remaining_refundable_amount': 400,
              'store': {'name_ar': 'متجر ثاني', 'name_en': 'Second Store'},
              'items': [
                {
                  'id': 2,
                  'product_name_ar': 'كابل USB',
                  'product_name_en': 'USB Cable',
                  'quantity': 1,
                  'total_price': 400,
                },
              ],
              'status_history': const [],
              'refund_requests': [
                {
                  'id': 10,
                  'reason': 'defective',
                  'status': 'under_review',
                  'amount': 400,
                  'admin_notes': 'Approved pending carrier check',
                  'evidence_media': const [],
                  'merchant_evidence_media': const [],
                },
              ],
            },
          ],
        },
      });
    }

    if (path == '/customer/orders/ord-1/suborders/sub-1/refunds' &&
        method == 'POST') {
      refundSubmitted = true;
      if (options.data is FormData) {
        final formData = options.data as FormData;
        for (final entry in formData.fields) {
          if (entry.key == 'reason') submittedReason = entry.value;
          if (entry.key == 'amount') submittedAmount = entry.value;
        }
      }
      return _json({
        'data': {
          'id': 11,
          'reason': submittedReason ?? 'defective',
          'status': 'pending',
        },
      }, statusCode: 201);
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
  Future<({TokenStorage storage, Dio dio, _AuditHttpAdapter adapter})>
      createDeps() async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final storage = _MemoryTokenStorage(prefs: prefs);
    await storage.saveToken('test-token');
    await storage.saveUserRaw(jsonEncode({
      'id': 10,
      'name': 'Audit User',
      'email': 'audit@shaabyati.test',
    }));

    final adapter = _AuditHttpAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'http://localhost/api/v1'));
    dio.httpClientAdapter = adapter;

    return (storage: storage, dio: dio, adapter: adapter);
  }

  Widget wrapApp(TokenStorage storage, Dio dio, Widget child) {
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

  testWidgets(
      'OrderDetailScreen renders metadata, gates duplicate refunds, and submits enum FormData',
      (tester) async {
    final deps = await createDeps();
    await tester.pumpWidget(
      wrapApp(deps.storage, deps.dio, const OrderDetailScreen(orderId: 'ord-1')),
    );
    await tester.pumpAndSettle();

    expect(find.text('Color: Midnight Black'), findsOneWidget);
    expect(find.text('Verified'), findsOneWidget);
    expect(find.text('Status Timeline'), findsOneWidget);

    await tester.scrollUntilVisible(
      find.text('Admin decision: Approved pending carrier check'),
      200,
    );
    expect(
      find.text('Admin decision: Approved pending carrier check'),
      findsOneWidget,
    );

    // Only suborder 1 shows Request Refund because suborder 2 has has_open_refund = true
    expect(find.text('Request Refund'), findsOneWidget);

    await tester.ensureVisible(find.text('Request Refund'));
    await tester.tap(find.text('Request Refund'));
    await tester.pumpAndSettle();

    // Dropdown defaults to Defective / not working; switch to Damaged in transit
    await tester.tap(find.text('Defective / not working'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Damaged in transit').last);
    await tester.pumpAndSettle();

    // Update partial refund amount field
    final amountField = find.widgetWithText(TextField, 'Refund amount (optional)');
    await tester.enterText(amountField, '450.00');
    await tester.tap(find.text('Submit'));
    await tester.pumpAndSettle();

    expect(deps.adapter.refundSubmitted, isTrue);
    expect(deps.adapter.submittedReason, 'damaged_in_transit');
    expect(deps.adapter.submittedAmount, '450.00');
    expect(find.text('Request Refund'), findsNothing);
  });

  testWidgets('CartScreen displays server item issue and disables checkout button',
      (tester) async {
    final deps = await createDeps();
    await tester.pumpWidget(
      wrapApp(deps.storage, deps.dio, const Scaffold(body: CartScreen())),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    final container = ProviderScope.containerOf(tester.element(find.byType(CartScreen)));
    await tester.runAsync(() => container.read(cartProvider.notifier).syncFromServer());
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));

    expect(find.text('Only 0 remaining in stock'), findsOneWidget);
    expect(find.text('Midnight Black'), findsOneWidget);
    expect(find.text('Price updated from live store offer'), findsOneWidget);

    final checkoutButton = tester.widget<ElevatedButton>(
      find.widgetWithText(ElevatedButton, 'Proceed to Checkout'),
    );
    expect(checkoutButton.onPressed, isNull);
  });
}
