import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../models/product_models.dart';
import '../providers/products_provider.dart';

Future<bool> showStockAdjustmentSheet({
  required BuildContext context,
  required WidgetRef ref,
  required AppStrings strings,
  required String listingId,
  required String productTitle,
  required int currentStock,
}) async {
  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (_) => _StockAdjustmentSheet(
      strings: strings,
      listingId: listingId,
      productTitle: productTitle,
      currentStock: currentStock,
    ),
  );
  return result ?? false;
}

class _StockAdjustmentSheet extends ConsumerStatefulWidget {
  final AppStrings strings;
  final String listingId;
  final String productTitle;
  final int currentStock;

  const _StockAdjustmentSheet({
    required this.strings,
    required this.listingId,
    required this.productTitle,
    required this.currentStock,
  });

  @override
  ConsumerState<_StockAdjustmentSheet> createState() =>
      _StockAdjustmentSheetState();
}

class _StockAdjustmentSheetState extends ConsumerState<_StockAdjustmentSheet> {
  final _formKey = GlobalKey<FormState>();
  final _qtyController = TextEditingController();
  final _reasonController = TextEditingController();
  String _changeType = 'restock';
  bool _submitting = false;

  @override
  void dispose() {
    _qtyController.dispose();
    _reasonController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final qty = int.tryParse(_qtyController.text.trim()) ?? 0;

    if (_changeType == 'damaged' && widget.currentStock - qty < 0) {
      ShaabyatiToast.show(
        context,
        message: widget.strings.isAr
            ? 'لا يمكن أن يصبح المخزون سالباً.'
            : 'Stock cannot become negative.',
        type: ShaabyatiToastType.error,
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      await ref.read(productsRepositoryProvider).adjustInventory(
            listingId: widget.listingId,
            changeType: _changeType,
            quantityDelta: _changeType == 'recount' ? null : qty,
            newQuantity: _changeType == 'recount' ? qty : null,
            reason: _reasonController.text.trim(),
          );
      ref.invalidate(storeInventoryProvider);
      ref.invalidate(storeListingsProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: widget.strings.isAr
              ? 'تم تحديث المخزون وتسجيل الحركة'
              : 'Stock adjusted and audited',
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
    final tokens = context.tokens;
    final isAr = widget.strings.isAr;

    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: Container(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        child: Form(
          key: _formKey,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  widget.strings.adjustStockTitle,
                  style: Theme.of(context)
                      .textTheme
                      .titleMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                Text(
                  '${widget.productTitle} · ${isAr ? 'المتاح حالياً' : 'Current'}: ${widget.currentStock}',
                  style: TextStyle(color: tokens.textMuted, fontSize: 13),
                ),
                const SizedBox(height: 16),
                DropdownButtonFormField<String>(
                  initialValue: _changeType,
                  decoration: InputDecoration(
                    labelText: isAr ? 'نوع الحركة' : 'Adjustment Type',
                    border: const OutlineInputBorder(),
                  ),
                  items: [
                    DropdownMenuItem(
                      value: 'restock',
                      child: Text(isAr ? 'توريد / زيادة (+)' : 'Restock (+)'),
                    ),
                    DropdownMenuItem(
                      value: 'return',
                      child: Text(isAr ? 'مرتجع (+)' : 'Returned Stock (+)'),
                    ),
                    DropdownMenuItem(
                      value: 'damaged',
                      child: Text(isAr ? 'تالف / خصم (-)' : 'Damaged (-)'),
                    ),
                    DropdownMenuItem(
                      value: 'recount',
                      child: Text(
                          isAr ? 'جرد فعلي (تعيين الكمية)' : 'Recount (Set Exact)'),
                    ),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _changeType = v);
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _qtyController,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: _changeType == 'recount'
                        ? (isAr ? 'الكمية الفعلية الجديدة' : 'New Exact Quantity')
                        : (isAr ? 'الكمية' : 'Quantity'),
                    border: const OutlineInputBorder(),
                  ),
                  validator: (val) {
                    final parsed = int.tryParse((val ?? '').trim());
                    if (parsed == null) {
                      return isAr ? 'أدخل رقماً صحيحاً' : 'Enter a valid integer';
                    }
                    if (_changeType == 'recount' && parsed < 0) {
                      return isAr ? 'لا يمكن أن تكون سالبة' : 'Cannot be negative';
                    }
                    if (_changeType != 'recount' && parsed <= 0) {
                      return isAr ? 'أدخل كمية أكبر من صفر' : 'Must be > 0';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _reasonController,
                  maxLines: 2,
                  decoration: InputDecoration(
                    labelText: widget.strings.adjustmentReasonLabel,
                    border: const OutlineInputBorder(),
                  ),
                  validator: (val) {
                    if ((val ?? '').trim().length < 3) {
                      return isAr
                          ? 'يرجى كتابة السبب (3 أحرف على الأقل)'
                          : 'Please enter a reason (min 3 chars)';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 18),
                ElevatedButton(
                  onPressed: _submitting ? null : _submit,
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
                          isAr ? 'تأكيد التعديل' : 'Confirm Adjustment',
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class InventoryHistoryScreen extends ConsumerWidget {
  final String listingId;
  final String productTitle;
  final AppStrings strings;

  const InventoryHistoryScreen({
    super.key,
    required this.listingId,
    required this.productTitle,
    required this.strings,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final isAr = strings.isAr;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.movementHistoryTitle),
      ),
      body: FutureBuilder<List<InventoryMovementItem>>(
        future:
            ref.read(productsRepositoryProvider).fetchInventoryMovements(listingId),
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Text(
                isAr ? 'تعذر تحميل سجل الحركات' : 'Failed to load movement history',
                style: TextStyle(color: tokens.textMuted),
              ),
            );
          }
          final items = snapshot.data ?? const [];
          if (items.isEmpty) {
            return Center(
              child: Text(
                isAr ? 'لا توجد حركات مخزون مسجلة بعد' : 'No inventory movements yet',
                style: TextStyle(color: tokens.textMuted),
              ),
            );
          }
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (context, i) {
              final m = items[i];
              final isPositive = m.quantityDelta >= 0;
              return Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: tokens.surfaceElevated,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: (isPositive
                                ? AppColors.success
                                : AppColors.error)
                            .withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '${isPositive ? '+' : ''}${m.quantityDelta}',
                        style: TextStyle(
                          color: isPositive
                              ? AppColors.success
                              : AppColors.error,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            m.changeType.toUpperCase(),
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                          if (m.reason != null && m.reason!.isNotEmpty) ...[
                            const SizedBox(height: 2),
                            Text(
                              m.reason!,
                              style: TextStyle(
                                  color: tokens.textSecondary, fontSize: 13),
                            ),
                          ],
                          const SizedBox(height: 4),
                          Text(
                            '${m.quantityBefore} → ${m.quantityAfter}${m.actor != null ? ' · ${m.actor}' : ''}',
                            style:
                                TextStyle(color: tokens.textMuted, fontSize: 11),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}

Future<bool> showPromoFormSheet({
  required BuildContext context,
  required WidgetRef ref,
  required AppStrings strings,
  required String storeId,
  required List<MerchantListing> storeListings,
  MerchantDiscountPromo? existingPromo,
}) async {
  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (_) => _PromoFormSheet(
      strings: strings,
      storeId: storeId,
      storeListings: storeListings,
      existingPromo: existingPromo,
    ),
  );
  return result ?? false;
}

class _PromoFormSheet extends ConsumerStatefulWidget {
  final AppStrings strings;
  final String storeId;
  final List<MerchantListing> storeListings;
  final MerchantDiscountPromo? existingPromo;

  const _PromoFormSheet({
    required this.strings,
    required this.storeId,
    required this.storeListings,
    this.existingPromo,
  });

  @override
  ConsumerState<_PromoFormSheet> createState() => _PromoFormSheetState();
}

class _PromoFormSheetState extends ConsumerState<_PromoFormSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _titleController;
  late final TextEditingController _pctController;
  late final Set<String> _selectedIds;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _titleController =
        TextEditingController(text: widget.existingPromo?.title ?? '');
    _pctController = TextEditingController(
      text: widget.existingPromo != null
          ? (widget.existingPromo!.discountPercentage % 1 == 0
              ? widget.existingPromo!.discountPercentage.toStringAsFixed(0)
              : widget.existingPromo!.discountPercentage.toStringAsFixed(2))
          : '',
    );
    _selectedIds = widget.existingPromo != null
        ? widget.existingPromo!.listings.map((e) => e.id).toSet()
        : <String>{};
  }

  @override
  void dispose() {
    _titleController.dispose();
    _pctController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_selectedIds.isEmpty) {
      ShaabyatiToast.show(
        context,
        message: widget.strings.isAr
            ? 'اختر منتجاً واحداً على الأقل للعرض'
            : 'Select at least one product for the promo',
        type: ShaabyatiToastType.error,
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final payload = {
        'title': _titleController.text.trim(),
        'discount_percentage': double.parse(_pctController.text.trim()),
        'listing_ids': _selectedIds.toList(),
      };
      if (widget.existingPromo != null) {
        await ref.read(productsRepositoryProvider).updateDiscount(
              discountId: widget.existingPromo!.id,
              payload: payload,
            );
      } else {
        await ref.read(productsRepositoryProvider).createDiscount(
              storeId: widget.storeId,
              payload: payload,
            );
      }
      ref.invalidate(storeDiscountsProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: widget.strings.isAr
              ? 'تم حفظ العرض الترويجي بنجاح'
              : 'Promo campaign saved successfully',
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
    final tokens = context.tokens;
    final isAr = widget.strings.isAr;

    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: Container(
        constraints: BoxConstraints(
          maxHeight: MediaQuery.of(context).size.height * 0.85,
        ),
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                widget.existingPromo != null
                    ? (isAr ? 'تعديل العرض الترويجي' : 'Edit Promo')
                    : widget.strings.createPromoBtn,
                style: Theme.of(context)
                    .textTheme
                    .titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _titleController,
                decoration: InputDecoration(
                  labelText: widget.strings.promoTitleLabel,
                  border: const OutlineInputBorder(),
                ),
                validator: (v) => (v == null || v.trim().length < 2)
                    ? (isAr ? 'أدخل عنوان العرض' : 'Enter promo title')
                    : null,
              ),
              const SizedBox(height: 10),
              TextFormField(
                controller: _pctController,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                decoration: InputDecoration(
                  labelText: widget.strings.discountPctLabel,
                  border: const OutlineInputBorder(),
                ),
                validator: (v) {
                  final pct = double.tryParse((v ?? '').trim());
                  if (pct == null || pct <= 0 || pct > 95) {
                    return isAr ? 'أدخل نسبة بين 1 و 95' : 'Enter 1 to 95%';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              Text(
                widget.strings.selectPromoProductsLabel,
                style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
              ),
              const SizedBox(height: 6),
              Flexible(
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: widget.storeListings.length,
                  itemBuilder: (_, idx) {
                    final item = widget.storeListings[idx];
                    final checked = _selectedIds.contains(item.id);
                    return CheckboxListTile(
                      dense: true,
                      value: checked,
                      title: Text(item.displayName(isAr)),
                      subtitle: Text('${item.price.toStringAsFixed(2)} EGP'),
                      onChanged: (val) {
                        setState(() {
                          if (val == true) {
                            _selectedIds.add(item.id);
                          } else {
                            _selectedIds.remove(item.id);
                          }
                        });
                      },
                    );
                  },
                ),
              ),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: _submitting ? null : _submit,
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
                        isAr ? 'حفظ وتطبيق العرض' : 'Save & Apply Promo',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
