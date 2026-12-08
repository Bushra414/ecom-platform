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
import 'package:shaabyati_customer/features/categories/screens/categories_screen.dart';
import 'package:shaabyati_customer/features/categories/screens/category_products_screen.dart';
import 'package:shaabyati_customer/features/categories/screens/main_category_screen.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';

void main() {
  Future<Widget> buildRouterApp({
    Locale initialLocale = const Locale('ar', 'EG'),
    String initialLocation = '/categories',
    List<CategoryProductsQuery>? recordedQueries,
  }) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);

    final router = GoRouter(
      initialLocation: initialLocation,
      routes: [
        GoRoute(
          path: '/categories',
          builder: (_, _) => const Scaffold(body: CategoriesScreen()),
        ),
        GoRoute(
          path: '/categories/:slug',
          builder: (_, state) {
            final slug = state.pathParameters['slug'] ?? '';
            final id = int.tryParse(state.uri.queryParameters['id'] ?? '');
            final extra = state.extra;
            return MainCategoryScreen(
              categoryId: id ?? (extra is CategoryNode ? extra.id : null),
              categorySlug: slug,
              initialNode: extra is CategoryNode ? extra : null,
            );
          },
        ),
        GoRoute(
          path: '/categories/:slug/:subSlug',
          builder: (_, state) {
            final parentSlug = state.pathParameters['slug'] ?? '';
            final subSlug = state.pathParameters['subSlug'] ?? '';
            final effectiveSlug = subSlug == 'all' ? parentSlug : subSlug;
            final id = int.tryParse(state.uri.queryParameters['id'] ?? '');
            final extra = state.extra;
            return CategoryProductsScreen(
              categoryId: id ?? (extra is CategoryNode ? extra.id : null),
              categorySlug: effectiveSlug,
              categoryNode: extra is CategoryNode ? extra : null,
            );
          },
        ),
      ],
    );

    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(tokenStorage),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(tokenStorage)..state = initialLocale,
        ),
        categoryTreeProvider.overrideWith(
          (ref) async => const [
            CategoryNode(
              id: 1,
              slug: 'mobile-phones',
              nameAr: 'الهواتف الذكية',
              nameEn: 'Mobile Phones',
              iconKey: 'smartphone',
              children: [
                CategoryNode(
                  id: 11,
                  slug: 'smartphones',
                  nameAr: 'هواتف ذكية',
                  nameEn: 'Smartphones',
                  iconKey: 'smartphone',
                ),
              ],
            ),
            CategoryNode(
              id: 2,
              slug: 'computers',
              nameAr: 'الكمبيوتر واللاب توب',
              nameEn: 'Computers',
              iconKey: 'laptop',
              children: [
                CategoryNode(
                  id: 21,
                  slug: 'laptops',
                  nameAr: 'لاب توب',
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
            ),
            CategoryNode(
              id: 3,
              slug: 'electronics',
              nameAr: 'الإلكترونيات والأجهزة الذكية',
              nameEn: 'Electronics & Smart Devices',
              iconKey: 'devices',
              isAssignable: false,
              children: [
                CategoryNode(
                  id: 31,
                  slug: 'mobiles',
                  nameAr: 'موبايلات',
                  nameEn: 'Mobiles',
                  iconKey: 'smartphone',
                ),
                CategoryNode(
                  id: 32,
                  slug: 'headphones',
                  nameAr: 'سماعات',
                  nameEn: 'Headphones',
                  iconKey: 'headphones',
                ),
                CategoryNode(
                  id: 33,
                  slug: 'tvs',
                  nameAr: 'شاشات وتلفزيونات',
                  nameEn: 'TVs',
                  iconKey: 'tv',
                ),
                CategoryNode(
                  id: 34,
                  slug: 'cameras',
                  nameAr: 'كاميرات',
                  nameEn: 'Cameras',
                  iconKey: 'camera_alt',
                ),
                CategoryNode(
                  id: 35,
                  slug: 'tablets',
                  nameAr: 'تابلت',
                  nameEn: 'Tablets',
                  iconKey: 'tablet',
                ),
              ],
            ),
          ],
        ),
        categoryProductsProvider.overrideWith(
          (ref, query) async {
            recordedQueries?.add(query);
            const allItems = [
              ProductItem(
                listingId: 'l-lenovo-1',
                productId: 'p-lenovo-1',
                slug: 'lenovo-ideapad-slim-3',
                nameAr: 'لينوفو ايديا باد سليم 3',
                nameEn: 'Lenovo IdeaPad Slim 3',
                brand: 'Lenovo',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 21500,
                stock: 5,
              ),
              ProductItem(
                listingId: 'l-hp-1',
                productId: 'p-hp-1',
                slug: 'hp-pavilion-15',
                nameAr: 'اتش بي بافيليون 15',
                nameEn: 'HP Pavilion 15',
                brand: 'HP',
                categorySlug: 'computers',
                subcategorySlug: 'laptops',
                price: 24500,
                stock: 3,
              ),
              ProductItem(
                listingId: 'l-dell-1',
                productId: 'p-dell-1',
                slug: 'dell-inspiron-15',
                nameAr: 'ديل انسبايرون 15',
                nameEn: 'Dell Inspiron 15',
                brand: 'Dell',
                categorySlug: 'computers',
                subcategorySlug: 'monitors',
                price: 8500,
                stock: 2,
              ),
              ProductItem(
                listingId: 'l-asus-1',
                productId: 'p-asus-1',
                slug: 'asus-tuf-monitor',
                nameAr: 'شاشة اسوس',
                nameEn: 'ASUS Monitor',
                brand: 'ASUS',
                categorySlug: 'computers',
                subcategorySlug: 'monitors',
                price: 9200,
                stock: 4,
              ),
              ProductItem(
                listingId: 'l-lg-1',
                productId: 'p-lg-1',
                slug: 'lg-ultragear',
                nameAr: 'شاشة ال جي',
                nameEn: 'LG UltraGear',
                brand: 'LG',
                categorySlug: 'computers',
                subcategorySlug: 'monitors',
                price: 11000,
                stock: 0,
              ),
              ProductItem(
                listingId: 'l-iphone-1',
                productId: 'p-iphone-1',
                slug: 'iphone-15-pro',
                nameAr: 'آيفون 15 برو',
                nameEn: 'iPhone 15 Pro',
                brand: 'Apple',
                categorySlug: 'electronics',
                subcategorySlug: 'mobiles',
                price: 55000,
                stock: 3,
              ),
            ];
            final filtered = allItems.where((item) {
              if (query.categorySlug != 'computers' &&
                  item.subcategorySlug != query.categorySlug) {
                return false;
              }
              if (query.inStockOnly && item.stock <= 0) return false;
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
      ],
      child: MaterialApp.router(
        theme: AppTheme.lightTheme,
        locale: initialLocale,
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

  testWidgets('CategoriesScreen switches root categories and navigates to sub-screen',
      (tester) async {
    final app = await buildRouterApp(initialLocale: const Locale('en', 'US'));
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    // Initially no category is pre-selected
    expect(find.text('Mobile Phones'), findsOneWidget);
    expect(find.text('Smartphones'), findsNothing);

    // Tap Computers on the 3-column grid (has 2 subcategories -> no View All)
    await tester.tap(find.text('Computers'));
    await tester.pumpAndSettle();

    expect(find.text('Laptops'), findsOneWidget);
    expect(find.text('Monitors'), findsOneWidget);
    expect(find.text('View All'), findsNothing);

    // Tap Laptops subcategory to open CategoryProductsScreen scoped to Laptops
    await tester.tap(find.text('Laptops'));
    await tester.pumpAndSettle();

    expect(find.byType(CategoryProductsScreen), findsOneWidget);
    expect(find.text('Lenovo IdeaPad Slim 3'), findsOneWidget);
    expect(find.text('2 products'), findsOneWidget);

    // Switch to Monitors sibling chip -> fetches only Monitors (3 total, 2 in stock)
    await tester.tap(find.text('Monitors'));
    await tester.pumpAndSettle();
    expect(find.text('3 products'), findsOneWidget);
    expect(find.text('Dell Inspiron 15'), findsOneWidget);

    await tester.tap(find.text('In Stock Only'));
    await tester.pumpAndSettle();
    expect(find.text('2 products'), findsOneWidget);
  });

  testWidgets('CategoriesScreen filters categories by search query in Arabic RTL',
      (tester) async {
    final app = await buildRouterApp(initialLocale: const Locale('ar', 'EG'));
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.byType(TextField), findsOneWidget);
    await tester.enterText(find.byType(TextField), 'لاب توب');
    await tester.pumpAndSettle();

    expect(find.text('لاب توب'), findsWidgets);
    expect(find.text('الكمبيوتر واللاب توب'), findsWidgets);
  });

  testWidgets(
      'MainCategoryScreen displays Electronics subcategories without fetching parent products and opens subcategory listing',
      (tester) async {
    final recordedQueries = <CategoryProductsQuery>[];
    final app = await buildRouterApp(
      initialLocale: const Locale('en', 'US'),
      initialLocation: '/categories/electronics?id=3',
      recordedQueries: recordedQueries,
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    // MainCategoryScreen is shown with subcategories, no "View All" for non-assignable root,
    // never queries parent category (id 3), and loads best-selling products per subcategory
    expect(find.byType(MainCategoryScreen), findsOneWidget);
    expect(find.text('Electronics & Smart Devices'), findsWidgets);
    expect(find.text('Mobiles'), findsOneWidget);
    expect(find.text('Headphones'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.text('Best Selling Mobiles'),
      200,
      scrollable: find.byType(Scrollable).last,
    );
    await tester.pumpAndSettle();
    expect(find.text('Best Selling Mobiles'), findsOneWidget);
    expect(find.text('iPhone 15 Pro'), findsOneWidget);
    expect(recordedQueries.any((q) => q.categoryId == 3), isFalse);
    expect(recordedQueries.any((q) => q.categoryId == 31), isTrue);

    await tester.scrollUntilVisible(
      find.text('Mobiles'),
      -200,
      scrollable: find.byType(Scrollable).last,
    );
    await tester.pumpAndSettle();

    // Tap Mobiles -> opens CategoryProductsScreen and queries ONLY subcategory id 31
    await tester.tap(find.text('Mobiles'));
    await tester.pumpAndSettle();

    expect(find.byType(CategoryProductsScreen), findsOneWidget);
    expect(find.text('iPhone 15 Pro'), findsOneWidget);
    expect(find.text('1 products'), findsOneWidget);

    // Back navigation restores MainCategoryScreen
    await tester.tap(
      find.byKey(const ValueKey<String>('subcategory-back-btn')),
    );
    await tester.pumpAndSettle();
    expect(find.byType(MainCategoryScreen), findsOneWidget);
    expect(find.text('Mobiles'), findsOneWidget);
  });

  testWidgets('MainCategoryScreen renders Arabic RTL subcategory names',
      (tester) async {
    final app = await buildRouterApp(
      initialLocale: const Locale('ar', 'EG'),
      initialLocation: '/categories/electronics?id=3',
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('الإلكترونيات والأجهزة الذكية'), findsWidgets);
    expect(find.text('موبايلات'), findsWidgets);
    expect(find.text('سماعات'), findsWidgets);
  });

  testWidgets('CategoriesScreen View All opens MainCategoryScreen when >4 subcategories',
      (tester) async {
    final app = await buildRouterApp(initialLocale: const Locale('en', 'US'));
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    // Tap Electronics (has 5 subcategories -> shows 3 + View All)
    await tester.tap(find.text('Electronics & Smart Devices'));
    await tester.pumpAndSettle();

    expect(find.text('Mobiles'), findsOneWidget);
    expect(find.text('Headphones'), findsOneWidget);
    expect(find.text('TVs'), findsOneWidget);
    expect(find.text('Cameras'), findsNothing);
    expect(find.text('View All'), findsOneWidget);

    await tester.drag(find.byType(ListView), const Offset(0, -200));
    await tester.pumpAndSettle();
    await tester.tap(find.text('View All'));
    await tester.pumpAndSettle();

    expect(find.byType(MainCategoryScreen), findsOneWidget);
    expect(find.text('Cameras'), findsWidgets);
    expect(find.text('Tablets'), findsWidgets);
  });
}
