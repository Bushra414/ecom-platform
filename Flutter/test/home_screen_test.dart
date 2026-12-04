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
import 'package:shaabyati_customer/core/theme/app_colors.dart';
import 'package:shaabyati_customer/core/theme/app_theme.dart';
import 'package:shaabyati_customer/features/addresses/screens/addresses_screen.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';
import 'package:shaabyati_customer/features/home/providers/home_provider.dart';
import 'package:shaabyati_customer/features/home/screens/main_shell_screen.dart';
import 'package:shaabyati_customer/features/home/widgets/shaabyati_bottom_nav.dart';
import 'package:shaabyati_customer/features/search/screens/search_screen.dart';

void main() {
  Future<Widget> buildTestApp({
    Locale initialLocale = const Locale('ar', 'EG'),
    HomeFeedData? overrideFeed,
  }) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);
    final shellNavigatorKey = GlobalKey<NavigatorState>();

    final router = GoRouter(
      initialLocation: '/home',
      routes: [
        ShellRoute(
          navigatorKey: shellNavigatorKey,
          builder: (context, state, child) => CustomerNavShell(
            shellNavigatorKey: shellNavigatorKey,
            child: child,
          ),
          routes: [
            GoRoute(
              path: '/home',
              builder: (_, _) => const MainShellScreen(),
            ),
            GoRoute(
              path: '/search',
              builder: (_, _) => const SearchScreen(),
            ),
            GoRoute(
              path: '/addresses',
              builder: (_, _) => const AddressesScreen(),
            ),
          ],
        ),
      ],
    );

    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(tokenStorage),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(tokenStorage)..state = initialLocale,
        ),
        if (overrideFeed != null)
          homeFeedProvider.overrideWith((ref) async => overrideFeed),
      ],
      child: Consumer(
        builder: (context, ref, _) {
          final locale = ref.watch(localeProvider);
          return MaterialApp.router(
            theme: AppTheme.lightTheme,
            locale: locale,
            supportedLocales: const [Locale('ar', 'EG'), Locale('en', 'US')],
            localizationsDelegates: const [
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            routerConfig: router,
          );
        },
      ),
    );
  }

  const populatedFeed = HomeFeedData(
    banners: [
      PromoBanner(
        id: 1,
        titleAr: 'عروض القاهرة',
        titleEn: 'Cairo Deals',
        subtitleAr: 'أفضل الأسعار',
        subtitleEn: 'Best prices',
        ctaAr: 'استكشف الآن',
        ctaEn: 'Explore Deals',
        tagAr: 'عروض',
        tagEn: 'DEALS',
        targetType: 'market',
        targetSlug: 'abdel-aziz-street',
      ),
    ],
    districts: [
      CommercialDistrict(
        id: 'd-1',
        slug: 'abdel-aziz-street',
        nameAr: 'شارع عبد العزيز',
        nameEn: 'Abdel Aziz Street',
        cityAr: 'القاهرة',
        cityEn: 'Cairo',
        categoriesSummaryAr: 'هواتف، إلكترونيات',
        categoriesSummaryEn: 'Phones, Electronics',
        storesCount: 42,
      ),
    ],
    categories: [],
    flashDeals: [],
    popularProducts: [],
    offerComparisons: [
      OfferComparisonItem(
        productId: 'cmp-1',
        nameAr: 'سامسونج A55',
        nameEn: 'Samsung Galaxy A55',
        model: '256GB',
        brand: 'Samsung',
        lowestPrice: 18450,
        offersCount: 3,
        primaryDistrictAr: 'شارع عبد العزيز',
        primaryDistrictEn: 'Abdel Aziz Street',
        offers: [
          MerchantOffer(
            storeId: 's-1',
            storeName: 'El-Nile Telecom',
            districtAr: 'شارع عبد العزيز',
            districtEn: 'Abdel Aziz Street',
            price: 18450,
            inStock: true,
          ),
        ],
      ),
    ],
    recommendedProducts: [],
    nearbyStores: [],
  );

  testWidgets('Renders Arabic RTL homepage with Commercial Districts and 5 nav tabs',
      (tester) async {
    final app = await buildTestApp(
      initialLocale: const Locale('ar', 'EG'),
      overrideFeed: populatedFeed,
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('بتدور على إيه؟'), findsOneWidget);
    expect(find.text('اكتشف الأسواق التجارية'), findsOneWidget);
    expect(find.text('شارع عبد العزيز'), findsWidgets);

    // 5 Bottom Navigation Destinations (Explore, Categories, Cart, Orders, Profile)
    expect(find.text('استكشف'), findsOneWidget);
    expect(find.text('الأقسام'), findsOneWidget);
    expect(find.text('السلة'), findsOneWidget);
    expect(find.text('طلباتي'), findsOneWidget);
    expect(find.text('حسابي'), findsOneWidget);
  });

  testWidgets('Toggles to English LTR and opens interactive sheets', (tester) async {
    final app = await buildTestApp(
      initialLocale: const Locale('en', 'US'),
      overrideFeed: populatedFeed,
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('Search products, brands, stores...'), findsOneWidget);
    expect(find.text('Explore Commercial Districts'), findsOneWidget);

    // Open Addresses Screen via Location Header
    await tester.tap(find.text('Abdel Aziz Street, Cairo').first);
    await tester.pumpAndSettle();
    expect(find.byType(AddressesScreen), findsOneWidget);
    expect(find.byType(ShaabyatiBottomNav), findsOneWidget);

    // Return to Home
    Navigator.of(tester.element(find.byType(AddressesScreen))).pop();
    await tester.pumpAndSettle();
    expect(find.text('Abdel Aziz Street, Cairo'), findsOneWidget);

    // Open Search Screen
    await tester.tap(find.text('Search products, brands, stores...'));
    await tester.pumpAndSettle();
    expect(find.text('Trending Now'), findsOneWidget);
    Navigator.of(tester.element(find.text('Trending Now'))).pop();
    await tester.pumpAndSettle();

    // Scroll down to Compare Offers section and open sheet
    await tester.scrollUntilVisible(
      find.text('Compare Offers from Street Stores'),
      300,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.pumpAndSettle();
    expect(find.text('Compare Offers from Street Stores'), findsOneWidget);

    await tester.tap(find.text('Compare Offers').first);
    await tester.pumpAndSettle();
    expect(find.text('Available Store Offers'), findsOneWidget);
  });

  testWidgets('Shows empty state when feed has no items', (tester) async {
    const emptyFeed = HomeFeedData(
      banners: [],
      districts: [],
      categories: [],
      flashDeals: [],
      popularProducts: [],
      offerComparisons: [],
      recommendedProducts: [],
      nearbyStores: [],
    );

    final app = await buildTestApp(
      initialLocale: const Locale('en', 'US'),
      overrideFeed: emptyFeed,
    );
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('No marketplace items available'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });

  testWidgets('Accessibility: large text scale, 48dp touch targets, and light theme contrast', (tester) async {
    expect(AppTheme.lightTheme.colorScheme.onPrimary, AppColors.primary);

    final app = await buildTestApp(
      initialLocale: const Locale('en', 'US'),
      overrideFeed: populatedFeed,
    );

    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(
          size: Size(390, 844),
          textScaler: TextScaler.linear(1.6),
        ),
        child: app,
      ),
    );
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);

    // Verify header IconButtons meet >= 48x48 dp touch target
    final iconButtons = find.byType(IconButton);
    expect(iconButtons, findsWidgets);
    for (final element in iconButtons.evaluate()) {
      final size = element.size!;
      expect(size.width >= 48.0, isTrue, reason: 'IconButton width ${size.width} < 48');
      expect(size.height >= 48.0, isTrue, reason: 'IconButton height ${size.height} < 48');
    }
  });
}
