import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'core/localization/locale_provider.dart';
import 'core/notifications/push_notification_service.dart';
import 'core/theme/app_theme.dart';
import 'core/theme/theme_provider.dart';
import 'features/addresses/screens/addresses_screen.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/auth/screens/forgot_password_screen.dart';
import 'features/auth/screens/login_screen.dart';
import 'features/auth/screens/register_screen.dart';
import 'features/auth/screens/splash_screen.dart';
import 'features/categories/models/category_models.dart';
import 'features/categories/screens/category_products_screen.dart';
import 'features/categories/screens/main_category_screen.dart';
import 'features/checkout/screens/checkout_screen.dart';
import 'features/home/models/home_models.dart';
import 'features/home/providers/home_provider.dart';
import 'features/home/screens/main_shell_screen.dart';
import 'features/markets/screens/market_hub_screen.dart';
import 'features/markets/screens/markets_directory_screen.dart';
import 'features/negotiations/screens/negotiations_screen.dart';
import 'features/notifications/screens/notifications_screen.dart';
import 'features/orders/screens/order_detail_screen.dart';
import 'features/products/screens/product_detail_screen.dart';
import 'features/search/screens/search_screen.dart';
import 'features/settings/screens/settings_screen.dart';
import 'features/stores/screens/storefront_screen.dart';
import 'features/wishlist/screens/wishlist_screen.dart';

class _RouterRefreshNotifier extends ChangeNotifier {
  _RouterRefreshNotifier(Ref ref) {
    ref.listen<AuthState>(authProvider, (_, _) {
      notifyListeners();
    });
  }
}

final routerProvider = Provider<GoRouter>((ref) {
  final refreshNotifier = _RouterRefreshNotifier(ref);
  final rootNavigatorKey = GlobalKey<NavigatorState>();
  final shellNavigatorKey = GlobalKey<NavigatorState>();

  return GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: '/splash',
    refreshListenable: refreshNotifier,
    redirect: (context, state) {
      final authState = ref.read(authProvider);
      final location = state.matchedLocation;

      if (authState.status == AuthStatus.initial) {
        return location == '/splash' ? null : '/splash';
      }

      final isProtectedRoute =
          location == '/checkout' ||
          location == '/addresses' ||
          location == '/wishlist';

      if (authState.status == AuthStatus.authenticated) {
        if (location == '/splash' || location == '/login' || location == '/register') {
          final redirect = state.uri.queryParameters['redirect'];
          if (redirect != null &&
              redirect.startsWith('/') &&
              redirect != '/splash' &&
              redirect != '/login' &&
              redirect != '/register') {
            return redirect;
          }
          return '/home';
        }
        return null;
      }

      if (authState.status == AuthStatus.guest) {
        if (location == '/splash') {
          return '/home';
        }
        if (isProtectedRoute) {
          final reason = location == '/checkout' ? '&reason=checkout' : '';
          return '/login?redirect=${Uri.encodeComponent(location)}$reason';
        }
        return null;
      }

      // Unauthenticated or loading
      if (isProtectedRoute) {
        final reason = location == '/checkout' ? '&reason=checkout' : '';
        return '/login?redirect=${Uri.encodeComponent(location)}$reason';
      }
      if (location == '/splash' || location == '/home') {
        return '/login';
      }

      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (context, state) => const SplashScreen(),
      ),
      GoRoute(
        path: '/login',
        builder: (context, state) => LoginScreen(
          redirectTo: state.uri.queryParameters['redirect'],
          reason: state.uri.queryParameters['reason'],
        ),
      ),
      GoRoute(
        path: '/register',
        builder: (context, state) => RegisterScreen(
          redirectTo: state.uri.queryParameters['redirect'],
          reason: state.uri.queryParameters['reason'],
        ),
      ),
      GoRoute(
        path: '/forgot-password',
        builder: (context, state) => const ForgotPasswordScreen(),
      ),
      GoRoute(
        path: '/checkout',
        parentNavigatorKey: rootNavigatorKey,
        builder: (context, state) => const CheckoutScreen(),
      ),
      ShellRoute(
        navigatorKey: shellNavigatorKey,
        builder: (context, state, child) => CustomerNavShell(
          shellNavigatorKey: shellNavigatorKey,
          child: child,
        ),
        routes: [
          GoRoute(
            path: '/home',
            builder: (context, state) => const MainShellScreen(),
          ),
          GoRoute(
            path: '/settings',
            builder: (context, state) => const SettingsScreen(),
          ),
          GoRoute(
            path: '/categories/:slug',
            builder: (context, state) {
              final slug = state.pathParameters['slug'] ?? '';
              final id = int.tryParse(state.uri.queryParameters['id'] ?? '');
              final extra = state.extra;
              return MainCategoryScreen(
                categoryId: id ??
                    (extra is CategoryNode
                        ? extra.id
                        : extra is CategoryItem
                            ? extra.id
                            : null),
                categorySlug: slug,
                initialNode: extra is CategoryNode ? extra : null,
                initialHomeItem: extra is CategoryItem ? extra : null,
                fallbackTitle: extra is String ? extra : null,
              );
            },
          ),
          GoRoute(
            path: '/categories/:slug/:subSlug',
            builder: (context, state) {
              final parentSlug = state.pathParameters['slug'] ?? '';
              final subSlug = state.pathParameters['subSlug'] ?? '';
              final effectiveSlug = subSlug == 'all' ? parentSlug : subSlug;
              final id = int.tryParse(state.uri.queryParameters['id'] ?? '');
              final extra = state.extra;
              return CategoryProductsScreen(
                categoryId: id ?? (extra is CategoryNode ? extra.id : null),
                categorySlug: effectiveSlug,
                categoryNode: extra is CategoryNode ? extra : null,
                fallbackTitle: extra is String ? extra : null,
              );
            },
          ),
          GoRoute(
            path: '/products/:slug',
            builder: (context, state) {
              final slug = state.pathParameters['slug'] ?? '';
              final extra = state.extra;
              return ProductDetailScreen(
                slug: slug,
                seedItem: extra is ProductItem ? extra : null,
              );
            },
          ),
          GoRoute(
            path: '/markets',
            builder: (context, state) => const MarketsDirectoryScreen(),
          ),
          GoRoute(
            path: '/markets/:slug',
            builder: (context, state) {
              final slug = state.pathParameters['slug'] ?? '';
              final extra = state.extra;
              return MarketHubScreen(
                slug: slug,
                seedDistrict: extra is CommercialDistrict ? extra : null,
              );
            },
          ),
          GoRoute(
            path: '/stores/:slug',
            builder: (context, state) {
              final slug = state.pathParameters['slug'] ?? '';
              final extra = state.extra;
              return StorefrontScreen(
                slug: slug,
                seedStore: extra is NearbyStoreItem ? extra : null,
              );
            },
          ),
          GoRoute(
            path: '/search',
            builder: (context, state) => SearchScreen(
              initialQuery: state.uri.queryParameters['q'],
            ),
          ),
          GoRoute(
            path: '/wishlist',
            builder: (context, state) => const WishlistScreen(),
          ),
          GoRoute(
            path: '/addresses',
            builder: (context, state) => const AddressesScreen(),
          ),
          GoRoute(
            path: '/notifications',
            builder: (context, state) => const NotificationsScreen(),
          ),
          GoRoute(
            path: '/negotiations',
            builder: (context, state) => const NegotiationsScreen(),
          ),
          GoRoute(
            path: '/negotiations/:id',
            builder: (context, state) {
              final id = state.pathParameters['id'] ?? '';
              return NegotiationThreadScreen(negotiationId: id);
            },
          ),
          GoRoute(
            path: '/orders/:id',
            builder: (context, state) {
              final orderId = state.pathParameters['id'] ?? '';
              return OrderDetailScreen(orderId: orderId);
            },
          ),
        ],
      ),
    ],
  );
});

class ShaabyatiApp extends ConsumerStatefulWidget {
  const ShaabyatiApp({super.key});

  @override
  ConsumerState<ShaabyatiApp> createState() => _ShaabyatiAppState();
}

class _ShaabyatiAppState extends ConsumerState<ShaabyatiApp> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      ref.read(pushNotificationServiceProvider).initialize(
        onOrderNotificationTap: (orderId) {
          ref.read(routerProvider).push('/orders/$orderId');
        },
        onNotificationReceived: () {
          ref.read(notificationsListProvider.notifier).load();
        },
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    ref.listen<AuthState>(authProvider, (prev, next) {
      final wasAuth = prev?.isAuthenticated ?? false;
      if (next.isAuthenticated && !wasAuth) {
        if (ref.read(dealNotificationsEnabledProvider)) {
          ref.read(pushNotificationServiceProvider).registerCurrentDevice(
                locale: ref.read(localeProvider).languageCode,
              );
        }
        ref.read(notificationsListProvider.notifier).load();
      } else if (!next.isAuthenticated && wasAuth) {
        ref.read(pushNotificationServiceProvider).unregisterCurrentDevice();
        ref.read(unreadNotificationsCountProvider.notifier).state = 0;
      }
    });

    final router = ref.watch(routerProvider);
    final locale = ref.watch(localeProvider);
    final themeMode = ref.watch(themeModeProvider);

    return MaterialApp.router(
      title: 'شعبياتي | Shaabyati',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      highContrastTheme: AppTheme.highContrastLightTheme,
      highContrastDarkTheme: AppTheme.highContrastDarkTheme,
      themeMode: themeMode,
      routerConfig: router,
      locale: locale,
      supportedLocales: const [
        Locale('ar', 'EG'),
        Locale('en', 'US'),
      ],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
    );
  }
}
