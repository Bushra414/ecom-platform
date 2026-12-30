import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_driver/core/localization/app_strings.dart';
import 'package:shaabyati_driver/core/network/api_client.dart';
import 'package:shaabyati_driver/core/storage/token_storage.dart';
import 'package:shaabyati_driver/core/theme/app_theme.dart';
import 'package:shaabyati_driver/features/active_delivery/providers/active_delivery_provider.dart';
import 'package:shaabyati_driver/features/active_delivery/screens/active_delivery_screen.dart';
import 'package:shaabyati_driver/features/dispatch/models/dispatch_models.dart';
import 'package:shaabyati_driver/features/dispatch/providers/dispatch_provider.dart'
    hide activeDeliveryProvider;
import 'package:shaabyati_driver/features/earnings/models/earnings_models.dart';
import 'package:shaabyati_driver/features/earnings/providers/earnings_provider.dart';
import 'package:shaabyati_driver/features/earnings/screens/earnings_tab_screen.dart';
import 'package:shaabyati_driver/features/notifications/models/notification_models.dart';
import 'package:shaabyati_driver/features/support/support_screen.dart';

void main() {
  group('Phase 3-6 Driver Models', () {
    test('DriverEarningsSummary & DriverNotificationItem parse server JSON',
        () {
      final earnings = DriverEarningsSummary.fromJson({
        'currency': 'EGP',
        'earnings_today': '120.00',
        'earnings_7d': '480.00',
        'earnings_30d': '1900.00',
        'outstanding_cash_held': '930.00',
        'completed_deliveries': 4,
        'active_handoff_submission': {
          'id': 'rec_1',
          'total_compensation': '120.00',
          'total_cash_collected': '930.00',
          'total_cash_handed_over': '0.00',
          'net_balance': '-810.00',
          'status': 'submitted',
          'handoff_code': 'HND-AB12CD',
        },
      });
      expect(earnings.outstandingCashHeld, 930.0);
      expect(earnings.activeHandoffSubmission?.handoffCode, 'HND-AB12CD');

      final notif = DriverNotificationItem.fromJson({
        'id': 'n_1',
        'type': 'driver_assignment_offered',
        'title_ar': 'طلب توصيل جديد',
        'title_en': 'New Delivery Offer',
        'assignment_id': 'asg_1',
        'read_at': null,
      });
      expect(notif.isRead, isFalse);
      expect(notif.assignmentId, 'asg_1');
    });
  });

  group('Phase 3-6 Driver Widgets', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    testWidgets('ActiveDeliveryScreen shows OTP verify button at destination',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final offer = DeliveryAssignmentOffer.fromJson({
        'id': 'asg_1',
        'status': 'arrived_destination',
        'estimated_compensation': 45,
        'cash_to_collect': 930,
        'pickup': {'store_name_ar': 'فرع النيل', 'store_name_en': 'Nile'},
        'dropoff': {'address': '15 Dokki, Giza', 'customer_name': 'Heba'},
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            assignmentDetailProvider('asg_1')
                .overrideWith((ref) async => offer),
            activeDeliveryProvider.overrideWith(
              (ref) async => (assignment: offer, fromCache: false),
            ),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: Directionality(
              textDirection: TextDirection.rtl,
              child: ActiveDeliveryScreen(assignmentId: 'asg_1', seed: offer),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('تأكيد التسليم برمز العميل (OTP)'), findsOneWidget);
      expect(find.text('930.00 EGP'), findsOneWidget);
    });

    testWidgets('EarningsTabScreen renders handoff confirmation code',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final earnings = DriverEarningsSummary.fromJson({
        'currency': 'EGP',
        'earnings_today': 120,
        'earnings_7d': 480,
        'earnings_30d': 1900,
        'outstanding_cash_held': 930,
        'active_handoff_submission': {
          'id': 'rec_1',
          'total_compensation': 120,
          'total_cash_collected': 930,
          'total_cash_handed_over': 0,
          'net_balance': -810,
          'status': 'submitted',
          'handoff_code': 'HND-9988AA',
        },
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            driverEarningsProvider.overrideWith((ref) async => earnings),
            driverReconciliationsProvider.overrideWith((ref) async => const []),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: const Scaffold(
              body: Directionality(
                textDirection: TextDirection.rtl,
                child: EarningsTabScreen(strings: AppStrings(true)),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('HND-9988AA'), findsOneWidget);
    });

    testWidgets('SupportScreen renders FAQs in Arabic RTL', (tester) async {
      final prefs = await SharedPreferences.getInstance();

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: const Directionality(
              textDirection: TextDirection.rtl,
              child: SupportScreen(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('دعم السائقين'), findsOneWidget);
      expect(find.text('كيف أؤكد تسليم الطلب للعميل؟'), findsOneWidget);
    });
  });
}
