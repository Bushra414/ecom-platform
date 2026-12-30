import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/product_models.dart';

class ProductsRepository {
  final Dio _dio;

  ProductsRepository(this._dio);

  Future<List<CategoryOption>> fetchCategories() async {
    final res = await _dio.get(
      ApiEndpoints.categories,
      queryParameters: {'tree': 1},
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(CategoryOption.fromJson)
        .toList();
  }

  Future<List<BrandOption>> fetchBrands() async {
    final res = await _dio.get(ApiEndpoints.brands);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(BrandOption.fromJson)
        .toList();
  }

  Future<List<CanonicalProductSummary>> searchCanonicalCatalog({
    String? query,
    int? categoryId,
    int? brandId,
  }) async {
    final res = await _dio.get(
      ApiEndpoints.merchantCatalogSearch,
      queryParameters: {
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
        'category_id': ?categoryId,
        'brand_id': ?brandId,
        'per_page': 25,
      },
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(CanonicalProductSummary.fromJson)
        .toList();
  }

  Future<Map<String, dynamic>> lookupBarcode({
    required String barcode,
    int? storeId,
    bool reportConflict = false,
    String? attemptedProductName,
    String source = 'camera',
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantBarcodeLookup,
      data: {
        'barcode': barcode.trim(),
        if (storeId != null) 'store_id': storeId,
        'report_conflict': reportConflict,
        if (attemptedProductName != null)
          'attempted_product_name': attemptedProductName,
        'source': source,
      },
    );
    return (res.data?['data'] as Map<String, dynamic>?) ?? const {};
  }

  Future<List<Map<String, dynamic>>> fetchBulkImports() async {
    final res = await _dio.get(ApiEndpoints.merchantBulkImports);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw.whereType<Map<String, dynamic>>().toList();
  }

  Future<Map<String, dynamic>> uploadBulkImportFile({
    required String storeId,
    required String filePath,
    required String fileName,
  }) async {
    final formData = FormData.fromMap({
      'file': await MultipartFile.fromFile(filePath, filename: fileName),
    });
    final res = await _dio.post(
      ApiEndpoints.merchantStoreBulkImports(storeId),
      data: formData,
    );
    return (res.data?['data'] as Map<String, dynamic>?) ?? const {};
  }

  Future<Map<String, dynamic>> fetchBulkImportDetail({
    required String importId,
    String filter = 'all',
  }) async {
    final res = await _dio.get(
      ApiEndpoints.merchantBulkImport(importId),
      queryParameters: {'filter': filter},
    );
    return (res.data?['data'] as Map<String, dynamic>?) ?? const {};
  }

  Future<Map<String, dynamic>> updateBulkImportRow({
    required String importId,
    required int rowId,
    required String decision,
    int? selectedVariantId,
  }) async {
    final res = await _dio.patch(
      ApiEndpoints.merchantBulkImportRow(importId, rowId),
      data: {
        'decision': decision,
        if (selectedVariantId != null)
          'selected_variant_id': selectedVariantId,
      },
    );
    return (res.data?['data'] as Map<String, dynamic>?) ?? const {};
  }

  Future<void> confirmBulkImport(String importId) async {
    await _dio.post(ApiEndpoints.merchantBulkImportConfirm(importId));
  }

  Future<List<CategoryAttributeGroup>> fetchCategoryAttributes(
      int categoryId) async {
    final res =
        await _dio.get(ApiEndpoints.merchantCategoryAttributes(categoryId));
    final data = res.data?['data'] as Map<String, dynamic>?;
    final rawGroups = (data?['groups'] as List<dynamic>?) ?? const [];
    return rawGroups
        .whereType<Map<String, dynamic>>()
        .map(CategoryAttributeGroup.fromJson)
        .toList();
  }

  Future<List<CatalogProposalItem>> fetchProposals(String merchantId) async {
    final res =
        await _dio.get(ApiEndpoints.merchantCatalogProposals(merchantId));
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(CatalogProposalItem.fromJson)
        .toList();
  }

  Future<CanonicalProductSummary> proposeProduct({
    required String merchantId,
    required Map<String, dynamic> payload,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantCatalogProposals(merchantId),
      data: payload,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return CanonicalProductSummary.fromJson(data);
  }

  Future<List<MerchantListing>> fetchListings({
    String? storeId,
    String? merchantId,
    String? query,
    String? status,
    String? stockFilter,
    int? categoryId,
    int? brandId,
    String sort = 'newest',
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantListings(storeId)
        : ApiEndpoints.merchantBusinessListings(merchantId!);
    final res = await _dio.get(
      endpoint,
      queryParameters: {
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
        if (status != null && status.isNotEmpty) 'status': status,
        if (stockFilter != null && stockFilter.isNotEmpty)
          'stock_filter': stockFilter,
        'category_id': ?categoryId,
        'brand_id': ?brandId,
        'sort': sort,
        'per_page': 50,
      },
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(MerchantListing.fromJson)
        .toList();
  }

  Future<MerchantListing> fetchListingDetail(String listingId) async {
    final res = await _dio.get(ApiEndpoints.merchantListing(listingId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> createListing({
    required String storeId,
    required Map<String, dynamic> payload,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantListings(storeId),
      data: payload,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> updateListing({
    required String listingId,
    required Map<String, dynamic> payload,
  }) async {
    final res = await _dio.patch(
      ApiEndpoints.merchantListing(listingId),
      data: payload,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> publishListing(String listingId) async {
    final res = await _dio.post(ApiEndpoints.merchantListingPublish(listingId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> duplicateListing(String listingId) async {
    final res =
        await _dio.post(ApiEndpoints.merchantListingDuplicate(listingId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> toggleListingStatus(String listingId) async {
    final res =
        await _dio.post(ApiEndpoints.merchantListingToggleStatus(listingId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<void> deleteListing(String listingId) async {
    await _dio.delete(ApiEndpoints.merchantListing(listingId));
  }

  Future<List<Map<String, dynamic>>> fetchListingStatusHistory(
      String listingId) async {
    final res =
        await _dio.get(ApiEndpoints.merchantListingStatusHistory(listingId));
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw.whereType<Map<String, dynamic>>().toList();
  }

  Future<MerchantListing> uploadListingMedia({
    required String listingId,
    required List<String> filePaths,
    void Function(int sent, int total)? onSendProgress,
  }) async {
    final formData = FormData();
    for (final path in filePaths) {
      formData.files.add(
        MapEntry(
          'images[]',
          await MultipartFile.fromFile(path),
        ),
      );
    }
    final res = await _dio.post(
      ApiEndpoints.merchantListingMedia(listingId),
      data: formData,
      onSendProgress: onSendProgress,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> reorderListingMedia({
    required String listingId,
    required List<int> mediaIds,
  }) async {
    final res = await _dio.patch(
      ApiEndpoints.merchantListingMediaReorder(listingId),
      data: {'media_ids': mediaIds},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<MerchantListing> deleteListingMedia({
    required String listingId,
    required int mediaId,
  }) async {
    final res = await _dio.delete(
      ApiEndpoints.merchantListingMediaDelete(listingId, mediaId),
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantListing.fromJson(data);
  }

  Future<({InventorySummary summary, List<InventoryRow> items})> fetchInventory({
    required String storeId,
    String? query,
    String? stockFilter,
  }) async {
    final res = await _dio.get(
      ApiEndpoints.merchantInventory(storeId),
      queryParameters: {
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
        if (stockFilter != null && stockFilter.isNotEmpty)
          'stock_filter': stockFilter,
        'per_page': 50,
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    final summary = InventorySummary.fromJson(
      (data['summary'] as Map<String, dynamic>?) ?? const {},
    );
    final rawItems = (data['items'] as List<dynamic>?) ?? const [];
    return (
      summary: summary,
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map(InventoryRow.fromJson)
          .toList(),
    );
  }

  Future<List<InventoryMovementItem>> fetchInventoryMovements(
      String listingId) async {
    final res =
        await _dio.get(ApiEndpoints.merchantInventoryMovements(listingId));
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(InventoryMovementItem.fromJson)
        .toList();
  }

  Future<int> adjustInventory({
    required String listingId,
    required String changeType,
    int? quantityDelta,
    int? newQuantity,
    required String reason,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantInventoryAdjust(listingId),
      data: {
        'change_type': changeType,
        'quantity_delta': ?quantityDelta,
        'new_quantity': ?newQuantity,
        'reason': reason,
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return (data['available_stock'] as num?)?.toInt() ?? 0;
  }

  Future<List<MerchantDiscountPromo>> fetchDiscounts(String storeId) async {
    final res = await _dio.get(ApiEndpoints.merchantDiscounts(storeId));
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(MerchantDiscountPromo.fromJson)
        .toList();
  }

  Future<MerchantDiscountPromo> createDiscount({
    required String storeId,
    required Map<String, dynamic> payload,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantDiscounts(storeId),
      data: payload,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantDiscountPromo.fromJson(data);
  }

  Future<MerchantDiscountPromo> updateDiscount({
    required String discountId,
    required Map<String, dynamic> payload,
  }) async {
    final res = await _dio.patch(
      ApiEndpoints.merchantDiscount(discountId),
      data: payload,
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantDiscountPromo.fromJson(data);
  }

  Future<MerchantDiscountPromo> toggleDiscount(String discountId) async {
    final res = await _dio.post(ApiEndpoints.merchantDiscountToggle(discountId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantDiscountPromo.fromJson(data);
  }

  Future<void> deleteDiscount(String discountId) async {
    await _dio.delete(ApiEndpoints.merchantDiscount(discountId));
  }
}
