import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/widgets/shaabyati_toast.dart';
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

class MainShellScreen extends ConsumerStatefulWidget {
  const MainShellScreen({super.key});

  @override
  ConsumerState<MainShellScreen> createState() => _MainShellScreenState();
}

class _MainShellScreenState extends ConsumerState<MainShellScreen> {
  DateTime? _lastBackPressAt;

  void _handlePop(bool didPop, int currentIndex, AppStrings strings) {
    if (didPop) return;
    if (currentIndex != 0) {
      ref.read(activeNavIndexProvider.notifier).state = 0;
      return;
    }
    final now = DateTime.now();
    if (_lastBackPressAt == null ||
        now.difference(_lastBackPressAt!) > const Duration(seconds: 2)) {
      _lastBackPressAt = now;
      ShaabyatiToast.show(
        context,
        message: strings.pressBackAgainToExit,
        type: ShaabyatiToastType.info,
        duration: const Duration(seconds: 2),
      );
      return;
    }
    SystemNavigator.pop();
  }

  @override
  Widget build(BuildContext context) {
    final currentIndex = ref.watch(activeNavIndexProvider);
    final locale = ref.watch(localeProvider);
    final strings = AppStrings(locale.languageCode == 'ar');

    final pages = const [
      CustomerHomeScreen(),
      CategoriesScreen(),
      CartScreen(),
      OrdersScreen(),
      AccountScreen(),
    ];

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) =>
          _handlePop(didPop, currentIndex, strings),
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
