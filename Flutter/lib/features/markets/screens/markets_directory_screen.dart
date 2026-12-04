import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../../home/widgets/home_empty_state.dart';
import '../data/market_repository.dart';

class MarketsDirectoryScreen extends ConsumerStatefulWidget {
  const MarketsDirectoryScreen({super.key});

  @override
  ConsumerState<MarketsDirectoryScreen> createState() =>
      _MarketsDirectoryScreenState();
}

class _MarketsDirectoryScreenState
    extends ConsumerState<MarketsDirectoryScreen> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final marketsAsync = ref.watch(marketsListProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      appBar: AppBar(title: Text(strings.marketsDirectoryTitle)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: TextField(
              onChanged: (v) => setState(() => _query = v.trim().toLowerCase()),
              decoration: InputDecoration(
                hintText: strings.searchMarketsPlaceholder,
                prefixIcon: const Icon(Icons.search_rounded, size: 20),
                isDense: true,
              ),
            ),
          ),
          Expanded(
            child: marketsAsync.when(
              loading: () => const Center(child: ShaabyatiLoader()),
              error: (_, _) => HomeEmptyState(
                strings: strings,
                onRetry: () => ref.invalidate(marketsListProvider),
              ),
              data: (markets) {
                final filtered = _query.isEmpty
                    ? markets
                    : markets
                        .where((m) =>
                            m.nameAr.toLowerCase().contains(_query) ||
                            m.nameEn.toLowerCase().contains(_query) ||
                            m.cityAr.toLowerCase().contains(_query) ||
                            m.cityEn.toLowerCase().contains(_query))
                        .toList();

                if (filtered.isEmpty) {
                  return Center(
                    child: Text(
                      strings.noSearchResults,
                      style: TextStyle(color: mutedColor),
                    ),
                  );
                }

                return GridView.builder(
                  padding: const EdgeInsets.all(16),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    mainAxisSpacing: 12,
                    crossAxisSpacing: 12,
                    childAspectRatio: 0.80,
                  ),
                  itemCount: filtered.length,
                  itemBuilder: (_, index) {
                    final market = filtered[index];
                    return Material(
                      color: cardColor,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                        side: BorderSide(color: borderColor),
                      ),
                      clipBehavior: Clip.antiAlias,
                      child: InkWell(
                        onTap: () => context.push(
                          '/markets/${market.slug}',
                          extra: market,
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              flex: 6,
                              child: Stack(
                                fit: StackFit.expand,
                                children: [
                                  SmartNetworkImage(
                                    imageUrl: market.imageUrl,
                                    fit: BoxFit.cover,
                                    fallback: Container(
                                      color: AppColors.primary,
                                      alignment: Alignment.center,
                                      child: const Icon(
                                        Icons.storefront_rounded,
                                        color: AppColors.accent,
                                        size: 34,
                                      ),
                                    ),
                                  ),
                                  Positioned.fill(
                                    child: DecoratedBox(
                                      decoration: BoxDecoration(
                                        gradient: LinearGradient(
                                          begin: Alignment.topCenter,
                                          end: Alignment.bottomCenter,
                                          colors: [
                                            Colors.black.withValues(alpha: 0.08),
                                            Colors.black.withValues(alpha: 0.45),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ),
                                  Positioned(
                                    top: 8,
                                    left: 8,
                                    right: 8,
                                    child: Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.spaceBetween,
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 7,
                                            vertical: 3,
                                          ),
                                          decoration: BoxDecoration(
                                            color: Colors.white
                                                .withValues(alpha: 0.92),
                                            borderRadius:
                                                BorderRadius.circular(20),
                                          ),
                                          child: Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              const Icon(
                                                Icons.location_on_rounded,
                                                size: 11,
                                                color: AppColors.accentHover,
                                              ),
                                              const SizedBox(width: 2),
                                              Text(
                                                isAr
                                                    ? market.cityAr
                                                    : market.cityEn,
                                                style: const TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.w700,
                                                  color: AppColors.primary,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        if (market.storesCount != null &&
                                            market.storesCount! > 0)
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 7,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              color: AppColors.primary
                                                  .withValues(alpha: 0.85),
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                            ),
                                            child: Text(
                                              strings.storesCountLabel(
                                                  market.storesCount!),
                                              style: const TextStyle(
                                                fontSize: 9.5,
                                                fontWeight: FontWeight.w700,
                                                color: Colors.white,
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Expanded(
                              flex: 4,
                              child: Padding(
                                padding: const EdgeInsets.all(10),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      isAr ? market.nameAr : market.nameEn,
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.w800,
                                        color: titleColor,
                                        height: 1.2,
                                      ),
                                    ),
                                    Text(
                                      isAr
                                          ? market.categoriesSummaryAr
                                          : market.categoriesSummaryEn,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: mutedColor,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
