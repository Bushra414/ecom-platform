import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'core/localization/app_strings.dart';
import 'core/localization/locale_provider.dart';
import 'core/network/api_client.dart';
import 'core/notifications/push_notification_service.dart';
import 'core/theme/app_theme.dart';
import 'core/theme/theme_provider.dart';
import 'features/notifications/providers/notifications_provider.dart';
import 'features/active_delivery/screens/active_delivery_screen.dart'
    as active_flow;
import 'features/auth/providers/driver_auth_provider.dart';
import 'features/auth/screens/edit_profile_screen.dart';
import 'features/auth/screens/login_screen.dart';
import 'features/auth/screens/otp_verify_screen.dart';
import 'features/auth/screens/splash_screen.dart';
import 'features/dispatch/models/dispatch_models.dart';
import 'features/dispatch/screens/assignment_detail_screen.dart';
import 'features/notifications/screens/notifications_tab_screen.dart';
import 'features/onboarding/screens/documents_screen.dart';
import 'features/onboarding/screens/onboarding_hub_screen.dart';
import 'features/onboarding/screens/personal_info_screen.dart';
import 'features/onboarding/screens/vehicle_registration_screen.dart';
import 'features/shell/screens/driver_shell_screen.dart';
import 'features/support/support_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final refreshNotifier = ValueNotifier<int>(0);
  ref.listen<DriverAuthState>(driverAuthProvider, (_, _) {
    refreshNotifier.value++;
  });
  ref.listen<int>(unauthorizedEventProvider, (_, _) {
    if (ref.read(driverAuthProvider).isAuthenticated) {
      ref.read(driverAuthProvider.notifier).clearSession();
    }
  });

  final router = GoRouter(
    initialLocation: '/splash',
    refreshListenable: refreshNotifier,
    redirect: (context, state) {
      final authState = ref.read(driverAuthProvider);
      final loc = state.matchedLocation;

      if (authState.status == DriverAuthStatus.initial ||
          authState.status == DriverAuthStatus.loading) {
        return loc == '/splash' ? null : '/splash';
      }

      if (!authState.isAuthenticated) {
        if (loc == '/login' || loc == '/verify-otp') return null;
        return '/login';
      }

      if (loc == '/splash' || loc == '/login' || loc == '/verify-otp') {
        return '/';
      }

      if ((authState.driver?.canGoOnline ?? false) &&
          loc.startsWith('/onboarding')) {
        return '/';
      }

      return null;
    },
    routes: [
      GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(
        path: '/verify-otp',
        builder: (_, state) => OtpVerifyScreen(
          phone: (state.extra as String?) ?? '',
        ),
      ),
      GoRoute(path: '/', builder: (_, _) => const DriverShellScreen()),
      GoRoute(
        path: '/onboarding',
        builder: (_, _) => const OnboardingHubScreen(),
      ),
      GoRoute(
        path: '/onboarding/personal',
        builder: (_, _) => const PersonalInfoScreen(),
      ),
      GoRoute(
        path: '/onboarding/documents',
        builder: (_, _) => const DocumentsScreen(),
      ),
      GoRoute(
        path: '/onboarding/vehicle',
        builder: (_, _) => const VehicleRegistrationScreen(),
      ),
      GoRoute(
        path: '/assignments/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return AssignmentDetailScreen(
            assignmentId: id,
            seed: extra is DeliveryAssignmentOffer ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/deliveries/:id',
        builder: (_, state) {
          final id = state.pathParameters['id'] ?? '';
          final extra = state.extra;
          return active_flow.ActiveDeliveryScreen(
            assignmentId: id,
            seed: extra is DeliveryAssignmentOffer ? extra : null,
          );
        },
      ),
      GoRoute(
        path: '/notifications',
        builder: (ctx, _) {
          final isAr = ref.read(localeProvider).languageCode == 'ar';
          final strings = AppStrings(isAr);
          return Scaffold(
            appBar: AppBar(title: Text(strings.navNotifications)),
            body: NotificationsTabScreen(strings: strings),
          );
        },
      ),
      GoRoute(
        path: '/account/edit-profile',
        builder: (_, _) => const EditProfileScreen(),
      ),
      GoRoute(
        path: '/support',
        builder: (_, _) => const SupportScreen(),
      ),
    ],
  );
  ref.onDispose(router.dispose);
  return router;
});

class ShaabyatiDriverApp extends ConsumerStatefulWidget {
  const ShaabyatiDriverApp({super.key});

  @override
  ConsumerState<ShaabyatiDriverApp> createState() =>
      _ShaabyatiDriverAppState();
}

class _ShaabyatiDriverAppState extends ConsumerState<ShaabyatiDriverApp> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() async {
      await ref.read(driverAuthProvider.notifier).checkAuth();
      await _initPushNotifications();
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
        ref.invalidate(driverNotificationsProvider);
      },
    );
    if (!mounted) return;
    if (ref.read(driverAuthProvider).isAuthenticated) {
      await pushService.registerCurrentDevice(
        locale: ref.read(localeProvider).languageCode,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final themeMode = ref.watch(themeModeProvider);
    final router = ref.watch(routerProvider);

    return MaterialApp.router(
      debugShowCheckedModeBanner: false,
      title: AppStrings(isAr).appTitle,
      locale: locale,
      supportedLocales: const [Locale('ar'), Locale('en')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: AppTheme.buildTheme(Brightness.light, isAr),
      darkTheme: AppTheme.buildTheme(Brightness.dark, isAr),
      themeMode: themeMode,
      routerConfig: router,
    );
  }
}
