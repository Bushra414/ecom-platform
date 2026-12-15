import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../cart/providers/cart_provider.dart';
import '../models/home_models.dart';
import '../providers/home_provider.dart';
import '../widgets/category_grid_section.dart';
import '../widgets/commercial_districts_section.dart';
import '../widgets/compare_offers_section.dart';
import '../widgets/home_empty_state.dart';
import '../widgets/home_header.dart';
import '../widgets/home_sheets.dart';
import '../widgets/home_skeleton.dart';
import '../widgets/nearby_stores_section.dart';
import '../widgets/product_card.dart';
import '../widgets/promo_banner_carousel.dart';
import '../widgets/section_header.dart';

class CustomerHomeScreen extends ConsumerStatefulWidget {
  const CustomerHomeScreen({super.key});

  @override
  ConsumerState<CustomerHomeScreen> createState() => _CustomerHomeScreenState();
}

class _CustomerHomeScreenState extends ConsumerState<CustomerHomeScreen> {
  final ScrollController _scrollController = ScrollController();
  bool _isScrolled = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController
      ..removeListener(_onScroll)
      ..dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final bool scrolled = _scrollController.offset > 8.0;
    if (scrolled != _isScrolled) {
      setState(() => _isScrolled = scrolled);
    }
  }

  void _showSnack(BuildContext context, String message) {
    ShaabyatiToast.show(
      context,
      message: message,
      duration: const Duration(seconds: 2),
    );
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final feedAsync = ref.watch(homeFeedProvider);
    final unreadCount = ref.watch(unreadNotificationsCountProvider);
    final wishlistIds = ref.watch(wishlistIdsProvider);
    final bool disableAnimations = MediaQuery.disableAnimationsOf(context);

    return ColoredBox(
      color: tokens.surfaceCanvas,
      child: Column(
        children: [
          AnimatedContainer(
            duration: disableAnimations ? Duration.zero : tokens.durationStandard,
            curve: Curves.easeOutCubic,
            color: _isScrolled ? tokens.surfaceElevated : tokens.surfaceCanvas,
            child: SafeArea(
              bottom: false,
              child: HomeHeader(
                strings: strings,
                isAr: isAr,
                unreadNotifications: unreadCount,
                isScrolled: _isScrolled,
                onNotificationTap: () => context.push('/notifications'),
                onSearchSubmitted: (query) {
                  if (query.isEmpty) {
                    context.push('/search');
                  } else {
                    context.push(
                      Uri(
                        path: '/search',
                        queryParameters: {'q': query},
                      ).toString(),
                    );
                  }
                },
                onBarcodeTap: () =>
                    _showSnack(context, strings.barcodeScanNotice),
              ),
            ),
          ),

          // Scrollable Feed Body
          Expanded(
            child: feedAsync.when(
              loading: () => const HomeSkeleton(),
              error: (_, _) => HomeEmptyState(
                strings: strings,
                onRetry: () => ref.invalidate(homeFeedProvider),
              ),
              data: (feed) {
                if (feed.isEmpty) {
                  return HomeEmptyState(
                    strings: strings,
                    onRetry: () => ref.invalidate(homeFeedProvider),
                  );
                }

                return RefreshIndicator(
                  onRefresh: () => ref.refresh(homeFeedProvider.future),
                  child: ListView(
                    controller: _scrollController,
                    padding: const EdgeInsets.only(top: 6, bottom: 28),
                    children: [

                      // C. Promotional Banner / Hero Carousel
                      if (feed.banners.isNotEmpty) ...[
                        PromoBannerCarousel(
                          banners: feed.banners,
                          isAr: isAr,
                          onBannerTap: (banner) {
                            if (banner.targetType == 'store' &&
                                banner.targetSlug.isNotEmpty) {
                              context.push('/stores/${banner.targetSlug}');
                            } else if (banner.targetType == 'market') {
                              context.push('/markets/${banner.targetSlug}');
                            } else if (banner.targetType == 'category' &&
                                banner.targetSlug.isNotEmpty) {
                              context.push(
                                '/categories/${banner.targetSlug}',
                                extra: isAr ? banner.titleAr : banner.titleEn,
                              );
                            } else {
                              _showSnack(
                                context,
                                isAr ? banner.titleAr : banner.titleEn,
                              );
                            }
                          },
                        ),
                        const SizedBox(height: 22),
                      ],

                      // D. Commercial Districts – The Core Shaabyati Feature
                      if (feed.districts.isNotEmpty) ...[
                        CommercialDistrictsSection(
                          strings: strings,
                          isAr: isAr,
                          districts: feed.districts,
                          onDistrictTap: (district) => context.push(
                            '/markets/${district.slug}',
                            extra: district,
                          ),
                          onViewAllTap: () => context.push('/markets'),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // E. Shop by Category
                      if (feed.categories.isNotEmpty) ...[
                        CategoryGridSection(
                          strings: strings,
                          isAr: isAr,
                          categories: feed.categories,
                          onCategoryTap: (cat) => context.push(
                            '/categories/${cat.slug}?id=${cat.id}',
                            extra: cat,
                          ),
                          onViewAllTap: () =>
                              ref.read(activeNavIndexProvider.notifier).state = 1,
                        ),
                        const SizedBox(height: 24),
                      ],

                      // F. Flash Deals and Special Offers
                      if (feed.flashDeals.isNotEmpty) ...[
                        SectionHeader(
                          title: strings.todaysBestDealsTitle,
                          actionLabel: strings.viewAll,
                          onActionTap: () => context.push('/search'),
                        ),
                        SizedBox(
                          height: 274,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            padding: const EdgeInsets.symmetric(horizontal: 16),
                            itemCount: feed.flashDeals.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(width: 12),
                            itemBuilder: (context, index) {
                              final item = feed.flashDeals[index];
                              return SizedBox(
                                width: 164,
                                child: _buildProductCard(
                                  context,
                                  ref,
                                  item,
                                  strings,
                                  isAr,
                                  wishlistIds.contains(item.productId),
                                ),
                              );
                            },
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // G. Popular Products (2-Column Grid)
                      if (feed.popularProducts.isNotEmpty) ...[
                        SectionHeader(
                          title: strings.popularProductsTitle,
                          actionLabel: strings.viewAll,
                          onActionTap: () => context.push('/search'),
                        ),
                        _ProductGrid(
                          products: feed.popularProducts,
                          itemBuilder: (item) => _buildProductCard(
                            context,
                            ref,
                            item,
                            strings,
                            isAr,
                            wishlistIds.contains(item.productId),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // H. Compare Offers from Local Stores
                      if (feed.offerComparisons.isNotEmpty) ...[
                        CompareOffersSection(
                          strings: strings,
                          isAr: isAr,
                          items: feed.offerComparisons,
                          onCompareTap: (item) => showCompareOffersSheet(
                            context: context,
                            strings: strings,
                            isAr: isAr,
                            item: item,
                            onAddToCart: () {
                              ref.read(cartCountProvider.notifier).state++;
                              _showSnack(context, strings.addedToCart);
                            },
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // I. Recommended for You ("Picked for You")
                      if (feed.recommendedProducts.isNotEmpty) ...[
                        SectionHeader(
                          title: strings.pickedForYouTitle,
                        ),
                        _ProductGrid(
                          products: feed.recommendedProducts,
                          itemBuilder: (item) => _buildProductCard(
                            context,
                            ref,
                            item,
                            strings,
                            isAr,
                            wishlistIds.contains(item.productId),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // J. Discover Nearby Stores
                      if (feed.nearbyStores.isNotEmpty)
                        NearbyStoresSection(
                          strings: strings,
                          isAr: isAr,
                          stores: feed.nearbyStores,
                          onStoreTap: (store) => context.push(
                            '/stores/${store.id}',
                            extra: store,
                          ),
                        ),
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProductCard(
    BuildContext context,
    WidgetRef ref,
    ProductItem item,
    AppStrings strings,
    bool isAr,
    bool isFavorite,
  ) {
    return ProductCard(
      product: item,
      strings: strings,
      isAr: isAr,
      isFavorite: isFavorite,
      onTap: () => context.push(
        '/products/${item.slug}',
        extra: item,
      ),
      onFavoriteTap: () {
        final added =
            ref.read(wishlistIdsProvider.notifier).toggle(item.productId);
        _showSnack(
          context,
          added ? strings.addedToFavorites : strings.removedFromFavorites,
        );
      },
      onAddToCartTap: () async {
        final err = await ref.read(cartProvider.notifier).addProductSummary(
              item,
              isAr: isAr,
            );
        if (!context.mounted) return;
        _showSnack(context, err ?? strings.addedToCart);
      },
    );
  }
}

class _ProductGrid extends StatelessWidget {
  final List<ProductItem> products;
  final Widget Function(ProductItem) itemBuilder;

  const _ProductGrid({
    required this.products,
    required this.itemBuilder,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: products.length,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          mainAxisSpacing: 12,
          crossAxisSpacing: 12,
          childAspectRatio: 0.62,
        ),
        itemBuilder: (_, index) => itemBuilder(products[index]),
      ),
    );
  }
}
