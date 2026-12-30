import 'package:cached_network_image/cached_network_image.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/product_models.dart';
import '../providers/products_provider.dart';

class ClaimProductScreen extends ConsumerStatefulWidget {
  const ClaimProductScreen({super.key});

  @override
  ConsumerState<ClaimProductScreen> createState() => _ClaimProductScreenState();
}

class _ClaimProductScreenState extends ConsumerState<ClaimProductScreen> {
  final _searchController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  final _priceController = TextEditingController();
  final _comparePriceController = TextEditingController();
  final _stockController = TextEditingController(text: '1');
  final _skuController = TextEditingController();

  bool _searching = false;
  bool _submitting = false;
  String? _searchError;
  List<CanonicalProductSummary> _results = const [];
  CanonicalProductSummary? _selectedProduct;
  ProductVariantSummary? _selectedVariant;
  String _condition = 'new';

  @override
  void initState() {
    super.initState();
    Future.microtask(() => _runSearch(''));
  }

  @override
  void dispose() {
    _searchController.dispose();
    _priceController.dispose();
    _comparePriceController.dispose();
    _stockController.dispose();
    _skuController.dispose();
    super.dispose();
  }

  Future<void> _runSearch(String query) async {
    setState(() {
      _searching = true;
      _searchError = null;
    });
    try {
      final list = await ref
          .read(productsRepositoryProvider)
          .searchCanonicalCatalog(query: query);
      if (mounted) {
        setState(() => _results = list);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _results = const [];
          _searchError = e.toString();
        });
      }
    } finally {
      if (mounted) setState(() => _searching = false);
    }
  }

  Future<void> _submitOffer({
    required AppStrings strings,
    required bool submitForReview,
  }) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_selectedVariant == null) return;

    final ctx = ref.read(merchantContextProvider);
    final store =
        ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);
    if (store == null) return;

    setState(() => _submitting = true);
    try {
      await ref.read(productsRepositoryProvider).createListing(
        storeId: store.id,
        payload: {
          'product_variant_id': _selectedVariant!.id,
          'price': double.parse(_priceController.text.trim()),
          if (_comparePriceController.text.trim().isNotEmpty)
            'compare_at_price':
                double.parse(_comparePriceController.text.trim()),
          'condition': _condition,
          'stock_quantity': int.parse(_stockController.text.trim()),
          if (_skuController.text.trim().isNotEmpty)
            'seller_sku': _skuController.text.trim(),
          'submit_for_review': submitForReview,
        },
      );
      ref.invalidate(storeListingsProvider);
      ref.invalidate(storeInventoryProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: strings.isAr
              ? 'تمت إضافة عرض المتجر بنجاح'
              : 'Store offer added successfully',
        );
        Navigator.of(context).pop(true);
      }
    } on DioException catch (e) {
      if (mounted) {
        final msg = (e.response?.data is Map
                ? e.response?.data['message']?.toString()
                : null) ??
            e.message ??
            'Failed';
        ShaabyatiToast.show(context, message: msg, type: ShaabyatiToastType.error);
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.claimExistingTitle),
      ),
      body: _selectedProduct == null
          ? Column(
              children: [
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: TextField(
                    controller: _searchController,
                    textInputAction: TextInputAction.search,
                    onSubmitted: _runSearch,
                    decoration: InputDecoration(
                      hintText: isAr
                          ? 'ابحث بالاسم أو الماركة أو الموديل أو الباركود...'
                          : 'Search by name, brand, model, or GTIN...',
                      prefixIcon: const Icon(Icons.search),
                      suffixIcon: IconButton(
                        icon: const Icon(Icons.arrow_forward),
                        onPressed: () => _runSearch(_searchController.text),
                      ),
                      border: const OutlineInputBorder(),
                    ),
                  ),
                ),
                if (_searching) const LinearProgressIndicator(),
                Expanded(
                  child: _searchError != null && !_searching
                      ? Center(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                isAr
                                    ? 'تعذر البحث في الكتالوج، تحقق من الاتصال'
                                    : 'Failed to search catalog. Check your connection.',
                                style: TextStyle(color: tokens.textMuted),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 12),
                              OutlinedButton(
                                onPressed: () =>
                                    _runSearch(_searchController.text),
                                child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
                              ),
                            ],
                          ),
                        )
                      : _results.isEmpty && !_searching
                      ? Center(
                          child: Text(
                            isAr
                                ? 'لم يتم العثور على منتجات مطابقة'
                                : 'No canonical products found',
                            style: TextStyle(color: tokens.textMuted),
                          ),
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                          itemCount: _results.length,
                          separatorBuilder: (_, _) =>
                              const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final product = _results[idx];
                            return InkWell(
                              borderRadius: BorderRadius.circular(14),
                              onTap: product.variants.isEmpty
                                  ? null
                                  : () {
                                      setState(() {
                                        _selectedProduct = product;
                                        _selectedVariant =
                                            product.variants.first;
                                      });
                                    },
                              child: Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: tokens.surfaceElevated,
                                  borderRadius: BorderRadius.circular(14),
                                  border:
                                      Border.all(color: tokens.borderSubtle),
                                ),
                                child: Row(
                                  children: [
                                    ClipRRect(
                                      borderRadius: BorderRadius.circular(10),
                                      child: product.imageUrl != null &&
                                              product.imageUrl!.isNotEmpty
                                          ? CachedNetworkImage(
                                              imageUrl: product.imageUrl!,
                                              width: 56,
                                              height: 56,
                                              fit: BoxFit.cover,
                                              errorWidget: (_, _, _) =>
                                                  _placeholderBox(tokens),
                                            )
                                          : _placeholderBox(tokens),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            product.displayName(isAr),
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                          const SizedBox(height: 3),
                                          Text(
                                            [
                                              if (product.brandName != null)
                                                product.brandName!,
                                              if (product.model != null)
                                                product.model!,
                                            ].join(' · '),
                                            style: TextStyle(
                                              color: tokens.textMuted,
                                              fontSize: 12,
                                            ),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            '${product.variants.length} ${isAr ? 'خيارات متاحة' : 'variant(s)'}',
                                            style: const TextStyle(
                                              color: AppColors.accent,
                                              fontSize: 12,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const Icon(Icons.chevron_right),
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                ),
              ],
            )
          : Form(
              key: _formKey,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                _selectedProduct!.displayName(isAr),
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700, fontSize: 15),
                              ),
                              if (_selectedProduct!.brandName != null)
                                Text(
                                  _selectedProduct!.brandName!,
                                  style: TextStyle(
                                      color: tokens.textMuted, fontSize: 12),
                                ),
                            ],
                          ),
                        ),
                        TextButton(
                          onPressed: () => setState(() {
                            _selectedProduct = null;
                            _selectedVariant = null;
                          }),
                          child: Text(isAr ? 'تغيير' : 'Change'),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  DropdownButtonFormField<int>(
                    initialValue: _selectedVariant?.id,
                    decoration: InputDecoration(
                      labelText: isAr ? 'اختر الإصدار / الخيار' : 'Select Variant',
                      border: const OutlineInputBorder(),
                    ),
                    items: _selectedProduct!.variants
                        .map(
                          (v) => DropdownMenuItem<int>(
                            value: v.id,
                            child: Text(
                              v.gtin != null && v.gtin!.isNotEmpty
                                  ? '${v.optionSignature} (${v.gtin})'
                                  : v.optionSignature,
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: (id) {
                      setState(() {
                        _selectedVariant = _selectedProduct!.variants
                            .firstWhere((v) => v.id == id);
                      });
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _priceController,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    decoration: InputDecoration(
                      labelText: strings.priceLabel,
                      border: const OutlineInputBorder(),
                    ),
                    validator: (v) {
                      final parsed = double.tryParse((v ?? '').trim());
                      if (parsed == null || parsed <= 0) {
                        return isAr ? 'أدخل سعراً صالحاً' : 'Enter valid price';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _comparePriceController,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    decoration: InputDecoration(
                      labelText: strings.compareAtPriceLabel,
                      border: const OutlineInputBorder(),
                    ),
                    validator: (v) {
                      final raw = (v ?? '').trim();
                      if (raw.isEmpty) return null;
                      final compareAt = double.tryParse(raw);
                      final price =
                          double.tryParse(_priceController.text.trim());
                      if (compareAt == null || compareAt <= 0) {
                        return isAr ? 'أدخل سعراً صالحاً' : 'Enter valid price';
                      }
                      if (price != null && compareAt <= price) {
                        return isAr
                            ? 'يجب أن يكون أكبر من سعر البيع'
                            : 'Must be greater than selling price';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _stockController,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(
                      labelText: strings.stockLabel,
                      border: const OutlineInputBorder(),
                    ),
                    validator: (v) {
                      final parsed = int.tryParse((v ?? '').trim());
                      if (parsed == null || parsed < 0) {
                        return isAr ? 'أدخل كمية صحيحة' : 'Enter valid stock';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _condition,
                    decoration: InputDecoration(
                      labelText: strings.conditionLabel,
                      border: const OutlineInputBorder(),
                    ),
                    items: [
                      DropdownMenuItem(
                          value: 'new', child: Text(isAr ? 'جديد' : 'New')),
                      DropdownMenuItem(
                          value: 'used', child: Text(isAr ? 'مستعمل' : 'Used')),
                      DropdownMenuItem(
                          value: 'refurbished',
                          child: Text(isAr ? 'مجدد' : 'Refurbished')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => _condition = v);
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _skuController,
                    decoration: InputDecoration(
                      labelText: strings.skuLabel,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 20),
                  ElevatedButton(
                    onPressed: _submitting
                        ? null
                        : () =>
                            _submitOffer(strings: strings, submitForReview: true),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.accent,
                      foregroundColor: AppColors.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: _submitting
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(
                            strings.submitForReviewBtn,
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                  ),
                  const SizedBox(height: 10),
                  OutlinedButton(
                    onPressed: _submitting
                        ? null
                        : () => _submitOffer(
                            strings: strings, submitForReview: false),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(strings.saveDraftBtn),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _placeholderBox(ShaabyatiTokens tokens) {
    return Container(
      width: 56,
      height: 56,
      color: tokens.surfaceElevated,
      child: Icon(Icons.inventory_2_outlined, color: tokens.textMuted),
    );
  }
}
