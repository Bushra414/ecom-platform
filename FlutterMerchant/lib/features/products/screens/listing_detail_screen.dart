import 'package:cached_network_image/cached_network_image.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../models/product_models.dart';
import '../providers/products_provider.dart';
import 'inventory_sheets.dart';

class ListingDetailScreen extends ConsumerStatefulWidget {
  final MerchantListing listing;

  const ListingDetailScreen({super.key, required this.listing});

  @override
  ConsumerState<ListingDetailScreen> createState() =>
      _ListingDetailScreenState();
}

class _ListingDetailScreenState extends ConsumerState<ListingDetailScreen> {
  final _formKey = GlobalKey<FormState>();
  final _picker = ImagePicker();

  late MerchantListing _listing;
  late final TextEditingController _priceController;
  late final TextEditingController _comparePriceController;
  late final TextEditingController _skuController;
  late final TextEditingController _warrantyMonthsController;
  late String _condition;
  late String _warrantyType;

  bool _saving = false;
  bool _uploading = false;
  double _uploadProgress = 0;

  @override
  void initState() {
    super.initState();
    _listing = widget.listing;
    _priceController = TextEditingController(
      text: _formatEditableNumber(_listing.price),
    );
    _comparePriceController = TextEditingController(
      text: _listing.compareAtPrice != null
          ? _formatEditableNumber(_listing.compareAtPrice!)
          : '',
    );
    _skuController = TextEditingController(text: _listing.sellerSku ?? '');
    _warrantyMonthsController = TextEditingController(
      text: _listing.warrantyMonths != null
          ? _listing.warrantyMonths.toString()
          : '',
    );
    _condition = _listing.condition;
    _warrantyType = _listing.warrantyType ?? 'none';
  }

  @override
  void dispose() {
    _priceController.dispose();
    _comparePriceController.dispose();
    _skuController.dispose();
    _warrantyMonthsController.dispose();
    super.dispose();
  }

  Future<void> _reloadListing() async {
    final fresh = await ref
        .read(productsRepositoryProvider)
        .fetchListingDetail(_listing.id);
    if (mounted) setState(() => _listing = fresh);
  }

  Future<void> _saveChanges(AppStrings strings) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      final updated =
          await ref.read(productsRepositoryProvider).updateListing(
        listingId: _listing.id,
        payload: {
          'price': double.parse(_priceController.text.trim()),
          'compare_at_price': _comparePriceController.text.trim().isEmpty
              ? null
              : double.tryParse(_comparePriceController.text.trim()),
          'condition': _condition,
          'seller_sku': _skuController.text.trim().isEmpty
              ? null
              : _skuController.text.trim(),
          'warranty_type': _warrantyType,
          if (_warrantyType != 'none' &&
              _warrantyMonthsController.text.trim().isNotEmpty)
            'warranty_months':
                int.tryParse(_warrantyMonthsController.text.trim()),
        },
      );
      ref.invalidate(storeListingsProvider);
      if (mounted) {
        setState(() => _listing = updated);
        ShaabyatiToast.show(
          context,
          message: strings.isAr ? 'تم حفظ التعديلات بنجاح' : 'Listing updated',
        );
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
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _pickAndUploadImages(
      ImageSource source, AppStrings strings) async {
    final files = source == ImageSource.gallery
        ? await _picker.pickMultiImage(
            maxWidth: 1600, maxHeight: 1600, imageQuality: 82)
        : [
            await _picker.pickImage(
              source: ImageSource.camera,
              maxWidth: 1600,
              maxHeight: 1600,
              imageQuality: 82,
            )
          ].whereType<XFile>().toList();

    if (files.isEmpty) return;

    setState(() {
      _uploading = true;
      _uploadProgress = 0;
    });
    try {
      final updated =
          await ref.read(productsRepositoryProvider).uploadListingMedia(
                listingId: _listing.id,
                filePaths: files.map((f) => f.path).toList(),
                onSendProgress: (sent, total) {
                  if (total > 0 && mounted) {
                    setState(() => _uploadProgress = sent / total);
                  }
                },
              );
      ref.invalidate(storeListingsProvider);
      if (mounted) {
        setState(() => _listing = updated);
        ShaabyatiToast.show(
          context,
          message: strings.isAr ? 'تم رفع الصور بنجاح' : 'Photos uploaded',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: e.message ?? 'Upload failed',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  String _formatEditableNumber(double value) =>
      value % 1 == 0 ? value.toStringAsFixed(0) : value.toStringAsFixed(2);

  Future<void> _setPrimaryMedia(int mediaId, AppStrings strings) async {
    final reordered = [
      mediaId,
      ..._listing.media.where((m) => m.id != mediaId).map((m) => m.id),
    ];
    try {
      final updated =
          await ref.read(productsRepositoryProvider).reorderListingMedia(
                listingId: _listing.id,
                mediaIds: reordered,
              );
      ref.invalidate(storeListingsProvider);
      if (mounted) {
        setState(() => _listing = updated);
        ShaabyatiToast.show(
          context,
          message:
              strings.isAr ? 'تم تعيين الصورة الرئيسية' : 'Primary image updated',
        );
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
    }
  }

  Future<void> _deleteMedia(int mediaId, AppStrings strings) async {
    try {
      final updated =
          await ref.read(productsRepositoryProvider).deleteListingMedia(
                listingId: _listing.id,
                mediaId: mediaId,
              );
      ref.invalidate(storeListingsProvider);
      if (mounted) setState(() => _listing = updated);
    } on DioException catch (e) {
      if (mounted) {
        final msg = (e.response?.data is Map
                ? e.response?.data['message']?.toString()
                : null) ??
            e.message ??
            'Failed';
        ShaabyatiToast.show(context, message: msg, type: ShaabyatiToastType.error);
      }
    }
  }

  Future<void> _submitForReview(AppStrings strings) async {
    try {
      final updated =
          await ref.read(productsRepositoryProvider).publishListing(_listing.id);
      ref.invalidate(storeListingsProvider);
      if (mounted) {
        setState(() => _listing = updated);
        ShaabyatiToast.show(
          context,
          message: strings.isAr
              ? 'تم إرسال المنتج للمراجعة'
              : 'Submitted for moderation review',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: (e.response?.data is Map
                  ? e.response?.data['message']?.toString()
                  : null) ??
              'Failed',
          type: ShaabyatiToastType.error,
        );
      }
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
        title: Text(_listing.displayName(isAr)),
        actions: [
          IconButton(
            tooltip: strings.adjustStockTitle,
            icon: const Icon(Icons.inventory_outlined),
            onPressed: () async {
              final changed = await showStockAdjustmentSheet(
                context: context,
                ref: ref,
                strings: strings,
                listingId: _listing.id,
                productTitle: _listing.displayName(isAr),
                currentStock: _listing.stockQuantity,
              );
              if (changed) await _reloadListing();
            },
          ),
          IconButton(
            tooltip: isAr ? 'حذف المنتج' : 'Delete Product',
            icon: const Icon(Icons.delete_outline, color: AppColors.error),
            onPressed: () async {
              final confirmed = await showDialog<bool>(
                context: context,
                builder: (dialogCtx) => AlertDialog(
                  title: Text(isAr ? 'حذف المنتج' : 'Delete Product'),
                  content: Text(
                    isAr
                        ? 'هل أنت متأكد من حذف هذا المنتج؟'
                        : 'Are you sure you want to delete this product listing?',
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(dialogCtx, false),
                      child: Text(isAr ? 'إلغاء' : 'Cancel'),
                    ),
                    TextButton(
                      onPressed: () => Navigator.pop(dialogCtx, true),
                      child: Text(
                        isAr ? 'حذف' : 'Delete',
                        style: const TextStyle(color: AppColors.error),
                      ),
                    ),
                  ],
                ),
              );
              if (confirmed == true) {
                try {
                  await ref
                      .read(productsRepositoryProvider)
                      .deleteListing(_listing.id);
                  ref.invalidate(storeListingsProvider);
                  ref.invalidate(storeInventoryProvider);
                  if (context.mounted) {
                    ShaabyatiToast.show(
                      context,
                      message: isAr ? 'تم حذف المنتج' : 'Product deleted',
                    );
                    Navigator.of(context).pop();
                  }
                } on DioException catch (e) {
                  if (context.mounted) {
                    final msg = (e.response?.data is Map
                            ? e.response?.data['message']?.toString()
                            : null) ??
                        e.message ??
                        'Failed';
                    ShaabyatiToast.show(
                      context,
                      message: msg,
                      type: ShaabyatiToastType.error,
                    );
                  }
                }
              }
            },
          ),
        ],
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_listing.rejectionReason != null &&
                _listing.rejectionReason!.isNotEmpty) ...[
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: AppColors.error.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(14),
                  border:
                      Border.all(color: AppColors.error.withValues(alpha: 0.4)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      isAr ? 'ملاحظات المراجعة' : 'Moderation Feedback',
                      style: const TextStyle(
                        color: AppColors.error,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(_listing.rejectionReason!),
                  ],
                ),
              ),
              const SizedBox(height: 16),
            ],
            // Media Gallery Section
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(16),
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
                        onPressed: _uploading
                            ? null
                            : () => _pickAndUploadImages(
                                ImageSource.camera, strings),
                        icon: const Icon(Icons.photo_camera_outlined, size: 18),
                        label: Text(isAr ? 'كاميرا' : 'Camera'),
                      ),
                      TextButton.icon(
                        onPressed: _uploading
                            ? null
                            : () => _pickAndUploadImages(
                                ImageSource.gallery, strings),
                        icon: const Icon(Icons.photo_library_outlined, size: 18),
                        label: Text(isAr ? 'المعرض' : 'Gallery'),
                      ),
                    ],
                  ),
                  if (_uploading) ...[
                    const SizedBox(height: 8),
                    LinearProgressIndicator(value: _uploadProgress),
                  ],
                  const SizedBox(height: 8),
                  if (_listing.media.isEmpty)
                    Text(
                      isAr ? 'لا توجد صور مرفوعة بعد' : 'No photos uploaded yet',
                      style: TextStyle(color: tokens.textMuted, fontSize: 13),
                    )
                  else
                    SizedBox(
                      height: 112,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: _listing.media.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 10),
                        itemBuilder: (_, idx) {
                          final media = _listing.media[idx];
                          final isPrimary = idx == 0;
                          return Stack(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: CachedNetworkImage(
                                  imageUrl: media.url,
                                  width: 104,
                                  height: 104,
                                  fit: BoxFit.cover,
                                  errorWidget: (_, _, _) => Container(
                                    width: 104,
                                    height: 104,
                                    color: tokens.surfaceElevated,
                                    child: const Icon(Icons.broken_image),
                                  ),
                                ),
                              ),
                              if (isPrimary)
                                Positioned(
                                  bottom: 4,
                                  left: 4,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: AppColors.accent,
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      isAr ? 'رئيسية' : 'Primary',
                                      style: const TextStyle(
                                        color: AppColors.primary,
                                        fontSize: 10,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                ),
                              Positioned(
                                top: 2,
                                right: 2,
                                child: PopupMenuButton<String>(
                                  icon: Container(
                                    padding: const EdgeInsets.all(2),
                                    decoration: const BoxDecoration(
                                      color: Colors.black54,
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Icon(Icons.more_horiz,
                                        color: Colors.white, size: 16),
                                  ),
                                  onSelected: (v) {
                                    if (v == 'primary') {
                                      _setPrimaryMedia(media.id, strings);
                                    } else if (v == 'delete') {
                                      _deleteMedia(media.id, strings);
                                    }
                                  },
                                  itemBuilder: (_) => [
                                    if (!isPrimary)
                                      PopupMenuItem(
                                        value: 'primary',
                                        child: Text(isAr
                                            ? 'تعيين كرئيسية'
                                            : 'Set as Primary'),
                                      ),
                                    PopupMenuItem(
                                      value: 'delete',
                                      child: Text(
                                        isAr ? 'حذف' : 'Delete',
                                        style: const TextStyle(
                                            color: AppColors.error),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          );
                        },
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 16),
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
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _warrantyType,
              decoration: InputDecoration(
                labelText: strings.warrantyTypeLabel,
                border: const OutlineInputBorder(),
              ),
              items: [
                DropdownMenuItem(
                    value: 'none', child: Text(isAr ? 'بدون ضمان' : 'None')),
                DropdownMenuItem(
                    value: 'seller',
                    child: Text(isAr ? 'ضمان البائع' : 'Seller Warranty')),
                DropdownMenuItem(
                    value: 'manufacturer',
                    child:
                        Text(isAr ? 'ضمان الوكيل/الشركة' : 'Manufacturer')),
              ],
              onChanged: (v) {
                if (v != null) setState(() => _warrantyType = v);
              },
            ),
            if (_warrantyType != 'none') ...[
              const SizedBox(height: 12),
              TextFormField(
                controller: _warrantyMonthsController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: strings.warrantyMonthsLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
            const SizedBox(height: 20),
            ElevatedButton(
              onPressed: _saving ? null : () => _saveChanges(strings),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.accent,
                foregroundColor: AppColors.primary,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: _saving
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(
                      isAr ? 'حفظ التغييرات' : 'Save Changes',
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
            ),
            if (_listing.status == 'draft' || _listing.status == 'rejected') ...[
              const SizedBox(height: 10),
              OutlinedButton(
                onPressed: () => _submitForReview(strings),
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                ),
                child: Text(strings.submitForReviewBtn),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
