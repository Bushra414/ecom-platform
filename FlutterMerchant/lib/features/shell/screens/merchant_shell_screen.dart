import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/reverb_socket_service.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../home/screens/merchant_home_tab.dart';
import '../../finance/screens/finance_tab_screen.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../../more/screens/merchant_more_tab.dart';
import '../../negotiations/providers/negotiations_provider.dart';
import '../../notifications/providers/notifications_provider.dart';
import '../../orders/providers/orders_provider.dart';
import '../../orders/screens/orders_tab_screen.dart';
import '../../products/screens/products_tab_screen.dart';
import '../widgets/merchant_bottom_nav.dart';
import '../widgets/merchant_header.dart';

final activeMerchantTabProvider = StateProvider<int>((ref) => 0);

class MerchantShellScreen extends ConsumerStatefulWidget {
  const MerchantShellScreen({super.key});

  @override
  ConsumerState<MerchantShellScreen> createState() =>
      _MerchantShellScreenState();
}

class _MerchantShellScreenState extends ConsumerState<MerchantShellScreen> {
  DateTime? _lastBackPressAt;

  void _handlePop(bool didPop, int currentTab, AppStrings strings) {
    if (didPop) return;
    if (currentTab != 0) {
      ref.read(activeMerchantTabProvider.notifier).state = 0;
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
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final currentTab = ref.watch(activeMerchantTabProvider);

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) =>
          _handlePop(didPop, currentTab, strings),
      child: Scaffold(
        backgroundColor: tokens.surfaceCanvas,
        body: SafeArea(
          bottom: false,
          child: Column(
            children: [
              const _MerchantRealtimeBridge(),
              MerchantHeader(strings: strings),
              Expanded(
                child: IndexedStack(
                  index: currentTab,
                  children: [
                    MerchantHomeTab(strings: strings),
                    OrdersTabScreen(strings: strings),
                    ProductsTabScreen(strings: strings),
                    FinanceTabScreen(strings: strings),
                    MerchantMoreTab(strings: strings),
                  ],
                ),
              ),
            ],
          ),
        ),
        bottomNavigationBar: MerchantBottomNav(
          currentIndex: currentTab,
          strings: strings,
          onTap: (idx) =>
              ref.read(activeMerchantTabProvider.notifier).state = idx,
        ),
      ),
    );
  }
}

class _MerchantRealtimeBridge extends ConsumerStatefulWidget {
  const _MerchantRealtimeBridge();

  @override
  ConsumerState<_MerchantRealtimeBridge> createState() =>
      _MerchantRealtimeBridgeState();
}

class _MerchantRealtimeBridgeState
    extends ConsumerState<_MerchantRealtimeBridge> {
  ReverbSocketSubscription? _sub;
  String? _merchantId;

  @override
  void dispose() {
    _sub?.dispose();
    super.dispose();
  }

  void _syncSubscription(String? merchantId) {
    if (merchantId == null ||
        merchantId.isEmpty ||
        merchantId == _merchantId) {
      return;
    }
    _merchantId = merchantId;
    _sub?.dispose();
    final factory = ref.read(reverbSocketFactoryProvider);
    _sub = factory(
      channelName: 'private-merchant.$merchantId.negotiations',
      onEvent: (_) {
        if (!mounted) return;
        ref.invalidate(notificationsProvider);
        ref.invalidate(merchantOrdersProvider);
        ref.invalidate(merchantNegotiationsProvider);
      },
    )..connect();
  }

  @override
  Widget build(BuildContext context) {
    final merchantId = ref.watch(merchantContextProvider).activeBusiness?.id;
    Future.microtask(() => _syncSubscription(merchantId));
    return const SizedBox.shrink();
  }
}
