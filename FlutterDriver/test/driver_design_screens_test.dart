import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_driver/core/localization/app_strings.dart';
import 'package:shaabyati_driver/core/network/api_client.dart';
import 'package:shaabyati_driver/core/storage/token_storage.dart';
import 'package:shaabyati_driver/core/theme/app_theme.dart';
import 'package:shaabyati_driver/features/active_delivery/data/active_delivery_repository.dart';
import 'package:shaabyati_driver/features/active_delivery/providers/active_delivery_provider.dart'
    hide activeDeliveryProvider;
import 'package:shaabyati_driver/features/dispatch/models/dispatch_models.dart';
import 'package:shaabyati_driver/features/dispatch/providers/dispatch_provider.dart';
import 'package:shaabyati_driver/features/dispatch/screens/active_delivery_screen.dart';
import 'package:shaabyati_driver/features/dispatch/screens/assignment_detail_screen.dart';
import 'package:shaabyati_driver/features/dispatch/screens/driver_home_tab.dart';

class _FakeActiveDeliveryRepository implements ActiveDeliveryRepository {
  @override
  Future<DeliveryAssignmentOffer> confirmCollection(
    String id, {
    required String pickupCode,
    String? stopId,
    String? notes,
  }) async =>
      DeliveryAssignmentOffer.fromJson({'id': id, 'status': 'collected'});

  @override
  Future<DeliveryAssignmentOffer> startDelivery(String id) async =>
      DeliveryAssignmentOffer.fromJson({'id': id, 'status': 'in_transit'});

  @override
  Future<DeliveryAssignmentOffer> verifyHandover(
    String id, {
    required String otp,
    String? notes,
  }) async =>
      DeliveryAssignmentOffer.fromJson({'id': id, 'status': 'delivered'});

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('DriverHomeTab renders offline state card when driver is offline',
      (tester) async {
    final prefs = await SharedPreferences.getInstance();
    final dash = DriverDashboardData.fromJson({
      'driver': {
        'id': 'drv_1',
        'name_ar': 'محمود حسن',
        'name_en': 'Mahmoud Hassan',
        'national_id': '2990101',
        'phone': '+2010',
        'license_number': 'LIC-1',
        'verification_status': 'verified',
        'account_status': 'active',
        'availability_status': 'offline',
        'can_go_online': true,
      },
      'daily_summary': {
        'currency': 'EGP',
        'completed_today': 7,
        'earnings_today': 485,
        'cash_held': 1240,
      },
      'pending_offers_count': 0,
    });

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider
              .overrideWithValue(TokenStorage(prefs: prefs)),
          driverDashboardProvider.overrideWith((ref) async => dash),
          driverOffersProvider.overrideWith((ref) async => const []),
        ],
        child: MaterialApp(
          theme: AppTheme.buildTheme(Brightness.dark, false),
          home: const Scaffold(
            body: DriverHomeTab(strings: AppStrings(false)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('485 EGP'), findsOneWidget);
    expect(find.text('7 Done'), findsNWidgets(2));
    expect(find.byKey(const ValueKey<String>('go-online-now-btn')),
        findsOneWidget);
  });

  testWidgets(
      'AssignmentDetailScreen renders multi-stop route sequence and COD',
      (tester) async {
    final prefs = await SharedPreferences.getInstance();
    final offer = DeliveryAssignmentOffer.fromJson({
      'id': 'asg_multi',
      'status': 'offered',
      'ring': 1,
      'distance_to_pickup_km': 1.2,
      'total_route_km': 2.8,
      'package_count': 3,
      'estimated_compensation': 62,
      'cash_to_collect': 1850,
      'suborder': {
        'suborder_number': 'SH-84920',
        'estimated_weight_kg': 4.2,
        'notes': 'Fragile electronics — keep upright',
      },
      'pickup_stops': [
        {
          'id': 'stop_1',
          'stop_order': 1,
          'store_name_en': 'Al-Prince Phone',
          'address': '14 Abdel Aziz St, Attaba',
          'distance_km': 1.2,
          'package_count': 2,
        },
        {
          'id': 'stop_2',
          'stop_order': 2,
          'store_name_en': 'El-Tawheed Accessories',
          'address': '22 Rushdi St, Attaba',
          'distance_km': 0.3,
          'package_count': 1,
        },
      ],
      'dropoff': {
        'customer_name': 'Kareem El-Din',
        'address': '8 El-Mesaha Sq, Dokki, Giza',
      },
    });

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider
              .overrideWithValue(TokenStorage(prefs: prefs)),
          assignmentDetailProvider('asg_multi')
              .overrideWith((ref) async => offer),
        ],
        child: MaterialApp(
          theme: AppTheme.buildTheme(Brightness.dark, false),
          home: AssignmentDetailScreen(assignmentId: 'asg_multi', seed: offer),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('62.00 EGP'), findsOneWidget);
    expect(find.text('1850 EGP'), findsOneWidget);
    expect(find.text('Al-Prince Phone'), findsOneWidget);
    expect(find.text('El-Tawheed Accessories'), findsOneWidget);
    expect(find.text('Kareem El-Din'), findsOneWidget);
  });

  testWidgets(
      'ActiveDeliveryScreen progresses from Pickups -> Dropoff & COD -> Completed',
      (tester) async {
    final prefs = await SharedPreferences.getInstance();
    final offer = DeliveryAssignmentOffer.fromJson({
      'id': 'asg_active',
      'status': 'accepted',
      'ring': 1,
      'distance_to_pickup_km': 1.2,
      'estimated_compensation': 62,
      'cash_to_collect': 1850,
      'suborder': {'suborder_number': 'SH-84920'},
      'pickup': {
        'store_name_en': 'Al-Prince Phone',
        'address': '14 Abdel Aziz St',
      },
      'dropoff': {
        'customer_name': 'Kareem El-Din',
        'address': '8 El-Mesaha Sq, Dokki',
      },
    });

    final notifier = ActiveDeliveryNotifier()..loadAssignment(offer);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sharedPreferencesProvider
              .overrideWithValue(TokenStorage(prefs: prefs)),
          activeDeliveryRepositoryProvider
              .overrideWithValue(_FakeActiveDeliveryRepository()),
          activeDeliveryProvider.overrideWith((ref) => notifier),
          driverDashboardProvider.overrideWith(
            (ref) async => DriverDashboardData.fromJson({
              'driver': {
                'id': 'drv_1',
                'name_ar': 'محمود',
                'national_id': '1',
                'phone': '+2010',
                'license_number': 'L1',
                'verification_status': 'verified',
                'account_status': 'active',
                'availability_status': 'online',
                'can_go_online': true,
              },
              'daily_summary': {},
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.buildTheme(Brightness.dark, false),
          home: const Scaffold(
            body: ActiveDeliveryScreen(strings: AppStrings(false)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // Locked tabs: Dropoff & Completed cannot be opened before pickup handoff
    await tester.tap(find.byKey(const ValueKey<String>('stage-tab-dropoff')));
    await tester.tap(find.byKey(const ValueKey<String>('stage-tab-completed')));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey<String>('confirm-stop-1-btn')),
        findsOneWidget);

    // Stage 1: Confirm Stop 1 Pickup -> enter 6-digit merchant handoff code -> advances to Stage 2
    await tester.tap(find.byKey(const ValueKey<String>('confirm-stop-1-btn')));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const ValueKey<String>('merchant-pickup-code-field')),
      '123456',
    );
    await tester.tap(
      find.byKey(const ValueKey<String>('merchant-pickup-code-submit')),
    );
    await tester.pumpAndSettle();

    expect(find.text('Cash on Delivery'), findsOneWidget);

    // Stage 2: Check COD + enter 6-digit OTP -> tap Complete Delivery
    await tester.tap(find.byKey(const ValueKey<String>('cod-confirm-checkbox')));
    for (var i = 0; i < 6; i++) {
      await tester.enterText(
        find.byKey(ValueKey<String>('handover-otp-digit-$i')),
        '${i + 1}',
      );
    }
    await tester.pumpAndSettle();

    final completeBtn =
        find.byKey(const ValueKey<String>('complete-delivery-btn'));
    await tester.drag(find.byType(ListView), const Offset(0, -300));
    await tester.pumpAndSettle();
    await tester.tap(completeBtn);
    await tester.pumpAndSettle();

    // Stage 3: Delivery Completed summary
    expect(find.text('Delivery Completed'), findsOneWidget);
    expect(find.text('+62 EGP'), findsOneWidget);
  });
}
