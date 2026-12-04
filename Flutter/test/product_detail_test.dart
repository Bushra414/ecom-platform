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
import 'package:shaabyati_customer/features/categories/models/category_models.dart';
import 'package:shaabyati_customer/features/categories/providers/category_provider.dart';
import 'package:shaabyati_customer/features/categories/screens/category_products_screen.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';
import 'package:shaabyati_customer/features/home/providers/home_provider.dart';
import 'package:shaabyati_customer/features/products/models/product_detail_models.dart';
import 'package:shaabyati_customer/features/products/providers/product_detail_provider.dart';
import 'package:shaabyati_customer/features/products/screens/product_detail_screen.dart';

void main() {
  Future<Widget> buildTestRouter({
    required String initialLocation,
    Locale locale = const Locale('en', 'US'),
  }) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);

    const computersNode = CategoryNode(
      id: 2,
      slug: 'computers',
      nameAr: 'كمبيوتر ولابتوب',
      nameEn: 'Computers & Laptops',
      iconKey: 'laptop',
      children: [
        CategoryNode(
          id: 21,
          slug: 'laptops',
          nameAr: 'لابتوب',
          nameEn: 'Laptops',
          iconKey: 'laptop',
        ),
        CategoryNode(
          id: 22,
          slug: 'monitors',
          nameAr: 'شاشات',
          nameEn: 'Monitors',
          iconKey: 'desktop_windows',
        ),
      ],
    );

    final router = GoRouter(
      initialLocation: initialLocation,
      routes: [
        GoRoute(
          path: '/categories/:slug',
          builder: (_, state) => CategoryProductsScreen(
            categorySlug: state.pathParameters['slug'] ?? 'computers',
            categoryNode: computersNode,
          ),
        ),
        GoRoute(
          path: '/products/:slug',
          builder: (_, state) {
            final extra = state.extra;
            return ProductDetailScreen(
              slug: state.pathParameters['slug'] ?? 'samsung-galaxy-a55-5g',
              seedItem: extra is ProductItem ? extra : null,
            );
          },
        ),
      ],
    );

    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(tokenStorage),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(tokenStorage)..state = locale,
        ),
        categoryProductsProvider.overrideWith(
          (ref, query) async {
            const allItems = [
              ProductItem(
                listingId: 'l-1',
                productId: 'p-1',
                slug: 'lenovo-ideapad-slim-3',
                nameAr: 'لينوفو ايديا باد',
                nameEn: 'Lenovo IdeaPad Slim 3',
                brand: 'Lenovo',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 21500,
                stock: 4,
              ),
              ProductItem(
                listingId: 'l-2',
                productId: 'p-2',
                slug: 'hp-pavilion-15',
                nameAr: 'اتش بي بافيليون',
                nameEn: 'HP Pavilion 15',
                brand: 'HP',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 24500,
                stock: 3,
              ),
              ProductItem(
                listingId: 'l-3',
                productId: 'p-3',
                slug: 'dell-inspiron-15',
                nameAr: 'ديل انسبايرون',
                nameEn: 'Dell Inspiron 15',
                brand: 'Dell',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 23000,
                stock: 5,
              ),
              ProductItem(
                listingId: 'l-4',
                productId: 'p-4',
                slug: 'asus-vivobook-15',
                nameAr: 'اسوس فيفوبوك',
                nameEn: 'ASUS VivoBook 15',
                brand: 'ASUS',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 20500,
                stock: 6,
              ),
              ProductItem(
                listingId: 'l-5',
                productId: 'p-5',
                slug: 'samsung-odyssey-g3',
                nameAr: 'شاشة سامسونج أوديسي G3',
                nameEn: 'Samsung Odyssey G3 24" 165Hz',
                brand: 'Samsung',
                categorySlug: 'computers',
                subcategorySlug: 'monitors',
                price: 6900,
                stock: 8,
              ),
            ];
            final filtered = allItems.where((item) {
              if (query.categorySlug != 'computers' &&
                  item.subcategorySlug != query.categorySlug) {
                return false;
              }
              return true;
            }).toList();
            return CategoryProductsPage(
              items: filtered,
              currentPage: 1,
              lastPage: 1,
              total: filtered.length,
            );
          },
        ),
        productDetailProvider.overrideWith(
          (ref, args) async => ProductDetailData(
            id: 'prod-1',
            slug: args.slug,
            nameAr: 'سامسونج جالاكسي A55 5G',
            nameEn: 'Samsung Galaxy A55 5G',
            model: '256GB · 8GB RAM',
            descriptionAr: 'وصف المنتج',
            descriptionEn: 'Product description',
            brandName: 'Samsung',
            categorySlug: 'mobile-phones',
            categoryNameAr: 'الهواتف الذكية',
            categoryNameEn: 'Mobile Phones',
            offers: const [
              StoreOfferDetail(
                listingId: 'offer-1',
                price: 18450,
                stockQuantity: 10,
                condition: 'new',
                warranty: '12 Months Official Warranty',
                isBuyBox: true,
                storeId: 'st-1',
                storeName: 'النيل تيليكوم',
                storeSlug: 'el-nile-telecom',
                district: 'شارع عبد العزيز',
                isVerified: true,
              ),
              StoreOfferDetail(
                listingId: 'offer-2',
                price: 18800,
                stockQuantity: 7,
                condition: 'new',
                warranty: '12 Months Local Warranty',
                isBuyBox: false,
                storeId: 'st-2',
                storeName: 'الأمل للإلكترونيات',
                storeSlug: 'el-amal-electronics',
                district: 'العتبة',
                isVerified: true,
              ),
            ],
          ),
        ),
      ],
      child: MaterialApp.router(
        theme: AppTheme.lightTheme,
        locale: locale,
        supportedLocales: const [Locale('ar', 'EG'), Locale('en', 'US')],
        localizationsDelegates: const [
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        routerConfig: router,
      ),
    );
  }

  testWidgets('CategoryProductsScreen filters by subcategory and opens ProductDetailScreen',
      (tester) async {
    final app = await buildTestRouter(initialLocation: '/categories/computers');
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('5 products'), findsOneWidget);

    // Tap Monitors subcategory chip
    await tester.tap(find.text('Monitors'));
    await tester.pumpAndSettle();

    expect(find.text('1 products'), findsOneWidget);
    expect(find.text('Samsung Odyssey G3 24" 165Hz'), findsOneWidget);

    // Tap product to open ProductDetailScreen
    await tester.tap(find.text('Samsung Odyssey G3 24" 165Hz'));
    await tester.pumpAndSettle();

    expect(find.byType(ProductDetailScreen), findsOneWidget);
    expect(find.text('Choose a Street Store Offer'), findsOneWidget);
  });

  testWidgets('ProductDetailScreen switches store offer, updates qty, and adds to cart',
      (tester) async {
    final app = await buildTestRouter(
      initialLocation: '/products/samsung-galaxy-a55-5g',
      locale: const Locale('ar', 'EG'),
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('تفاصيل المنتج'), findsOneWidget);
    expect(find.text('اختر عرض المحل'), findsOneWidget);

    // Select second store offer (+350 EGP -> 18,800)
    await tester.ensureVisible(find.text('الأمل للإلكترونيات'));
    await tester.tap(find.text('الأمل للإلكترونيات'));
    await tester.pumpAndSettle();
    expect(find.text('18,800 ج.م'), findsWidgets);

    // Increase quantity to 2 and tap Add to Cart
    final container = ProviderScope.containerOf(
      tester.element(find.byType(ProductDetailScreen)),
    );
    final initialCart = container.read(cartCountProvider);

    await tester.tap(find.byIcon(Icons.add_rounded));
    await tester.pumpAndSettle();

    await tester.tap(find.byIcon(Icons.add_shopping_cart_rounded));
    await tester.pumpAndSettle();

    expect(container.read(cartCountProvider), initialCart + 2);
  });
}
