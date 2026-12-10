import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../home/screens/merchant_home_tab.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../../more/screens/merchant_more_tab.dart';
import '../widgets/merchant_bottom_nav.dart';
import '../widgets/merchant_header.dart';

final activeMerchantTabProvider = StateProvider<int>((ref) => 0);

class MerchantShellScreen extends ConsumerWidget {
  const MerchantShellScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final currentTab = ref.watch(activeMerchantTabProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            MerchantHeader(strings: strings),
            Expanded(
              child: IndexedStack(
                index: currentTab,
                children: [
                  MerchantHomeTab(strings: strings),
                  _ModuleFoundationTab(
                    icon: Icons.receipt_long_outlined,
                    title: strings.navOrders,
                    subtitleAr:
                        'ستُربط طلبات المتجر، حالات التحضير، الوزن التقديري للشحنة، والتحقق من رمز التسليم (6 أرقام OTP) في المرحلة الرابعة.',
                    subtitleEn:
                        'Incoming suborders, status transitions, parcel weight brackets, and 6-digit Delivery OTP verification will be enabled in Phase 4.',
                    strings: strings,
                  ),
                  _ModuleFoundationTab(
                    icon: Icons.inventory_2_outlined,
                    title: strings.navProducts,
                    subtitleAr:
                        'ستُضاف قائمة المنتجات، إنشاء منتج أو المطالبة بمنتج من الكتالوج الموحد، والمواصفات الديناميكية والمخزون في المرحلة الثالثة.',
                    subtitleEn:
                        'Product listings, Create New vs. Claim Canonical catalog workflows, dynamic category attributes, and stock ledger will be enabled in Phase 3.',
                    strings: strings,
                  ),
                  _ModuleFoundationTab(
                    icon: Icons.account_balance_wallet_outlined,
                    title: strings.navFinance,
                    subtitleAr:
                        'ستُعرض المبيعات، العمولات المعتمدة من الخادم، دفتر الحسابات، وسجل التسويات المالية (للقراءة فقط) في المرحلة السادسة.',
                    subtitleEn:
                        'Read-only server-computed sales, commissions, financial ledger entries, and settlement batches will be enabled in Phase 6.',
                    strings: strings,
                  ),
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
        onTap: (idx) => ref.read(activeMerchantTabProvider.notifier).state = idx,
      ),
    );
  }
}

class _ModuleFoundationTab extends ConsumerWidget {
  const _ModuleFoundationTab({
    required this.icon,
    required this.title,
    required this.subtitleAr,
    required this.subtitleEn,
    required this.strings,
  });

  final IconData icon;
  final String title;
  final String subtitleAr;
  final String subtitleEn;
  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final ctxState = ref.watch(merchantContextProvider);
    final activeStore = ctxState.activeStore;
    final scopeName = activeStore != null
        ? activeStore.localizedName(strings.isAr)
        : strings.allStores;

    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space24),
        child: Container(
          padding: EdgeInsets.all(tokens.space24),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  color: tokens.brandAccentSoft,
                  borderRadius: BorderRadius.circular(tokens.radiusLg),
                ),
                child: Icon(icon, size: 28, color: tokens.brandAccentText),
              ),
              SizedBox(height: tokens.space16),
              Text(
                title,
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space8),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: tokens.surfaceSubtle,
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Text(
                  '${strings.activeStoreLabel}: $scopeName',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: tokens.textSecondary,
                  ),
                ),
              ),
              SizedBox(height: tokens.space12),
              Text(
                strings.isAr ? subtitleAr : subtitleEn,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 13.5,
                  color: tokens.textMuted,
                  height: 1.45,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
