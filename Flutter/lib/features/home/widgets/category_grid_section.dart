import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../categories/widgets/category_image_view.dart';
import '../models/home_models.dart';
import 'section_header.dart';

class CategoryGridSection extends StatelessWidget {
  final AppStrings strings;
  final bool isAr;
  final List<CategoryItem> categories;
  final ValueChanged<CategoryItem> onCategoryTap;
  final VoidCallback onViewAllTap;

  const CategoryGridSection({
    super.key,
    required this.strings,
    required this.isAr,
    required this.categories,
    required this.onCategoryTap,
    required this.onViewAllTap,
  });

  @override
  Widget build(BuildContext context) {
    if (categories.isEmpty) return const SizedBox.shrink();

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final visible = categories.take(7).toList();
    final scaledFont = MediaQuery.textScalerOf(context).scale(11.0);
    final tileExtent = 116.0 + (scaledFont - 11.0).clamp(0.0, 20.0) * 2.6;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: strings.shopByCategoryTitle,
          actionLabel: strings.viewAll,
          onActionTap: onViewAllTap,
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: visible.length + 1, // 7 categories + 1 "View All" tile
            gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 4,
              mainAxisSpacing: 12,
              crossAxisSpacing: 10,
              mainAxisExtent: tileExtent,
            ),
            itemBuilder: (context, index) {
              if (index == visible.length) {
                return _CategoryTile(
                  label: strings.viewAll,
                  icon: Icons.grid_view_rounded,
                  isDark: isDark,
                  isViewAll: true,
                  onTap: onViewAllTap,
                );
              }
              final cat = visible[index];
              return _CategoryTile(
                label: isAr ? cat.nameAr : cat.nameEn,
                icon: _resolveIcon(cat.iconKey),
                imageUrl: cat.imageUrl,
                isDark: isDark,
                onTap: () => onCategoryTap(cat),
              );
            },
          ),
        ),
      ],
    );
  }

  IconData _resolveIcon(String key) {
    switch (key.toLowerCase()) {
      case 'smartphone':
      case 'mobile-phones':
        return Icons.smartphone_rounded;
      case 'laptop':
      case 'computers':
        return Icons.laptop_mac_rounded;
      case 'tv':
      case 'tvs':
        return Icons.tv_rounded;
      case 'kitchen':
      case 'home-appliances':
        return Icons.kitchen_rounded;
      case 'gamepad':
      case 'gaming':
        return Icons.sports_esports_rounded;
      case 'headphones':
      case 'accessories':
        return Icons.headphones_rounded;
      default:
        return Icons.devices_other_rounded;
    }
  }
}

class _CategoryTile extends StatelessWidget {
  final String label;
  final IconData icon;
  final String? imageUrl;
  final bool isDark;
  final bool isViewAll;
  final VoidCallback onTap;

  const _CategoryTile({
    required this.label,
    required this.icon,
    this.imageUrl,
    required this.isDark,
    this.isViewAll = false,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final bgColor = isViewAll
        ? tokens.brandAccent.withValues(alpha: 0.1)
        : tokens.surfaceElevated;
    final borderColor = isViewAll
        ? tokens.brandAccent.withValues(alpha: 0.55)
        : tokens.borderSubtle;
    final iconColor = isViewAll ? tokens.brandAccentText : tokens.textPrimary;
    final textColor = isViewAll ? tokens.brandAccentText : tokens.textPrimary;

    return ShaabyatiPressable(
      semanticLabel: label,
      excludeChildSemantics: true,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      onPressed: onTap,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 66,
            height: 66,
            padding: imageUrl != null && !isViewAll
                ? const EdgeInsets.all(8)
                : EdgeInsets.zero,
            decoration: BoxDecoration(
              color: bgColor,
              borderRadius: BorderRadius.circular(tokens.radiusLg),
              border: Border.all(
                color: borderColor,
                width: isViewAll ? 1.2 : 1,
              ),
            ),
            child: isViewAll
                ? Icon(icon, size: 26, color: iconColor)
                : CategoryImageView(
                    imageUrl: imageUrl,
                    fallbackIcon: icon,
                    size: 44,
                    iconSize: 26,
                    iconColor: iconColor,
                    borderRadius: BorderRadius.circular(8),
                  ),
          ),
          const SizedBox(height: 6),
          Text(
            label,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: textColor,
              height: 1.2,
            ),
          ),
        ],
      ),
    );
  }
}
