import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_driver/core/localization/app_strings.dart';
import 'package:shaabyati_driver/core/network/api_client.dart';
import 'package:shaabyati_driver/core/storage/token_storage.dart';
import 'package:shaabyati_driver/core/theme/app_theme.dart';
import 'package:shaabyati_driver/features/dispatch/models/dispatch_models.dart';
import 'package:shaabyati_driver/features/dispatch/providers/dispatch_provider.dart';
import 'package:shaabyati_driver/features/dispatch/screens/assignment_detail_screen.dart';
import 'package:shaabyati_driver/features/dispatch/screens/driver_home_tab.dart';

void main() {
  group('Phase 2 Dispatch Models', () {
    test('DriverDashboardData & DeliveryAssignmentOffer parse JSON safely', () {
      final dash = DriverDashboardData.fromJson({
        'driver': {
          'id': 'drv_1',
          'name_ar': 'كريم السائق',
          'national_id': '2990101',
          'phone': '+2010',
          'license_number': 'LIC-1',
          'verification_status': 'verified',
          'account_status': 'active',
          'availability_status': 'online',
          'can_go_online': true,
        },
        'daily_summary': {
          'currency': 'EGP',
          'completed_today': 4,
          'earnings_today': '160.00',
          'cash_held': '930.00',
          'pending_reconciliation_amount': '930.00',
        },
        'pending_offers_count': 2,
      });

      expect(dash.driver.canGoOnline, isTrue);
      expect(dash.dailySummary.completedToday, 4);
      expect(dash.dailySummary.earningsToday, 160.0);
      expect(dash.pendingOffersCount, 2);

      final offer = DeliveryAssignmentOffer.fromJson({
        'id': 'asg_1',
        'status': 'offered',
        'ring': 1,
        'distance_to_pickup_km': '1.4',
        'estimated_compensation': '45.00',
        'cash_to_collect': '930.00',
        'pickup': {'store_name_ar': 'فرع التحرير', 'store_name_en': 'Tahrir'},
        'dropoff': {'address': '20 Zamalek, Cairo'},
      });

      expect(offer.estimatedCompensation, 45.0);
      expect(offer.cashToCollect, 930.0);
      expect(offer.storeName(false), 'Tahrir');
    });
  });

  group('Phase 2 Dispatch Widgets', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    testWidgets('DriverHomeTab renders daily summary & offers count in AR',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final dash = DriverDashboardData.fromJson({
        'driver': {
          'id': 'drv_1',
          'name_ar': 'كريم السائق',
          'national_id': '2990101',
          'phone': '+2010',
          'license_number': 'LIC-1',
          'verification_status': 'verified',
          'account_status': 'active',
          'availability_status': 'online',
          'can_go_online': true,
        },
        'daily_summary': {
          'currency': 'EGP',
          'completed_today': 3,
          'earnings_today': 140,
          'cash_held': 500,
          'pending_reconciliation_amount': 500,
        },
        'pending_offers_count': 1,
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            driverDashboardProvider.overrideWith((ref) async => dash),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: const Scaffold(
              body: Directionality(
                textDirection: TextDirection.rtl,
                child: DriverHomeTab(strings: AppStrings(true)),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('140 EGP'), findsOneWidget);
      expect(find.text('طلبات توصيل متاحة: 1'), findsOneWidget);
    });

    testWidgets('AssignmentDetailScreen renders fixed rate and Accept CTA',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final offer = DeliveryAssignmentOffer.fromJson({
        'id': 'asg_1',
        'status': 'offered',
        'estimated_compensation': 55,
        'cash_to_collect': 930,
        'pickup': {'store_name_ar': 'فرع النيل', 'store_name_en': 'Nile'},
        'dropoff': {'address': '15 Dokki, Giza'},
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            assignmentDetailProvider('asg_1')
                .overrideWith((ref) async => offer),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: Directionality(
              textDirection: TextDirection.rtl,
              child: AssignmentDetailScreen(assignmentId: 'asg_1', seed: offer),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('55.00 EGP'), findsOneWidget);
      expect(find.text('قبول التوصيلة'), findsOneWidget);
    });
  });
}
