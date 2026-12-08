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
import 'package:shaabyati_customer/features/cart/providers/cart_provider.dart';
import 'package:shaabyati_customer/features/cart/screens/cart_screen.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';
import 'package:shaabyati_customer/features/markets/data/market_repository.dart';
import 'package:shaabyati_customer/features/markets/screens/markets_directory_screen.dart';

void main() {
  Future<Widget> buildApp({required Widget home}) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final tokenStorage = TokenStorage(prefs: prefs);

    final router = GoRouter(
      initialLocation: '/',
      routes: [
        GoRoute(path: '/', builder: (_, _) => Scaffold(body: home)),
        GoRoute(path: '/login', builder: (_, _) => const Scaffold(body: Text('Login'))),
      ],
    );

    return ProviderScope(
      overrides: [
        sharedPreferencesProvider.overrideWithValue(tokenStorage),
        localeProvider.overrideWith(
          (ref) => LocaleNotifier(tokenStorage)..state = const Locale('en', 'US'),
        ),
        marketsListProvider.overrideWith(
          (ref) async => const [
            CommercialDistrict(
              id: 'm-1',
              slug: 'abdel-aziz-street',
              nameAr: 'شارع عبد العزيز',
              nameEn: 'Abdel Aziz Street',
              cityAr: 'القاهرة',
              cityEn: 'Cairo',
              categoriesSummaryAr: 'هواتف، إلكترونيات',
              categoriesSummaryEn: 'Phones, Electronics',
              storesCount: 42,
            ),
            CommercialDistrict(
              id: 'm-2',
              slug: 'el-bustan-mall',
              nameAr: 'مول البستان',
              nameEn: 'El-Bustan Mall',
              cityAr: 'القاهرة',
              cityEn: 'Cairo',
              categoriesSummaryAr: 'لابتوب، كمبيوتر',
              categoriesSummaryEn: 'Laptops, Computers',
              storesCount: 28,
            ),
          ],
        ),
      ],
      child: MaterialApp.router(
        theme: AppTheme.lightTheme,
        locale: const Locale('en', 'US'),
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

  testWidgets('CartScreen groups items by merchant and updates subtotal',
      (tester) async {
    final app = await buildApp(home: const CartScreen());
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('Your cart is empty'), findsOneWidget);

    final container = ProviderScope.containerOf(
      tester.element(find.byType(CartScreen)),
    );
    await container.read(cartProvider.notifier).addItem(
          const CartLineItem(
            listingId: 'l-1',
            productSlug: 'samsung-a55',
            nameAr: 'سامسونج A55',
            nameEn: 'Samsung A55',
            storeId: 's-1',
            storeName: 'El-Nile Telecom',
            unitPrice: 18000,
            quantity: 1,
          ),
        );
    await tester.pumpAndSettle();

    expect(find.text('El-Nile Telecom'), findsOneWidget);
    expect(find.text('18,000 EGP'), findsAtLeastNWidgets(2));
  });

  testWidgets('MarketsDirectoryScreen renders commercial districts',
      (tester) async {
    final app = await buildApp(home: const MarketsDirectoryScreen());
    await tester.pumpWidget(app);
    await tester.pumpAndSettle();

    expect(find.text('Abdel Aziz Street'), findsOneWidget);
    expect(find.text('El-Bustan Mall'), findsOneWidget);
  });
}
