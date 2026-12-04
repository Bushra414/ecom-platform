import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../home/widgets/home_empty_state.dart';
import '../models/category_models.dart';
import '../providers/category_provider.dart';
import '../widgets/category_icon_resolver.dart';
import '../widgets/category_image_view.dart';

class CategoriesScreen extends ConsumerWidget {
  const CategoriesScreen({super.key});

  String _localizedName(CategoryNode node, bool isAr) {
    if (isAr) {
      return node.nameAr.isNotEmpty ? node.nameAr : node.nameEn;
    }
    return node.nameEn.isNotEmpty ? node.nameEn : node.nameAr;
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final treeAsync = ref.watch(categoryTreeProvider);
    final searchQuery =
        ref.watch(categorySearchQueryProvider).trim().toLowerCase();
    final selectedRootId = ref.watch(selectedRootCategoryIdProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor =
        isDark ? AppColors.backgroundDark : AppColors.backgroundLight;
    final surfaceColor = isDark ? AppColors.surfaceDark : Colors.white;
    final cardColor = isDark ? AppColors.cardDark : AppColors.neutralSubtle;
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
            // Top Pill Search Bar
            Container(
              color: surfaceColor,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              child: TextField(
                onChanged: (val) =>
                    ref.read(categorySearchQueryProvider.notifier).state = val,
                decoration: InputDecoration(
                  hintText: strings.searchCategoriesPlaceholder,
                  hintStyle: TextStyle(fontSize: 13.5, color: mutedColor),
                  prefixIcon: Icon(
                    Icons.search_rounded,
                    size: 21,
                    color: mutedColor,
                  ),
                  filled: true,
                  fillColor: isDark ? AppColors.cardDark : Colors.white,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 12,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: BorderSide(color: borderColor),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: BorderSide(color: borderColor),
                  ),
                ),
              ),
            ),

            // Body: 3-Column Expandable Category Grid or Search Matches
            Expanded(
              child: treeAsync.when(
                loading: () => const Center(child: ShaabyatiLoader()),
                error: (_, _) => HomeEmptyState(
                  strings: strings,
                  onRetry: () => ref.invalidate(categoryTreeProvider),
                ),
                data: (categories) {
                  if (categories.isEmpty) {
                    return HomeEmptyState(
                      strings: strings,
                      onRetry: () => ref.invalidate(categoryTreeProvider),
                    );
                  }

                  if (searchQuery.isNotEmpty) {
                    return _SearchMatchesList(
                      categories: categories,
                      query: searchQuery,
                      isAr: isAr,
                      strings: strings,
                      titleColor: titleColor,
                      mutedColor: mutedColor,
                    );
                  }

                  final activeRoot = selectedRootId == null
                      ? null
                      : categories
                          .where((c) => c.id == selectedRootId)
                          .firstOrNull;

                  // Chunk root categories into rows of 3
                  final rows = <List<CategoryNode>>[];
                  for (var i = 0; i < categories.length; i += 3) {
                    rows.add(
                      categories.sublist(
                        i,
                        i + 3 > categories.length ? categories.length : i + 3,
                      ),
                    );
                  }

                  return ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                    itemCount: rows.length,
                    itemBuilder: (context, rowIndex) {
                      final rowItems = rows[rowIndex];
                      final rowContainsActive = activeRoot != null &&
                          rowItems.any((c) => c.id == activeRoot.id);

                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          // 3-Column Root Category Row
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              for (var col = 0; col < 3; col++) ...[
                                if (col > 0) const SizedBox(width: 10),
                                Expanded(
                                  child: col < rowItems.length
                                      ? _RootCategoryCard(
                                          node: rowItems[col],
                                          label: _localizedName(
                                              rowItems[col], isAr),
                                          isSelected: activeRoot != null &&
                                              rowItems[col].id == activeRoot.id,
                                          isDark: isDark,
                                          cardColor: cardColor,
                                          borderColor: borderColor,
                                          titleColor: titleColor,
                                          onTap: () {
                                            final tappedId = rowItems[col].id;
                                            ref
                                                .read(
                                                  selectedRootCategoryIdProvider
                                                      .notifier,
                                                )
                                                .state = activeRoot?.id ==
                                                    tappedId
                                                ? null
                                                : tappedId;
                                          },
                                        )
                                      : const SizedBox.shrink(),
                                ),
                              ],
                            ],
                          ),

                          // Inline Expanded Subcategories + "View All" under the active row
                          if (rowContainsActive) ...[
                            const SizedBox(height: 12),
                            _ExpandedSubcategoryList(
                              root: activeRoot,
                              isAr: isAr,
                              strings: strings,
                              isDark: isDark,
                              surfaceColor: surfaceColor,
                              cardColor: cardColor,
                              borderColor: borderColor,
                              titleColor: titleColor,
                              mutedColor: mutedColor,
                              localizedName: _localizedName,
                            ),
                          ],
                          const SizedBox(height: 16),
                        ],
                      );
                    },
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _RootCategoryCard extends StatelessWidget {
  final CategoryNode node;
  final String label;
  final bool isSelected;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final VoidCallback onTap;

  const _RootCategoryCard({
    required this.node,
    required this.label,
    required this.isSelected,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            AspectRatio(
              aspectRatio: 0.92,
              child: Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: isSelected
                      ? (isDark
                          ? AppColors.secondary
                          : AppColors.accentSoft.withValues(alpha: 0.55))
                      : cardColor,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: isSelected ? AppColors.accent : borderColor,
                    width: isSelected ? 1.8 : 1,
                  ),
                ),
                child: Center(
                  child: CategoryImageView(
                    imageUrl: node.imageUrl,
                    fallbackIcon: resolveCategoryIcon(node.iconKey),
                    size: 62,
                    iconSize: 34,
                    iconColor: isSelected
                        ? AppColors.accentHover
                        : (isDark ? AppColors.accent : AppColors.primary),
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 6),
            Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
                color: isSelected
                    ? (isDark ? AppColors.accent : AppColors.primary)
                    : titleColor,
                height: 1.2,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ExpandedSubcategoryList extends StatelessWidget {
  final CategoryNode root;
  final bool isAr;
  final AppStrings strings;
  final bool isDark;
  final Color surfaceColor;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;
  final String Function(CategoryNode, bool) localizedName;

  const _ExpandedSubcategoryList({
    required this.root,
    required this.isAr,
    required this.strings,
    required this.isDark,
    required this.surfaceColor,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
    required this.localizedName,
  });

  @override
  Widget build(BuildContext context) {
    final hasMoreThanFour = root.children.length > 4;
    final previewSubs =
        hasMoreThanFour ? root.children.take(3).toList() : root.children;

    return Column(
      children: [
        for (final sub in previewSubs) ...[
          Material(
            color: surfaceColor,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: BorderSide(color: borderColor),
            ),
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () {
                if (sub.children.isNotEmpty) {
                  context.push('/categories/${sub.slug}?id=${sub.id}',
                      extra: sub);
                } else {
                  context.push(
                    '/categories/${root.slug}/${sub.slug}?id=${sub.id}',
                    extra: sub,
                  );
                }
              },
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                child: Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      padding: const EdgeInsets.all(4),
                      decoration: BoxDecoration(
                        color: cardColor,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: CategoryImageView(
                        imageUrl: sub.imageUrl,
                        fallbackIcon: resolveCategoryIcon(sub.iconKey),
                        size: 36,
                        iconSize: 20,
                        iconColor: AppColors.primary,
                        borderRadius: BorderRadius.circular(6),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        localizedName(sub, isAr),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w700,
                          color: titleColor,
                        ),
                      ),
                    ),
                    Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: mutedColor,
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(height: 8),
        ],

        // View All row -> Navigates to MainCategoryScreen (only when > 4 subcategories)
        if (hasMoreThanFour)
          Material(
          color: isDark ? AppColors.cardDark : AppColors.neutralSubtle,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: BorderSide(color: borderColor),
          ),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => context.push(
              '/categories/${root.slug}?id=${root.id}',
              extra: root,
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: AppColors.primary.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(
                      Icons.menu_rounded,
                      size: 22,
                      color: isDark ? AppColors.accent : AppColors.primary,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      strings.allInCategory,
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w800,
                        color: titleColor,
                      ),
                    ),
                  ),
                  Icon(
                    Icons.chevron_right_rounded,
                    size: 20,
                    color: mutedColor,
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class _SearchMatchesList extends StatelessWidget {
  final List<CategoryNode> categories;
  final String query;
  final bool isAr;
  final AppStrings strings;
  final Color titleColor;
  final Color mutedColor;

  const _SearchMatchesList({
    required this.categories,
    required this.query,
    required this.isAr,
    required this.strings,
    required this.titleColor,
    required this.mutedColor,
  });

  @override
  Widget build(BuildContext context) {
    final matches = <({CategoryNode root, CategoryNode? sub})>[];
    for (final root in categories) {
      if (root.nameAr.toLowerCase().contains(query) ||
          root.nameEn.toLowerCase().contains(query)) {
        matches.add((root: root, sub: null));
      }
      for (final sub in root.children) {
        if (sub.nameAr.toLowerCase().contains(query) ||
            sub.nameEn.toLowerCase().contains(query)) {
          matches.add((root: root, sub: sub));
        }
      }
    }

    if (matches.isEmpty) {
      return Center(
        child: Text(
          strings.noMatchingCategories,
          style: TextStyle(fontSize: 14, color: mutedColor),
        ),
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: matches.length,
      separatorBuilder: (_, _) => const SizedBox(height: 8),
      itemBuilder: (context, index) {
        final item = matches[index];
        final target = item.sub ?? item.root;
        return ListTile(
          leading: CategoryImageView(
            imageUrl: target.imageUrl,
            fallbackIcon: resolveCategoryIcon(target.iconKey),
            size: 36,
            iconSize: 22,
            iconColor: AppColors.accentHover,
            borderRadius: BorderRadius.circular(8),
          ),
          title: Text(
            isAr ? target.nameAr : target.nameEn,
            style: TextStyle(fontWeight: FontWeight.w700, color: titleColor),
          ),
          subtitle: item.sub != null
              ? Text(
                  isAr ? item.root.nameAr : item.root.nameEn,
                  style: TextStyle(fontSize: 12, color: mutedColor),
                )
              : null,
          trailing: Icon(Icons.chevron_right_rounded, color: mutedColor),
          onTap: () {
            if (item.sub != null) {
              context.push(
                '/categories/${item.root.slug}/${item.sub!.slug}?id=${item.sub!.id}',
                extra: item.sub,
              );
            } else {
              context.push(
                '/categories/${item.root.slug}?id=${item.root.id}',
                extra: item.root,
              );
            }
          },
        );
      },
    );
  }
}
