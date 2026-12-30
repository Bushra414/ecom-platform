import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/theme/app_theme.dart';
import 'package:shaabyati_merchant/features/analytics/models/analytics_models.dart';
import 'package:shaabyati_merchant/features/analytics/providers/analytics_provider.dart';
import 'package:shaabyati_merchant/features/analytics/screens/analytics_screen.dart';
import 'package:shaabyati_merchant/features/settings/screens/support_screen.dart';
import 'package:shaabyati_merchant/features/team/models/team_models.dart';
import 'package:shaabyati_merchant/features/team/providers/team_provider.dart';
import 'package:shaabyati_merchant/features/team/screens/team_screen.dart';

void main() {
  group('Phase 7 Models', () {
    test('MerchantAnalytics & TeamMember parse server JSON payloads', () {
      final analytics = MerchantAnalytics.fromJson({
        'scope': 'business',
        'period': '30d',
        'currency': 'EGP',
        'summary': {
          'total_sales': '4500.00',
          'total_orders': 3,
          'completed_orders': 2,
          'cancelled_orders': 0,
          'average_order_value': '1500.00',
          'cancellation_rate': 0,
          'refund_rate': 0,
          'negotiation_success_rate': 66.7,
          'total_negotiations': 3,
        },
        'sales_series': [
          {'date': '2026-12-10', 'sales': 1500, 'orders': 1},
        ],
        'top_products': [
          {
            'listing_id': 'lst_1',
            'name_ar': 'سماعة',
            'name_en': 'Headset',
            'units_sold': 3,
            'revenue': 4500,
          }
        ],
        'underperforming_products': [],
        'store_comparison': [],
        'category_performance': [],
      });

      expect(analytics.summary.totalSales, 4500.0);
      expect(analytics.summary.negotiationSuccessRate, 66.7);
      expect(analytics.topProducts.single.localizedName(false), 'Headset');

      final member = TeamMember.fromJson({
        'id': 7,
        'user_id': 12,
        'name': 'Karim Sami',
        'phone': '+201099887766',
        'role': 'staff',
        'status': 'active',
        'is_owner': false,
      });
      expect(member.role, 'staff');
      expect(member.isOwner, isFalse);
    });
  });

  group('Phase 7 Widgets', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    testWidgets('AnalyticsScreen renders KPIs and top product', (tester) async {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('merchant_locale', 'en');

      final analytics = MerchantAnalytics.fromJson({
        'scope': 'business',
        'period': '30d',
        'currency': 'EGP',
        'summary': {
          'total_sales': 3200,
          'total_orders': 4,
          'completed_orders': 3,
          'cancelled_orders': 0,
          'average_order_value': 800,
          'cancellation_rate': 0,
          'refund_rate': 0,
          'negotiation_success_rate': null,
          'total_negotiations': 0,
        },
        'sales_series': [
          {'date': '2026-12-12', 'sales': 3200, 'orders': 4},
        ],
        'top_products': [
          {
            'name_ar': 'شاحن',
            'name_en': 'Fast Charger',
            'units_sold': 4,
            'revenue': 3200,
          }
        ],
        'underperforming_products': [],
        'store_comparison': [],
        'category_performance': [],
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            merchantAnalyticsProvider.overrideWith((ref) async => analytics),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const AnalyticsScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('3200.00 EGP'), findsWidgets);
      await tester.drag(find.byType(ListView), const Offset(0, -600));
      await tester.pumpAndSettle();
      expect(find.text('شاحن (4)'), findsOneWidget);
    });

    testWidgets('TeamScreen renders owner and staff in Arabic RTL',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final members = [
        TeamMember.fromJson({
          'id': 1,
          'user_id': 1,
          'name': 'أحمد المالك',
          'phone': '+201001112233',
          'role': 'owner',
          'status': 'active',
          'is_owner': true,
        }),
        TeamMember.fromJson({
          'id': 2,
          'user_id': 2,
          'name': 'كريم سامي',
          'phone': '+201099887766',
          'role': 'staff',
          'status': 'active',
          'is_owner': false,
        }),
      ];

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            teamMembersProvider.overrideWith((ref) async => members),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const Directionality(
              textDirection: TextDirection.rtl,
              child: TeamScreen(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('أحمد المالك'), findsOneWidget);
      expect(find.text('كريم سامي'), findsOneWidget);
      expect(find.text('المالك'), findsOneWidget);
      expect(find.text('موظف (صلاحية كاملة)'), findsOneWidget);
    });

    testWidgets('SupportScreen renders contact info and FAQs', (tester) async {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('merchant_locale', 'en');

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const SupportScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('merchants@shaabyati.eg'), findsOneWidget);
      expect(find.text('الأسئلة الشائعة'), findsOneWidget);
    });
  });
}
