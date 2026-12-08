import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../../auth/providers/auth_provider.dart';
import '../../home/providers/home_provider.dart';
import '../providers/cart_provider.dart';

class CartScreen extends ConsumerStatefulWidget {
  const CartScreen({super.key});

  @override
  ConsumerState<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends ConsumerState<CartScreen> {
  final TextEditingController _promoController = TextEditingController();

  @override
  void dispose() {
    _promoController.dispose();
    super.dispose();
  }

  String _formatEgp(double value, AppStrings strings) {
    final str = value.round().toString();
    final buffer = StringBuffer();
    for (int i = 0; i < str.length; i++) {
      final posFromEnd = str.length - i;
      buffer.write(str[i]);
      if (posFromEnd > 1 && posFromEnd % 3 == 1) buffer.write(',');
    }
    return '${buffer.toString()} ${strings.egpCurrency}';
  }

  void _showSnack(BuildContext context, String msg) {
    ShaabyatiToast.show(
      context,
      message: msg,
      type: ShaabyatiToastType.info,
    );
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final cart = ref.watch(cartProvider);
    final auth = ref.watch(authProvider);
    final tokens = context.tokens;

    final cardColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;
    final titleColor = tokens.textPrimary;
    final accentTextColor = tokens.brandAccentText;
    final mutedColor = tokens.textMuted;

    return SafeArea(
      bottom: false,
      child: Column(
        children: [
          AppBar(
            backgroundColor: tokens.surfaceCanvas,
            title: Text(strings.cartTitle),
            automaticallyImplyLeading: false,
            actions: [
              if (cart.items.isNotEmpty)
                TextButton.icon(
                  key: const ValueKey<String>('cart-clear-btn'),
                  onPressed: () async {
                    final confirmed = await showDialog<bool>(
                      context: context,
                      builder: (ctx) => AlertDialog(
                        title: Text(isAr ? 'إفراغ السلة؟' : 'Clear cart?'),
                        content: Text(
                          isAr
                              ? 'سيتم إزالة جميع المنتجات من سلتك الحالية.'
                              : 'This will remove all items from your cart.',
                        ),
                        actions: [
                          TextButton(
                            onPressed: () => Navigator.pop(ctx, false),
                            child: Text(strings.cancel),
                          ),
                          FilledButton(
                            onPressed: () => Navigator.pop(ctx, true),
                            style: FilledButton.styleFrom(
                              backgroundColor: tokens.statusError,
                              foregroundColor: Colors.white,
                            ),
                            child: Text(isAr ? 'إفراغ' : 'Clear'),
                          ),
                        ],
                      ),
                    );
                    if (confirmed != true) return;
                    final err = await ref.read(cartProvider.notifier).clearAll();
                    if (err != null && context.mounted) {
                      _showSnack(context, err);
                    }
                  },
                  icon: Icon(
                    Icons.delete_outline_rounded,
                    size: 18,
                    color: tokens.statusError,
                  ),
                  label: Text(
                    isAr ? 'إفراغ' : 'Clear',
                    style: TextStyle(color: tokens.statusError),
                  ),
                ),
            ],
          ),
          if (cart.hasBlockingIssues)
            Container(
              width: double.infinity,
              margin: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: tokens.statusError.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(tokens.radiusMd),
                border:
                    Border.all(color: tokens.statusError.withValues(alpha: 0.4)),
              ),
              child: Text(
                isAr
                    ? 'يرجى تعديل الكميات أو حذف الأصناف غير المتوفرة قبل إتمام الطلب.'
                    : 'Adjust quantities or remove unavailable items before checkout.',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: tokens.statusError,
                ),
              ),
            ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.read(cartProvider.notifier).syncFromServer(),
              child: cart.items.isEmpty
                  ? (cart.isSyncing
                      ? const Center(child: ShaabyatiLoader())
                      : ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: [
                            Padding(
                              padding: EdgeInsets.all(tokens.space32),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const SizedBox(height: 48),
                                  Container(
                                    width: 72,
                                    height: 72,
                                    decoration: BoxDecoration(
                                      color: tokens.brandAccentSoft,
                                      shape: BoxShape.circle,
                                    ),
                                    child: Icon(
                                      Icons.shopping_bag_outlined,
                                      size: 36,
                                      color: accentTextColor,
                                    ),
                                  ),
                                  SizedBox(height: tokens.space16),
                                  Text(
                                    strings.emptyCartTitle,
                                    style: TextStyle(
                                      fontSize: 17,
                                      fontWeight: FontWeight.w800,
                                      color: titleColor,
                                    ),
                                  ),
                                  SizedBox(height: tokens.space8),
                                  Text(
                                    strings.emptyCartSubtitle,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                        fontSize: 13, color: mutedColor),
                                  ),
                                  SizedBox(height: tokens.space24),
                                  ElevatedButton(
                                    onPressed: () => ref
                                        .read(activeNavIndexProvider.notifier)
                                        .state = 0,
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: tokens.brandPrimary,
                                      foregroundColor: Colors.white,
                                      minimumSize: const Size(180, 48),
                                    ),
                                    child: Text(strings.navHome),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ))
                  : ListView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: EdgeInsets.all(tokens.space16),
                      children: [
                        ...cart.groupedByStore.entries.map((entry) {
                          final storeItems = entry.value;
                          final storeName = storeItems.first.storeName;
                          return Container(
                            margin: EdgeInsets.only(bottom: tokens.space12),
                            padding: EdgeInsets.all(tokens.space16),
                            decoration: BoxDecoration(
                              color: cardColor,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusLg),
                              border: Border.all(color: borderColor),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Container(
                                      width: 32,
                                      height: 32,
                                      decoration: BoxDecoration(
                                        color: tokens.brandAccentSoft,
                                        borderRadius: BorderRadius.circular(
                                            tokens.radiusSm),
                                        border: Border.all(
                                          color: tokens.brandAccent
                                              .withValues(alpha: 0.25),
                                        ),
                                      ),
                                      child: Icon(
                                        Icons.storefront_outlined,
                                        size: 17,
                                        color: accentTextColor,
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        storeName,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w800,
                                          color: titleColor,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 8,
                                        vertical: 3,
                                      ),
                                      decoration: BoxDecoration(
                                        color: tokens.brandAccentSoft,
                                        borderRadius:
                                            BorderRadius.circular(999),
                                        border: Border.all(
                                          color: tokens.brandAccent
                                              .withValues(alpha: 0.35),
                                        ),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Icon(
                                            Icons.check_circle_rounded,
                                            size: 12,
                                            color: accentTextColor,
                                          ),
                                          const SizedBox(width: 4),
                                          Text(
                                            isAr ? 'موثق' : 'Verified',
                                            style: TextStyle(
                                              fontSize: 10.5,
                                              fontWeight: FontWeight.w700,
                                              color: accentTextColor,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                Divider(height: 24, color: borderColor),
                                ...storeItems.map((item) {
                                  final colorName =
                                      item.selectedColor?['name'] as String?;
                                  final atMax = item.quantity >= item.maxStock;
                                  return Padding(
                                    padding: const EdgeInsets.only(bottom: 12),
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            ClipRRect(
                                              borderRadius:
                                                  BorderRadius.circular(
                                                      tokens.radiusMd),
                                              child: SizedBox(
                                                width: 68,
                                                height: 68,
                                                child: SmartNetworkImage(
                                                  imageUrl: item.imageUrl,
                                                  fit: BoxFit.cover,
                                                  fallback: Container(
                                                    color: tokens.surfaceSubtle,
                                                    child: Icon(
                                                      Icons
                                                          .inventory_2_outlined,
                                                      size: 24,
                                                      color: mutedColor,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ),
                                            SizedBox(width: tokens.space12),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    isAr
                                                        ? item.nameAr
                                                        : item.nameEn,
                                                    maxLines: 2,
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                    style: TextStyle(
                                                      fontSize: 13.5,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                      color: titleColor,
                                                    ),
                                                  ),
                                                  if (colorName != null &&
                                                      colorName.isNotEmpty)
                                                    Padding(
                                                      padding:
                                                          const EdgeInsets.only(
                                                              top: 2),
                                                      child: Text(
                                                        colorName,
                                                        style: TextStyle(
                                                          fontSize: 11.5,
                                                          color: mutedColor,
                                                        ),
                                                      ),
                                                    ),
                                                  const SizedBox(height: 10),
                                                  Row(
                                                    mainAxisAlignment:
                                                        MainAxisAlignment
                                                            .spaceBetween,
                                                    children: [
                                                      Text(
                                                        _formatEgp(
                                                            item.unitPrice,
                                                            strings),
                                                        style: TextStyle(
                                                          fontSize: 15,
                                                          fontWeight:
                                                              FontWeight.w800,
                                                          color:
                                                              accentTextColor,
                                                          fontFeatures: const [
                                                            FontFeature
                                                                .tabularFigures(),
                                                          ],
                                                        ),
                                                      ),
                                                      Container(
                                                        height: 36,
                                                        decoration:
                                                            BoxDecoration(
                                                          color: tokens
                                                              .surfaceSubtle,
                                                          borderRadius:
                                                              BorderRadius
                                                                  .circular(
                                                                      999),
                                                          border: Border.all(
                                                            color: borderColor,
                                                          ),
                                                        ),
                                                        child: Row(
                                                          mainAxisSize:
                                                              MainAxisSize.min,
                                                          children: [
                                                            IconButton(
                                                              tooltip: isAr
                                                                  ? 'إنقاص الكمية'
                                                                  : 'Decrease quantity',
                                                              constraints:
                                                                  const BoxConstraints(
                                                                minWidth: 36,
                                                                minHeight: 36,
                                                              ),
                                                              padding:
                                                                  EdgeInsets
                                                                      .zero,
                                                              onPressed:
                                                                  () async {
                                                                final err = await ref
                                                                    .read(cartProvider
                                                                        .notifier)
                                                                    .updateQuantity(
                                                                        item.lineKey,
                                                                        item.quantity -
                                                                            1);
                                                                if (err != null &&
                                                                    context
                                                                        .mounted) {
                                                                  _showSnack(
                                                                      context,
                                                                      err);
                                                                }
                                                              },
                                                              icon: Icon(
                                                                Icons
                                                                    .remove_rounded,
                                                                size: 16,
                                                                color:
                                                                    mutedColor,
                                                              ),
                                                            ),
                                                            Padding(
                                                              padding:
                                                                  const EdgeInsets
                                                                      .symmetric(
                                                                      horizontal:
                                                                          4),
                                                              child: Text(
                                                                '${item.quantity}',
                                                                style:
                                                                    TextStyle(
                                                                  fontSize: 13,
                                                                  fontWeight:
                                                                      FontWeight
                                                                          .w800,
                                                                  color:
                                                                      titleColor,
                                                                  fontFeatures: const [
                                                                    FontFeature
                                                                        .tabularFigures(),
                                                                  ],
                                                                ),
                                                              ),
                                                            ),
                                                            IconButton(
                                                              tooltip: isAr
                                                                  ? 'زيادة الكمية'
                                                                  : 'Increase quantity',
                                                              constraints:
                                                                  const BoxConstraints(
                                                                minWidth: 36,
                                                                minHeight: 36,
                                                              ),
                                                              padding:
                                                                  EdgeInsets
                                                                      .zero,
                                                              onPressed: atMax
                                                                  ? null
                                                                  : () async {
                                                                      final err = await ref
                                                                          .read(cartProvider.notifier)
                                                                          .updateQuantity(
                                                                              item.lineKey,
                                                                              item.quantity + 1);
                                                                      if (err != null &&
                                                                          context.mounted) {
                                                                        _showSnack(
                                                                            context,
                                                                            err);
                                                                      }
                                                                    },
                                                              icon: Icon(
                                                                Icons
                                                                    .add_rounded,
                                                                size: 16,
                                                                color: atMax
                                                                    ? mutedColor
                                                                    : accentTextColor,
                                                              ),
                                                            ),
                                                          ],
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                        if (item.priceChanged)
                                          Padding(
                                            padding:
                                                const EdgeInsets.only(top: 6),
                                            child: Text(
                                              isAr
                                                  ? 'تم تحديث سعر المنتج'
                                                  : 'Price updated from live store offer',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                                color: accentTextColor,
                                              ),
                                            ),
                                          ),
                                        if (item.hasIssue &&
                                            item.issueMessage != null)
                                          Padding(
                                            padding:
                                                const EdgeInsets.only(top: 4),
                                            child: Text(
                                              item.issueMessage!,
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w700,
                                                color: tokens.statusError,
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
                        }),

                        // Promo Code Card
                        Container(
                          margin: EdgeInsets.only(bottom: tokens.space12),
                          padding: EdgeInsets.all(tokens.space12),
                          decoration: BoxDecoration(
                            color: cardColor,
                            borderRadius:
                                BorderRadius.circular(tokens.radiusLg),
                            border: Border.all(color: borderColor),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  key: const ValueKey<String>('cart-promo-input'),
                                  controller: _promoController,
                                  textInputAction: TextInputAction.done,
                                  decoration: InputDecoration(
                                    hintText: isAr
                                        ? 'أدخل كود الخصم...'
                                        : 'Enter promo code...',
                                    hintStyle: TextStyle(
                                      fontSize: 13,
                                      color: mutedColor,
                                    ),
                                    prefixIcon: Icon(
                                      Icons.local_offer_outlined,
                                      size: 18,
                                      color: mutedColor,
                                    ),
                                    filled: true,
                                    fillColor: tokens.surfaceSubtle,
                                    isDense: true,
                                    contentPadding: const EdgeInsets.symmetric(
                                      horizontal: 12,
                                      vertical: 12,
                                    ),
                                    border: OutlineInputBorder(
                                      borderRadius:
                                          BorderRadius.circular(tokens.radiusMd),
                                      borderSide: BorderSide(color: borderColor),
                                    ),
                                    enabledBorder: OutlineInputBorder(
                                      borderRadius:
                                          BorderRadius.circular(tokens.radiusMd),
                                      borderSide: BorderSide(color: borderColor),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              SizedBox(
                                height: 46,
                                child: FilledButton(
                                  key: const ValueKey<String>(
                                      'cart-apply-promo-btn'),
                                  style: FilledButton.styleFrom(
                                    backgroundColor: tokens.surfaceSubtle,
                                    foregroundColor: titleColor,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(
                                          tokens.radiusMd),
                                      side: BorderSide(color: borderColor),
                                    ),
                                  ),
                                  onPressed: () {
                                    final code = _promoController.text.trim();
                                    if (code.isEmpty) {
                                      _showSnack(
                                        context,
                                        isAr
                                            ? 'يرجى إدخال كود الخصم أولاً'
                                            : 'Please enter a promo code first',
                                      );
                                      return;
                                    }
                                    _showSnack(
                                      context,
                                      isAr
                                          ? 'أكواد الخصم غير مفعلة لهذا الطلب حالياً'
                                          : 'Promo codes are not active for this order yet',
                                    );
                                  },
                                  child: Text(
                                    isAr ? 'تطبيق' : 'Apply',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),

                        // Order Summary Card
                        Container(
                          padding: EdgeInsets.all(tokens.space16),
                          decoration: BoxDecoration(
                            color: cardColor,
                            borderRadius:
                                BorderRadius.circular(tokens.radiusLg),
                            border: Border.all(color: borderColor),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                isAr ? 'ملخص الطلب' : 'ORDER SUMMARY',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 0.7,
                                  color: mutedColor,
                                ),
                              ),
                              SizedBox(height: tokens.space12),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    isAr
                                        ? 'المنتجات (${ref.watch(cartCountProvider)})'
                                        : 'Items (${ref.watch(cartCountProvider)})',
                                    style: TextStyle(
                                      fontSize: 13,
                                      color: mutedColor,
                                    ),
                                  ),
                                  Text(
                                    _formatEgp(cart.subtotal, strings),
                                    style: TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                      color: titleColor,
                                      fontFeatures: const [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    isAr ? 'رسوم التوصيل' : 'Delivery Fee',
                                    style: TextStyle(
                                      fontSize: 13,
                                      color: mutedColor,
                                    ),
                                  ),
                                  Text(
                                    isAr
                                        ? 'تُحسب عند إتمام الطلب'
                                        : 'Calculated at checkout',
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      color: mutedColor,
                                    ),
                                  ),
                                ],
                              ),
                              Divider(height: 22, color: borderColor),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    isAr
                                        ? 'الإجمالي التقديري'
                                        : 'Estimated Total',
                                    style: TextStyle(
                                      fontSize: 14.5,
                                      fontWeight: FontWeight.w800,
                                      color: titleColor,
                                    ),
                                  ),
                                  Text(
                                    _formatEgp(cart.subtotal, strings),
                                    style: TextStyle(
                                      fontSize: 16.5,
                                      fontWeight: FontWeight.w800,
                                      color: accentTextColor,
                                      fontFeatures: const [
                                        FontFeature.tabularFigures(),
                                      ],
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
          if (cart.items.isNotEmpty)
            Container(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              decoration: BoxDecoration(
                color: cardColor,
                border: Border(top: BorderSide(color: borderColor)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          strings.subtotalLabel,
                          style: TextStyle(fontSize: 11.5, color: mutedColor),
                        ),
                        Text(
                          _formatEgp(cart.subtotal, strings),
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                            color: accentTextColor,
                            fontFeatures: const [FontFeature.tabularFigures()],
                          ),
                        ),
                      ],
                    ),
                  ),
                  ElevatedButton(
                    key: const ValueKey<String>('cart-checkout-btn'),
                    onPressed: cart.hasBlockingIssues
                        ? null
                        : () {
                            if (!auth.isAuthenticated) {
                              context.push(
                                '/login?redirect=%2Fcheckout&reason=checkout',
                              );
                              return;
                            }
                            context.push('/checkout');
                          },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: tokens.brandAccent,
                      foregroundColor: tokens.brandPrimary,
                      minimumSize: const Size(180, 48),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          strings.proceedToCheckout,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(width: 6),
                        const Icon(Icons.arrow_forward_rounded, size: 18),
                      ],
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
