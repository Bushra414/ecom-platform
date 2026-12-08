import 'package:flutter/material.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../models/home_models.dart';

class ProductCard extends StatelessWidget {
  final ProductItem product;
  final AppStrings strings;
  final bool isAr;
  final bool isFavorite;
  final VoidCallback onTap;
  final VoidCallback onFavoriteTap;
  final VoidCallback onAddToCartTap;

  const ProductCard({
    super.key,
    required this.product,
    required this.strings,
    required this.isAr,
    required this.isFavorite,
    required this.onTap,
    required this.onFavoriteTap,
    required this.onAddToCartTap,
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
    final tokens = context.tokens;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final titleColor = tokens.textPrimary;
    final mutedColor = tokens.textMuted;
    final imgBgColor = tokens.surfaceSubtle;

    final isOutOfStock = product.stock <= 0;
    final isLimited = product.stock > 0 && product.stock <= 5;

    return ShaabyatiPressable(
      key: ValueKey<String>('product-card-${product.slug}'),
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      pressScale: 0.985,
      onPressed: onTap,
      child: Container(
        decoration: BoxDecoration(
          color: cardColor,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(color: borderColor, width: 1),
          boxShadow: isDark
              ? null
              : [
                  BoxShadow(
                    color: tokens.brandPrimary.withValues(alpha: 0.05),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Inset Framed Product Image Stage (prevents outer corner cut-off)
            Padding(
              padding: const EdgeInsets.fromLTRB(8, 8, 8, 0),
              child: Container(
                height: 112,
                width: double.infinity,
                decoration: BoxDecoration(
                  color: imgBgColor,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: borderColor.withValues(alpha: 0.5),
                    width: 1,
                  ),
                ),
                clipBehavior: Clip.antiAlias,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    SmartNetworkImage(
                      imageUrl: product.imageUrl,
                      fit: BoxFit.cover,
                      width: double.infinity,
                      height: 112,
                      fallback: Center(
                        child: _ProductPlaceholderIcon(
                          brand: product.brand,
                          mutedColor: mutedColor,
                        ),
                      ),
                    ),
                    if (product.hasDiscount)
                      PositionedDirectional(
                        top: 8,
                        start: 8,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.statusError,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            strings.discountOffLabel(product.discountPercentage!),
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                      ),
                    PositionedDirectional(
                      top: 0,
                      end: 0,
                      child: ShaabyatiPressable(
                        key: ValueKey<String>('product-wishlist-${product.productId}'),
                        toggled: isFavorite,
                        semanticLabel: isAr
                            ? (isFavorite ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة')
                            : (isFavorite ? 'Remove from wishlist' : 'Add to wishlist'),
                        excludeChildSemantics: true,
                        minTouchTarget: true,
                        borderRadius: BorderRadius.circular(tokens.radiusXl),
                        onPressed: onFavoriteTap,
                        child: SizedBox(
                          width: 48,
                          height: 48,
                          child: Center(
                            child: Container(
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: tokens.surfaceElevated.withValues(alpha: 0.9),
                                shape: BoxShape.circle,
                              ),
                              child: Icon(
                                isFavorite
                                    ? Icons.favorite_rounded
                                    : Icons.favorite_border_rounded,
                                size: 18,
                                color: isFavorite ? tokens.statusError : mutedColor,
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

            // Product Details
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Brand & Availability Dot
                    Row(
                      children: [
                        if (product.brand.isNotEmpty)
                          Expanded(
                            child: Text(
                              product.brand.toUpperCase(),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                color: mutedColor,
                                letterSpacing: 0.4,
                              ),
                            ),
                          ),
                        Container(
                          width: 6,
                          height: 6,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: isOutOfStock
                                ? tokens.statusError
                                : (isLimited
                                    ? tokens.brandAccent
                                    : tokens.statusSuccess),
                          ),
                        ),
                        const SizedBox(width: 4),
                        Text(
                          isOutOfStock
                              ? strings.outOfStock
                              : (isLimited
                                  ? strings.limitedStock
                                  : strings.inStock),
                          style: TextStyle(
                            fontSize: 9.5,
                            fontWeight: FontWeight.w600,
                            color: isOutOfStock
                                ? tokens.statusError
                                : (isLimited
                                    ? tokens.brandAccentText
                                    : tokens.statusSuccess),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),

                    // Product Title
                    Text(
                      isAr ? product.nameAr : product.nameEn,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: titleColor,
                        height: 1.25,
                      ),
                    ),

                    if (product.keySpec != null &&
                        product.keySpec!.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        product.keySpec!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 10.5, color: mutedColor),
                      ),
                    ],

                    const Spacer(),

                    // Merchant Offer Count if available
                    if (product.offerCount != null && product.offerCount! > 1)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 4),
                        child: Text(
                          strings.offersCountLabel(product.offerCount!),
                          style: TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: tokens.statusInfo,
                          ),
                        ),
                      ),

                    // Price + Add to Cart Row
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                _formatEgp(product.price),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  color: tokens.brandAccentText,
                                  fontFeatures: const [FontFeature.tabularFigures()],
                                ),
                              ),
                              if (product.hasDiscount)
                                Text(
                                  _formatEgp(product.originalPrice!),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    color: mutedColor,
                                    decoration: TextDecoration.lineThrough,
                                    fontFeatures: const [FontFeature.tabularFigures()],
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 2),
                        ShaabyatiPressable(
                          key: ValueKey<String>('product-add-cart-${product.productId}'),
                          enabled: !isOutOfStock,
                          semanticLabel: strings.addToCart,
                          excludeChildSemantics: true,
                          minTouchTarget: true,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          onPressed: isOutOfStock ? null : onAddToCartTap,
                          child: SizedBox(
                            width: 48,
                            height: 48,
                            child: Center(
                              child: Container(
                                width: 36,
                                height: 36,
                                decoration: BoxDecoration(
                                  color: isOutOfStock
                                      ? mutedColor.withValues(alpha: 0.2)
                                      : (isDark ? tokens.brandAccent : tokens.brandPrimary),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(
                                  Icons.add_shopping_cart_rounded,
                                  size: 18,
                                  color: isOutOfStock
                                      ? mutedColor
                                      : (isDark ? tokens.brandPrimary : tokens.brandAccent),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ProductPlaceholderIcon extends StatelessWidget {
  final String brand;
  final Color mutedColor;

  const _ProductPlaceholderIcon({
    required this.brand,
    required this.mutedColor,
  });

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
    return Icon(icon, size: 46, color: mutedColor.withValues(alpha: 0.55));
  }
}
