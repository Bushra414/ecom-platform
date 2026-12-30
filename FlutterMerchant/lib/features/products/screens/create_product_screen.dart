import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/product_models.dart';
import '../providers/products_provider.dart';

class CreateProductScreen extends ConsumerStatefulWidget {
  const CreateProductScreen({super.key});

  @override
  ConsumerState<CreateProductScreen> createState() =>
      _CreateProductScreenState();
}

class _CreateProductScreenState extends ConsumerState<CreateProductScreen> {
  final _formKey = GlobalKey<FormState>();
  final _picker = ImagePicker();

  final _nameArController = TextEditingController();
  final _nameEnController = TextEditingController();
  final _modelController = TextEditingController();
  final _gtinController = TextEditingController();
  final _descArController = TextEditingController();
  final _optionSigController = TextEditingController(text: 'standard');
  final _priceController = TextEditingController();
  final _stockController = TextEditingController(text: '1');
  final _skuController = TextEditingController();

  int? _selectedCategoryId;
  int? _selectedBrandId;
  String _condition = 'new';
  final Map<int, dynamic> _dynamicAttrValues = {};
  final List<XFile> _pickedImages = [];
  bool _submitting = false;

  @override
  void dispose() {
    _nameArController.dispose();
    _nameEnController.dispose();
    _modelController.dispose();
    _gtinController.dispose();
    _descArController.dispose();
    _optionSigController.dispose();
    _priceController.dispose();
    _stockController.dispose();
    _skuController.dispose();
    super.dispose();
  }

  List<CategoryOption> _flattenAssignable(List<CategoryOption> nodes) {
    final result = <CategoryOption>[];
    for (final node in nodes) {
      if (node.isAssignable || node.children.isEmpty) {
        result.add(node);
      }
      if (node.children.isNotEmpty) {
        result.addAll(_flattenAssignable(node.children));
      }
    }
    return result;
  }

  Future<void> _pickImages(ImageSource source) async {
    if (source == ImageSource.gallery) {
      final list = await _picker.pickMultiImage(
          maxWidth: 1600, maxHeight: 1600, imageQuality: 82);
      if (list.isNotEmpty) setState(() => _pickedImages.addAll(list));
    } else {
      final photo = await _picker.pickImage(
          source: ImageSource.camera,
          maxWidth: 1600,
          maxHeight: 1600,
          imageQuality: 82);
      if (photo != null) setState(() => _pickedImages.add(photo));
    }
  }

  Future<void> _submit({
    required AppStrings strings,
    required bool submitForReview,
  }) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_selectedCategoryId == null) return;

    final ctx = ref.read(merchantContextProvider);
    final business = ctx.activeBusiness;
    final store =
        ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);
    if (business == null || store == null) return;

    setState(() => _submitting = true);
    try {
      final repo = ref.read(productsRepositoryProvider);
      final attrsPayload = <String, dynamic>{};
      _dynamicAttrValues.forEach((key, val) {
        if (val != null && val.toString().trim().isNotEmpty) {
          attrsPayload[key.toString()] = val;
        }
      });

      final proposed = await repo.proposeProduct(
        merchantId: business.id,
        payload: {
          'name_ar': _nameArController.text.trim(),
          if (_nameEnController.text.trim().isNotEmpty)
            'name_en': _nameEnController.text.trim(),
          'primary_category_id': _selectedCategoryId,
          if (_selectedBrandId != null) 'brand_id': _selectedBrandId,
          if (_modelController.text.trim().isNotEmpty)
            'model': _modelController.text.trim(),
          if (_gtinController.text.trim().isNotEmpty)
            'gtin': _gtinController.text.trim(),
          if (_descArController.text.trim().isNotEmpty)
            'description_ar': _descArController.text.trim(),
          'option_signature': _optionSigController.text.trim().isEmpty
              ? 'standard'
              : _optionSigController.text.trim(),
          if (attrsPayload.isNotEmpty) 'attributes': attrsPayload,
        },
      );

      if (proposed.variants.isNotEmpty) {
        final listing = await repo.createListing(
          storeId: store.id,
          payload: {
            'product_variant_id': proposed.variants.first.id,
            'price': double.parse(_priceController.text.trim()),
            'condition': _condition,
            'stock_quantity': int.parse(_stockController.text.trim()),
            if (_skuController.text.trim().isNotEmpty)
              'seller_sku': _skuController.text.trim(),
            'submit_for_review': submitForReview,
          },
        );

        if (_pickedImages.isNotEmpty) {
          await repo.uploadListingMedia(
            listingId: listing.id,
            filePaths: _pickedImages.map((f) => f.path).toList(),
          );
        }
      }

      ref.invalidate(storeListingsProvider);
      ref.invalidate(storeProposalsProvider);
      ref.invalidate(storeInventoryProvider);

      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: strings.isAr
              ? 'تم اقتراح المنتج وإضافة العرض للمراجعة'
              : 'Product proposed and listing created',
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

    final categoriesAsync = ref.watch(categoriesProvider);
    final brandsAsync = ref.watch(brandsProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.createNewProductTitle)),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            categoriesAsync.when(
              loading: () => const LinearProgressIndicator(),
              error: (_, _) => Text(
                isAr ? 'تعذر تحميل التصنيفات' : 'Failed to load categories',
                style: const TextStyle(color: AppColors.error),
              ),
              data: (tree) {
                final assignable = _flattenAssignable(tree);
                return DropdownButtonFormField<int>(
                  initialValue: _selectedCategoryId,
                  decoration: InputDecoration(
                    labelText: strings.categoryLabel,
                    border: const OutlineInputBorder(),
                  ),
                  items: assignable
                      .map((c) => DropdownMenuItem<int>(
                            value: c.id,
                            child: Text(c.label(isAr)),
                          ))
                      .toList(),
                  onChanged: (id) {
                    setState(() {
                      _selectedCategoryId = id;
                      _dynamicAttrValues.clear();
                    });
                  },
                  validator: (v) => v == null
                      ? (isAr ? 'اختر التصنيف' : 'Select category')
                      : null,
                );
              },
            ),
            const SizedBox(height: 12),
            brandsAsync.maybeWhen(
              data: (brands) => DropdownButtonFormField<int>(
                initialValue: _selectedBrandId,
                decoration: InputDecoration(
                  labelText: strings.brandLabel,
                  border: const OutlineInputBorder(),
                ),
                items: brands
                    .map((b) => DropdownMenuItem<int>(
                          value: b.id,
                          child: Text(b.name),
                        ))
                    .toList(),
                onChanged: (id) => setState(() => _selectedBrandId = id),
              ),
              orElse: () => const SizedBox.shrink(),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _nameArController,
              decoration: InputDecoration(
                labelText: strings.productNameArLabel,
                border: const OutlineInputBorder(),
              ),
              validator: (v) => (v == null || v.trim().length < 3)
                  ? (isAr ? '3 أحرف على الأقل' : 'Min 3 characters')
                  : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _nameEnController,
              decoration: InputDecoration(
                labelText: strings.productNameEnLabel,
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _modelController,
                    decoration: InputDecoration(
                      labelText: strings.modelLabel,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextFormField(
                    controller: _gtinController,
                    decoration: InputDecoration(
                      labelText: strings.gtinLabel,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                ),
              ],
            ),
            if (_selectedCategoryId != null) ...[
              const SizedBox(height: 16),
              _DynamicAttributesSection(
                categoryId: _selectedCategoryId!,
                isAr: isAr,
                values: _dynamicAttrValues,
                onChanged: (attrId, val) =>
                    setState(() => _dynamicAttrValues[attrId] = val),
              ),
            ],
            const SizedBox(height: 16),
            TextFormField(
              controller: _optionSigController,
              decoration: InputDecoration(
                labelText: isAr
                    ? 'الإصدار / اللون (مثال: 128GB أسود)'
                    : 'Variant / Option (e.g. 128GB Black)',
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _priceController,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    decoration: InputDecoration(
                      labelText: strings.priceLabel,
                      border: const OutlineInputBorder(),
                    ),
                    validator: (v) {
                      final p = double.tryParse((v ?? '').trim());
                      if (p == null || p <= 0) {
                        return isAr ? 'سعر غير صالح' : 'Invalid price';
                      }
                      return null;
                    },
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextFormField(
                    controller: _stockController,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(
                      labelText: strings.stockLabel,
                      border: const OutlineInputBorder(),
                    ),
                    validator: (v) {
                      final s = int.tryParse((v ?? '').trim());
                      if (s == null || s < 0) {
                        return isAr ? 'كمية غير صالحة' : 'Invalid stock';
                      }
                      return null;
                    },
                  ),
                ),
              ],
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
            const SizedBox(height: 16),
            // Photos preview & picker
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          isAr ? 'صور المنتج' : 'Product Photos',
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ),
                      TextButton.icon(
                        onPressed: () => _pickImages(ImageSource.camera),
                        icon: const Icon(Icons.photo_camera_outlined, size: 18),
                        label: Text(isAr ? 'كاميرا' : 'Camera'),
                      ),
                      TextButton.icon(
                        onPressed: () => _pickImages(ImageSource.gallery),
                        icon: const Icon(Icons.photo_library_outlined, size: 18),
                        label: Text(isAr ? 'المعرض' : 'Gallery'),
                      ),
                    ],
                  ),
                  if (_pickedImages.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    SizedBox(
                      height: 92,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: _pickedImages.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 8),
                        itemBuilder: (_, idx) {
                          return Stack(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.file(
                                  File(_pickedImages[idx].path),
                                  width: 88,
                                  height: 88,
                                  fit: BoxFit.cover,
                                ),
                              ),
                              Positioned(
                                top: 2,
                                right: 2,
                                child: InkWell(
                                  onTap: () => setState(
                                      () => _pickedImages.removeAt(idx)),
                                  child: const CircleAvatar(
                                    radius: 11,
                                    backgroundColor: Colors.black54,
                                    child: Icon(Icons.close,
                                        size: 14, color: Colors.white),
                                  ),
                                ),
                              ),
                            ],
                          );
                        },
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 20),
            ElevatedButton(
              onPressed: _submitting
                  ? null
                  : () => _submit(strings: strings, submitForReview: true),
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
                  : () => _submit(strings: strings, submitForReview: false),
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
}

class _DynamicAttributesSection extends ConsumerWidget {
  final int categoryId;
  final bool isAr;
  final Map<int, dynamic> values;
  final void Function(int attrId, dynamic val) onChanged;

  const _DynamicAttributesSection({
    required this.categoryId,
    required this.isAr,
    required this.values,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final asyncGroups = ref.watch(categoryAttributesProvider(categoryId));
    final tokens = context.tokens;

    return asyncGroups.when(
      loading: () => const Padding(
        padding: EdgeInsets.symmetric(vertical: 8),
        child: LinearProgressIndicator(),
      ),
      error: (_, _) => const SizedBox.shrink(),
      data: (groups) {
        if (groups.isEmpty) return const SizedBox.shrink();
        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                isAr ? 'مواصفات القسم' : 'Category Specifications',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 10),
              for (final group in groups) ...[
                if (group.groupLabel.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8, top: 4),
                    child: Text(
                      group.groupLabel,
                      style: TextStyle(color: tokens.textMuted, fontSize: 12),
                    ),
                  ),
                for (final attr in group.attributes)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: _buildField(attr),
                  ),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _buildField(CategoryAttributeField attr) {
    final label = attr.unit != null && attr.unit!.isNotEmpty
        ? '${attr.label(isAr)} (${attr.unit})${attr.isRequired ? ' *' : ''}'
        : '${attr.label(isAr)}${attr.isRequired ? ' *' : ''}';

    if (attr.type == 'select' && attr.options.isNotEmpty) {
      return DropdownButtonFormField<String>(
        initialValue: values[attr.id]?.toString(),
        decoration: InputDecoration(
          labelText: label,
          border: const OutlineInputBorder(),
        ),
        items: attr.options.map((opt) {
          final val = opt['value']?.toString() ?? '';
          final optLabel = (isAr ? opt['label_ar'] : opt['label_en'])
                  ?.toString() ??
              val;
          return DropdownMenuItem<String>(value: val, child: Text(optLabel));
        }).toList(),
        onChanged: (v) => onChanged(attr.id, v),
        validator: (v) => (attr.isRequired && (v == null || v.isEmpty))
            ? (isAr ? 'هذا الحقل مطلوب' : 'Required')
            : null,
      );
    }

    if (attr.type == 'boolean') {
      return SwitchListTile(
        contentPadding: EdgeInsets.zero,
        title: Text(label),
        value: values[attr.id] == true,
        onChanged: (v) => onChanged(attr.id, v),
      );
    }

    final isNumeric =
        attr.type == 'number' || attr.type == 'measurement';
    return TextFormField(
      initialValue: values[attr.id]?.toString() ?? '',
      keyboardType: isNumeric
          ? const TextInputType.numberWithOptions(decimal: true)
          : TextInputType.text,
      decoration: InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
      ),
      onChanged: (v) => onChanged(attr.id, v),
      validator: (v) => (attr.isRequired && (v == null || v.trim().isEmpty))
          ? (isAr ? 'هذا الحقل مطلوب' : 'Required')
          : null,
    );
  }
}
