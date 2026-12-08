import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';

class ShaabyatiBottomNav extends StatelessWidget {
  final int currentIndex;
  final int cartCount;
  final AppStrings strings;
  final ValueChanged<int> onTap;

  const ShaabyatiBottomNav({
    super.key,
    required this.currentIndex,
    this.cartCount = 0,
    required this.strings,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final bgColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final inactiveColor = tokens.textMuted;

    return Container(
      decoration: BoxDecoration(
        color: bgColor,
        border: Border(top: BorderSide(color: borderColor, width: 1)),
        boxShadow: [
          BoxShadow(
            color: tokens.brandPrimary.withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 64),
          child: Row(
            children: [
              _NavItem(
                key: const ValueKey<String>('nav-tab-home'),
                icon: Icons.explore_outlined,
                activeIcon: Icons.explore_rounded,
                label: strings.navHome,
                isActive: currentIndex == 0,
                inactiveColor: inactiveColor,
                onTap: () => onTap(0),
              ),
              _NavItem(
                key: const ValueKey<String>('nav-tab-categories'),
                icon: Icons.grid_view_outlined,
                activeIcon: Icons.grid_view_rounded,
                label: strings.navCategories,
                isActive: currentIndex == 1,
                inactiveColor: inactiveColor,
                onTap: () => onTap(1),
              ),
              _NavItem(
                key: const ValueKey<String>('nav-tab-cart'),
                icon: Icons.shopping_bag_outlined,
                activeIcon: Icons.shopping_bag_rounded,
                label: strings.navCart,
                badgeCount: cartCount,
                isActive: currentIndex == 2,
                inactiveColor: inactiveColor,
                onTap: () => onTap(2),
              ),
              _NavItem(
                key: const ValueKey<String>('nav-tab-orders'),
                icon: Icons.receipt_long_outlined,
                activeIcon: Icons.receipt_long_rounded,
                label: strings.navOrders,
                isActive: currentIndex == 3,
                inactiveColor: inactiveColor,
                onTap: () => onTap(3),
              ),
              _NavItem(
                key: const ValueKey<String>('nav-tab-account'),
                icon: Icons.person_outline_rounded,
                activeIcon: Icons.person_rounded,
                label: strings.navAccount,
                isActive: currentIndex == 4,
                inactiveColor: inactiveColor,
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
  final IconData icon;
  final IconData activeIcon;
  final String label;
  final int badgeCount;
  final bool isActive;
  final Color inactiveColor;
  final VoidCallback onTap;

  const _NavItem({
    super.key,
    required this.icon,
    required this.activeIcon,
    required this.label,
    this.badgeCount = 0,
    required this.isActive,
    required this.inactiveColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final activeColor = isDark ? tokens.brandAccent : tokens.brandPrimary;
    final semanticLabel = badgeCount > 0 ? '$label ($badgeCount)' : label;

    return Expanded(
      child: ShaabyatiPressable(
        selected: isActive,
        semanticLabel: semanticLabel,
        excludeChildSemantics: true,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        onPressed: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 2),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            mainAxisSize: MainAxisSize.min,
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Icon(
                    isActive ? activeIcon : icon,
                    size: 23,
                    color: isActive ? activeColor : inactiveColor,
                  ),
                  if (badgeCount > 0)
                    PositionedDirectional(
                      top: -4,
                      end: -8,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 5,
                          vertical: 1,
                        ),
                        decoration: BoxDecoration(
                          color: tokens.brandAccent,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          badgeCount > 99 ? '99+' : '$badgeCount',
                          style: TextStyle(
                            color: tokens.brandPrimary,
                            fontSize: 9.5,
                            fontWeight: FontWeight.w800,
                            fontFeatures: const [FontFeature.tabularFigures()],
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 3),
              Text(
                label,
                maxLines: 2,
                textAlign: TextAlign.center,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 10.5,
                  height: 1.1,
                  fontWeight: isActive ? FontWeight.w800 : FontWeight.w500,
                  color: isActive ? activeColor : inactiveColor,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
