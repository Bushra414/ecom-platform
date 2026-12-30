import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/core/localization/app_strings.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/theme/app_theme.dart';
import 'package:shaabyati_merchant/features/orders/models/order_models.dart';
import 'package:shaabyati_merchant/features/orders/providers/orders_provider.dart';
import 'package:shaabyati_merchant/features/orders/screens/order_detail_screen.dart';
import 'package:shaabyati_merchant/features/orders/screens/orders_tab_screen.dart';

void main() {
  group('Phase 4 Order Models', () {
    test('MerchantSuborder parses string totals and driver-handover flags', () {
      final order = MerchantSuborder.fromJson({
        'id': 'sub_1',
        'suborder_number': 'SUB-9988',
        'order_number': 'ORD-100',
        'status': 'handed_to_courier',
        'status_label_ar': 'خرج للتوصيل',
        'status_label_en': 'Out for Delivery',
        'fulfillment_type': 'courier_delivery',
        'subtotal': '2400.0000',
        'shipping_fee': '40.0000',
        'total_amount': '2440.0000',
        'items_count': 2,
        'delivery_address': {
          'label': 'Home',
          'street': '15 Tahrir St',
          'city': 'Cairo',
        },
        'can_verify_pickup_otp': false,
        'allowed_transitions': <String>[],
      });

      expect(order.totalAmount, 2440.0);
      expect(order.deliveryAddress, 'Home, 15 Tahrir St, Cairo');
      expect(order.isCourierDelivery, isTrue);
      expect(order.canVerifyPickupOtp, isFalse);
      expect(order.allowedTransitions, isEmpty);
    });
  });

  group('Phase 4 Orders UI', () {
    testWidgets('OrdersTabScreen renders Arabic RTL order cards and counts',
        (tester) async {
      SharedPreferences.setMockInitialValues({});
      final prefs = await SharedPreferences.getInstance();

      const seed = MerchantSuborder(
        id: 'sub_1',
        suborderNumber: 'SUB-1234',
        status: 'pending',
        statusLabelAr: 'في انتظار التأكيد',
        statusLabelEn: 'Pending Confirmation',
        fulfillmentType: 'courier_delivery',
        subtotal: 1200,
        shippingFee: 40,
        totalAmount: 1240,
        customerName: 'أحمد حسن',
        itemsCount: 2,
      );

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(TokenStorage(prefs: prefs)),
          merchantOrdersProvider.overrideWith(
            (ref) async => (
              orders: [seed],
              counts: const OrderCounts(all: 1, pending: 1),
              weightRanges: const <WeightRangeOption>[],
            ),
          ),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: Directionality(
              textDirection: TextDirection.rtl,
              child: OrdersTabScreen(strings: const AppStrings(true)),
            ),
          ),
        ),
      );

      await tester.pumpAndSettle();

      expect(find.text('#SUB-1234'), findsOneWidget);
      expect(find.text('1240.00 EGP'), findsOneWidget);
      expect(find.text('جديد (1)'), findsOneWidget);
    });

    testWidgets(
        'OrderDetailScreen hides delivery OTP for courier_delivery handed_to_courier',
        (tester) async {
      SharedPreferences.setMockInitialValues({});
      final prefs = await SharedPreferences.getInstance();

      const seed = MerchantSuborder(
        id: 'sub_2',
        suborderNumber: 'SUB-5555',
        status: 'handed_to_courier',
        statusLabelAr: 'تم التسليم للمندوب',
        statusLabelEn: 'Handed to Driver',
        fulfillmentType: 'courier_delivery',
        subtotal: 500,
        shippingFee: 30,
        totalAmount: 530,
        canVerifyPickupOtp: false,
        allowedTransitions: [],
      );

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(TokenStorage(prefs: prefs)),
          orderDetailProvider('sub_2').overrideWith(
            (ref) async => (
              order: seed,
              weightRanges: const <WeightRangeOption>[],
            ),
          ),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const OrderDetailScreen(suborderId: 'sub_2', seedOrder: seed),
          ),
        ),
      );

      await tester.pumpAndSettle();

      expect(
        find.text(const AppStrings(true).awaitingDriverDeliveryNote),
        findsOneWidget,
      );
      expect(
        find.text(const AppStrings(true).verifyPickupOtpBtn),
        findsNothing,
      );
    });
  });
}
