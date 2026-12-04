import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../models/home_models.dart';
import 'section_header.dart';

class CompareOffersSection extends StatelessWidget {
  final AppStrings strings;
  final bool isAr;
  final List<OfferComparisonItem> items;
  final ValueChanged<OfferComparisonItem> onCompareTap;

  const CompareOffersSection({
    super.key,
    required this.strings,
    required this.isAr,
    required this.items,
    required this.onCompareTap,
  });

  String _formatEgp(double value) {
    final intVal = value.round();
    final str = intVal.toString();
    final buffer = StringBuffer();
    for (int i = 0; i < str.length; i++) {
      final posFromEnd = str.length - i;
      buffer.write(str[i]);
      if (posFromEnd > 1 && posFromEnd % 3 == 1) {
        buffer.write(',');
      }
    }
    return '${buffer.toString()} ${strings.egpCurrency}';
  }

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) return const SizedBox.shrink();

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor = isDark ? AppColors.textMutedDark : AppColors.textMutedLight;
    final subtleBg = isDark ? AppColors.surfaceDark : AppColors.neutralSubtle;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: strings.compareOffersTitle,
          subtitle: strings.compareOffersSubtitle,
          leadingIcon: Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: isDark ? 0.5 : 0.08),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(
              Icons.compare_arrows_rounded,
              size: 18,
              color: isDark ? AppColors.accent : AppColors.primary,
            ),
          ),
        ),
        ListView.separated(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16),
          itemCount: items.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (context, index) {
            final item = items[index];
            return Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: borderColor, width: 1),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Product Thumbnail
                      Container(
                        width: 68,
                        height: 68,
                        decoration: BoxDecoration(
                          color: subtleBg,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: SmartNetworkImage(
                          imageUrl: item.imageUrl,
                          fit: BoxFit.contain,
                          fallback: Icon(
                            item.brand.toLowerCase().contains('asus')
                                ? Icons.laptop_mac_rounded
                                : Icons.smartphone_rounded,
                            size: 32,
                            color: mutedColor,
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),

                      // Product Info & Lowest Price
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isAr ? item.nameAr : item.nameEn,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 14.5,
                                fontWeight: FontWeight.w800,
                                color: titleColor,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              item.model,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(fontSize: 11.5, color: mutedColor),
                            ),
                            const SizedBox(height: 6),
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 7,
                                    vertical: 3,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.accent.withValues(alpha: 0.16),
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: Text(
                                    strings.offersCountLabel(item.offersCount),
                                    style: const TextStyle(
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w800,
                                      color: AppColors.accentHover,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Icon(
                                  Icons.location_on_outlined,
                                  size: 13,
                                  color: mutedColor,
                                ),
                                const SizedBox(width: 2),
                                Flexible(
                                  child: Text(
                                    isAr
                                        ? item.primaryDistrictAr
                                        : item.primaryDistrictEn,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 11,
                                      color: mutedColor,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),

                  // Store Price Mini-Comparison Strip (top 3 offers)
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: subtleBg,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Column(
                      children: List.generate(
                        item.offers.take(3).length,
                        (i) {
                          final offer = item.offers[i];
                          final isLowest = i == 0;
                          return Padding(
                            padding: EdgeInsets.only(top: i == 0 ? 0 : 6),
                            child: Row(
                              children: [
                                Icon(
                                  Icons.store_outlined,
                                  size: 14,
                                  color: isLowest
                                      ? AppColors.success
                                      : mutedColor,
                                ),
                                const SizedBox(width: 6),
                                Expanded(
                                  child: Text(
                                    '${offer.storeName} · ${isAr ? offer.districtAr : offer.districtEn}',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: isLowest
                                          ? FontWeight.w700
                                          : FontWeight.w500,
                                      color: titleColor,
                                    ),
                                  ),
                                ),
                                Text(
                                  _formatEgp(offer.price),
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                    color: isLowest
                                        ? AppColors.success
                                        : titleColor,
                                  ),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),

                  // Bottom CTA Row
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            strings.lowestPriceLabel,
                            style: TextStyle(fontSize: 10.5, color: mutedColor),
                          ),
                          Text(
                            _formatEgp(item.lowestPrice),
                            style: const TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w800,
                              color: AppColors.accentHover,
                            ),
                          ),
                        ],
                      ),
                      ElevatedButton.icon(
                        onPressed: () => onCompareTap(item),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          minimumSize: const Size(140, 40),
                          padding: const EdgeInsets.symmetric(horizontal: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                          textStyle: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        icon: const Icon(
                          Icons.compare_arrows_rounded,
                          size: 16,
                          color: AppColors.accent,
                        ),
                        label: Text(strings.compareOffersCta),
                      ),
                    ],
                  ),
                ],
              ),
            );
          },
        ),
      ],
    );
  }
}
