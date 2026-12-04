import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../auth/providers/auth_provider.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';
import '../../home/widgets/product_card.dart';

final remoteWishlistProvider =
    FutureProvider<List<ProductItem>>((ref) async {
  final auth = ref.watch(authProvider);
  if (!auth.isAuthenticated) return const [];
  try {
    final res = await ref.read(dioProvider).get(ApiEndpoints.wishlist);
    final raw = (res.data?['data'] as List<dynamic>?) ?? [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(ProductItem.fromJson)
        .toList();
  } catch (_) {
    return const [];
  }
});

class WishlistScreen extends ConsumerWidget {
  const WishlistScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final wishlistIds = ref.watch(wishlistIdsProvider);
    final remoteAsync = ref.watch(remoteWishlistProvider);

    if (!auth.isAuthenticated) {
      return Scaffold(
        appBar: AppBar(title: Text(strings.myWishlist)),
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(32),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.favorite_border_rounded,
                    size: 56, color: AppColors.accent),
                const SizedBox(height: 16),
                Text(
                  strings.signInRequiredTitle,
                  style: const TextStyle(
                      fontSize: 18, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 8),
                Text(
                  strings.guestAccountSubtitle,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      fontSize: 13, color: AppColors.textMutedLight),
                ),
                const SizedBox(height: 20),
                ElevatedButton(
                  onPressed: () => context.push('/login'),
                  child: Text(strings.signInButton),
                ),
              ],
            ),
          ),
        ),
      );
    }

    final items = remoteAsync.valueOrNull ?? const [];

    return Scaffold(
      appBar: AppBar(title: Text(strings.myWishlist)),
      body: items.isEmpty
          ? Center(
              child: Text(
                strings.emptyFeedTitle,
                style: const TextStyle(color: AppColors.textMutedLight),
              ),
            )
          : GridView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: items.length,
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 0.62,
              ),
              itemBuilder: (_, idx) {
                final item = items[idx];
                return ProductCard(
                  product: item,
                  strings: strings,
                  isAr: isAr,
                  isFavorite: wishlistIds.contains(item.productId),
                  onTap: () =>
                      context.push('/products/${item.slug}', extra: item),
                  onFavoriteTap: () => ref
                      .read(wishlistIdsProvider.notifier)
                      .toggle(item.productId),
                  onAddToCartTap: () => ref
                      .read(cartProvider.notifier)
                      .addProductSummary(item, isAr: isAr),
                );
              },
            ),
    );
  }
}
