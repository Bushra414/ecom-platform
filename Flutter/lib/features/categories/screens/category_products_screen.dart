import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shimmer/shimmer.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';
import '../../home/widgets/home_empty_state.dart';
import '../../home/widgets/product_card.dart';
import '../models/category_models.dart';
import '../providers/category_provider.dart';

class CategoryProductsScreen extends ConsumerStatefulWidget {
  final int? categoryId;
  final String categorySlug;
  final String? initialSubSlug;
  final CategoryNode? categoryNode;
  final String? fallbackTitle;

  const CategoryProductsScreen({
    super.key,
    this.categoryId,
    required this.categorySlug,
    this.initialSubSlug,
    this.categoryNode,
    this.fallbackTitle,
  });

  @override
  ConsumerState<CategoryProductsScreen> createState() =>
      _CategoryProductsScreenState();
}

class _CategoryProductsScreenState
    extends ConsumerState<CategoryProductsScreen> {
  late int? _activeCategoryId;
  late String _activeCategorySlug;
  CategoryNode? _activeCategoryNode;

  CategorySortOption _sortOption = CategorySortOption.recommended;
  String? _selectedBrand;
  bool _inStockOnly = false;

  int _loadedPage = 1;
  bool _isLoadingMore = false;
  final List<ProductItem> _extraPageItems = [];

  @override
  void initState() {
    super.initState();
    _activeCategorySlug =
        (widget.initialSubSlug != null && widget.initialSubSlug!.isNotEmpty)
            ? widget.initialSubSlug!
            : widget.categorySlug;
    _activeCategoryNode = widget.categoryNode;
    _activeCategoryId = widget.categoryId ?? widget.categoryNode?.id;
  }

  CategoryProductsQuery get _currentQuery => CategoryProductsQuery(
        categoryId: _activeCategoryId,
        categorySlug: _activeCategorySlug,
        sortOption: _sortOption,
        brand: _selectedBrand,
        inStockOnly: _inStockOnly,
        page: 1,
      );

  void _showSnack(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
  }

  void _selectSubcategory(CategoryNode sub, bool isCurrentlyLoading) {
    if (isCurrentlyLoading) return;
    if (sub.id == _activeCategoryId ||
        (_activeCategoryId == null && sub.slug == _activeCategorySlug)) {
      return;
    }

    setState(() {
      _activeCategoryId = sub.id;
      _activeCategorySlug = sub.slug;
      _activeCategoryNode = sub;
      _selectedBrand = null;
      _loadedPage = 1;
      _extraPageItems.clear();
      _isLoadingMore = false;
    });
  }

  void _resetFilters() {
    setState(() {
      _sortOption = CategorySortOption.recommended;
      _selectedBrand = null;
      _inStockOnly = false;
      _loadedPage = 1;
      _extraPageItems.clear();
    });
  }

  Future<void> _loadNextPage(CategoryProductsPage pageData) async {
    if (_isLoadingMore || !pageData.hasMore) return;
    setState(() => _isLoadingMore = true);
    try {
      final nextQuery = CategoryProductsQuery(
        categoryId: _activeCategoryId,
        categorySlug: _activeCategorySlug,
        sortOption: _sortOption,
        brand: _selectedBrand,
        inStockOnly: _inStockOnly,
        page: _loadedPage + 1,
      );
      final nextPage = await ref
          .read(categoryRepositoryProvider)
          .fetchCategoryProducts(nextQuery);
      if (!mounted) return;
      setState(() {
        _loadedPage = nextPage.currentPage;
        _extraPageItems.addAll(nextPage.items);
      });
    } catch (_) {
      if (mounted) {
        _showSnack(
          ref.read(localeProvider).languageCode == 'ar'
              ? 'تعذر تحميل المزيد من المنتجات'
              : 'Could not load more products',
        );
      }
    } finally {
      if (mounted) setState(() => _isLoadingMore = false);
    }
  }

  List<CategoryNode> _resolveSiblings(
    List<CategoryNode> treeNodes,
    CategoryProductsPage? pageData,
  ) {
    if (pageData != null && pageData.siblings.isNotEmpty) {
      return pageData.siblings;
    }

    // Fallback to cached category tree metadata without preloading products
    for (final root in treeNodes) {
      if (root.id == _activeCategoryId || root.slug == _activeCategorySlug) {
        return root.children;
      }
      for (final child in root.children) {
        if (child.id == _activeCategoryId || child.slug == _activeCategorySlug) {
          return root.children;
        }
        for (final grandChild in child.children) {
          if (grandChild.id == _activeCategoryId ||
              grandChild.slug == _activeCategorySlug) {
            return child.children;
          }
        }
      }
    }

    return _activeCategoryNode?.children ?? const [];
  }

  CategoryNode? _findInTree(List<CategoryNode> nodes) {
    for (final node in nodes) {
      if (node.id == _activeCategoryId || node.slug == _activeCategorySlug) {
        return node;
      }
      final found = _findInTree(node.children);
      if (found != null) return found;
    }
    return null;
  }

  String _localizedName(CategoryNode node, bool isAr) {
    if (isAr) {
      return node.nameAr.isNotEmpty ? node.nameAr : node.nameEn;
    }
    return node.nameEn.isNotEmpty ? node.nameEn : node.nameAr;
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final query = _currentQuery;
    final productsAsync = ref.watch(categoryProductsProvider(query));
    final wishlistIds = ref.watch(wishlistIdsProvider);
    final cartCount = ref.watch(cartCountProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    final treeNodes = ref.watch(categoryTreeProvider).valueOrNull ?? const [];
    final pageData = productsAsync.valueOrNull;
    final resolvedNode =
        pageData?.category ?? _activeCategoryNode ?? _findInTree(treeNodes);

    final title = resolvedNode != null
        ? _localizedName(resolvedNode, isAr)
        : (widget.fallbackTitle ?? _activeCategorySlug);

    final siblings = _resolveSiblings(treeNodes, pageData);

    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        actions: [
          IconButton(
            tooltip: strings.searchPlaceholder,
            onPressed: () => context.push('/search'),
            icon: const Icon(Icons.search_rounded),
          ),
          Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: IconButton(
              onPressed: () => _showSnack(
                isAr
                    ? 'سلة التسوق ($cartCount)'
                    : 'Shopping Cart ($cartCount)',
              ),
              icon: Stack(
                clipBehavior: Clip.none,
                children: [
                  const Icon(Icons.shopping_bag_outlined),
                  if (cartCount > 0)
                    PositionedDirectional(
                      top: -4,
                      end: -6,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 5,
                          vertical: 1,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.accent,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          '$cartCount',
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
          ),
        ],
      ),
      body: Column(
        children: [
          // Dynamic Sibling Subcategory Bar (metadata-only, no preloading)
          if (siblings.isNotEmpty)
            Container(
              height: 48,
              decoration: BoxDecoration(
                border: Border(bottom: BorderSide(color: borderColor)),
              ),
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 6,
                ),
                itemCount: siblings.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (_, index) {
                  final sub = siblings[index];
                  final isSelected = sub.id == _activeCategoryId ||
                      (_activeCategoryId == null &&
                          sub.slug == _activeCategorySlug);
                  return _SubChip(
                    label: isAr ? sub.nameAr : sub.nameEn,
                    isSelected: isSelected,
                    onTap: () => _selectSubcategory(
                      sub,
                      productsAsync.isLoading,
                    ),
                  );
                },
              ),
            ),

          // Sort & Filter Bar
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              border: Border(bottom: BorderSide(color: borderColor)),
            ),
            child: Row(
              children: [
                _FilterActionChip(
                  icon: Icons.swap_vert_rounded,
                  label: strings.sortLabel,
                  isActive: _sortOption != CategorySortOption.recommended,
                  onTap: () => _showSortSheet(strings),
                ),
                const SizedBox(width: 8),
                if (pageData != null && pageData.availableBrands.isNotEmpty) ...[
                  _FilterActionChip(
                    icon: Icons.sell_outlined,
                    label: _selectedBrand ?? strings.filterBrand,
                    isActive: _selectedBrand != null,
                    onTap: () => _showBrandSheet(
                      strings,
                      pageData.availableBrands,
                    ),
                  ),
                  const SizedBox(width: 8),
                ],
                _FilterActionChip(
                  icon: Icons.check_circle_outline_rounded,
                  label: strings.inStockOnly,
                  isActive: _inStockOnly,
                  onTap: () {
                    setState(() {
                      _inStockOnly = !_inStockOnly;
                      _loadedPage = 1;
                      _extraPageItems.clear();
                    });
                  },
                ),
                const Spacer(),
                if (pageData != null)
                  Text(
                    strings.productsCountLabel(pageData.total),
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: mutedColor,
                    ),
                  ),
              ],
            ),
          ),

          // Body: Skeleton Loader, Error, Empty, or Products Grid
          Expanded(
            child: productsAsync.when(
              skipLoadingOnReload: false,
              loading: () => _ProductsSkeletonGrid(isDark: isDark),
              error: (_, _) => HomeEmptyState(
                strings: strings,
                onRetry: () => ref.invalidate(categoryProductsProvider(query)),
              ),
              data: (data) {
                final items = [...data.items, ..._extraPageItems];
                if (items.isEmpty) {
                  final hasFilters = _sortOption != CategorySortOption.recommended ||
                      _selectedBrand != null ||
                      _inStockOnly;
                  return Center(
                    child: Padding(
                      padding: const EdgeInsets.all(32),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            hasFilters
                                ? Icons.filter_alt_off_outlined
                                : Icons.inventory_2_outlined,
                            size: 48,
                            color: mutedColor,
                          ),
                          const SizedBox(height: 12),
                          Text(
                            hasFilters
                                ? strings.noMatchingProducts
                                : strings.emptyFeedTitle,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          if (hasFilters) ...[
                            const SizedBox(height: 14),
                            ElevatedButton(
                              onPressed: _resetFilters,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.primary,
                                foregroundColor: Colors.white,
                                minimumSize: const Size(160, 42),
                              ),
                              child: Text(strings.resetFilters),
                            ),
                          ],
                        ],
                      ),
                    ),
                  );
                }

                final hasMore = _loadedPage < data.lastPage;
                return CustomScrollView(
                  slivers: [
                    SliverPadding(
                      padding: const EdgeInsets.all(16),
                      sliver: SliverGrid(
                        delegate: SliverChildBuilderDelegate(
                          (context, index) {
                            final item = items[index];
                            return ProductCard(
                              product: item,
                              strings: strings,
                              isAr: isAr,
                              isFavorite: wishlistIds.contains(item.productId),
                              onTap: () => context.push(
                                '/products/${item.slug}',
                                extra: item,
                              ),
                              onFavoriteTap: () {
                                final added = ref
                                    .read(wishlistIdsProvider.notifier)
                                    .toggle(item.productId);
                                _showSnack(
                                  added
                                      ? strings.addedToFavorites
                                      : strings.removedFromFavorites,
                                );
                              },
                              onAddToCartTap: () {
                                ref
                                    .read(cartProvider.notifier)
                                    .addProductSummary(item, isAr: isAr);
                                _showSnack(strings.addedToCart);
                              },
                            );
                          },
                          childCount: items.length,
                        ),
                        gridDelegate:
                            const SliverGridDelegateWithFixedCrossAxisCount(
                          crossAxisCount: 2,
                          mainAxisSpacing: 12,
                          crossAxisSpacing: 12,
                          childAspectRatio: 0.62,
                        ),
                      ),
                    ),
                    if (hasMore)
                      SliverToBoxAdapter(
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                          child: OutlinedButton(
                            onPressed: _isLoadingMore
                                ? null
                                : () => _loadNextPage(data),
                            child: _isLoadingMore
                                ? const SizedBox(
                                    width: 18,
                                    height: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                    ),
                                  )
                                : Text(isAr ? 'تحميل المزيد' : 'Load More'),
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  void _showSortSheet(AppStrings strings) {
    final options = [
      (CategorySortOption.recommended, strings.sortRecommended),
      (CategorySortOption.priceLowHigh, strings.sortPriceLowHigh),
      (CategorySortOption.priceHighLow, strings.sortPriceHighLow),
      (CategorySortOption.biggestDiscount, strings.sortBiggestDiscount),
    ];

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                strings.sortLabel,
                style:
                    const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              ...options.map((opt) {
                final isSelected = _sortOption == opt.$1;
                return ListTile(
                  leading: Icon(
                    isSelected
                        ? Icons.radio_button_checked_rounded
                        : Icons.radio_button_off_rounded,
                    color: isSelected
                        ? AppColors.accent
                        : AppColors.textMutedLight,
                  ),
                  title: Text(
                    opt.$2,
                    style: TextStyle(
                      fontWeight:
                          isSelected ? FontWeight.w700 : FontWeight.w500,
                    ),
                  ),
                  onTap: () {
                    setState(() {
                      _sortOption = opt.$1;
                      _loadedPage = 1;
                      _extraPageItems.clear();
                    });
                    Navigator.pop(ctx);
                  },
                );
              }),
            ],
          ),
        ),
      ),
    );
  }

  void _showBrandSheet(AppStrings strings, List<String> brands) {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                strings.filterBrand,
                style:
                    const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              ListTile(
                title: Text(strings.allBrands),
                trailing: _selectedBrand == null
                    ? const Icon(Icons.check_rounded, color: AppColors.accent)
                    : null,
                onTap: () {
                  setState(() {
                    _selectedBrand = null;
                    _loadedPage = 1;
                    _extraPageItems.clear();
                  });
                  Navigator.pop(ctx);
                },
              ),
              ...brands.map(
                (b) => ListTile(
                  title: Text(b),
                  trailing: _selectedBrand == b
                      ? const Icon(Icons.check_rounded, color: AppColors.accent)
                      : null,
                  onTap: () {
                    setState(() {
                      _selectedBrand = b;
                      _loadedPage = 1;
                      _extraPageItems.clear();
                    });
                    Navigator.pop(ctx);
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ProductsSkeletonGrid extends StatelessWidget {
  final bool isDark;

  const _ProductsSkeletonGrid({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final baseColor = isDark ? AppColors.cardDark : Colors.grey.shade200;
    final highlightColor =
        isDark ? AppColors.surfaceDark : Colors.grey.shade100;

    return Shimmer.fromColors(
      enabled: !MediaQuery.disableAnimationsOf(context),
      baseColor: baseColor,
      highlightColor: highlightColor,
      child: GridView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: 4,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          mainAxisSpacing: 12,
          crossAxisSpacing: 12,
          childAspectRatio: 0.62,
        ),
        itemBuilder: (_, _) => Container(
          decoration: BoxDecoration(
            color: baseColor,
            borderRadius: BorderRadius.circular(14),
          ),
        ),
      ),
    );
  }
}

class _SubChip extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;

  const _SubChip({
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
          color: isSelected
              ? (isDark ? AppColors.primary : Colors.white)
              : (isDark ? AppColors.textDark : AppColors.primary),
        ),
      ),
      selected: isSelected,
      selectedColor: isDark ? AppColors.accent : AppColors.primary,
      backgroundColor: isDark ? AppColors.cardDark : AppColors.neutralSubtle,
      side: BorderSide.none,
      onSelected: (_) => onTap(),
    );
  }
}

class _FilterActionChip extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool isActive;
  final VoidCallback onTap;

  const _FilterActionChip({
    required this.icon,
    required this.label,
    required this.isActive,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = isActive
        ? AppColors.accent.withValues(alpha: 0.16)
        : (isDark ? AppColors.cardDark : AppColors.neutralSubtle);
    final borderColor = isActive
        ? AppColors.accent
        : (isDark ? AppColors.borderDark : AppColors.borderLight);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: bgColor,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: borderColor),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              icon,
              size: 15,
              color: isActive ? AppColors.accentHover : AppColors.textMutedLight,
            ),
            const SizedBox(width: 4),
            Text(
              label,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w600,
                color: isActive
                    ? AppColors.accentHover
                    : (isDark ? AppColors.textDark : AppColors.primary),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
