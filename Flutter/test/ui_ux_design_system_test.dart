import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shaabyati_customer/core/localization/app_strings.dart';
import 'package:shaabyati_customer/core/localization/locale_provider.dart';
import 'package:shaabyati_customer/core/network/api_client.dart';
import 'package:shaabyati_customer/core/storage/token_storage.dart';
import 'package:shaabyati_customer/core/theme/app_theme.dart';
import 'package:shaabyati_customer/core/theme/shaabyati_tokens.dart';
import 'package:shaabyati_customer/core/widgets/shaabyati_loader.dart';
import 'package:shaabyati_customer/core/widgets/shaabyati_pressable.dart';
import 'package:shaabyati_customer/core/widgets/shaabyati_toast.dart';
import 'package:shaabyati_customer/features/auth/providers/auth_provider.dart';
import 'package:shaabyati_customer/features/auth/screens/login_screen.dart';
import 'package:shaabyati_customer/features/home/widgets/home_header.dart';
import 'package:shaabyati_customer/features/home/widgets/product_card.dart';
import 'package:shaabyati_customer/features/orders/screens/orders_screen.dart';
import 'package:shaabyati_customer/features/search/screens/search_screen.dart';

import 'helpers/test_factories.dart';

class _TestAuthNotifier extends AuthNotifier {
  _TestAuthNotifier(super.dio, super.storage, AuthState initial) {
    state = initial;
  }

  @override
  Future<void> checkAuth() async {}
}

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
  });

  group('Shaabyati Custom Design System & Pressable', () {
    testWidgets('should mount ShaabyatiTokens and NoSplash on light theme',
        (tester) async {
      late ShaabyatiTokens resolved;
      late InteractiveInkFeatureFactory splashFactory;

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: Builder(
            builder: (context) {
              resolved = context.tokens;
              splashFactory = Theme.of(context).splashFactory;
              return const SizedBox.shrink();
            },
          ),
        ),
      );

      expect(resolved, equals(ShaabyatiTokens.light));
      expect(splashFactory, equals(NoSplash.splashFactory));
    });

    testWidgets('should expose 48dp touch target and button semantics on pressable',
        (tester) async {
      final semantics = tester.ensureSemantics();
      var taps = 0;

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: Scaffold(
            body: Center(
              child: ShaabyatiPressable(
                key: const ValueKey<String>('sample-pressable'),
                semanticLabel: 'Action',
                minTouchTarget: true,
                onPressed: () => taps++,
                child: const Icon(Icons.add, size: 16),
              ),
            ),
          ),
        ),
      );

      final size = tester.getSize(
        find.byKey(const ValueKey<String>('sample-pressable')),
      );
      expect(size.width, greaterThanOrEqualTo(48.0));
      expect(size.height, greaterThanOrEqualTo(48.0));

      await tester.tap(find.byKey(const ValueKey<String>('sample-pressable')));
      await tester.pump(const Duration(milliseconds: 120));
      expect(taps, equals(1));

      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      await expectLater(tester, meetsGuideline(iOSTapTargetGuideline));
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
      semantics.dispose();
    });

    testWidgets('should respect disableAnimations when Reduce Motion is enabled',
        (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: const MediaQuery(
            data: MediaQueryData(disableAnimations: true),
            child: Scaffold(
              body: Center(child: ShaabyatiLoader()),
            ),
          ),
        ),
      );

      final rotation = tester.widget<RotationTransition>(
        find.descendant(
          of: find.byType(ShaabyatiLoader),
          matching: find.byType(RotationTransition),
        ),
      );
      expect(rotation.turns.value, equals(0.0));
    });
  });

  group('ProductCard & Accessibility Guidelines', () {
    testWidgets('should meet tap target and label guidelines on ProductCard',
        (tester) async {
      final semantics = tester.ensureSemantics();
      final product = ProductFactory.inStock();

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: Scaffold(
            body: Center(
              child: SizedBox(
                width: 180,
                height: 290,
                child: ProductCard(
                  product: product,
                  strings: const AppStrings(false),
                  isAr: false,
                  isFavorite: false,
                  onTap: () {},
                  onFavoriteTap: () {},
                  onAddToCartTap: () {},
                ),
              ),
            ),
          ),
        ),
      );

      expect(
        find.byKey(ValueKey<String>('product-card-${product.slug}')),
        findsOneWidget,
      );
      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      await expectLater(tester, meetsGuideline(iOSTapTargetGuideline));
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
      semantics.dispose();
    });
  });

  group('OrdersScreen Paired Happy & Failure Paths', () {
    testWidgets('should render order list when orders fetch succeeds',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final storage = TokenStorage(prefs: prefs);
      final user = UserFactory.signedIn(locale: 'en');
      final order = OrderSummaryFactory.single(orderNumber: 'SHB-777');

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(storage),
            localeProvider.overrideWith(
              (_) => LocaleNotifier(storage)..state = const Locale('en', 'US'),
            ),
            authProvider.overrideWith(
              (ref) => _TestAuthNotifier(
                ref.read(dioProvider),
                storage,
                AuthState(
                  status: AuthStatus.authenticated,
                  user: user,
                  token: 'test-token',
                ),
              ),
            ),
            ordersListProvider.overrideWith((_) async => [order]),
          ],
          child: const MaterialApp(home: Scaffold(body: OrdersScreen())),
        ),
      );
      await tester.pump();
      await tester.pumpAndSettle();

      expect(find.text('#SHB-777'), findsOneWidget);
    });

    testWidgets('should show retry action when orders fetch fails',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final storage = TokenStorage(prefs: prefs);
      final user = UserFactory.signedIn(locale: 'en');

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(storage),
            localeProvider.overrideWith(
              (_) => LocaleNotifier(storage)..state = const Locale('en', 'US'),
            ),
            authProvider.overrideWith(
              (ref) => _TestAuthNotifier(
                ref.read(dioProvider),
                storage,
                AuthState(
                  status: AuthStatus.authenticated,
                  user: user,
                  token: 'test-token',
                ),
              ),
            ),
            ordersListProvider.overrideWith(
              (_) async => throw FailureFactory.networkError('/orders'),
            ),
          ],
          child: const MaterialApp(home: Scaffold(body: OrdersScreen())),
        ),
      );
      await tester.pump();
      await tester.pumpAndSettle();

      expect(
        find.byKey(const ValueKey<String>('orders-retry-btn')),
        findsOneWidget,
      );
    });
  });

  group('SearchScreen Recent Searches & Login Draft Safety', () {
    testWidgets('should display and clear persisted recent searches',
        (tester) async {
      SharedPreferences.setMockInitialValues({
        'recent_searches_list': ['Samsung A55', 'Anker'],
      });
      final prefs = await SharedPreferences.getInstance();
      final storage = TokenStorage(prefs: prefs);

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(storage),
            localeProvider.overrideWith(
              (_) => LocaleNotifier(storage)..state = const Locale('en', 'US'),
            ),
          ],
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const SearchScreen(),
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 50));

      expect(find.text('Samsung A55'), findsOneWidget);

      await tester.tap(
        find.byKey(const ValueKey<String>('search-clear-recent-btn')),
      );
      await tester.pump(const Duration(milliseconds: 50));

      expect(find.text('Samsung A55'), findsNothing);
    });

    testWidgets('should not leak password into authFormDraftProvider identifier',
        (tester) async {
      final prefs = await SharedPreferences.getInstance();
      final storage = TokenStorage(prefs: prefs);
      final router = GoRouter(
        routes: [
          GoRoute(
            path: '/',
            builder: (_, _) => const LoginScreen(),
          ),
        ],
      );
      addTearDown(router.dispose);

      late ProviderContainer container;
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sharedPreferencesProvider.overrideWithValue(storage),
          ],
          child: Builder(
            builder: (context) {
              container = ProviderScope.containerOf(context);
              return MaterialApp.router(
                theme: AppTheme.lightTheme,
                routerConfig: router,
              );
            },
          ),
        ),
      );
      await tester.pumpAndSettle();

      final fields = find.byType(TextFormField);
      await tester.enterText(fields.at(0), 'mona@shaabyati.test');
      await tester.enterText(fields.at(1), 'SuperSecret123!');
      await tester.pump(const Duration(milliseconds: 50));

      expect(
        container.read(authFormDraftProvider).identifier,
        equals('mona@shaabyati.test'),
      );
    });
  });

  group('ShaabyatiToast', () {
    testWidgets(
        'should render branded toast with liveRegion semantics and dismiss on tap',
        (tester) async {
      final semantics = tester.ensureSemantics();
      addTearDown(ShaabyatiToast.dismiss);

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.darkTheme,
          home: Scaffold(
            body: Builder(
              builder: (context) => Center(
                child: ElevatedButton(
                  onPressed: () {
                    ShaabyatiToast.show(
                      context,
                      message: 'Profile updated successfully',
                    );
                  },
                  child: const Text('Trigger'),
                ),
              ),
            ),
          ),
        ),
      );

      await tester.tap(find.text('Trigger'));
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 200));

      final toastFinder = find.byKey(const ValueKey<String>('shaabyati-toast'));
      expect(toastFinder, findsOneWidget);
      expect(find.text('Profile updated successfully'), findsOneWidget);

      final semanticsNode = tester.getSemantics(toastFinder);
      expect(semanticsNode.label, contains('Profile updated successfully'));

      await tester.tap(
        find.byKey(const ValueKey<String>('shaabyati-toast-dismiss')),
      );
      await tester.pumpAndSettle();

      expect(toastFinder, findsNothing);
      semantics.dispose();
    });

    testWidgets(
        'should render ShaabyatiToast immediately without progress bar when Reduce Motion is enabled',
        (tester) async {
      addTearDown(ShaabyatiToast.dismiss);

      await tester.pumpWidget(
        MediaQuery(
          data: const MediaQueryData(disableAnimations: true),
          child: MaterialApp(
            theme: AppTheme.darkTheme,
            home: Scaffold(
              body: Builder(
                builder: (context) => Center(
                  child: ElevatedButton(
                    onPressed: () {
                      ShaabyatiToast.show(
                        context,
                        message: 'Saved without motion',
                        type: ShaabyatiToastType.info,
                        duration: const Duration(milliseconds: 300),
                      );
                    },
                    child: const Text('Trigger'),
                  ),
                ),
              ),
            ),
          ),
        ),
      );

      await tester.tap(find.text('Trigger'));
      await tester.pump();

      expect(
        find.byKey(const ValueKey<String>('shaabyati-toast')),
        findsOneWidget,
      );
      expect(find.text('Saved without motion'), findsOneWidget);
      expect(find.byType(FractionallySizedBox), findsNothing);

      await tester.pump(const Duration(milliseconds: 350));
      await tester.pumpAndSettle();

      expect(
        find.byKey(const ValueKey<String>('shaabyati-toast')),
        findsNothing,
      );
    });
  });

  group('HomeHeader', () {
    testWidgets(
        'should match surfaceCanvas at top, transition to surfaceElevated on scroll, and expand search on tap',
        (tester) async {
      String? submittedQuery;

      Widget buildHeader({required bool isScrolled}) {
        return MaterialApp(
          theme: AppTheme.darkTheme,
          home: Scaffold(
            body: HomeHeader(
              strings: AppStrings(false),
              isAr: false,
              unreadNotifications: 1,
              isScrolled: isScrolled,
              onNotificationTap: () {},
              onSearchSubmitted: (q) => submittedQuery = q,
              onBarcodeTap: () {},
            ),
          ),
        );
      }

      await tester.pumpWidget(buildHeader(isScrolled: false));
      await tester.pumpAndSettle();

      expect(
        find.byKey(const ValueKey<String>('home-location-selector')),
        findsNothing,
      );
      expect(find.byIcon(Icons.shopping_bag_outlined), findsNothing);
      expect(
        find.byKey(const ValueKey<String>('home-notification-btn')),
        findsOneWidget,
      );

      final containerAtTop = tester.widget<AnimatedContainer>(
        find.byKey(const ValueKey<String>('home-header-container')),
      );
      expect(
        (containerAtTop.decoration! as BoxDecoration).color,
        equals(ShaabyatiTokens.dark.surfaceCanvas),
      );

      await tester.pumpWidget(buildHeader(isScrolled: true));
      await tester.pumpAndSettle();

      final containerScrolled = tester.widget<AnimatedContainer>(
        find.byKey(const ValueKey<String>('home-header-container')),
      );
      expect(
        (containerScrolled.decoration! as BoxDecoration).color,
        equals(ShaabyatiTokens.dark.surfaceElevated),
      );

      await tester.tap(
        find.byKey(const ValueKey<String>('home-header-search-pill')),
      );
      await tester.pumpAndSettle();

      expect(
        find.byKey(const ValueKey<String>('home-header-search-field')),
        findsOneWidget,
      );
      await tester.enterText(find.byType(TextField), 'iphone');
      await tester.testTextInput.receiveAction(TextInputAction.search);
      await tester.pumpAndSettle();

      expect(submittedQuery, equals('iphone'));
    });
  });
}
