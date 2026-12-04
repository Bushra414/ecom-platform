import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shimmer/shimmer.dart';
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
import '../widgets/category_icon_resolver.dart';
import '../widgets/category_image_view.dart';

class MainCategoryScreen extends ConsumerStatefulWidget {
  final int? categoryId;
  final String categorySlug;
  final CategoryNode? initialNode;
  final CategoryItem? initialHomeItem;
  final String? fallbackTitle;

  const MainCategoryScreen({
    super.key,
    this.categoryId,
    required this.categorySlug,
    this.initialNode,
    this.initialHomeItem,
    this.fallbackTitle,
  });

  @override
  ConsumerState<MainCategoryScreen> createState() => _MainCategoryScreenState();
}

class _MainCategoryScreenState extends ConsumerState<MainCategoryScreen> {
  int? _activeCategoryId;
  String _activeCategorySlug = '';

  @override
  void initState() {
    super.initState();
    _activeCategoryId = widget.categoryId ?? widget.initialNode?.id;
    _activeCategorySlug = widget.categorySlug;
  }

  CategoryNode? _findNode(List<CategoryNode> nodes) {
    for (final node in nodes) {
      if ((_activeCategoryId != null && node.id == _activeCategoryId) ||
          node.slug == _activeCategorySlug) {
        return node;
      }
      final found = _findNode(node.children);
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

  void _openSubcategory(CategoryNode parent, CategoryNode sub) {
    if (sub.children.isNotEmpty) {
      context.push('/categories/${sub.slug}?id=${sub.id}', extra: sub);
    } else {
      context.push(
        '/categories/${parent.slug}/${sub.slug}?id=${sub.id}',
        extra: sub,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final treeAsync = ref.watch(categoryTreeProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor =
        isDark ? AppColors.backgroundDark : AppColors.backgroundLight;
    final surfaceColor = isDark ? AppColors.cardDark : Colors.white;
    final subtleColor =
        isDark ? AppColors.surfaceDark : AppColors.neutralSubtle;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      backgroundColor: bgColor,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            // Top Search Bar with Back Navigation
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
              child: Material(
                color: surfaceColor,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(16),
                  side: BorderSide(color: borderColor),
                ),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: () => context.push('/search'),
                  child: SizedBox(
                    height: 48,
                    child: Row(
                      children: [
                        IconButton(
                          onPressed: () {
                            if (context.canPop()) {
                              context.pop();
                            } else {
                              context.go('/home');
                            }
                          },
                          icon: BackButtonIcon(),
                          color: titleColor,
                        ),
                        Expanded(
                          child: Text(
                            strings.searchPlaceholder,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 13.5,
                              color: mutedColor,
                            ),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 14),
                          child: Icon(
                            Icons.search_rounded,
                            size: 21,
                            color: mutedColor,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),

            // Body
            Expanded(
              child: treeAsync.when(
                loading: () {
                  if (widget.initialNode != null &&
                      widget.initialNode!.children.isNotEmpty) {
                    return _buildContent(
                      context: context,
                      rootCategories: [widget.initialNode!],
                      node: widget.initialNode!,
                      isAr: isAr,
                      strings: strings,
                      isDark: isDark,
                      surfaceColor: surfaceColor,
                      subtleColor: subtleColor,
                      borderColor: borderColor,
                      titleColor: titleColor,
                      mutedColor: mutedColor,
                    );
                  }
                  return _SubcategorySkeletonGrid(isDark: isDark);
                },
                error: (_, _) => HomeEmptyState(
                  strings: strings,
                  onRetry: () => ref.invalidate(categoryTreeProvider),
                ),
                data: (tree) {
                  final node = _findNode(tree) ?? widget.initialNode;
                  if (node == null) {
                    return HomeEmptyState(
                      strings: strings,
                      onRetry: () => ref.invalidate(categoryTreeProvider),
                    );
                  }

                  return _buildContent(
                    context: context,
                    rootCategories: tree,
                    node: node,
                    isAr: isAr,
                    strings: strings,
                    isDark: isDark,
                    surfaceColor: surfaceColor,
                    subtleColor: subtleColor,
                    borderColor: borderColor,
                    titleColor: titleColor,
                    mutedColor: mutedColor,
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent({
    required BuildContext context,
    required List<CategoryNode> rootCategories,
    required CategoryNode node,
    required bool isAr,
    required AppStrings strings,
    required bool isDark,
    required Color surfaceColor,
    required Color subtleColor,
    required Color borderColor,
    required Color titleColor,
    required Color mutedColor,
  }) {
    final subcategories = node.children;
    final categoryTitle = _localizedName(node, isAr);

    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        final crossAxisCount = width < 360 ? 3 : (width >= 600 ? 5 : 4);
        final childAspectRatio = width < 360 ? 0.78 : 0.76;

        return CustomScrollView(
          slivers: [
            // Horizontal Department Pills Strip
            if (rootCategories.length > 1)
              SliverToBoxAdapter(
                child: SizedBox(
                  height: 44,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 4,
                    ),
                    itemCount: rootCategories.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 8),
                    itemBuilder: (_, idx) {
                      final root = rootCategories[idx];
                      final isSelected = root.id == node.id;
                      return ChoiceChip(
                        label: Text(
                          _localizedName(root, isAr),
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight:
                                isSelected ? FontWeight.w800 : FontWeight.w600,
                            color: isSelected
                                ? (isDark ? AppColors.primary : Colors.white)
                                : titleColor,
                          ),
                        ),
                        selected: isSelected,
                        selectedColor:
                            isDark ? AppColors.accent : AppColors.primary,
                        backgroundColor: subtleColor,
                        side: BorderSide.none,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(20),
                        ),
                        onSelected: (_) {
                          setState(() {
                            _activeCategoryId = root.id;
                            _activeCategorySlug = root.slug;
                          });
                        },
                      );
                    },
                  ),
                ),
              ),

            // Shaabyati Hero Category Banner
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
                child: Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [AppColors.primary, AppColors.secondary],
                      begin: AlignmentDirectional.topStart,
                      end: AlignmentDirectional.bottomEnd,
                    ),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              categoryTitle,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 18,
                                fontWeight: FontWeight.w800,
                                height: 1.2,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              strings.subcategoriesCountLabel(
                                subcategories.length,
                              ),
                              style: const TextStyle(
                                color: AppColors.accent,
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            if (node.isAssignable) ...[
                              const SizedBox(height: 12),
                              ElevatedButton(
                                onPressed: () => context.push(
                                  '/categories/${node.slug}/all?id=${node.id}',
                                  extra: node,
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.accent,
                                  foregroundColor: AppColors.primary,
                                  minimumSize: const Size(110, 36),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 14,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(20),
                                  ),
                                ),
                                child: Text(
                                  strings.allInCategory,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),
                      Container(
                        width: 76,
                        height: 76,
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: CategoryImageView(
                          imageUrl:
                              node.imageUrl ?? widget.initialHomeItem?.imageUrl,
                          fallbackIcon: resolveCategoryIcon(node.iconKey),
                          size: 56,
                          iconSize: 32,
                          iconColor: AppColors.primary,
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),

            if (subcategories.isEmpty)
              SliverFillRemaining(
                hasScrollBody: false,
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          resolveCategoryIcon(node.iconKey),
                          size: 48,
                          color: mutedColor,
                        ),
                        const SizedBox(height: 12),
                        Text(
                          strings.noSubcategoriesTitle,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: titleColor,
                          ),
                        ),
                        const SizedBox(height: 16),
                        ElevatedButton(
                          onPressed: () => context.push(
                            '/categories/${node.slug}/all?id=${node.id}',
                            extra: node,
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: Colors.white,
                            minimumSize: const Size(180, 44),
                          ),
                          child: Text(strings.browseProducts),
                        ),
                      ],
                    ),
                  ),
                ),
              )
            else ...[
              // Clean Isolated-Image Subcategory Grid
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
                sliver: SliverGrid(
                  delegate: SliverChildBuilderDelegate(
                    (context, index) {
                      final sub = subcategories[index];
                      return _SubcategoryVisualTile(
                        subcategory: sub,
                        label: _localizedName(sub, isAr),
                        subtleColor: subtleColor,
                        titleColor: titleColor,
                        isDark: isDark,
                        onTap: () => _openSubcategory(node, sub),
                      );
                    },
                    childCount: subcategories.length,
                  ),
                  gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: crossAxisCount,
                    mainAxisSpacing: 14,
                    crossAxisSpacing: 10,
                    childAspectRatio: childAspectRatio,
                  ),
                ),
              ),

              // Best Selling Products per Subcategory (scoped by each subcategory ID)
              SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    final sub = subcategories[index];
                    return _SubcategoryBestSellingSection(
                      parent: node,
                      subcategory: sub,
                      subcategoryName: _localizedName(sub, isAr),
                      isAr: isAr,
                      strings: strings,
                      isDark: isDark,
                      titleColor: titleColor,
                      onViewAll: () => _openSubcategory(node, sub),
                    );
                  },
                  childCount: subcategories.length,
                ),
              ),
              const SliverToBoxAdapter(child: SizedBox(height: 24)),
            ],
          ],
        );
      },
    );
  }
}

class _SubcategoryBestSellingSection extends ConsumerWidget {
  final CategoryNode parent;
  final CategoryNode subcategory;
  final String subcategoryName;
  final bool isAr;
  final AppStrings strings;
  final bool isDark;
  final Color titleColor;
  final VoidCallback onViewAll;

  const _SubcategoryBestSellingSection({
    required this.parent,
    required this.subcategory,
    required this.subcategoryName,
    required this.isAr,
    required this.strings,
    required this.isDark,
    required this.titleColor,
    required this.onViewAll,
  });

  void _showSnack(BuildContext context, String message) {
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

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final query = CategoryProductsQuery(
      categoryId: subcategory.id,
      categorySlug: subcategory.slug,
      page: 1,
    );
    final productsAsync = ref.watch(categoryProductsProvider(query));
    final wishlistIds = ref.watch(wishlistIdsProvider);

    return productsAsync.when(
      loading: () => Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
        child: Shimmer.fromColors(
          baseColor: isDark ? AppColors.cardDark : const Color(0xFFE2E8F0),
          highlightColor:
              isDark ? AppColors.surfaceDark : const Color(0xFFF8FAFC),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 180,
                height: 18,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(6),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                height: 220,
                child: Row(
                  children: List.generate(
                    2,
                    (i) => Expanded(
                      child: Container(
                        margin: EdgeInsetsDirectional.only(end: i == 0 ? 12 : 0),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
      error: (_, _) => const SizedBox.shrink(),
      data: (pageData) {
        final items = pageData.items.take(8).toList();
        if (items.isEmpty) return const SizedBox.shrink();

        return Padding(
          padding: const EdgeInsets.only(top: 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        isAr
                            ? 'الأكثر مبيعاً في $subcategoryName'
                            : 'Best Selling $subcategoryName',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: titleColor,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    TextButton(
                      onPressed: onViewAll,
                      style: TextButton.styleFrom(
                        backgroundColor: isDark
                            ? AppColors.accent.withValues(alpha: 0.16)
                            : AppColors.accentSoft,
                        foregroundColor: isDark
                            ? AppColors.accent
                            : AppColors.primary,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 6,
                        ),
                        minimumSize: const Size(44, 32),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child: Text(
                        strings.allInCategory,
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                height: 274,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 12),
                  itemBuilder: (context, index) {
                    final item = items[index];
                    return SizedBox(
                      width: 170,
                      child: ProductCard(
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
                            context,
                            added
                                ? strings.addedToFavorites
                                : strings.removedFromFavorites,
                          );
                        },
                        onAddToCartTap: () {
                          ref
                              .read(cartProvider.notifier)
                              .addProductSummary(item, isAr: isAr);
                          _showSnack(context, strings.addedToCart);
                        },
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _SubcategoryVisualTile extends StatelessWidget {
  final CategoryNode subcategory;
  final String label;
  final Color subtleColor;
  final Color titleColor;
  final bool isDark;
  final VoidCallback onTap;

  const _SubcategoryVisualTile({
    required this.subcategory,
    required this.label,
    required this.subtleColor,
    required this.titleColor,
    required this.isDark,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.start,
        children: [
          Container(
            width: 64,
            height: 64,
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: subtleColor,
              borderRadius: BorderRadius.circular(16),
            ),
            child: CategoryImageView(
              imageUrl: subcategory.imageUrl,
              fallbackIcon: resolveCategoryIcon(subcategory.iconKey),
              size: 48,
              iconSize: 26,
              iconColor: isDark ? AppColors.accent : AppColors.primary,
              borderRadius: BorderRadius.circular(10),
            ),
          ),
          const SizedBox(height: 6),
          Expanded(
            child: Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: titleColor,
                height: 1.2,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SubcategorySkeletonGrid extends StatelessWidget {
  final bool isDark;

  const _SubcategorySkeletonGrid({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final baseColor = isDark ? AppColors.cardDark : const Color(0xFFE2E8F0);
    final highlightColor =
        isDark ? AppColors.surfaceDark : const Color(0xFFF8FAFC);

    return Shimmer.fromColors(
      baseColor: baseColor,
      highlightColor: highlightColor,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            height: 110,
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
            ),
          ),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: 8,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 4,
              mainAxisSpacing: 14,
              crossAxisSpacing: 10,
              childAspectRatio: 0.76,
            ),
            itemBuilder: (_, _) => Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
