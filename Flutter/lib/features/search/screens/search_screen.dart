import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';
import '../../home/widgets/product_card.dart';

class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final TextEditingController _controller = TextEditingController();
  Timer? _debounce;
  String _query = '';
  bool _loading = false;
  List<ProductItem> _apiProducts = [];

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  void _onQueryChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 300), () async {
      final q = value.trim();
      if (!mounted) return;
      setState(() {
        _query = q;
        _loading = q.isNotEmpty;
      });

      if (q.isEmpty) {
        setState(() => _apiProducts = []);
        return;
      }

      try {
        final dio = ref.read(dioProvider);
        final res = await dio.get(
          ApiEndpoints.catalogSearch,
          queryParameters: {'q': q, 'per_page': 20},
        );
        final raw = (res.data?['data'] as List<dynamic>?) ?? [];
        if (mounted) {
          setState(() {
            _apiProducts = raw
                .whereType<Map<String, dynamic>>()
                .map(ProductItem.fromJson)
                .toList();
            _loading = false;
          });
        }
      } catch (_) {
        if (mounted) setState(() => _loading = false);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final feed = ref.watch(homeFeedProvider).valueOrNull;
    final wishlistIds = ref.watch(wishlistIdsProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    final qLower = _query.toLowerCase();
    final matchedDistricts = (feed?.districts ?? [])
        .where((d) =>
            d.nameAr.toLowerCase().contains(qLower) ||
            d.nameEn.toLowerCase().contains(qLower))
        .toList();
    final matchedStores = (feed?.nearbyStores ?? [])
        .where((s) =>
            s.nameAr.toLowerCase().contains(qLower) ||
            s.nameEn.toLowerCase().contains(qLower))
        .toList();

    final products = _apiProducts;

    return Scaffold(
      appBar: AppBar(
        titleSpacing: 0,
        title: Padding(
          padding: const EdgeInsetsDirectional.only(end: 16),
          child: TextField(
            controller: _controller,
            autofocus: true,
            onChanged: _onQueryChanged,
            decoration: InputDecoration(
              hintText: strings.searchGlobalPlaceholder,
              prefixIcon: const Icon(Icons.search_rounded, size: 20),
              suffixIcon: _controller.text.isNotEmpty
                  ? IconButton(
                      onPressed: () {
                        _controller.clear();
                        _onQueryChanged('');
                      },
                      icon: const Icon(Icons.close_rounded, size: 18),
                    )
                  : null,
              isDense: true,
              contentPadding: const EdgeInsets.symmetric(vertical: 10),
            ),
          ),
        ),
      ),
      body: _query.isEmpty
          ? ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(
                  strings.trendingSearches,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: (isAr
                          ? [
                              'سامسونج',
                              'لاب توب',
                              'شارع عبد العزيز',
                              'مول البستان',
                              'أنكر',
                            ]
                          : [
                              'Samsung',
                              'Laptop',
                              'Abdel Aziz',
                              'El-Bustan',
                              'Anker',
                            ])
                      .map(
                        (tag) => ActionChip(
                          label: Text(tag),
                          onPressed: () {
                            _controller.text = tag;
                            _onQueryChanged(tag);
                          },
                        ),
                      )
                      .toList(),
                ),
              ],
            )
          : _loading
              ? const Center(child: ShaabyatiLoader())
              : (products.isEmpty &&
                      matchedDistricts.isEmpty &&
                      matchedStores.isEmpty)
                  ? Center(
                      child: Text(
                        strings.noSearchResults,
                        style: TextStyle(color: mutedColor),
                      ),
                    )
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        if (matchedDistricts.isNotEmpty) ...[
                          Text(
                            strings.marketsDirectoryTitle,
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 6),
                          ...matchedDistricts.map(
                            (d) => ListTile(
                              leading: const Icon(Icons.storefront_rounded,
                                  color: AppColors.accentHover),
                              title: Text(isAr ? d.nameAr : d.nameEn),
                              subtitle: Text(isAr ? d.cityAr : d.cityEn),
                              onTap: () =>
                                  context.push('/markets/${d.slug}', extra: d),
                            ),
                          ),
                          const SizedBox(height: 12),
                        ],
                        if (matchedStores.isNotEmpty) ...[
                          Text(
                            strings.participatingStoresLabel,
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 6),
                          ...matchedStores.map(
                            (s) => ListTile(
                              leading: const Icon(Icons.store_rounded,
                                  color: AppColors.primary),
                              title: Text(isAr ? s.nameAr : s.nameEn),
                              subtitle:
                                  Text(isAr ? s.districtAr : s.districtEn),
                              onTap: () =>
                                  context.push('/stores/${s.id}', extra: s),
                            ),
                          ),
                          const SizedBox(height: 12),
                        ],
                        if (products.isNotEmpty) ...[
                          Text(
                            strings.productsCountLabel(products.length),
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 10),
                          GridView.builder(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemCount: products.length,
                            gridDelegate:
                                const SliverGridDelegateWithFixedCrossAxisCount(
                              crossAxisCount: 2,
                              mainAxisSpacing: 12,
                              crossAxisSpacing: 12,
                              childAspectRatio: 0.62,
                            ),
                            itemBuilder: (_, i) {
                              final item = products[i];
                              return ProductCard(
                                product: item,
                                strings: strings,
                                isAr: isAr,
                                isFavorite:
                                    wishlistIds.contains(item.productId),
                                onTap: () => context.push(
                                  '/products/${item.slug}',
                                  extra: item,
                                ),
                                onFavoriteTap: () => ref
                                    .read(wishlistIdsProvider.notifier)
                                    .toggle(item.productId),
                                onAddToCartTap: () => ref
                                    .read(cartProvider.notifier)
                                    .addProductSummary(item, isAr: isAr),
                              );
                            },
                          ),
                        ],
                      ],
                    ),
    );
  }
}
