import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'core/localization/app_strings.dart';
import 'core/localization/locale_provider.dart';
import 'core/notifications/push_notification_service.dart';
import 'core/theme/app_theme.dart';
import 'core/theme/theme_provider.dart';
import 'features/notifications/providers/notifications_provider.dart';
import 'features/orders/providers/orders_provider.dart';
import 'features/analytics/screens/analytics_screen.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/auth/screens/forgot_password_screen.dart';
import 'features/auth/screens/login_screen.dart';
import 'features/auth/screens/register_screen.dart';
import 'features/auth/screens/splash_screen.dart';
import 'features/disputes/models/dispute_models.dart';
import 'features/disputes/screens/dispute_detail_screen.dart';
import 'features/disputes/screens/disputes_list_screen.dart';
import 'features/finance/models/finance_models.dart';
import 'features/finance/screens/settlement_detail_screen.dart';
import 'features/merchant/models/merchant_models.dart';
import 'features/negotiations/models/negotiation_models.dart';
import 'features/negotiations/screens/negotiation_chat_screen.dart';
import 'features/negotiations/screens/negotiations_list_screen.dart';
import 'features/notifications/screens/notifications_screen.dart';
import 'features/onboarding/screens/business_form_screen.dart';
import 'features/onboarding/screens/kyc_verification_screen.dart';
import 'features/onboarding/screens/onboarding_hub_screen.dart';
import 'features/orders/models/order_models.dart';
import 'features/orders/screens/order_detail_screen.dart';
import 'features/products/models/product_models.dart';
import 'features/products/screens/claim_product_screen.dart';
import 'features/products/screens/create_product_screen.dart';
import 'features/products/screens/listing_detail_screen.dart';
import 'features/settings/screens/account_settings_screen.dart';
import 'features/settings/screens/support_screen.dart';
import 'features/shell/screens/merchant_shell_screen.dart';
import 'features/stores/screens/store_detail_screen.dart';
import 'features/stores/screens/store_form_screen.dart';
import 'features/stores/screens/stores_list_screen.dart';
import 'features/team/screens/team_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final refreshNotifier = ValueNotifier<int>(0);
  ref.listen<AuthState>(authProvider, (_, _) {
    refreshNotifier.value++;
  });
  ref.onDispose(refreshNotifier.dispose);

  final router = GoRouter(
    initialLocation: '/splash',
    refreshListenable: refreshNotifier,
    redirect: (context, state) {
      final authState = ref.read(authProvider);
      final loc = state.matchedLocation;

      if (authState.status == AuthStatus.initial) {
        return loc == '/splash' ? null : '/splash';
      }

      if (authState.isAuthenticated) {
        if (loc == '/splash' ||
            loc == '/login' ||
            loc == '/register' ||
            loc == '/forgot-password') {
          return '/home';
        }
        return null;
      }

      if (loc != '/login' &&
          loc != '/register' &&
          loc != '/forgot-password') {
        return '/login';
      }
      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (_, _) => const SplashScreen(),
      ),
      GoRoute(
        path: '/login',
        builder: (_, _) => const LoginScreen(),
      ),
      GoRoute(
        path: '/register',
        builder: (_, _) => const RegisterScreen(),
      ),
      GoRoute(
        path: '/forgot-password',
        builder: (_, _) => const ForgotPasswordScreen(),
      ),
      GoRoute(
        path: '/home',
        builder: (_, _) => const MerchantShellScreen(),
      ),
      GoRoute(
        path: '/onboarding',
        builder: (_, _) => const OnboardingHubScreen(),
      ),
      GoRoute(
        path: '/onboarding/business',
        builder: (_, _) => const BusinessFormScreen(),
      ),
      GoRoute(
        path: '/onboarding/verification',
        builder: (_, _) => const KycVerificationScreen(),
      ),
      GoRoute(
        path: '/stores',
        builder: (_, _) => const StoresListScreen(),
      ),
      GoRoute(
        path: '/stores/create',
        builder: (_, _) => const StoreFormScreen(),
      ),
      GoRoute(
        path: '/stores/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return StoreDetailScreen(
            storeId: id,
            seedStore: extra is MerchantStoreSummary ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/stores/:id/edit',
        builder: (_, state) {
          final extra = state.extra;
          return StoreFormScreen(
            existingStore: extra is MerchantStoreSummary ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/orders/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return OrderDetailScreen(
            suborderId: id,
            seedOrder: extra is MerchantSuborder ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/negotiations',
        builder: (_, _) => const NegotiationsListScreen(),
      ),
      GoRoute(
        path: '/negotiations/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return NegotiationChatScreen(
            negotiationId: id,
            seed: extra is MerchantNegotiation ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/notifications',
        builder: (_, _) => const NotificationsScreen(),
      ),
      GoRoute(
        path: '/finance/settlements/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return SettlementDetailScreen(
            settlementId: id,
            seed: extra is SettlementBatch ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/disputes',
        builder: (_, _) => const DisputesListScreen(),
      ),
      GoRoute(
        path: '/disputes/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return DisputeDetailScreen(
            disputeId: id,
            seed: extra is MerchantDispute ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/analytics',
        builder: (_, _) => const AnalyticsScreen(),
      ),
      GoRoute(
        path: '/team',
        builder: (_, _) => const TeamScreen(),
      ),
      GoRoute(
        path: '/settings/account',
        builder: (_, _) => const AccountSettingsScreen(),
      ),
      GoRoute(
        path: '/support',
        builder: (_, _) => const SupportScreen(),
      ),
      GoRoute(
        path: '/products/claim',
        builder: (_, _) => const ClaimProductScreen(),
      ),
      GoRoute(
        path: '/products/create',
        builder: (_, _) => const CreateProductScreen(),
      ),
      GoRoute(
        path: '/products/listing',
        builder: (_, state) {
          final extra = state.extra;
          if (extra is MerchantListing) {
            return ListingDetailScreen(listing: extra);
          }
          return const MerchantShellScreen();
        },
      ),
    ],
  );
  ref.onDispose(router.dispose);
  return router;
});

class ShaabyatiMerchantApp extends ConsumerStatefulWidget {
  const ShaabyatiMerchantApp({super.key});

  @override
  ConsumerState<ShaabyatiMerchantApp> createState() =>
      _ShaabyatiMerchantAppState();
}

class _ShaabyatiMerchantAppState extends ConsumerState<ShaabyatiMerchantApp> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initPushNotifications();
    });
  }

  Future<void> _initPushNotifications() async {
    final pushService = ref.read(pushNotificationServiceProvider);
    await pushService.initialize(
      onNotificationTap: (route) {
        if (!mounted) return;
        ref.read(routerProvider).push(route);
      },
      onNotificationReceived: () {
        if (!mounted) return;
        ref.invalidate(notificationsProvider);
        ref.invalidate(merchantOrdersProvider);
      },
    );
    final auth = ref.read(authProvider);
    if (auth.isAuthenticated) {
      await pushService.registerCurrentDevice(
        locale: ref.read(localeProvider).languageCode,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final router = ref.watch(routerProvider);
    final locale = ref.watch(localeProvider);
    final themeMode = ref.watch(themeModeProvider);
    final strings = AppStrings(locale.languageCode == 'ar');

    return MaterialApp.router(
      title: strings.brandName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      highContrastTheme: AppTheme.highContrastLightTheme,
      highContrastDarkTheme: AppTheme.highContrastDarkTheme,
      themeMode: themeMode,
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
      routerConfig: router,
    );
  }
}
