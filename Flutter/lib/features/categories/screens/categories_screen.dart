import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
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

    final tokens = context.tokens;
    final bgColor = tokens.surfaceCanvas;
    final surfaceColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final titleColor = tokens.textPrimary;
    final mutedColor = tokens.textMuted;

    return Material(
      color: bgColor,
      child: SafeArea(
        bottom: false,
        child: Column(
          children: [
            // Top Pill Search Bar
            Padding(
              padding: EdgeInsets.fromLTRB(
                tokens.space16,
                tokens.space12,
                tokens.space16,
                tokens.space8,
              ),
              child: TextField(
                key: const ValueKey<String>('categories-search-input'),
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
                  fillColor: surfaceColor,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(999),
                    borderSide: BorderSide(color: borderColor),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(999),
                    borderSide: BorderSide(color: borderColor),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(999),
                    borderSide: BorderSide(color: tokens.brandAccent, width: 1.5),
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
                                                rowItems[col].id ==
                                                    activeRoot.id,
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
  final VoidCallback onTap;

  const _RootCategoryCard({
    required this.node,
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final reduceMotion = MediaQuery.disableAnimationsOf(context);

    return ShaabyatiPressable(
      key: ValueKey<String>('category-root-${node.slug}'),
      semanticLabel: label,
      selected: isSelected,
      excludeChildSemantics: true,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      onPressed: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AspectRatio(
            aspectRatio: 1.0,
            child: AnimatedContainer(
              duration:
                  reduceMotion ? Duration.zero : tokens.durationStandard,
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(tokens.radiusLg),
                border: Border.all(
                  color: isSelected ? tokens.brandAccent : tokens.borderSubtle,
                  width: isSelected ? 1.6 : 1,
                ),
              ),
              child: Center(
                child: Container(
                  width: 46,
                  height: 46,
                  padding: node.imageUrl != null
                      ? const EdgeInsets.all(6)
                      : EdgeInsets.zero,
                  decoration: BoxDecoration(
                    color: isSelected
                        ? tokens.brandAccentSoft
                        : tokens.surfaceSubtle,
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                  ),
                  child: Center(
                    child: CategoryImageView(
                      imageUrl: node.imageUrl,
                      fallbackIcon: resolveCategoryIcon(node.iconKey),
                      size: 32,
                      iconSize: 22,
                      iconColor: isSelected
                          ? tokens.brandAccentText
                          : tokens.textPrimary,
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            label,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
              color: isSelected ? tokens.brandAccentText : tokens.textPrimary,
              height: 1.2,
            ),
          ),
        ],
      ),
    );
  }
}

class _ExpandedSubcategoryList extends StatelessWidget {
  final CategoryNode root;
  final bool isAr;
  final AppStrings strings;
  final String Function(CategoryNode, bool) localizedName;

  const _ExpandedSubcategoryList({
    required this.root,
    required this.isAr,
    required this.strings,
    required this.localizedName,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final hasMoreThanFour = root.children.length > 4;
    final previewSubs =
        hasMoreThanFour ? root.children.take(3).toList() : root.children;

    return Container(
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          Container(
            height: 2,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  tokens.brandAccent.withValues(alpha: 0.75),
                  tokens.brandAccent.withValues(alpha: 0.0),
                ],
              ),
            ),
          ),
          for (var i = 0; i < previewSubs.length; i++) ...[
            if (i > 0) Divider(height: 1, color: tokens.borderSubtle),
            _SubcategoryRow(
              sub: previewSubs[i],
              label: localizedName(previewSubs[i], isAr),
              onTap: () {
                final sub = previewSubs[i];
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
            ),
          ],

          // View All row -> Navigates to MainCategoryScreen (only when > 4 subcategories)
          if (hasMoreThanFour) ...[
            if (previewSubs.isNotEmpty)
              Divider(height: 1, color: tokens.borderSubtle),
            ShaabyatiPressable(
              key: ValueKey<String>('category-view-all-${root.slug}'),
              semanticLabel: strings.allInCategory,
              excludeChildSemantics: true,
              onPressed: () => context.push(
                '/categories/${root.slug}?id=${root.id}',
                extra: root,
              ),
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: tokens.brandAccentSoft,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: tokens.brandAccent.withValues(alpha: 0.35),
                        ),
                      ),
                      child: Icon(
                        Icons.menu_rounded,
                        size: 19,
                        color: tokens.brandAccentText,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        strings.allInCategory,
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: tokens.brandAccentText,
                        ),
                      ),
                    ),
                    Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: tokens.brandAccentText,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _SubcategoryRow extends StatelessWidget {
  final CategoryNode sub;
  final String label;
  final VoidCallback onTap;

  const _SubcategoryRow({
    required this.sub,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return ShaabyatiPressable(
      key: ValueKey<String>('category-sub-${sub.slug}'),
      semanticLabel: label,
      excludeChildSemantics: true,
      onPressed: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: tokens.surfaceSubtle,
                borderRadius: BorderRadius.circular(10),
              ),
              child: CategoryImageView(
                imageUrl: sub.imageUrl,
                fallbackIcon: resolveCategoryIcon(sub.iconKey),
                size: 28,
                iconSize: 18,
                iconColor: tokens.textPrimary,
                borderRadius: BorderRadius.circular(6),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
            ),
            Icon(
              Icons.chevron_right_rounded,
              size: 20,
              color: tokens.textMuted,
            ),
          ],
        ),
      ),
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
            iconColor: context.tokens.brandAccentText,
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
