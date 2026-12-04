import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/smart_network_image.dart';
import '../../auth/providers/auth_provider.dart';
import '../../home/providers/home_provider.dart';
import '../providers/cart_provider.dart';

class CartScreen extends ConsumerWidget {
  const CartScreen({super.key});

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
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(msg)));
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final cart = ref.watch(cartProvider);
    final auth = ref.watch(authProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return SafeArea(
      bottom: false,
      child: Column(
        children: [
          AppBar(
            title: Text(strings.cartTitle),
            automaticallyImplyLeading: false,
            actions: [
              if (cart.items.isNotEmpty)
                TextButton.icon(
                  onPressed: () async {
                    final err = await ref.read(cartProvider.notifier).clearAll();
                    if (err != null && context.mounted) {
                      _showSnack(context, err);
                    }
                  },
                  icon: const Icon(Icons.delete_sweep_outlined,
                      size: 18, color: Colors.redAccent),
                  label: Text(
                    isAr ? 'إفراغ' : 'Clear',
                    style: const TextStyle(color: Colors.redAccent),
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
                color: Colors.red.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.redAccent.withValues(alpha: 0.4)),
              ),
              child: Text(
                isAr
                    ? 'يرجى تعديل الكميات أو حذف الأصناف غير المتوفرة قبل إتمام الطلب.'
                    : 'Adjust quantities or remove unavailable items before checkout.',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: Colors.redAccent,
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
                              padding: const EdgeInsets.all(32),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const SizedBox(height: 48),
                                  Container(
                                    width: 72,
                                    height: 72,
                                    decoration: BoxDecoration(
                                      color: AppColors.accent
                                          .withValues(alpha: 0.14),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Icon(
                                      Icons.shopping_bag_outlined,
                                      size: 36,
                                      color: AppColors.accentHover,
                                    ),
                                  ),
                                  const SizedBox(height: 16),
                                  Text(
                                    strings.emptyCartTitle,
                                    style: TextStyle(
                                      fontSize: 17,
                                      fontWeight: FontWeight.w800,
                                      color: titleColor,
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    strings.emptyCartSubtitle,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                        fontSize: 13, color: mutedColor),
                                  ),
                                  const SizedBox(height: 20),
                                  ElevatedButton(
                                    onPressed: () => ref
                                        .read(activeNavIndexProvider.notifier)
                                        .state = 0,
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: AppColors.primary,
                                      foregroundColor: Colors.white,
                                      minimumSize: const Size(180, 44),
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
                      padding: const EdgeInsets.all(16),
                      children: cart.groupedByStore.entries.map((entry) {
                        final storeItems = entry.value;
                        final storeName = storeItems.first.storeName;
                        return Container(
                          margin: const EdgeInsets.only(bottom: 14),
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: cardColor,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: borderColor),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Icon(Icons.storefront_rounded,
                                      size: 17, color: AppColors.accentHover),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      storeName,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800,
                                        color: titleColor,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const Divider(height: 20),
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
                                        children: [
                                          ClipRRect(
                                            borderRadius:
                                                BorderRadius.circular(10),
                                            child: SizedBox(
                                              width: 56,
                                              height: 56,
                                              child: SmartNetworkImage(
                                                imageUrl: item.imageUrl,
                                                fit: BoxFit.cover,
                                                fallback: Container(
                                                  color: borderColor.withValues(
                                                      alpha: 0.3),
                                                  child: const Icon(
                                                    Icons.inventory_2_outlined,
                                                    size: 22,
                                                  ),
                                                ),
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 10),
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
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.w700,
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
                                                        fontSize: 11,
                                                        color: mutedColor,
                                                      ),
                                                    ),
                                                  ),
                                                const SizedBox(height: 3),
                                                Text(
                                                  _formatEgp(
                                                      item.unitPrice, strings),
                                                  style: const TextStyle(
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.w800,
                                                    color:
                                                        AppColors.accentHover,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                          Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              IconButton(
                                                onPressed: () async {
                                                  final err = await ref
                                                      .read(
                                                          cartProvider.notifier)
                                                      .updateQuantity(
                                                          item.lineKey,
                                                          item.quantity - 1);
                                                  if (err != null &&
                                                      context.mounted) {
                                                    _showSnack(context, err);
                                                  }
                                                },
                                                icon: const Icon(
                                                    Icons.remove_circle_outline,
                                                    size: 20),
                                              ),
                                              Text(
                                                '${item.quantity}',
                                                style: const TextStyle(
                                                    fontWeight:
                                                        FontWeight.w800),
                                              ),
                                              IconButton(
                                                onPressed: atMax
                                                    ? null
                                                    : () async {
                                                        final err = await ref
                                                            .read(cartProvider
                                                                .notifier)
                                                            .updateQuantity(
                                                                item.lineKey,
                                                                item.quantity +
                                                                    1);
                                                        if (err != null &&
                                                            context.mounted) {
                                                          _showSnack(
                                                              context, err);
                                                        }
                                                      },
                                                icon: const Icon(
                                                    Icons.add_circle_outline,
                                                    size: 20),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ),
                                      if (item.priceChanged)
                                        Padding(
                                          padding:
                                              const EdgeInsets.only(top: 4),
                                          child: Text(
                                            isAr
                                                ? 'تم تحديث سعر المنتج'
                                                : 'Price updated from live store offer',
                                            style: const TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w600,
                                              color: AppColors.accentHover,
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
                                            style: const TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color: Colors.redAccent,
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
                      }).toList(),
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
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: AppColors.accentHover,
                          ),
                        ),
                      ],
                    ),
                  ),
                  ElevatedButton(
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
                      backgroundColor: AppColors.primary,
                      foregroundColor: Colors.white,
                      minimumSize: const Size(170, 46),
                    ),
                    child: Text(strings.proceedToCheckout),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
