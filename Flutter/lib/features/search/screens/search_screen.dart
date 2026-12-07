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
  String _sort = 'default';
  String? _selectedBrandSlug;
  String? _selectedBrandName;
  bool _inStockOnly = false;
  bool _loading = false;
  List<ProductItem> _apiProducts = [];
  List<Map<String, dynamic>> _suggestedBrands = [];
  List<Map<String, dynamic>> _suggestedCategories = [];

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  Future<void> _executeSearch() async {
    final q = _controller.text.trim();
    if (!mounted) return;
    setState(() {
      _query = q;
      _loading = q.isNotEmpty || _selectedBrandSlug != null;
    });

    if (q.isEmpty && _selectedBrandSlug == null) {
      setState(() {
        _apiProducts = [];
        _suggestedBrands = [];
        _suggestedCategories = [];
        _loading = false;
      });
      return;
    }

    try {
      final dio = ref.read(dioProvider);
      final futures = <Future<dynamic>>[
        dio.get(
          ApiEndpoints.catalogSearch,
          queryParameters: {
            if (q.isNotEmpty) 'q': q,
            if (_selectedBrandSlug != null) 'brand': _selectedBrandSlug,
            if (_sort != 'default') 'sort': _sort,
            if (_inStockOnly) 'in_stock': 1,
            'per_page': 20,
          },
        ),
        if (q.length >= 2)
          dio.get(
            ApiEndpoints.catalogSuggestions,
            queryParameters: {'q': q},
          ),
      ];
      final results = await Future.wait(futures);
      final searchRes = results[0];
      final raw = (searchRes.data?['data'] as List<dynamic>?) ?? [];
      var products = raw
          .whereType<Map<String, dynamic>>()
          .map(ProductItem.fromJson)
          .toList();
      if (_inStockOnly) {
        products = products.where((p) => p.stock > 0).toList();
      }

      var sBrands = <Map<String, dynamic>>[];
      var sCategories = <Map<String, dynamic>>[];
      if (results.length > 1) {
        final sData = results[1].data?['data'] as Map<String, dynamic>? ?? {};
        sBrands = (sData['brands'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        sCategories = (sData['categories'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
      }

      if (mounted) {
        setState(() {
          _apiProducts = products;
          _suggestedBrands = sBrands;
          _suggestedCategories = sCategories;
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _onQueryChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 300), _executeSearch);
  }

  void _openFilterSheet(bool isAr) {
    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  isAr ? 'تصفية وترتيب البحث' : 'Filter & Sort Search',
                  style: const TextStyle(
                      fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: _sort,
                  decoration: InputDecoration(
                    labelText: isAr ? 'الترتيب' : 'Sort By',
                    border: const OutlineInputBorder(),
                  ),
                  items: [
                    DropdownMenuItem(
                        value: 'default',
                        child: Text(isAr ? 'الأكثر تطابقاً' : 'Relevance')),
                    DropdownMenuItem(
                        value: 'price_asc',
                        child: Text(
                            isAr ? 'السعر: الأقل أولاً' : 'Price: Low to High')),
                    DropdownMenuItem(
                        value: 'price_desc',
                        child: Text(
                            isAr ? 'السعر: الأعلى أولاً' : 'Price: High to Low')),
                    DropdownMenuItem(
                        value: 'newest',
                        child: Text(isAr ? 'الأحدث' : 'Newest')),
                  ],
                  onChanged: (v) {
                    if (v != null) setModalState(() => _sort = v);
                  },
                ),
                const SizedBox(height: 8),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(isAr ? 'المتوفر في المخزون فقط' : 'In Stock Only'),
                  value: _inStockOnly,
                  onChanged: (v) => setModalState(() => _inStockOnly = v),
                ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () {
                    Navigator.pop(ctx);
                    _executeSearch();
                  },
                  child: Text(isAr ? 'تطبيق' : 'Apply'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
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
        actions: [
          IconButton(
            tooltip: isAr ? 'تصفية وترتيب' : 'Filter & Sort',
            onPressed: () => _openFilterSheet(isAr),
            icon: const Icon(Icons.tune_rounded),
          ),
        ],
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
      body: (_query.isEmpty && _selectedBrandSlug == null)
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
                      matchedStores.isEmpty &&
                      _suggestedBrands.isEmpty &&
                      _suggestedCategories.isEmpty)
                  ? Center(
                      child: Text(
                        strings.noSearchResults,
                        style: TextStyle(color: mutedColor),
                      ),
                    )
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        if (_selectedBrandSlug != null)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: Wrap(
                              children: [
                                Chip(
                                  label: Text(
                                    '${isAr ? 'الماركة:' : 'Brand:'} ${_selectedBrandName ?? _selectedBrandSlug}',
                                  ),
                                  onDeleted: () {
                                    setState(() {
                                      _selectedBrandSlug = null;
                                      _selectedBrandName = null;
                                    });
                                    _executeSearch();
                                  },
                                ),
                              ],
                            ),
                          ),
                        if (_suggestedBrands.isNotEmpty) ...[
                          Text(
                            isAr ? 'العلامات التجارية المقترحة' : 'Suggested Brands',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 8,
                            runSpacing: 6,
                            children: _suggestedBrands
                                .map(
                                  (b) => ActionChip(
                                    label: Text((b['name'] ?? '').toString()),
                                    onPressed: () {
                                      setState(() {
                                        _selectedBrandSlug = b['slug']?.toString();
                                        _selectedBrandName = b['name']?.toString();
                                      });
                                      _executeSearch();
                                    },
                                  ),
                                )
                                .toList(),
                          ),
                          const SizedBox(height: 12),
                        ],
                        if (_suggestedCategories.isNotEmpty) ...[
                          Text(
                            isAr ? 'الأقسام المقترحة' : 'Suggested Categories',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 8,
                            runSpacing: 6,
                            children: _suggestedCategories
                                .map(
                                  (c) => ActionChip(
                                    label: Text(
                                      isAr
                                          ? (c['name_ar'] ?? c['name_en'] ?? '').toString()
                                          : (c['name_en'] ?? c['name_ar'] ?? '').toString(),
                                    ),
                                    onPressed: () => context.push(
                                      '/categories/${c['slug']}',
                                      extra: isAr ? c['name_ar'] : c['name_en'],
                                    ),
                                  ),
                                )
                                .toList(),
                          ),
                          const SizedBox(height: 12),
                        ],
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
