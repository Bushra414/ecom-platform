import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_driver/core/network/api_client.dart';
import 'package:shaabyati_driver/core/storage/token_storage.dart';
import 'package:shaabyati_driver/core/theme/app_theme.dart';
import 'package:shaabyati_driver/features/auth/models/driver_models.dart';
import 'package:shaabyati_driver/features/auth/screens/login_screen.dart';
import 'package:shaabyati_driver/features/onboarding/providers/onboarding_provider.dart';
import 'package:shaabyati_driver/features/onboarding/screens/onboarding_hub_screen.dart';

void main() {
  group('Phase 1 Driver Models', () {
    test('DriverProfile & DriverOnboardingStatus parse backend JSON', () {
      final onboarding = DriverOnboardingStatus.fromJson({
        'personal_completed': true,
        'documents_completed': true,
        'vehicle_completed': true,
        'verification_status': 'pending',
        'account_status': 'active',
        'can_go_online': false,
        'driver': {
          'id': 'drv_1',
          'name_ar': 'كريم السائق',
          'name_en': 'Karim Driver',
          'national_id': '29905051234567',
          'phone': '+201055566677',
          'license_number': 'LIC-44556',
          'verification_status': 'pending',
          'account_status': 'active',
          'availability_status': 'offline',
          'can_go_online': false,
          'has_national_id_front': true,
          'has_national_id_back': true,
          'has_license_front': true,
          'has_license_back': false,
          'vehicles': [
            {
              'id': 'veh_1',
              'vehicle_type_id': 1,
              'plate_number': 'أ ب ج 1234',
              'make': 'Bajaj',
              'model': 'Boxer 150',
              'verification_status': 'pending',
              'vehicle_type': {
                'id': 1,
                'public_id': 'vt_1',
                'name_ar': 'موتوسيكل',
                'name_en': 'Motorcycle',
                'fuel_type': 'petrol',
                'max_weight_kg': '25.00',
                'base_compensation': '25.00',
              },
            },
          ],
        },
      });

      expect(onboarding.personalCompleted, isTrue);
      expect(onboarding.canGoOnline, isFalse);
      expect(onboarding.driver?.vehicles.single.vehicleType?.maxWeightKg, 25.0);
    });
  });

  group('Phase 1 Driver Widgets', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    testWidgets('LoginScreen renders Arabic RTL and toggles to English',
        (tester) async {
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
              child: LoginScreen(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('تسجيل دخول السائق'), findsOneWidget);
      await tester.tap(find.text('EN'));
      await tester.pumpAndSettle();
      expect(find.text('Driver Sign In'), findsOneWidget);
    });

    testWidgets('OnboardingHubScreen renders steps and pending banner',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final status = DriverOnboardingStatus.fromJson({
        'personal_completed': true,
        'documents_completed': false,
        'vehicle_completed': false,
        'verification_status': 'pending',
        'account_status': 'active',
        'can_go_online': false,
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            driverOnboardingProvider.overrideWith((ref) async => status),
          ],
          child: MaterialApp(
            theme: AppTheme.buildTheme(Brightness.light, true),
            home: const Directionality(
              textDirection: TextDirection.rtl,
              child: OnboardingHubScreen(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('حسابك قيد المراجعة'), findsOneWidget);
      expect(find.text('البيانات الشخصية والرخصة'), findsOneWidget);
      expect(find.text('مستندات الهوية والرخصة'), findsOneWidget);
      expect(find.text('تسجيل المركبة'), findsOneWidget);
    });
  });
}
