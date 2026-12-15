import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/core/localization/app_strings.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/theme/app_theme.dart';
import 'package:shaabyati_merchant/features/disputes/models/dispute_models.dart';
import 'package:shaabyati_merchant/features/disputes/providers/disputes_provider.dart';
import 'package:shaabyati_merchant/features/disputes/screens/disputes_list_screen.dart';
import 'package:shaabyati_merchant/features/finance/models/finance_models.dart';
import 'package:shaabyati_merchant/features/finance/providers/finance_provider.dart';
import 'package:shaabyati_merchant/features/finance/screens/finance_tab_screen.dart';

void main() {
  group('Phase 6 Finance & Disputes Models', () {
    test('FinanceOverview & LedgerEntry parse string decimals safely', () {
      final overview = FinanceOverview.fromJson({
        'scope': 'business',
        'currency': 'EGP',
        'is_read_only': true,
        'gross_sales': '1500.5000',
        'platform_commission': '150.0500',
        'net_earnings': '1350.4500',
        'outstanding_cod_debt': '75.0000',
        'payable_online_balance': '1200.0000',
        'pending_settlements_amount': '900.0000',
        'completed_settlements_amount': '300.0000',
        'pending_settlements_count': '1',
        'completed_settlements_count': 2,
        'recent_entries': [
          {
            'id': 'led_1',
            'entry_type': 'order_credit',
            'entry_label_ar': 'استحقاق مبيعات إلكترونية',
            'entry_label_en': 'Online Order Net Credit',
            'gross_amount': '1000.0000',
            'commission_rate': '10.00',
            'commission_amount': '100.0000',
            'net_merchant_amount': '900.0000',
            'running_balance_net': '900.0000',
            'running_balance_cod_debt': '0.0000',
            'suborder_number': 'SUB-1001',
          },
        ],
      });

      expect(overview.grossSales, 1500.5);
      expect(overview.platformCommission, 150.05);
      expect(overview.netEarnings, 1350.45);
      expect(overview.pendingSettlementsCount, 1);
      expect(overview.recentEntries.single.suborderNumber, 'SUB-1001');
      expect(overview.recentEntries.single.netMerchantAmount, 900.0);
    });

    test('SettlementBatch & MerchantDispute parse decimal strings and items',
        () {
      final batch = SettlementBatch.fromJson({
        'id': 'set_1',
        'batch_number': 'SET-2026-0001',
        'gross_sales': '2500.0000',
        'commission_fee': '250.0000',
        'net_payout': '2250.0000',
        'status': 'approved',
      });
      expect(batch.batchNumber, 'SET-2026-0001');
      expect(batch.netPayout, 2250.0);

      final dispute = MerchantDispute.fromJson({
        'id': 'ref_1',
        'order_number': 'ORD-SHB-1',
        'suborder_number': 'SUB-SHB-1',
        'reason': 'damaged_item',
        'amount': '450.0000',
        'status': 'pending',
        'can_respond': true,
        'customer': {'name': 'Mona Ali', 'phone': '01000000000'},
        'items': [
          {
            'product_name_ar': 'شاحن',
            'product_name_en': 'Charger',
            'quantity': 1,
            'unit_price': '450.0000',
            'total_price': '450.0000',
          }
        ],
      });
      expect(dispute.amount, 450.0);
      expect(dispute.canRespond, isTrue);
      expect(dispute.items.single.localizedName(false), 'Charger');
    });
  });

  group('Phase 6 Finance & Disputes Widgets', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
    });

    testWidgets('FinanceTabScreen renders read-only badge and balances in EN',
        (tester) async {
      final overview = FinanceOverview.fromJson({
        'scope': 'business',
        'currency': 'EGP',
        'is_read_only': true,
        'gross_sales': 3000,
        'platform_commission': 300,
        'net_earnings': 2700,
        'outstanding_cod_debt': 50,
        'payable_online_balance': 2650,
        'pending_settlements_amount': 1000,
        'completed_settlements_amount': 1650,
        'pending_settlements_count': 1,
        'completed_settlements_count': 2,
        'recent_entries': [],
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            financeOverviewProvider.overrideWith((ref) async => overview),
            financeLedgerProvider.overrideWith((ref) async => const []),
            financeSettlementsProvider.overrideWith(
              (ref) async => (
                items: const <SettlementBatch>[],
                counts: const SettlementCounts(),
              ),
            ),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: Scaffold(
              body: FinanceTabScreen(strings: AppStrings(false)),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Server-Verified Ledger (Read-Only)'), findsOneWidget);
      expect(find.text('2650.00 EGP'), findsOneWidget);
      expect(find.text('3000.00 EGP'), findsOneWidget);
    });

    testWidgets('DisputesListScreen renders dispute card in Arabic RTL',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final dispute = MerchantDispute.fromJson({
        'id': 'ref_1',
        'suborder_number': 'SUB-9988',
        'reason': 'wrong_item',
        'amount': 650,
        'status': 'pending',
        'can_respond': true,
        'customer': {'name': 'أحمد علي'},
      });

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider
                .overrideWithValue(TokenStorage(prefs: prefs)),
            disputesProvider.overrideWith(
              (ref) async => (
                items: [dispute],
                counts: const DisputeCounts(all: 1, pending: 1),
              ),
            ),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const Directionality(
              textDirection: TextDirection.rtl,
              child: DisputesListScreen(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('SUB-9988'), findsOneWidget);
      expect(find.text('650.00 EGP'), findsOneWidget);
    });
  });
}
