import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shimmer/shimmer.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../../core/widgets/shaabyati_toast.dart';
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
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            // Top Circular Back Button + Pill Search Bar
            Padding(
              padding: EdgeInsets.fromLTRB(
                tokens.space16,
                tokens.space12,
                tokens.space16,
                tokens.space8,
              ),
              child: Row(
                children: [
                  ShaabyatiPressable(
                    key: const ValueKey<String>('subcategory-back-btn'),
                    semanticLabel: isAr ? 'رجوع' : 'Back',
                    borderRadius: BorderRadius.circular(999),
                    minTouchTarget: false,
                    onPressed: () {
                      if (context.canPop()) {
                        context.pop();
                      } else {
                        context.go('/home');
                      }
                    },
                    child: Container(
                      width: 44,
                      height: 44,
                      decoration: BoxDecoration(
                        color: tokens.surfaceElevated,
                        shape: BoxShape.circle,
                        border: Border.all(color: tokens.borderSubtle),
                      ),
                      child: Icon(
                        isAr
                            ? Icons.chevron_right_rounded
                            : Icons.chevron_left_rounded,
                        size: 24,
                        color: tokens.textPrimary,
                      ),
                    ),
                  ),
                  SizedBox(width: tokens.space12),
                  Expanded(
                    child: ShaabyatiPressable(
                      key: const ValueKey<String>('subcategory-search-pill'),
                      semanticLabel: strings.searchPlaceholder,
                      borderRadius: BorderRadius.circular(999),
                      minTouchTarget: false,
                      onPressed: () => context.push('/search'),
                      child: Container(
                        height: 44,
                        padding: const EdgeInsetsDirectional.fromSTEB(
                          16,
                          0,
                          14,
                          0,
                        ),
                        decoration: BoxDecoration(
                          color: tokens.surfaceElevated,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: tokens.borderSubtle),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                strings.searchPlaceholder,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 13.5,
                                  color: tokens.textMuted,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                            SizedBox(width: tokens.space8),
                            Icon(
                              Icons.search_rounded,
                              size: 20,
                              color: tokens.textMuted,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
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
                    );
                  }
                  return const _SubcategorySkeletonGrid();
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
  }) {
    final tokens = context.tokens;
    final subcategories = node.children;
    final categoryTitle = _localizedName(node, isAr);

    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        final crossAxisCount = width >= 600 ? 4 : 3;
        final childAspectRatio = width < 360 ? 0.74 : 0.78;

        return CustomScrollView(
          slivers: [
            // Horizontal Department Pills Strip
            if (rootCategories.length > 1)
              SliverToBoxAdapter(
                child: SizedBox(
                  height: 44,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: EdgeInsets.symmetric(
                      horizontal: tokens.space16,
                      vertical: 4,
                    ),
                    itemCount: rootCategories.length,
                    separatorBuilder: (_, _) => SizedBox(width: tokens.space8),
                    itemBuilder: (_, idx) {
                      final root = rootCategories[idx];
                      final isSelected = root.id == node.id;
                      return ShaabyatiPressable(
                        onPressed: () {
                          setState(() {
                            _activeCategoryId = root.id;
                            _activeCategorySlug = root.slug;
                          });
                        },
                        borderRadius: BorderRadius.circular(999),
                        minTouchTarget: false,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 7,
                          ),
                          decoration: BoxDecoration(
                            color: isSelected
                                ? tokens.brandAccentSoft
                                : tokens.surfaceElevated,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(
                              color: isSelected
                                  ? tokens.brandAccent.withValues(alpha: 0.45)
                                  : tokens.borderSubtle,
                            ),
                          ),
                          child: Center(
                            child: Text(
                              _localizedName(root, isAr),
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: isSelected
                                    ? FontWeight.w700
                                    : FontWeight.w600,
                                color: isSelected
                                    ? tokens.brandAccentText
                                    : tokens.textPrimary,
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ),

            // Elevated Hero Category Card
            SliverToBoxAdapter(
              child: Padding(
                padding: EdgeInsets.fromLTRB(
                  tokens.space16,
                  tokens.space12,
                  tokens.space16,
                  tokens.space8,
                ),
                child: Container(
                  padding: EdgeInsets.all(tokens.space16),
                  decoration: BoxDecoration(
                    color: tokens.surfaceElevated,
                    borderRadius: BorderRadius.circular(tokens.radiusLg),
                    border: Border.all(color: tokens.borderSubtle),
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
                              style: TextStyle(
                                color: tokens.textPrimary,
                                fontSize: 19,
                                fontWeight: FontWeight.w800,
                                height: 1.2,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 6,
                                  height: 6,
                                  decoration: BoxDecoration(
                                    color: tokens.brandAccent,
                                    shape: BoxShape.circle,
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    strings.subcategoriesCountLabel(
                                      subcategories.length,
                                    ),
                                    style: TextStyle(
                                      color: tokens.brandAccentText,
                                      fontSize: 13,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            if (node.isAssignable) ...[
                              const SizedBox(height: 12),
                              ShaabyatiPressable(
                                onPressed: () => context.push(
                                  '/categories/${node.slug}/all?id=${node.id}',
                                  extra: node,
                                ),
                                borderRadius: BorderRadius.circular(999),
                                minTouchTarget: false,
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 14,
                                    vertical: 7,
                                  ),
                                  decoration: BoxDecoration(
                                    color: tokens.brandAccentSoft,
                                    borderRadius: BorderRadius.circular(999),
                                    border: Border.all(
                                      color: tokens.brandAccent
                                          .withValues(alpha: 0.35),
                                    ),
                                  ),
                                  child: Text(
                                    strings.allInCategory,
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: tokens.brandAccentText,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      SizedBox(width: tokens.space12),
                      Container(
                        width: 72,
                        height: 72,
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: tokens.surfaceSubtle,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          border: Border.all(color: tokens.borderSubtle),
                        ),
                        child: CategoryImageView(
                          imageUrl:
                              node.imageUrl ?? widget.initialHomeItem?.imageUrl,
                          fallbackIcon: resolveCategoryIcon(node.iconKey),
                          size: 60,
                          iconSize: 30,
                          iconColor: tokens.brandAccentText,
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
                    padding: EdgeInsets.all(tokens.space32),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          resolveCategoryIcon(node.iconKey),
                          size: 48,
                          color: tokens.textMuted,
                        ),
                        SizedBox(height: tokens.space12),
                        Text(
                          strings.noSubcategoriesTitle,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: tokens.textPrimary,
                          ),
                        ),
                        SizedBox(height: tokens.space16),
                        ElevatedButton(
                          onPressed: () => context.push(
                            '/categories/${node.slug}/all?id=${node.id}',
                            extra: node,
                          ),
                          child: Text(strings.browseProducts),
                        ),
                      ],
                    ),
                  ),
                ),
              )
            else ...[
              // 3-Column Subcategory Visual Grid
              SliverPadding(
                padding: EdgeInsets.fromLTRB(
                  tokens.space16,
                  tokens.space12,
                  tokens.space16,
                  tokens.space12,
                ),
                sliver: SliverGrid(
                  delegate: SliverChildBuilderDelegate(
                    (context, index) {
                      final sub = subcategories[index];
                      return _SubcategoryVisualTile(
                        subcategory: sub,
                        label: _localizedName(sub, isAr),
                        onTap: () => _openSubcategory(node, sub),
                      );
                    },
                    childCount: subcategories.length,
                  ),
                  gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: crossAxisCount,
                    mainAxisSpacing: 14,
                    crossAxisSpacing: 12,
                    childAspectRatio: childAspectRatio,
                  ),
                ),
              ),

              // Best Selling Products per Subcategory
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
                      onViewAll: () => _openSubcategory(node, sub),
                    );
                  },
                  childCount: subcategories.length,
                ),
              ),
              SliverToBoxAdapter(child: SizedBox(height: tokens.space24)),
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
  final VoidCallback onViewAll;

  const _SubcategoryBestSellingSection({
    required this.parent,
    required this.subcategory,
    required this.subcategoryName,
    required this.isAr,
    required this.strings,
    required this.onViewAll,
  });

  void _showToast(BuildContext context, String message) {
    ShaabyatiToast.show(
      context,
      message: message,
      duration: const Duration(seconds: 2),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final query = CategoryProductsQuery(
      categoryId: subcategory.id,
      categorySlug: subcategory.slug,
      page: 1,
    );
    final productsAsync = ref.watch(categoryProductsProvider(query));
    final wishlistIds = ref.watch(wishlistIdsProvider);

    return productsAsync.when(
      loading: () => Padding(
        padding: EdgeInsets.fromLTRB(
          tokens.space16,
          tokens.space12,
          tokens.space16,
          tokens.space8,
        ),
        child: Shimmer.fromColors(
          enabled: !MediaQuery.disableAnimationsOf(context),
          baseColor:
              isDark ? tokens.surfaceElevated : const Color(0xFFE2E8F0),
          highlightColor:
              isDark ? tokens.surfaceSubtle : const Color(0xFFF8FAFC),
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
                          borderRadius: BorderRadius.circular(tokens.radiusLg),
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
        final items = pageData.items.take(4).toList();
        if (items.isEmpty) return const SizedBox.shrink();

        return Padding(
          padding: EdgeInsets.only(top: tokens.space16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: EdgeInsets.symmetric(horizontal: tokens.space16),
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
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: tokens.textPrimary,
                        ),
                      ),
                    ),
                    SizedBox(width: tokens.space8),
                    ShaabyatiPressable(
                      onPressed: onViewAll,
                      borderRadius: BorderRadius.circular(999),
                      minTouchTarget: false,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 6,
                        ),
                        decoration: BoxDecoration(
                          color: tokens.brandAccentSoft,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(
                            color: tokens.brandAccent.withValues(alpha: 0.35),
                          ),
                        ),
                        child: Text(
                          strings.viewAll,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: tokens.brandAccentText,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: tokens.space12),
              Padding(
                padding: EdgeInsets.symmetric(horizontal: tokens.space16),
                child: GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  itemCount: items.length,
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    mainAxisSpacing: 12,
                    crossAxisSpacing: 12,
                    childAspectRatio: 0.62,
                  ),
                  itemBuilder: (context, index) {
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
                        _showToast(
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
                        _showToast(context, strings.addedToCart);
                      },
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
  final VoidCallback onTap;

  const _SubcategoryVisualTile({
    required this.subcategory,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusMd),
      minTouchTarget: false,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.start,
        children: [
          AspectRatio(
            aspectRatio: 1,
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(tokens.radiusMd),
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: CategoryImageView(
                imageUrl: subcategory.imageUrl,
                fallbackIcon: resolveCategoryIcon(subcategory.iconKey),
                size: 72,
                iconSize: 30,
                iconColor: tokens.brandAccentText,
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: tokens.textPrimary,
                height: 1.25,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SubcategorySkeletonGrid extends StatelessWidget {
  const _SubcategorySkeletonGrid();

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final baseColor = isDark ? tokens.surfaceElevated : const Color(0xFFE2E8F0);
    final highlightColor =
        isDark ? tokens.surfaceSubtle : const Color(0xFFF8FAFC);

    return Shimmer.fromColors(
      enabled: !MediaQuery.disableAnimationsOf(context),
      baseColor: baseColor,
      highlightColor: highlightColor,
      child: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          Container(
            height: 104,
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(tokens.radiusLg),
            ),
          ),
          const SizedBox(height: 18),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: 6,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 3,
              mainAxisSpacing: 14,
              crossAxisSpacing: 12,
              childAspectRatio: 0.78,
            ),
            itemBuilder: (_, _) => Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(tokens.radiusMd),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
