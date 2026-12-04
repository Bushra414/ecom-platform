import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../models/home_models.dart';

class HomeHeader extends StatelessWidget {
  final AppStrings strings;
  final bool isAr;
  final DeliveryLocation selectedLocation;
  final int unreadNotifications;
  final int cartCount;
  final VoidCallback onLocationTap;
  final VoidCallback onNotificationTap;
  final VoidCallback onCartTap;

  const HomeHeader({
    super.key,
    required this.strings,
    required this.isAr,
    required this.selectedLocation,
    required this.unreadNotifications,
    required this.cartCount,
    required this.onLocationTap,
    required this.onNotificationTap,
    required this.onCartTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final textColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor = isDark ? AppColors.textMutedDark : AppColors.textMutedLight;
    final rawLocation = selectedLocation.displayLabel(isAr).trim();
    final locationLabel = rawLocation.isNotEmpty
        ? rawLocation
        : (isAr ? 'تحديد الموقع على الخريطة' : 'Set location on map');

    return Container(
      padding: const EdgeInsetsDirectional.fromSTEB(16, 10, 12, 8),
      color: isDark ? AppColors.surfaceDark : AppColors.surfaceLight,
      child: Row(
        children: [
          // Shaabyati Logo Mark (decorative)
          SvgPicture.asset(
            'assets/images/shaabyati-mark.svg',
            width: 30,
            height: 30,
            excludeFromSemantics: true,
          ),
          const SizedBox(width: 10),

          // Compact Delivery Location Selector
          Expanded(
            child: Semantics(
              button: true,
              label: '${strings.deliverTo}: $locationLabel',
              excludeSemantics: true,
              child: InkWell(
                onTap: onLocationTap,
                borderRadius: BorderRadius.circular(10),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(minHeight: 48),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.center,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          strings.deliverTo,
                          style: TextStyle(
                            fontSize: 11,
                            height: 1.1,
                            color: mutedColor,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              Icons.location_on_rounded,
                              size: 14,
                              color: isDark ? AppColors.accent : AppColors.accentTextLight,
                            ),
                            const SizedBox(width: 3),
                            Flexible(
                              child: Text(
                                locationLabel,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                  color: textColor,
                                ),
                              ),
                            ),
                            Icon(
                              Icons.keyboard_arrow_down_rounded,
                              size: 18,
                              color: mutedColor,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),

          // Notifications Icon with Unread Indicator
          IconButton(
            onPressed: onNotificationTap,
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            padding: EdgeInsets.zero,
            tooltip: unreadNotifications > 0
                ? '${strings.notificationsTitle} ($unreadNotifications)'
                : strings.notificationsTitle,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(Icons.notifications_none_rounded, size: 24, color: textColor),
                if (unreadNotifications > 0)
                  PositionedDirectional(
                    top: -1,
                    end: -1,
                    child: Container(
                      width: 9,
                      height: 9,
                      decoration: BoxDecoration(
                        color: AppColors.accent,
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: isDark ? AppColors.surfaceDark : Colors.white,
                          width: 1.5,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),

          // Cart Icon with Item Count Badge
          IconButton(
            onPressed: onCartTap,
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            padding: EdgeInsets.zero,
            tooltip: cartCount > 0
                ? '${strings.navCart} ($cartCount)'
                : strings.navCart,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(Icons.shopping_bag_outlined, size: 23, color: textColor),
                if (cartCount > 0)
                  PositionedDirectional(
                    top: -5,
                    end: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                      decoration: BoxDecoration(
                        color: AppColors.accent,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        cartCount > 99 ? '99+' : '$cartCount',
                        style: const TextStyle(
                          color: AppColors.primary,
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
