import 'package:flutter/material.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../models/home_models.dart';

class PromoBannerCarousel extends StatefulWidget {
  final List<PromoBanner> banners;
  final bool isAr;
  final ValueChanged<PromoBanner> onBannerTap;

  const PromoBannerCarousel({
    super.key,
    required this.banners,
    required this.isAr,
    required this.onBannerTap,
  });

  @override
  State<PromoBannerCarousel> createState() => _PromoBannerCarouselState();
}

class _PromoBannerCarouselState extends State<PromoBannerCarousel> {
  final PageController _controller = PageController(viewportFraction: 0.92);
  int _activeIndex = 0;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (widget.banners.isEmpty) return const SizedBox.shrink();

    final scaledTitle = MediaQuery.textScalerOf(context).scale(16.0);
    final bannerHeight = 148.0 + (scaledTitle - 16.0).clamp(0.0, 24.0) * 2.5;

    return Column(
      children: [
        SizedBox(
          height: bannerHeight,
          child: PageView.builder(
            controller: _controller,
            itemCount: widget.banners.length,
            onPageChanged: (index) => setState(() => _activeIndex = index),
            itemBuilder: (context, index) {
              final banner = widget.banners[index];
              final isAlternate = index.isOdd;
              final title = widget.isAr ? banner.titleAr : banner.titleEn;
              final subtitle = widget.isAr ? banner.subtitleAr : banner.subtitleEn;
              final cta = widget.isAr ? banner.ctaAr : banner.ctaEn;

              return Padding(
                padding: const EdgeInsetsDirectional.only(end: 10),
                child: ShaabyatiPressable(
                  semanticLabel: '$title. $subtitle. $cta',
                  excludeChildSemantics: true,
                  borderRadius: BorderRadius.circular(20),
                  pressScale: 0.985,
                  onPressed: () => widget.onBannerTap(banner),
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(20),
                      color: isAlternate
                          ? AppColors.secondary
                          : AppColors.primary,
                      border: Border.all(
                        color: context.tokens.borderSubtle.withValues(alpha: 0.5),
                      ),
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: Stack(
                      children: [
                        // Subtle geometric accent arc on trailing edge
                        PositionedDirectional(
                          end: -28,
                          bottom: -28,
                          child: Container(
                            width: 130,
                            height: 130,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: AppColors.accent.withValues(alpha: 0.14),
                            ),
                          ),
                        ),
                        PositionedDirectional(
                          end: 18,
                          top: 18,
                          child: Icon(
                            isAlternate
                                ? Icons.storefront_rounded
                                : Icons.local_offer_rounded,
                            size: 64,
                            color: AppColors.accent.withValues(alpha: 0.22),
                          ),
                        ),

                        // Content
                        Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              if ((widget.isAr ? banner.tagAr : banner.tagEn)
                                  .isNotEmpty)
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.accent,
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Text(
                                    widget.isAr ? banner.tagAr : banner.tagEn,
                                    style: const TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w800,
                                      color: AppColors.primary,
                                    ),
                                  ),
                                ),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    widget.isAr ? banner.titleAr : banner.titleEn,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 16,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    widget.isAr
                                        ? banner.subtitleAr
                                        : banner.subtitleEn,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white.withValues(alpha: 0.8),
                                      fontSize: 11.5,
                                      height: 1.3,
                                    ),
                                  ),
                                ],
                              ),
                              Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    widget.isAr ? banner.ctaAr : banner.ctaEn,
                                    style: const TextStyle(
                                      color: AppColors.accent,
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(width: 4),
                                  const Icon(
                                    Icons.arrow_forward_rounded,
                                    size: 14,
                                    color: AppColors.accent,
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
            },
          ),
        ),
        if (widget.banners.length > 1) ...[
          const SizedBox(height: 10),
          Semantics(
            label: widget.isAr
                ? 'شريحة ${_activeIndex + 1} من ${widget.banners.length}'
                : 'Slide ${_activeIndex + 1} of ${widget.banners.length}',
            excludeSemantics: true,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(widget.banners.length, (i) {
                final isSelected = i == _activeIndex;
                final reduceMotion = MediaQuery.disableAnimationsOf(context);
                return AnimatedContainer(
                  duration: reduceMotion
                      ? Duration.zero
                      : context.tokens.durationStandard,
                  margin: const EdgeInsets.symmetric(horizontal: 3),
                  width: isSelected ? 20 : 6,
                  height: 6,
                  decoration: BoxDecoration(
                    color: isSelected
                        ? context.tokens.brandAccent
                        : context.tokens.textMuted.withValues(alpha: 0.3),
                    borderRadius: BorderRadius.circular(3),
                  ),
                );
              }),
            ),
          ),
        ],
      ],
    );
  }
}
