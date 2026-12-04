import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';
import '../../home/widgets/product_card.dart';

class StorefrontScreen extends ConsumerWidget {
  final String slug;
  final NearbyStoreItem? seedStore;

  const StorefrontScreen({
    super.key,
    required this.slug,
    this.seedStore,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final feedAsync = ref.watch(homeFeedProvider);
    final wishlistIds = ref.watch(wishlistIdsProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    final storeName = seedStore != null
        ? (isAr ? seedStore!.nameAr : seedStore!.nameEn)
        : slug;
    final district = seedStore != null
        ? (isAr ? seedStore!.districtAr : seedStore!.districtEn)
        : (isAr ? 'شارع عبد العزيز' : 'Abdel Aziz Street');

    return Scaffold(
      appBar: AppBar(title: Text(storeName)),
      body: ListView(
        padding: const EdgeInsets.only(bottom: 28),
        children: [
          Container(
            color: cardColor,
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        color: AppColors.primary,
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Center(
                        child: Text(
                          storeName.isNotEmpty
                              ? storeName.substring(0, 1).toUpperCase()
                              : 'S',
                          style: const TextStyle(
                            color: AppColors.accent,
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Flexible(
                                child: Text(
                                  storeName,
                                  style: TextStyle(
                                    fontSize: 17,
                                    fontWeight: FontWeight.w800,
                                    color: titleColor,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 6),
                              const Icon(Icons.verified_rounded,
                                  size: 16, color: AppColors.success),
                            ],
                          ),
                          const SizedBox(height: 3),
                          Text(
                            district,
                            style: TextStyle(fontSize: 12.5, color: mutedColor),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    _CapabilityBadge(
                      icon: Icons.local_shipping_outlined,
                      label: strings.deliveryAvailable,
                      borderColor: borderColor,
                    ),
                    _CapabilityBadge(
                      icon: Icons.storefront_outlined,
                      label: strings.pickupAvailable,
                      borderColor: borderColor,
                    ),
                  ],
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 18, 16, 10),
            child: Text(
              strings.storefrontProductsLabel,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: titleColor,
              ),
            ),
          ),
          feedAsync.maybeWhen(
            data: (feed) => Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: GridView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: feed.popularProducts.length,
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 2,
                  mainAxisSpacing: 12,
                  crossAxisSpacing: 12,
                  childAspectRatio: 0.62,
                ),
                itemBuilder: (_, idx) {
                  final item = feed.popularProducts[idx];
                  return ProductCard(
                    product: item,
                    strings: strings,
                    isAr: isAr,
                    isFavorite: wishlistIds.contains(item.productId),
                    onTap: () => context.push(
                      '/products/${item.slug}',
                      extra: item,
                    ),
                    onFavoriteTap: () => ref
                        .read(wishlistIdsProvider.notifier)
                        .toggle(item.productId),
                    onAddToCartTap: () => ref
                        .read(cartProvider.notifier)
                        .addProductSummary(item, isAr: isAr),
                  );
                },
              ),
            ),
            orElse: () => const Center(child: ShaabyatiLoader()),
          ),
        ],
      ),
    );
  }
}

class _CapabilityBadge extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color borderColor;

  const _CapabilityBadge({
    required this.icon,
    required this.label,
    required this.borderColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: borderColor),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 15, color: AppColors.accentHover),
          const SizedBox(width: 6),
          Text(
            label,
            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }
}
