import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../models/home_models.dart';
import '../providers/home_provider.dart';

Future<void> showLocationPickerSheet({
  required BuildContext context,
  required AppStrings strings,
  required bool isAr,
  required DeliveryLocation currentLocation,
  required ValueChanged<DeliveryLocation> onSelect,
}) {
  return showModalBottomSheet<void>(
    context: context,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (ctx) {
      return SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppColors.borderLight,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                strings.selectLocationTitle,
                style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                strings.selectLocationSubtitle,
                style: const TextStyle(
                  fontSize: 12.5,
                  color: AppColors.textMutedLight,
                ),
              ),
              const SizedBox(height: 12),
              Consumer(
                builder: (context, ref, _) {
                  final locations =
                      ref.watch(availableDeliveryLocationsProvider);
                  if (locations.isEmpty) {
                    return Padding(
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      child: Text(
                        strings.emptyFeedTitle,
                        style: const TextStyle(
                          fontSize: 13,
                          color: AppColors.textMutedLight,
                        ),
                      ),
                    );
                  }
                  return Column(
                    mainAxisSize: MainAxisSize.min,
                    children: locations.map((loc) {
                      final isSelected = loc.id == currentLocation.id;
                      return ListTile(
                        contentPadding:
                            const EdgeInsets.symmetric(horizontal: 8),
                        leading: Icon(
                          isSelected
                              ? Icons.radio_button_checked_rounded
                              : Icons.radio_button_off_rounded,
                          color: isSelected
                              ? AppColors.accent
                              : AppColors.textMutedLight,
                        ),
                        title: Text(
                          loc.displayLabel(isAr),
                          style: TextStyle(
                            fontWeight:
                                isSelected ? FontWeight.w700 : FontWeight.w500,
                          ),
                        ),
                        onTap: () {
                          onSelect(loc);
                          Navigator.pop(ctx);
                        },
                      );
                    }).toList(),
                  );
                },
              ),
            ],
          ),
        ),
      );
    },
  );
}

Future<void> showSearchModalSheet({
  required BuildContext context,
  required AppStrings strings,
  required bool isAr,
  required List<CommercialDistrict> districts,
}) {
  final recent = isAr
      ? ['سامسونج A55', 'لاب توب لينوفو', 'شاشة تورنيدو 43']
      : ['Samsung A55', 'Lenovo Laptop', 'Tornado 43 TV'];
  final trending = isAr
      ? ['شارع عبد العزيز', 'بلايستيشن 5', 'سماعة أنكر', 'مول البستان']
      : ['Abdel Aziz St.', 'PlayStation 5', 'Anker Earbuds', 'El-Bustan Mall'];

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (ctx) {
      return DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.72,
        maxChildSize: 0.92,
        minChildSize: 0.5,
        builder: (_, scrollController) {
          return Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
            child: ListView(
              controller: scrollController,
              children: [
                Center(
                  child: Container(
                    width: 36,
                    height: 4,
                    decoration: BoxDecoration(
                      color: AppColors.borderLight,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                TextField(
                  autofocus: true,
                  decoration: InputDecoration(
                    hintText: strings.searchPlaceholder,
                    prefixIcon: const Icon(Icons.search_rounded),
                  ),
                ),
                const SizedBox(height: 18),
                Text(
                  strings.recentSearches,
                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: recent
                      .map(
                        (q) => ActionChip(
                          avatar: const Icon(Icons.history_rounded, size: 16),
                          label: Text(q, style: const TextStyle(fontSize: 12)),
                          onPressed: () => Navigator.pop(ctx),
                        ),
                      )
                      .toList(),
                ),
                const SizedBox(height: 18),
                Text(
                  strings.trendingSearches,
                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: trending
                      .map(
                        (q) => ActionChip(
                          avatar: const Icon(
                            Icons.trending_up_rounded,
                            size: 16,
                            color: AppColors.accentHover,
                          ),
                          label: Text(q, style: const TextStyle(fontSize: 12)),
                          onPressed: () => Navigator.pop(ctx),
                        ),
                      )
                      .toList(),
                ),
                if (districts.isNotEmpty) ...[
                  const SizedBox(height: 18),
                  Text(
                    strings.searchByDistrict,
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 8),
                  ...districts.map(
                    (d) => ListTile(
                      dense: true,
                      leading: const Icon(
                        Icons.storefront_rounded,
                        color: AppColors.accentHover,
                      ),
                      title: Text(isAr ? d.nameAr : d.nameEn),
                      subtitle: Text(
                        isAr ? d.categoriesSummaryAr : d.categoriesSummaryEn,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      onTap: () => Navigator.pop(ctx),
                    ),
                  ),
                ],
              ],
            ),
          );
        },
      );
    },
  );
}

Future<void> showCompareOffersSheet({
  required BuildContext context,
  required AppStrings strings,
  required bool isAr,
  required OfferComparisonItem item,
  required VoidCallback onAddToCart,
}) {
  String formatEgp(double value) {
    final str = value.round().toString();
    final buffer = StringBuffer();
    for (int i = 0; i < str.length; i++) {
      final posFromEnd = str.length - i;
      buffer.write(str[i]);
      if (posFromEnd > 1 && posFromEnd % 3 == 1) buffer.write(',');
    }
    return '${buffer.toString()} ${strings.egpCurrency}';
  }

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (ctx) {
      return SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppColors.borderLight,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isAr ? item.nameAr : item.nameEn,
                style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
              ),
              Text(
                item.model,
                style: const TextStyle(
                  fontSize: 12.5,
                  color: AppColors.textMutedLight,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                strings.availableStoreOffers,
                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              ...List.generate(item.offers.length, (i) {
                final offer = item.offers[i];
                final isBest = i == 0;
                return Container(
                  margin: const EdgeInsets.only(bottom: 10),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: isBest ? AppColors.success : AppColors.borderLight,
                      width: isBest ? 1.5 : 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Flexible(
                                  child: Text(
                                    offer.storeName,
                                    style: const TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                                if (isBest) ...[
                                  const SizedBox(width: 6),
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 2,
                                    ),
                                    decoration: BoxDecoration(
                                      color: AppColors.success.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      strings.bestPriceBadge,
                                      style: const TextStyle(
                                        fontSize: 10,
                                        fontWeight: FontWeight.w800,
                                        color: AppColors.success,
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${isAr ? offer.districtAr : offer.districtEn} · ${isAr ? (offer.warrantyAr ?? '') : (offer.warrantyEn ?? '')}',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: AppColors.textMutedLight,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 10),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            formatEgp(offer.price),
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                              color: AppColors.accentHover,
                            ),
                          ),
                          const SizedBox(height: 4),
                          SizedBox(
                            height: 30,
                            child: ElevatedButton(
                              onPressed: () {
                                onAddToCart();
                                Navigator.pop(ctx);
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.primary,
                                foregroundColor: Colors.white,
                                minimumSize: const Size(86, 30),
                                padding: const EdgeInsets.symmetric(horizontal: 10),
                                textStyle: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              child: Text(strings.visitOrOrder),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                );
              }),
            ],
          ),
        ),
      );
    },
  );
}
