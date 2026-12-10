import 'package:flutter/material.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';

class MerchantBottomNav extends StatelessWidget {
  const MerchantBottomNav({
    super.key,
    required this.currentIndex,
    required this.strings,
    required this.onTap,
  });

  final int currentIndex;
  final AppStrings strings;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        border: Border(top: BorderSide(color: tokens.borderSubtle, width: 1)),
      ),
      child: SafeArea(
        top: false,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 64),
          child: Row(
            children: [
              _NavItem(
                key: const ValueKey<String>('merchant-nav-home'),
                icon: Icons.dashboard_outlined,
                activeIcon: Icons.dashboard_rounded,
                label: strings.navHome,
                isActive: currentIndex == 0,
                onTap: () => onTap(0),
              ),
              _NavItem(
                key: const ValueKey<String>('merchant-nav-orders'),
                icon: Icons.receipt_long_outlined,
                activeIcon: Icons.receipt_long_rounded,
                label: strings.navOrders,
                isActive: currentIndex == 1,
                onTap: () => onTap(1),
              ),
              _NavItem(
                key: const ValueKey<String>('merchant-nav-products'),
                icon: Icons.inventory_2_outlined,
                activeIcon: Icons.inventory_2_rounded,
                label: strings.navProducts,
                isActive: currentIndex == 2,
                onTap: () => onTap(2),
              ),
              _NavItem(
                key: const ValueKey<String>('merchant-nav-finance'),
                icon: Icons.account_balance_wallet_outlined,
                activeIcon: Icons.account_balance_wallet_rounded,
                label: strings.navFinance,
                isActive: currentIndex == 3,
                onTap: () => onTap(3),
              ),
              _NavItem(
                key: const ValueKey<String>('merchant-nav-more'),
                icon: Icons.menu_rounded,
                activeIcon: Icons.menu_open_rounded,
                label: strings.navMore,
                isActive: currentIndex == 4,
                onTap: () => onTap(4),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NavItem extends StatelessWidget {
  const _NavItem({
    super.key,
    required this.icon,
    required this.activeIcon,
    required this.label,
    required this.isActive,
    required this.onTap,
  });

  final IconData icon;
  final IconData activeIcon;
  final String label;
  final bool isActive;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final activeColor = isDark ? tokens.brandAccent : tokens.brandPrimary;
    final color = isActive ? activeColor : tokens.textMuted;

    return Expanded(
      child: ShaabyatiPressable(
        selected: isActive,
        semanticLabel: label,
        excludeChildSemantics: true,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        onPressed: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 2),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                isActive ? activeIcon : icon,
                size: 22,
                color: color,
              ),
              const SizedBox(height: 3),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                  color: color,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
