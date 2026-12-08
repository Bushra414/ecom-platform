import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../providers/home_provider.dart';
import '../widgets/shaabyati_bottom_nav.dart';
import '../../account/screens/account_screen.dart';
import '../../cart/providers/cart_provider.dart';
import '../../cart/screens/cart_screen.dart';
import '../../categories/screens/categories_screen.dart';
import '../../orders/screens/orders_screen.dart';
import 'customer_home_screen.dart';

class CustomerNavShell extends ConsumerWidget {
  final Widget child;
  final GlobalKey<NavigatorState>? shellNavigatorKey;

  const CustomerNavShell({
    super.key,
    required this.child,
    this.shellNavigatorKey,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.listen<int>(activeNavIndexProvider, (prev, next) {
      if (next == 2 && prev != 2) {
        ref.read(cartProvider.notifier).syncFromServer();
      }
    });

    final currentIndex = ref.watch(activeNavIndexProvider);
    final cartCount = ref.watch(cartCountProvider);
    final locale = ref.watch(localeProvider);
    final strings = AppStrings(locale.languageCode == 'ar');

    return Scaffold(
      body: child,
      bottomNavigationBar: ShaabyatiBottomNav(
        currentIndex: currentIndex,
        cartCount: cartCount,
        strings: strings,
        onTap: (index) {
          ref.read(activeNavIndexProvider.notifier).state = index;
          final navState = shellNavigatorKey?.currentState;
          if (navState != null && navState.canPop()) {
            navState.popUntil((route) => route.isFirst);
          }
          final currentPath =
              GoRouter.of(context).routerDelegate.currentConfiguration.uri.path;
          if (currentPath != '/home') {
            context.go('/home');
          }
        },
      ),
    );
  }
}

class MainShellScreen extends ConsumerWidget {
  const MainShellScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final currentIndex = ref.watch(activeNavIndexProvider);

    final pages = const [
      CustomerHomeScreen(),
      CategoriesScreen(),
      CartScreen(),
      OrdersScreen(),
      AccountScreen(),
    ];

    return PopScope(
      canPop: currentIndex == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && currentIndex != 0) {
          ref.read(activeNavIndexProvider.notifier).state = 0;
        }
      },
      child: Material(
        type: MaterialType.transparency,
        child: IndexedStack(
          index: currentIndex,
          children: pages,
        ),
      ),
    );
  }
}
