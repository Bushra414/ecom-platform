import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';
import '../../home/widgets/home_empty_state.dart';
import '../../home/widgets/product_card.dart';
import '../models/product_detail_models.dart';
import '../providers/product_detail_provider.dart';

class ProductDetailScreen extends ConsumerStatefulWidget {
  final String slug;
  final ProductItem? seedItem;

  const ProductDetailScreen({
    super.key,
    required this.slug,
    this.seedItem,
  });

  @override
  ConsumerState<ProductDetailScreen> createState() =>
      _ProductDetailScreenState();
}

class _ProductDetailScreenState extends ConsumerState<ProductDetailScreen> {
  final PageController _galleryController = PageController();
  int _galleryIndex = 0;
  Map<String, dynamic>? _selectedColor;
  String? _selectedVariantId;

  Color? _parseHexColor(String? hex) {
    if (hex == null || hex.isEmpty) return null;
    final clean = hex.replaceAll('#', '').trim();
    if (clean.length == 6) {
      final value = int.tryParse('FF$clean', radix: 16);
      return value != null ? Color(value) : null;
    }
    return null;
  }

  @override
  void dispose() {
    _galleryController.dispose();
    super.dispose();
  }

  String _formatEgp(double value, AppStrings strings) {
    final str = value.round().toString();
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

  void _showSnack(String message) {
    ShaabyatiToast.show(
      context,
      message: message,
      duration: const Duration(seconds: 2),
    );
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final isAr = locale.languageCode == 'ar';
    final strings = AppStrings(isAr);
    final args = (slug: widget.slug, seed: widget.seedItem);
    final detailAsync = ref.watch(productDetailProvider(args));
    final selectedOfferIdx =
        ref.watch(selectedOfferIndexProvider(widget.slug));
    final quantity = ref.watch(productQuantityProvider(widget.slug));
    final wishlistIds = ref.watch(wishlistIdsProvider);

    final tokens = context.tokens;
    final bgColor = tokens.surfaceCanvas;
    final cardColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final titleColor = tokens.textPrimary;
    final mutedColor = tokens.textMuted;
    final subtleBg = tokens.surfaceSubtle;

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: bgColor,
        leading: IconButton(
          tooltip: MaterialLocalizations.of(context).backButtonTooltip,
          constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
          padding: EdgeInsets.zero,
          onPressed: () => context.pop(),
          icon: Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: cardColor,
              shape: BoxShape.circle,
              border: Border.all(color: borderColor),
            ),
            child: Icon(
              Icons.chevron_left_rounded,
              size: 22,
              color: titleColor,
            ),
          ),
        ),
        title: Text(strings.productDetailsTitle),
        actions: [
          detailAsync.maybeWhen(
            data: (product) {
              final isFav = wishlistIds.contains(product.id);
              return IconButton(
                tooltip: isAr
                    ? (isFav ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة')
                    : (isFav ? 'Remove from wishlist' : 'Add to wishlist'),
                constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
                padding: EdgeInsets.zero,
                onPressed: () {
                  final added = ref
                      .read(wishlistIdsProvider.notifier)
                      .toggle(product.id);
                  _showSnack(
                    added
                        ? strings.addedToFavorites
                        : strings.removedFromFavorites,
                  );
                },
                icon: Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: cardColor,
                    shape: BoxShape.circle,
                    border: Border.all(color: borderColor),
                  ),
                  child: Icon(
                    isFav
                        ? Icons.favorite_rounded
                        : Icons.favorite_border_rounded,
                    size: 20,
                    color: isFav ? tokens.statusError : titleColor,
                  ),
                ),
              );
            },
            orElse: () => const SizedBox.shrink(),
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: detailAsync.when(
        loading: () => const Center(child: ShaabyatiLoader()),
        error: (_, _) => HomeEmptyState(
          strings: strings,
          onRetry: () => ref.invalidate(productDetailProvider(args)),
        ),
        data: (product) {
          final offers = product.offers;
          final safeIdx = offers.isEmpty
              ? 0
              : selectedOfferIdx.clamp(0, offers.length - 1);
          final selectedOffer = offers.isNotEmpty ? offers[safeIdx] : null;
          final colorVariants = product.variants
              .where((v) =>
                  v.colorHex != null && v.colorHex!.trim().isNotEmpty)
              .toList();
          if (_selectedColor == null && colorVariants.isNotEmpty) {
            final firstColor = colorVariants.first;
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (mounted && _selectedColor == null) {
                setState(() {
                  _selectedColor = {
                    'name': isAr
                        ? (firstColor.colorNameAr ??
                            firstColor.colorNameEn ??
                            '')
                        : (firstColor.colorNameEn ??
                            firstColor.colorNameAr ??
                            ''),
                    'hex': firstColor.colorHex!,
                  };
                });
              }
            });
          }

          return Column(
            children: [
              Expanded(
                child: SingleChildScrollView(
                  padding: EdgeInsets.fromLTRB(
                    tokens.space16,
                    tokens.space8,
                    tokens.space16,
                    tokens.space24,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                    // 1. Image Gallery Card
                    Container(
                      padding: EdgeInsets.all(tokens.space12),
                      decoration: BoxDecoration(
                        color: cardColor,
                        borderRadius: BorderRadius.circular(tokens.radiusLg),
                        border: Border.all(color: borderColor),
                      ),
                      child: Column(
                        children: [
                          Container(
                            height: 200,
                            width: double.infinity,
                            decoration: BoxDecoration(
                              color: subtleBg,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusMd),
                            ),
                            clipBehavior: Clip.antiAlias,
                            child: Stack(
                              children: [
                                if (product.gallery.isNotEmpty)
                                  PageView.builder(
                                    controller: _galleryController,
                                    itemCount: product.gallery.length,
                                    onPageChanged: (i) =>
                                        setState(() => _galleryIndex = i),
                                    itemBuilder: (_, i) => Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: SmartNetworkImage(
                                        imageUrl: product.gallery[i].detail,
                                        fit: BoxFit.contain,
                                        fallback: _HeroFallbackIcon(
                                          brand: product.brandName ?? '',
                                          mutedColor: mutedColor,
                                        ),
                                      ),
                                    ),
                                  )
                                else
                                  Center(
                                    child: _HeroFallbackIcon(
                                      brand: product.brandName ?? '',
                                      mutedColor: mutedColor,
                                    ),
                                  ),
                                if (selectedOffer != null &&
                                    selectedOffer.hasDiscount)
                                  PositionedDirectional(
                                    top: 10,
                                    start: 10,
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 5,
                                      ),
                                      decoration: BoxDecoration(
                                        color: tokens.statusError,
                                        borderRadius: BorderRadius.circular(8),
                                      ),
                                      child: Text(
                                        strings.discountOffLabel(
                                            selectedOffer.discountPercentage!),
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          ),
                          SizedBox(height: tokens.space12),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              if (product.brandName != null &&
                                  product.brandName!.isNotEmpty)
                                Flexible(
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        Icons.auto_awesome_rounded,
                                        size: 13,
                                        color: tokens.brandAccentText,
                                      ),
                                      const SizedBox(width: 5),
                                      Flexible(
                                        child: Text(
                                          product.brandName!,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w700,
                                            color: tokens.brandAccentText,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                )
                              else
                                const SizedBox.shrink(),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: subtleBg,
                                  borderRadius: BorderRadius.circular(999),
                                  border: Border.all(color: borderColor),
                                ),
                                child: Text(
                                  '${product.gallery.isEmpty ? 1 : _galleryIndex + 1} / ${product.gallery.isEmpty ? 1 : product.gallery.length}',
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: mutedColor,
                                    fontFeatures: const [
                                      FontFeature.tabularFigures(),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),

                    SizedBox(height: tokens.space12),

                    // 2. Product Header & Price Card
                    Container(
                      padding: EdgeInsets.all(tokens.space16),
                      decoration: BoxDecoration(
                        color: cardColor,
                        borderRadius: BorderRadius.circular(tokens.radiusLg),
                        border: Border.all(color: borderColor),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              if (product.categorySlug != null)
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 4,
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
                                    isAr
                                        ? (product.categoryNameAr ??
                                            product.categorySlug!)
                                        : (product.categoryNameEn ??
                                            product.categorySlug!),
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                      color: tokens.brandAccentText,
                                    ),
                                  ),
                                ),
                              const Spacer(),
                              if (product.reviewsCount > 0 &&
                                  product.averageRating != null)
                                Row(
                                  children: [
                                    Icon(
                                      Icons.star_rounded,
                                      size: 16,
                                      color: tokens.brandAccent,
                                    ),
                                    const SizedBox(width: 3),
                                    Text(
                                      '${product.averageRating!.toStringAsFixed(1)} (${product.reviewsCount})',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w700,
                                        color: titleColor,
                                      ),
                                    ),
                                  ],
                                ),
                            ],
                          ),
                          const SizedBox(height: 10),

                          Text(
                            isAr ? product.nameAr : product.nameEn,
                            style: TextStyle(
                              fontSize: 18.5,
                              fontWeight: FontWeight.w800,
                              color: titleColor,
                              height: 1.25,
                            ),
                          ),
                          if (product.model != null &&
                              product.model!.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text(
                              '${strings.modelLabel}: ${product.model}',
                              style:
                                  TextStyle(fontSize: 12.5, color: mutedColor),
                            ),
                          ],
                          const SizedBox(height: 12),

                          if (selectedOffer != null)
                            Wrap(
                              spacing: 10,
                              runSpacing: 6,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              children: [
                                Text(
                                  _formatEgp(selectedOffer.price, strings),
                                  style: TextStyle(
                                    fontSize: 21,
                                    fontWeight: FontWeight.w800,
                                    color: tokens.brandAccentText,
                                    fontFeatures: const [
                                      FontFeature.tabularFigures(),
                                    ],
                                  ),
                                ),
                                if (selectedOffer.hasDiscount)
                                  Text(
                                    _formatEgp(
                                        selectedOffer.originalPrice!, strings),
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: mutedColor,
                                      decoration: TextDecoration.lineThrough,
                                      fontFeatures: const [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: (selectedOffer.stockQuantity > 0
                                            ? tokens.statusSuccess
                                            : tokens.statusError)
                                        .withValues(alpha: 0.14),
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Container(
                                        width: 6,
                                        height: 6,
                                        decoration: BoxDecoration(
                                          shape: BoxShape.circle,
                                          color: selectedOffer.stockQuantity > 0
                                              ? tokens.statusSuccess
                                              : tokens.statusError,
                                        ),
                                      ),
                                      const SizedBox(width: 5),
                                      Text(
                                        selectedOffer.stockQuantity > 0
                                            ? (isAr
                                                ? 'متوفر (${selectedOffer.stockQuantity})'
                                                : '${selectedOffer.stockQuantity} in stock')
                                            : strings.outOfStock,
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w700,
                                          color: selectedOffer.stockQuantity > 0
                                              ? tokens.statusSuccess
                                              : tokens.statusError,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: subtleBg,
                                    borderRadius: BorderRadius.circular(999),
                                    border: Border.all(color: borderColor),
                                  ),
                                  child: Text(
                                    _formatCondition(
                                        selectedOffer.condition, isAr),
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w600,
                                      color: titleColor,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 12),

                    // 3. Multi-Store Offers Selector (Core Shaabyati Feature)
                    if (offers.isNotEmpty) ...[
                      Row(
                        children: [
                          Icon(
                            Icons.storefront_rounded,
                            size: 18,
                            color: tokens.brandAccentText,
                          ),
                          const SizedBox(width: 8),
                          Text(
                            strings.selectStoreOffer,
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: titleColor,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      ...List.generate(offers.length, (i) {
                        final offer = offers[i];
                        final isSelected = i == safeIdx;
                        return Padding(
                          padding: EdgeInsets.only(top: i == 0 ? 0 : 10),
                          child: ShaabyatiPressable(
                            key: ValueKey<String>(
                                'product-offer-${offer.listingId}'),
                            borderRadius:
                                BorderRadius.circular(tokens.radiusLg),
                            pressScale: 0.985,
                            onPressed: () => ref
                                .read(selectedOfferIndexProvider(widget.slug)
                                    .notifier)
                                .state = i,
                            child: Container(
                              padding: EdgeInsets.all(tokens.space12),
                              decoration: BoxDecoration(
                                color: cardColor,
                                borderRadius:
                                    BorderRadius.circular(tokens.radiusLg),
                                border: Border.all(
                                  color: isSelected
                                      ? tokens.brandAccent
                                      : borderColor,
                                  width: isSelected ? 1.5 : 1,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Icon(
                                        isSelected
                                            ? Icons.radio_button_checked_rounded
                                            : Icons.radio_button_off_rounded,
                                        size: 20,
                                        color: isSelected
                                            ? tokens.brandAccentText
                                            : mutedColor,
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Row(
                                              children: [
                                                Expanded(
                                                  child: Text(
                                                    offer.storeName,
                                                    maxLines: 1,
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                    style: TextStyle(
                                                      fontSize: 13.5,
                                                      fontWeight:
                                                          FontWeight.w800,
                                                      color: titleColor,
                                                    ),
                                                  ),
                                                ),
                                                if (offer.isBuyBox) ...[
                                                  const SizedBox(width: 6),
                                                  Container(
                                                    padding: const EdgeInsets
                                                        .symmetric(
                                                      horizontal: 8,
                                                      vertical: 3,
                                                    ),
                                                    decoration: BoxDecoration(
                                                      color: tokens
                                                          .statusSuccess
                                                          .withValues(
                                                              alpha: 0.16),
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                              999),
                                                    ),
                                                    child: Text(
                                                      strings.bestPriceTag,
                                                      style: TextStyle(
                                                        fontSize: 10,
                                                        fontWeight:
                                                            FontWeight.w800,
                                                        color: tokens
                                                            .statusSuccess,
                                                      ),
                                                    ),
                                                  ),
                                                ],
                                              ],
                                            ),
                                            const SizedBox(height: 3),
                                            Text(
                                              [
                                                if (offer.district != null &&
                                                    offer.district!.isNotEmpty)
                                                  offer.district!,
                                                if (offer.warranty != null &&
                                                    offer.warranty!.isNotEmpty)
                                                  offer.warranty!,
                                              ].join(' · '),
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: TextStyle(
                                                fontSize: 11.5,
                                                color: mutedColor,
                                              ),
                                            ),
                                            if (offer.address != null &&
                                                offer.address!.isNotEmpty)
                                              Padding(
                                                padding: const EdgeInsets.only(
                                                    top: 2),
                                                child: Text(
                                                  offer.address!,
                                                  maxLines: 1,
                                                  overflow:
                                                      TextOverflow.ellipsis,
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    color: mutedColor,
                                                  ),
                                                ),
                                              ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                  Divider(height: 20, color: borderColor),
                                  Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    children: [
                                      if (offer.storeSlug.isNotEmpty)
                                        TextButton(
                                          style: TextButton.styleFrom(
                                            padding: const EdgeInsets.symmetric(
                                                horizontal: 4),
                                            minimumSize: const Size(48, 36),
                                            tapTargetSize: MaterialTapTargetSize
                                                .shrinkWrap,
                                          ),
                                          onPressed: () => context.push(
                                            '/stores/${offer.storeSlug}',
                                          ),
                                          child: Text(
                                            isAr
                                                ? 'زيارة المتجر ←'
                                                : 'Visit store →',
                                            style: TextStyle(
                                              fontSize: 12,
                                              fontWeight: FontWeight.w700,
                                              color: tokens.brandAccentText,
                                            ),
                                          ),
                                        )
                                      else
                                        const SizedBox.shrink(),
                                      Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.end,
                                        children: [
                                          Text(
                                            _formatEgp(offer.price, strings),
                                            style: TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w800,
                                              color: isSelected
                                                  ? tokens.brandAccentText
                                                  : titleColor,
                                              fontFeatures: const [
                                                FontFeature.tabularFigures(),
                                              ],
                                            ),
                                          ),
                                          Text(
                                            offer.stockQuantity > 0
                                                ? strings.inStock
                                                : strings.outOfStock,
                                            style: TextStyle(
                                              fontSize: 10.5,
                                              fontWeight: FontWeight.w600,
                                              color: offer.stockQuantity > 0
                                                  ? tokens.statusSuccess
                                                  : tokens.statusError,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          ),
                        );
                      }),
                    ],

                    const SizedBox(height: 12),

                    // 3.5 Colors & Variants
                    if (product.colors.isNotEmpty ||
                        product.variants.isNotEmpty) ...[
                      Container(
                        padding: EdgeInsets.all(tokens.space16),
                        decoration: BoxDecoration(
                          color: cardColor,
                          borderRadius: BorderRadius.circular(tokens.radiusLg),
                          border: Border.all(color: borderColor),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isAr ? 'الألوان والإصدارات' : 'Colors & Variants',
                              style: TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                                color: titleColor,
                              ),
                            ),
                            if (colorVariants.isNotEmpty) ...[
                              const SizedBox(height: 10),
                              Wrap(
                                spacing: 8,
                                runSpacing: 8,
                                children: colorVariants.map((v) {
                                  final hex = v.colorHex!;
                                  final cName = isAr
                                      ? (v.colorNameAr ?? v.colorNameEn ?? hex)
                                      : (v.colorNameEn ?? v.colorNameAr ?? hex);
                                  final isSelected = (_selectedColor?['hex']
                                              as String?)
                                          ?.toUpperCase() ==
                                      hex.toUpperCase();
                                  final swatch = _parseHexColor(hex);
                                  return ChoiceChip(
                                    selected: isSelected,
                                    onSelected: (_) {
                                      setState(() {
                                        _selectedColor = {
                                          'name': cName,
                                          'hex': hex,
                                        };
                                        _selectedVariantId = v.id;
                                      });
                                      final matchIdx = offers.indexWhere(
                                          (o) => o.variantId == v.id);
                                      if (matchIdx >= 0) {
                                        ref
                                            .read(selectedOfferIndexProvider(
                                                    widget.slug)
                                                .notifier)
                                            .state = matchIdx;
                                      }
                                    },
                                    avatar: swatch != null
                                        ? CircleAvatar(
                                            backgroundColor: swatch,
                                            radius: 8,
                                          )
                                        : null,
                                    label: Text(
                                      cName,
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                        color: titleColor,
                                      ),
                                    ),
                                    selectedColor:
                                        AppColors.accent.withValues(alpha: 0.2),
                                    backgroundColor: subtleBg,
                                    side: BorderSide(
                                      color: isSelected
                                          ? AppColors.accentHover
                                          : borderColor,
                                    ),
                                  );
                                }).toList(),
                              ),
                            ] else if (product.colors.isNotEmpty) ...[
                              const SizedBox(height: 10),
                              Wrap(
                                spacing: 8,
                                runSpacing: 8,
                                children: product.colors
                                    .map(
                                      (c) => Chip(
                                        label: Text(
                                          c,
                                          style: TextStyle(
                                            fontSize: 12,
                                            color: titleColor,
                                          ),
                                        ),
                                        backgroundColor: subtleBg,
                                        side: BorderSide(color: borderColor),
                                        visualDensity: VisualDensity.compact,
                                      ),
                                    )
                                    .toList(),
                              ),
                            ],
                            if (product.variants.isNotEmpty) ...[
                              const SizedBox(height: 10),
                              Wrap(
                                spacing: 8,
                                runSpacing: 8,
                                children: product.variants.map((v) {
                                  final label = [
                                    if (v.optionSignature != null &&
                                        v.optionSignature!.isNotEmpty)
                                      v.optionSignature!,
                                    if (v.canonicalSku != null &&
                                        v.canonicalSku!.isNotEmpty)
                                      'SKU: ${v.canonicalSku}',
                                  ].join(' · ');
                                  final isVarSelected =
                                      (_selectedVariantId ?? selectedOffer?.variantId) ==
                                          v.id;
                                  final matchIdx = offers
                                      .indexWhere((o) => o.variantId == v.id);
                                  return ChoiceChip(
                                    selected: isVarSelected,
                                    onSelected: (_) {
                                      setState(() {
                                        _selectedVariantId = v.id;
                                        if (v.colorHex != null &&
                                            v.colorHex!.isNotEmpty) {
                                          _selectedColor = {
                                            'name': isAr
                                                ? (v.colorNameAr ??
                                                    v.colorNameEn ??
                                                    v.colorHex!)
                                                : (v.colorNameEn ??
                                                    v.colorNameAr ??
                                                    v.colorHex!),
                                            'hex': v.colorHex!,
                                          };
                                        }
                                      });
                                      if (matchIdx >= 0) {
                                        ref
                                            .read(selectedOfferIndexProvider(
                                                    widget.slug)
                                                .notifier)
                                            .state = matchIdx;
                                      } else {
                                        _showSnack(isAr
                                            ? 'لا يوجد عرض متاح حالياً لهذا الإصدار.'
                                            : 'No active store offer for this variant yet.');
                                      }
                                    },
                                    label: Text(
                                      label.isNotEmpty ? label : v.id,
                                      style: TextStyle(
                                        fontSize: 11.5,
                                        color: titleColor,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                    selectedColor:
                                        AppColors.accent.withValues(alpha: 0.2),
                                    backgroundColor: subtleBg,
                                    side: BorderSide(
                                      color: isVarSelected
                                          ? AppColors.accentHover
                                          : borderColor,
                                    ),
                                  );
                                }).toList(),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],

                    // 3.6 Product Specifications
                    _ProductSpecsCard(
                      product: product,
                      selectedOffer: selectedOffer,
                      isAr: isAr,
                      strings: strings,
                      cardColor: cardColor,
                      borderColor: borderColor,
                      titleColor: titleColor,
                      mutedColor: mutedColor,
                    ),

                    const SizedBox(height: 12),

                    // 4. Description
                    if (((isAr
                                ? product.descriptionAr
                                : product.descriptionEn) ??
                            product.descriptionAr ??
                            product.descriptionEn) !=
                        null)
                      Container(
                        padding: EdgeInsets.all(tokens.space16),
                        decoration: BoxDecoration(
                          color: cardColor,
                          borderRadius: BorderRadius.circular(tokens.radiusLg),
                          border: Border.all(color: borderColor),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              strings.descriptionLabel,
                              style: TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                                color: titleColor,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              ((isAr
                                      ? product.descriptionAr
                                      : product.descriptionEn) ??
                                  product.descriptionAr ??
                                  product.descriptionEn)!,
                              style: TextStyle(
                                fontSize: 13,
                                color: mutedColor,
                                height: 1.5,
                              ),
                            ),
                          ],
                        ),
                      ),

                    const SizedBox(height: 12),

                    // 5. Reviews Summary
                    Container(
                      padding: EdgeInsets.all(tokens.space16),
                      decoration: BoxDecoration(
                        color: cardColor,
                        borderRadius: BorderRadius.circular(tokens.radiusLg),
                        border: Border.all(color: borderColor),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            strings.reviewsLabel,
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: titleColor,
                            ),
                          ),
                          const SizedBox(height: 10),
                          if (product.reviews.isEmpty)
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 16,
                              ),
                              decoration: BoxDecoration(
                                color: subtleBg,
                                borderRadius:
                                    BorderRadius.circular(tokens.radiusMd),
                                border: Border.all(color: borderColor),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Icon(
                                    Icons.star_border_rounded,
                                    size: 18,
                                    color: mutedColor,
                                  ),
                                  const SizedBox(width: 8),
                                  Flexible(
                                    child: Text(
                                      strings.noReviewsYet,
                                      style: TextStyle(
                                          fontSize: 13, color: mutedColor),
                                    ),
                                  ),
                                ],
                              ),
                            )
                          else
                            ...product.reviews.map(
                              (rev) => Padding(
                                padding: const EdgeInsets.only(top: 8),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Text(
                                          rev.authorName,
                                          style: TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.w700,
                                            color: titleColor,
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        const Icon(
                                          Icons.star_rounded,
                                          size: 14,
                                          color: AppColors.accent,
                                        ),
                                        Text(
                                          rev.rating.toStringAsFixed(1),
                                          style: const TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      rev.comment,
                                      style: TextStyle(
                                        fontSize: 12.5,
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

                    if (product.relatedProducts.isNotEmpty) ...[
                      SizedBox(height: tokens.space16),
                      Text(
                        isAr
                            ? 'منتجات مشابهة قد تعجبك'
                            : 'Related Street Products',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: titleColor,
                        ),
                      ),
                      const SizedBox(height: 10),
                      SizedBox(
                        height: 274,
                        child: ListView.separated(
                          scrollDirection: Axis.horizontal,
                          itemCount: product.relatedProducts.length,
                          separatorBuilder: (_, _) =>
                              const SizedBox(width: 10),
                          itemBuilder: (_, i) {
                            final rel = product.relatedProducts[i];
                            return SizedBox(
                              width: 164,
                              child: ProductCard(
                                product: rel,
                                strings: strings,
                                isAr: isAr,
                                isFavorite:
                                    wishlistIds.contains(rel.productId),
                                onTap: () => context.push(
                                  '/products/${rel.slug}',
                                  extra: rel,
                                ),
                                onFavoriteTap: () => ref
                                    .read(wishlistIdsProvider.notifier)
                                    .toggle(rel.productId),
                                onAddToCartTap: () => ref
                                    .read(cartProvider.notifier)
                                    .addProductSummary(rel, isAr: isAr),
                              ),
                            );
                          },
                        ),
                      ),
                    ],
                  ],
                  ),
                ),
              ),

              // Sticky Bottom Action Bar (Thumb Zone)
              Container(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
                decoration: BoxDecoration(
                  color: cardColor,
                  border: Border(top: BorderSide(color: borderColor)),
                ),
                child: SafeArea(
                  top: false,
                  bottom: false,
                  child: Row(
                    children: [
                      // Quantity Stepper
                      Container(
                        height: 48,
                        decoration: BoxDecoration(
                          color: subtleBg,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: borderColor),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            IconButton(
                              tooltip:
                                  isAr ? 'إنقاص الكمية' : 'Decrease quantity',
                              onPressed: quantity > 1
                                  ? () => ref
                                      .read(
                                          productQuantityProvider(widget.slug)
                                              .notifier)
                                      .state = quantity - 1
                                  : null,
                              constraints: const BoxConstraints(
                                minWidth: 44,
                                minHeight: 48,
                              ),
                              padding: EdgeInsets.zero,
                              icon: const Icon(Icons.remove_rounded, size: 18),
                            ),
                            Padding(
                              padding:
                                  const EdgeInsets.symmetric(horizontal: 4),
                              child: Text(
                                '$quantity',
                                style: TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  color: titleColor,
                                  fontFeatures: const [
                                    FontFeature.tabularFigures(),
                                  ],
                                ),
                              ),
                            ),
                            IconButton(
                              tooltip:
                                  isAr ? 'زيادة الكمية' : 'Increase quantity',
                              onPressed: selectedOffer != null &&
                                      quantity >= selectedOffer.stockQuantity
                                  ? null
                                  : () => ref
                                      .read(productQuantityProvider(widget.slug)
                                          .notifier)
                                      .state = quantity + 1,
                              constraints: const BoxConstraints(
                                minWidth: 44,
                                minHeight: 48,
                              ),
                              padding: EdgeInsets.zero,
                              icon: const Icon(Icons.add_rounded, size: 18),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),

                      // Add to Cart CTA
                      Expanded(
                        child: ElevatedButton.icon(
                          key: const ValueKey<String>('product-add-to-cart-btn'),
                          onPressed: selectedOffer == null ||
                                  selectedOffer.stockQuantity <= 0
                              ? null
                              : () async {
                                  final thumb = product.gallery.isNotEmpty
                                      ? product.gallery.first.thumbnail
                                      : null;
                                  final err = await ref
                                      .read(cartProvider.notifier)
                                      .addItem(
                                        CartLineItem(
                                          listingId: selectedOffer.listingId,
                                          productSlug: product.slug,
                                          nameAr: product.nameAr,
                                          nameEn: product.nameEn,
                                          storeId: selectedOffer.storeId,
                                          storeName: selectedOffer.storeName,
                                          district: selectedOffer.district,
                                          imageUrl: thumb,
                                          selectedColor: _selectedColor,
                                          unitPrice: selectedOffer.price,
                                          quantity: quantity,
                                          maxStock:
                                              selectedOffer.stockQuantity,
                                        ),
                                      );
                                  if (!mounted) return;
                                  _showSnack(err ?? strings.addedToCart);
                                },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: tokens.brandAccent,
                            foregroundColor: tokens.brandPrimary,
                            minimumSize: const Size.fromHeight(48),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(999),
                            ),
                          ),
                          icon: Icon(
                            Icons.add_shopping_cart_rounded,
                            color: tokens.brandPrimary,
                            size: 19,
                          ),
                          label: Text(
                            selectedOffer != null
                                ? '${strings.addToCart} · ${_formatEgp(selectedOffer.price * quantity, strings)}'
                                : strings.addToCart,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontWeight: FontWeight.w800,
                              fontFeatures: [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _HeroFallbackIcon extends StatelessWidget {
  final String brand;
  final Color mutedColor;

  const _HeroFallbackIcon({required this.brand, required this.mutedColor});

  @override
  Widget build(BuildContext context) {
    final b = brand.toLowerCase();
    IconData icon = Icons.devices_rounded;
    if (b.contains('samsung') || b.contains('xiaomi') || b.contains('apple')) {
      icon = Icons.smartphone_rounded;
    } else if (b.contains('lenovo') || b.contains('hp') || b.contains('asus')) {
      icon = Icons.laptop_mac_rounded;
    } else if (b.contains('anker') || b.contains('logitech')) {
      icon = Icons.headphones_rounded;
    } else if (b.contains('tornado') || b.contains('fresh')) {
      icon = Icons.tv_rounded;
    } else if (b.contains('sony')) {
      icon = Icons.sports_esports_rounded;
    }
    return Icon(icon, size: 88, color: mutedColor.withValues(alpha: 0.45));
  }
}

String _formatCondition(String condition, bool isAr) {
  switch (condition.toLowerCase()) {
    case 'new':
      return isAr ? 'جديد' : 'New';
    case 'used':
      return isAr ? 'مستعمل' : 'Used';
    case 'refurbished':
      return isAr ? 'مجدد' : 'Refurbished';
    default:
      return condition;
  }
}

class _ProductSpecsCard extends StatelessWidget {
  final ProductDetailData product;
  final StoreOfferDetail? selectedOffer;
  final bool isAr;
  final AppStrings strings;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;

  const _ProductSpecsCard({
    required this.product,
    required this.selectedOffer,
    required this.isAr,
    required this.strings,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
  });

  @override
  Widget build(BuildContext context) {
    final firstVariant =
        product.variants.isNotEmpty ? product.variants.first : null;
    final rows = <(String, String)>[
      if (product.brandName != null && product.brandName!.isNotEmpty)
        (isAr ? 'العلامة التجارية' : 'Brand', product.brandName!),
      if ((isAr ? product.categoryNameAr : product.categoryNameEn) != null)
        (
          isAr ? 'القسم' : 'Category',
          (isAr ? product.categoryNameAr : product.categoryNameEn)!,
        ),
      if (product.model != null && product.model!.isNotEmpty)
        (strings.modelLabel, product.model!),
      if (selectedOffer != null) ...[
        (
          isAr ? 'الحالة' : 'Condition',
          _formatCondition(selectedOffer!.condition, isAr),
        ),
        (
          isAr ? 'الكمية المتاحة' : 'Available Stock',
          '${selectedOffer!.stockQuantity}',
        ),
        if (selectedOffer!.warranty != null &&
            selectedOffer!.warranty!.isNotEmpty)
          (isAr ? 'الضمان' : 'Warranty', selectedOffer!.warranty!),
      ],
      if (firstVariant?.canonicalSku != null &&
          firstVariant!.canonicalSku!.isNotEmpty)
        ('SKU', firstVariant.canonicalSku!),
      if (firstVariant?.gtin != null && firstVariant!.gtin!.isNotEmpty)
        ('GTIN / Barcode', firstVariant.gtin!),
      for (final group in product.specifications)
        for (final attr in group.attributes)
          (
            attr.name,
            attr.unit != null && attr.unit!.isNotEmpty
                ? '${attr.value} ${attr.unit}'
                : attr.value,
          ),
      (isAr ? 'عدد العروض' : 'Store Offers', '${product.offers.length}'),
    ];

    if (rows.isEmpty) return const SizedBox.shrink();

    return Container(
      padding: EdgeInsets.all(context.tokens.space16),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(context.tokens.radiusLg),
        border: Border.all(color: borderColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            isAr ? 'مواصفات المنتج' : 'Product Specifications',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: titleColor,
            ),
          ),
          const SizedBox(height: 10),
          ...List.generate(rows.length, (i) {
            final (label, value) = rows[i];
            return Container(
              padding: const EdgeInsets.symmetric(vertical: 8),
              decoration: BoxDecoration(
                border: i == rows.length - 1
                    ? null
                    : Border(bottom: BorderSide(color: borderColor)),
              ),
              child: Row(
                children: [
                  Expanded(
                    flex: 2,
                    child: Text(
                      label,
                      style: TextStyle(fontSize: 12.5, color: mutedColor),
                    ),
                  ),
                  Expanded(
                    flex: 3,
                    child: Text(
                      value,
                      textAlign: TextAlign.end,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: titleColor,
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }
}
