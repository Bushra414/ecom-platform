import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../models/home_models.dart';
import 'section_header.dart';

class CommercialDistrictsSection extends StatelessWidget {
  final AppStrings strings;
  final bool isAr;
  final List<CommercialDistrict> districts;
  final ValueChanged<CommercialDistrict> onDistrictTap;
  final VoidCallback onViewAllTap;

  const CommercialDistrictsSection({
    super.key,
    required this.strings,
    required this.isAr,
    required this.districts,
    required this.onDistrictTap,
    required this.onViewAllTap,
  });

  @override
  Widget build(BuildContext context) {
    if (districts.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: strings.exploreDistrictsTitle,
          subtitle: strings.exploreDistrictsSubtitle,
          actionLabel: strings.viewAll,
          onActionTap: onViewAllTap,
          leadingIcon: Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: context.tokens.brandAccentSoft,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: context.tokens.brandAccent.withValues(alpha: 0.3),
              ),
            ),
            child: Icon(
              Icons.storefront_outlined,
              size: 18,
              color: context.tokens.brandAccentText,
            ),
          ),
        ),
        SizedBox(
          height: 176,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: districts.length,
            separatorBuilder: (_, _) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final district = districts[index];
              return _DistrictCard(
                district: district,
                isAr: isAr,
                strings: strings,
                index: index,
                onTap: () => onDistrictTap(district),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _DistrictCard extends StatelessWidget {
  final CommercialDistrict district;
  final bool isAr;
  final AppStrings strings;
  final int index;
  final VoidCallback onTap;

  const _DistrictCard({
    required this.district,
    required this.isAr,
    required this.strings,
    required this.index,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    // Distinct deep architectural palettes per market when no photo URL is provided
    const fallbackPalettes = [
      [Color(0xFF091426), Color(0xFF1A3154)],
      [Color(0xFF12233F), Color(0xFF233B63)],
      [Color(0xFF0D1B2E), Color(0xFF1E3A5F)],
      [Color(0xFF16243D), Color(0xFF283E66)],
    ];
    final palette = fallbackPalettes[index % fallbackPalettes.length];

    final districtName = isAr ? district.nameAr : district.nameEn;
    final cityName = isAr ? district.cityAr : district.cityEn;
    final storesPart =
        district.storesCount != null && district.storesCount! > 0
            ? ', ${strings.storesCountLabel(district.storesCount!)}'
            : '';

    return ShaabyatiPressable(
      semanticLabel: '$districtName, $cityName$storesPart',
      excludeChildSemantics: true,
      borderRadius: BorderRadius.circular(16),
      pressScale: 0.985,
      onPressed: onTap,
      child: SizedBox(
        width: 264,
        child: Container(
          decoration: BoxDecoration(
            color: palette[0],
            borderRadius: BorderRadius.circular(16),
          ),
          clipBehavior: Clip.antiAlias,
          child: Stack(
            fit: StackFit.expand,
            children: [
              // District photography or subtle architectural motif
              SmartNetworkImage(
                imageUrl: district.imageUrl,
                fit: BoxFit.cover,
                fallback: _DistrictBackdrop(
                  colors: palette,
                  index: index,
                ),
              ),

              // Readability scrim
              Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      AppColors.primary.withValues(alpha: 0.25),
                      AppColors.primary.withValues(alpha: 0.88),
                    ],
                  ),
                ),
              ),

              // Card Content
              Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    // Top Row: Location Pin + Optional Real Stores Count
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Flexible(
                          child: Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.45),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.location_on_rounded,
                                  size: 12,
                                  color: AppColors.accent,
                                ),
                                const SizedBox(width: 4),
                                Flexible(
                                  child: Text(
                                    isAr ? district.cityAr : district.cityEn,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (district.storesCount != null &&
                            district.storesCount! > 0) ...[
                          const SizedBox(width: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.accent,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              strings.storesCountLabel(district.storesCount!),
                              style: const TextStyle(
                                color: AppColors.primary,
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),

                    // Bottom Info: Bilingual Name + Categories + Navigation Affordance
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                isAr ? district.nameAr : district.nameEn,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 16.5,
                                  fontWeight: FontWeight.w800,
                                  height: 1.2,
                                ),
                              ),
                              Text(
                                isAr ? district.nameEn : district.nameAr,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: Colors.white.withValues(alpha: 0.72),
                                  fontSize: 11,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                isAr
                                    ? district.categoriesSummaryAr
                                    : district.categoriesSummaryEn,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: AppColors.accent.withValues(alpha: 0.95),
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Container(
                          width: 32,
                          height: 32,
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.16),
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: Colors.white.withValues(alpha: 0.28),
                            ),
                          ),
                          child: const Icon(
                            Icons.arrow_forward_rounded,
                            size: 16,
                            color: Colors.white,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DistrictBackdrop extends StatelessWidget {
  final List<Color> colors;
  final int index;

  const _DistrictBackdrop({required this.colors, required this.index});

  @override
  Widget build(BuildContext context) {
    const icons = [
      Icons.apartment_rounded,
      Icons.store_mall_directory_rounded,
      Icons.laptop_mac_rounded,
      Icons.local_mall_rounded,
    ];
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: AlignmentDirectional.topStart,
          end: AlignmentDirectional.bottomEnd,
          colors: colors,
        ),
      ),
      child: Stack(
        children: [
          PositionedDirectional(
            end: 12,
            top: 26,
            child: Icon(
              icons[index % icons.length],
              size: 78,
              color: Colors.white.withValues(alpha: 0.1),
            ),
          ),
        ],
      ),
    );
  }
}
