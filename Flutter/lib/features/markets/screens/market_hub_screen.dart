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
import '../data/market_repository.dart';

class MarketHubScreen extends ConsumerWidget {
  final String slug;
  final CommercialDistrict? seedDistrict;

  const MarketHubScreen({
    super.key,
    required this.slug,
    this.seedDistrict,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final marketAsync = ref.watch(marketDetailProvider(slug));
    final feedAsync = ref.watch(homeFeedProvider);
    final wishlistIds = ref.watch(wishlistIdsProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    final market = marketAsync.valueOrNull ?? seedDistrict;
    final title = market != null
        ? (isAr ? market.nameAr : market.nameEn)
        : slug;

    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: ListView(
        padding: const EdgeInsets.only(bottom: 28),
        children: [
          // Market Hero Header
          Container(
            color: AppColors.primary,
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (market != null)
                  Row(
                    children: [
                      const Icon(Icons.location_on_rounded,
                          size: 16, color: AppColors.accent),
                      const SizedBox(width: 6),
                      Text(
                        isAr ? market.cityAr : market.cityEn,
                        style: const TextStyle(
                          color: AppColors.accent,
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      if (market.storesCount != null &&
                          market.storesCount! > 0) ...[
                        const Spacer(),
                        Text(
                          strings.storesCountLabel(market.storesCount!),
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ],
                  ),
                const SizedBox(height: 8),
                Text(
                  title,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                if (market != null) ...[
                  const SizedBox(height: 4),
                  Text(
                    isAr
                        ? market.categoriesSummaryAr
                        : market.categoriesSummaryEn,
                    style: const TextStyle(
                      color: Colors.white70,
                      fontSize: 13,
                    ),
                  ),
                ],
              ],
            ),
          ),

          // Participating Stores in Market
          feedAsync.maybeWhen(
            data: (feed) {
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 18, 16, 10),
                    child: Text(
                      strings.participatingStoresLabel,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: titleColor,
                      ),
                    ),
                  ),
                  SizedBox(
                    height: 112,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      itemCount: feed.nearbyStores.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 10),
                      itemBuilder: (_, i) {
                        final st = feed.nearbyStores[i];
                        return SizedBox(
                          width: 200,
                          child: Material(
                            color: cardColor,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                              side: BorderSide(color: borderColor),
                            ),
                            clipBehavior: Clip.antiAlias,
                            child: InkWell(
                              onTap: () => context.push(
                                '/stores/${st.id}',
                                extra: st,
                              ),
                              child: Padding(
                                padding: const EdgeInsets.all(12),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      isAr ? st.nameAr : st.nameEn,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800,
                                        color: titleColor,
                                      ),
                                    ),
                                    Text(
                                      isAr ? st.categoryAr : st.categoryEn,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 11.5,
                                        color: mutedColor,
                                      ),
                                    ),
                                    Row(
                                      children: [
                                        const Icon(Icons.verified_rounded,
                                            size: 14, color: AppColors.success),
                                        const SizedBox(width: 4),
                                        Text(
                                          strings.verifiedMerchant,
                                          style: const TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: AppColors.success,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        );
                      },
                    ),
                  ),

                  // Market Products
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 22, 16, 10),
                    child: Text(
                      strings.popularProductsTitle,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: titleColor,
                      ),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: GridView.builder(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      itemCount: feed.popularProducts.length,
                      gridDelegate:
                          const SliverGridDelegateWithFixedCrossAxisCount(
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
                ],
              );
            },
            orElse: () => const Padding(
              padding: EdgeInsets.all(32),
              child: Center(child: ShaabyatiLoader()),
            ),
          ),
        ],
      ),
    );
  }
}
