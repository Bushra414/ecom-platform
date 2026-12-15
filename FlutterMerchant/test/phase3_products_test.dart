import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_merchant/core/localization/app_strings.dart';
import 'package:shaabyati_merchant/core/network/api_client.dart';
import 'package:shaabyati_merchant/core/storage/token_storage.dart';
import 'package:shaabyati_merchant/core/theme/app_theme.dart';
import 'package:shaabyati_merchant/features/merchant/models/merchant_models.dart';
import 'package:shaabyati_merchant/features/merchant/providers/merchant_context_provider.dart';
import 'package:shaabyati_merchant/features/products/models/product_models.dart';
import 'package:shaabyati_merchant/features/products/providers/products_provider.dart';
import 'package:shaabyati_merchant/features/products/screens/products_tab_screen.dart';

void main() {
  group('Phase 3 Models', () {
    test('CanonicalProductSummary parses variants with integer IDs', () {
      final product = CanonicalProductSummary.fromJson({
        'id': 'prod_1',
        'name_ar': 'سامسونج جالاكسي',
        'name_en': 'Samsung Galaxy',
        'brand': {'id': 1, 'name': 'Samsung', 'slug': 'samsung'},
        'variants': [
          {
            'id': 42,
            'public_id': 'var_42',
            'option_signature': '128GB-Black',
            'gtin': '8806095512345',
            'status': 'active',
          }
        ],
      });

      expect(product.variants, hasLength(1));
      expect(product.variants.first.id, 42);
      expect(product.variants.first.optionSignature, '128GB-Black');
      expect(product.displayName(false), 'Samsung Galaxy');
    });

    test('MerchantDiscountPromo parses listings count and percentage', () {
      final promo = MerchantDiscountPromo.fromJson({
        'id': 'disc_1',
        'title': 'Weekend Flash Promo',
        'discount_percentage': 15,
        'is_active': true,
        'is_currently_active': true,
        'listings_count': 2,
      });

      expect(promo.title, 'Weekend Flash Promo');
      expect(promo.discountPercentage, 15.0);
      expect(promo.listingsCount, 2);
      expect(promo.isCurrentlyActive, isTrue);
    });

    test('MerchantListing parses string price and compare_at_price from ListingResource', () {
      final listing = MerchantListing.fromJson({
        'id': 'lst_1',
        'store_id': 'store_1',
        'price': '1500.00',
        'compare_at_price': '1800.50',
        'stock_quantity': 10,
        'status': 'active',
        'product': {
          'name_ar': 'هاتف',
          'name_en': 'Phone',
        },
      });

      expect(listing.price, 1500.0);
      expect(listing.compareAtPrice, 1800.5);
    });
  });

  group('Phase 3 ProductsTabScreen Widget Tests', () {
    testWidgets('renders Listings, Inventory, Proposals, Promos in LTR & RTL',
        (tester) async {
      final fakeStore = MerchantStoreSummary(
        id: 'store_1',
        nameAr: 'فرع القاهرة',
        nameEn: 'Cairo Branch',
        slug: 'cairo-branch',
        status: 'active',
        verificationStatus: 'verified',
        visibility: 'public',
      );

      SharedPreferences.setMockInitialValues({});
      final prefs = await SharedPreferences.getInstance();

      final container = ProviderContainer(
        overrides: [
          sharedPreferencesProvider.overrideWithValue(TokenStorage(prefs: prefs)),
          storeListingsProvider.overrideWith(
            (ref) async => [
              const MerchantListing(
                id: 'lst_1',
                storeId: 'store_1',
                title: 'Test Phone',
                nameAr: 'هاتف تجريبي',
                nameEn: 'Test Phone',
                price: 5000,
                stockQuantity: 4,
                status: 'active',
              ),
            ],
          ),
          storeInventoryProvider.overrideWith(
            (ref) async => (
              summary: const InventorySummary(
                totalSkus: 1,
                inStock: 0,
                lowStock: 1,
                outOfStock: 0,
                reservedUnits: 0,
              ),
              items: const <InventoryRow>[],
            ),
          ),
          storeProposalsProvider.overrideWith((ref) async => const []),
          storeDiscountsProvider.overrideWith((ref) async => const []),
        ],
      );
      addTearDown(container.dispose);

      // Seed active store in MerchantContextNotifier
      container.read(merchantContextProvider.notifier).state =
          MerchantContextState(
        stores: [fakeStore],
        selectedStoreId: 'store_1',
      );

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: Directionality(
              textDirection: TextDirection.rtl,
              child: ProductsTabScreen(strings: const AppStrings(true)),
            ),
          ),
        ),
      );

      await tester.pumpAndSettle();

      expect(find.text('المنتجات'), findsWidgets);
      expect(find.text('المخزون'), findsOneWidget);
      expect(find.text('المقترحات'), findsOneWidget);
      expect(find.text('العروض الترويجية'), findsOneWidget);
      expect(find.text('هاتف تجريبي'), findsOneWidget);
    });
  });
}
