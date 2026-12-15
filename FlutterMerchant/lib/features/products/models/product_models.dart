class CategoryOption {
  final int id;
  final String nameAr;
  final String nameEn;
  final String slug;
  final bool isAssignable;
  final List<CategoryOption> children;

  const CategoryOption({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    required this.isAssignable,
    this.children = const [],
  });

  String label(bool isAr) => isAr ? nameAr : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory CategoryOption.fromJson(Map<String, dynamic> json) {
    final rawChildren = (json['children'] as List<dynamic>?) ?? const [];
    return CategoryOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: (json['name_en'] as String?) ?? '',
      slug: (json['slug'] as String?) ?? '',
      isAssignable: (json['is_assignable'] as bool?) ?? (rawChildren.isEmpty),
      children: rawChildren
          .whereType<Map<String, dynamic>>()
          .map(CategoryOption.fromJson)
          .toList(),
    );
  }
}

class BrandOption {
  final int id;
  final String name;
  final String slug;

  const BrandOption({
    required this.id,
    required this.name,
    required this.slug,
  });

  factory BrandOption.fromJson(Map<String, dynamic> json) {
    return BrandOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? '',
      slug: (json['slug'] as String?) ?? '',
    );
  }
}

class CategoryAttributeField {
  final int id;
  final String code;
  final String nameAr;
  final String nameEn;
  final String type; // text, number, measurement, boolean, select, multiselect, date
  final String? unit;
  final bool isRequired;
  final List<Map<String, dynamic>> options;

  const CategoryAttributeField({
    required this.id,
    required this.code,
    required this.nameAr,
    required this.nameEn,
    required this.type,
    this.unit,
    this.isRequired = false,
    this.options = const [],
  });

  String label(bool isAr) => isAr ? nameAr : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory CategoryAttributeField.fromJson(Map<String, dynamic> json) {
    final rawOptions = (json['options_json'] as List<dynamic>?) ?? const [];
    final parsedOptions = rawOptions.map((opt) {
      if (opt is Map<String, dynamic>) return opt;
      return <String, dynamic>{
        'value': opt.toString(),
        'label_ar': opt.toString(),
        'label_en': opt.toString(),
      };
    }).toList();

    return CategoryAttributeField(
      id: (json['id'] as num?)?.toInt() ?? 0,
      code: (json['code'] as String?) ?? '',
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: (json['name_en'] as String?) ?? '',
      type: (json['type'] as String?) ?? 'text',
      unit: json['unit'] as String?,
      isRequired: (json['is_required'] as bool?) ?? false,
      options: parsedOptions,
    );
  }
}

class CategoryAttributeGroup {
  final String groupKey;
  final String groupLabel;
  final List<CategoryAttributeField> attributes;

  const CategoryAttributeGroup({
    required this.groupKey,
    required this.groupLabel,
    this.attributes = const [],
  });

  factory CategoryAttributeGroup.fromJson(Map<String, dynamic> json) {
    final rawAttrs = (json['attributes'] as List<dynamic>?) ?? const [];
    return CategoryAttributeGroup(
      groupKey: (json['group_key'] as String?) ?? '',
      groupLabel: (json['group_label'] as String?) ?? '',
      attributes: rawAttrs
          .whereType<Map<String, dynamic>>()
          .map(CategoryAttributeField.fromJson)
          .toList(),
    );
  }
}

class ProductVariantSummary {
  final int id;
  final String publicId;
  final String? gtin;
  final String optionSignature;
  final String? canonicalSku;
  final String status;

  const ProductVariantSummary({
    required this.id,
    required this.publicId,
    this.gtin,
    required this.optionSignature,
    this.canonicalSku,
    this.status = 'active',
  });

  factory ProductVariantSummary.fromJson(Map<String, dynamic> json) {
    return ProductVariantSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      publicId: (json['public_id'] as String?) ?? '',
      gtin: json['gtin'] as String?,
      optionSignature: (json['option_signature'] as String?) ?? 'standard',
      canonicalSku: json['canonical_sku'] as String?,
      status: (json['status'] as String?) ?? 'active',
    );
  }
}

class CanonicalProductSummary {
  final String id;
  final String nameAr;
  final String? nameEn;
  final String? model;
  final String? imageUrl;
  final String? brandName;
  final String? categoryNameAr;
  final String? categoryNameEn;
  final List<ProductVariantSummary> variants;

  const CanonicalProductSummary({
    required this.id,
    required this.nameAr,
    this.nameEn,
    this.model,
    this.imageUrl,
    this.brandName,
    this.categoryNameAr,
    this.categoryNameEn,
    this.variants = const [],
  });

  String displayName(bool isAr) =>
      isAr ? nameAr : ((nameEn != null && nameEn!.isNotEmpty) ? nameEn! : nameAr);

  factory CanonicalProductSummary.fromJson(Map<String, dynamic> json) {
    final brand = json['brand'] as Map<String, dynamic>?;
    final cat = json['primary_category'] as Map<String, dynamic>?;
    final rawVariants = (json['variants'] as List<dynamic>?) ?? const [];

    return CanonicalProductSummary(
      id: (json['id'] as String?) ?? '',
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: json['name_en'] as String?,
      model: json['model'] as String?,
      imageUrl: json['image_url'] as String?,
      brandName: brand?['name'] as String?,
      categoryNameAr: cat?['name_ar'] as String?,
      categoryNameEn: cat?['name_en'] as String?,
      variants: rawVariants
          .whereType<Map<String, dynamic>>()
          .map(ProductVariantSummary.fromJson)
          .toList(),
    );
  }
}

class ListingMediaItem {
  final int id;
  final String url;
  final int sortOrder;

  const ListingMediaItem({
    required this.id,
    required this.url,
    this.sortOrder = 0,
  });

  factory ListingMediaItem.fromJson(Map<String, dynamic> json) {
    return ListingMediaItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      url: (json['url'] as String?) ?? '',
      sortOrder: (json['sort_order'] as num?)?.toInt() ?? 0,
    );
  }
}

double? _parseDouble(dynamic value) {
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value);
  return null;
}

class MerchantListing {
  final String id;
  final String storeId;
  final String title;
  final String nameAr;
  final String? nameEn;
  final String? brandName;
  final String? model;
  final double price;
  final double? compareAtPrice;
  final String currency;
  final String condition;
  final String status;
  final String visibility;
  final int stockQuantity;
  final String? sellerSku;
  final String? rejectionReason;
  final String? optionSignature;
  final String? warrantyType;
  final int? warrantyMonths;
  final String? warrantyTermsAr;
  final String? warrantyTermsEn;
  final List<ListingMediaItem> media;

  const MerchantListing({
    required this.id,
    required this.storeId,
    required this.title,
    required this.nameAr,
    this.nameEn,
    this.brandName,
    this.model,
    required this.price,
    this.compareAtPrice,
    this.currency = 'EGP',
    this.condition = 'new',
    required this.status,
    this.visibility = 'hidden',
    this.stockQuantity = 0,
    this.sellerSku,
    this.rejectionReason,
    this.optionSignature,
    this.warrantyType,
    this.warrantyMonths,
    this.warrantyTermsAr,
    this.warrantyTermsEn,
    this.media = const [],
  });

  String displayName(bool isAr) {
    if (isAr) {
      return nameAr.isNotEmpty ? nameAr : title;
    }
    if (nameEn != null && nameEn!.isNotEmpty) return nameEn!;
    if (title.isNotEmpty) return title;
    return nameAr;
  }

  String? get primaryImageUrl => media.isNotEmpty ? media.first.url : null;

  factory MerchantListing.fromJson(Map<String, dynamic> json) {
    final product = json['product'] as Map<String, dynamic>?;
    final variant = json['variant'] as Map<String, dynamic>?;
    final warranty = json['warranty'] as Map<String, dynamic>?;
    final rawMedia = (json['media'] as List<dynamic>?) ?? const [];

    return MerchantListing(
      id: (json['id'] as String?) ?? '',
      storeId: (json['store_id'] as String?) ?? '',
      title: (json['title'] as String?) ??
          (product?['name_ar'] as String?) ??
          (product?['name_en'] as String?) ??
          '',
      nameAr: (product?['name_ar'] as String?) ?? (json['title'] as String?) ?? '',
      nameEn: (product?['name_en'] as String?) ?? (json['title'] as String?),
      brandName: product?['brand'] is Map
          ? (product?['brand']?['name'] as String?)
          : product?['brand'] as String?,
      model: product?['model'] as String?,
      price: _parseDouble(json['price']) ?? 0.0,
      compareAtPrice: _parseDouble(json['compare_at_price']),
      currency: (json['currency'] as String?) ?? 'EGP',
      condition: (json['condition'] as String?) ?? 'new',
      status: (json['status'] as String?) ?? 'draft',
      visibility: (json['visibility'] as String?) ?? 'hidden',
      stockQuantity: (json['stock_quantity'] as num?)?.toInt() ?? 0,
      sellerSku: json['seller_sku'] as String?,
      rejectionReason: json['rejection_reason'] as String?,
      optionSignature: variant?['option_signature'] as String?,
      warrantyType: warranty?['type'] as String? ?? warranty?['warranty_type'] as String?,
      warrantyMonths: (warranty?['duration_months'] as num?)?.toInt(),
      warrantyTermsAr: warranty?['terms_ar'] as String?,
      warrantyTermsEn: warranty?['terms_en'] as String?,
      media: rawMedia
          .whereType<Map<String, dynamic>>()
          .map(ListingMediaItem.fromJson)
          .toList()
        ..sort((a, b) => a.sortOrder.compareTo(b.sortOrder)),
    );
  }
}

class CatalogProposalItem {
  final String id;
  final String status;
  final String? reviewNotes;
  final String? createdAt;
  final String nameAr;
  final String? nameEn;
  final String? model;
  final String? brandName;
  final String? categoryNameAr;
  final String? categoryNameEn;

  const CatalogProposalItem({
    required this.id,
    required this.status,
    this.reviewNotes,
    this.createdAt,
    required this.nameAr,
    this.nameEn,
    this.model,
    this.brandName,
    this.categoryNameAr,
    this.categoryNameEn,
  });

  String displayName(bool isAr) =>
      isAr ? nameAr : ((nameEn != null && nameEn!.isNotEmpty) ? nameEn! : nameAr);

  factory CatalogProposalItem.fromJson(Map<String, dynamic> json) {
    final product = json['product'] as Map<String, dynamic>?;
    final cat = product?['category'] as Map<String, dynamic>?;
    return CatalogProposalItem(
      id: (json['id'] as String?) ?? '',
      status: (json['status'] as String?) ?? 'pending',
      reviewNotes: json['review_notes'] as String?,
      createdAt: json['created_at'] as String?,
      nameAr: (product?['name_ar'] as String?) ?? '',
      nameEn: product?['name_en'] as String?,
      model: product?['model'] as String?,
      brandName: product?['brand'] as String?,
      categoryNameAr: cat?['name_ar'] as String?,
      categoryNameEn: cat?['name_en'] as String?,
    );
  }
}

class InventorySummary {
  final int totalSkus;
  final int inStock;
  final int lowStock;
  final int outOfStock;
  final int reservedUnits;

  const InventorySummary({
    this.totalSkus = 0,
    this.inStock = 0,
    this.lowStock = 0,
    this.outOfStock = 0,
    this.reservedUnits = 0,
  });

  factory InventorySummary.fromJson(Map<String, dynamic> json) {
    return InventorySummary(
      totalSkus: (json['total_skus'] as num?)?.toInt() ?? 0,
      inStock: (json['in_stock'] as num?)?.toInt() ?? 0,
      lowStock: (json['low_stock'] as num?)?.toInt() ?? 0,
      outOfStock: (json['out_of_stock'] as num?)?.toInt() ?? 0,
      reservedUnits: (json['reserved_units'] as num?)?.toInt() ?? 0,
    );
  }
}

class InventoryRow {
  final String listingId;
  final String title;
  final String nameAr;
  final String? nameEn;
  final String? sellerSku;
  final String status;
  final double price;
  final int availableStock;
  final int reservedStock;
  final int soldQuantity;
  final bool isLowStock;
  final bool isOutOfStock;
  final String? imageUrl;

  const InventoryRow({
    required this.listingId,
    required this.title,
    required this.nameAr,
    this.nameEn,
    this.sellerSku,
    required this.status,
    required this.price,
    required this.availableStock,
    this.reservedStock = 0,
    this.soldQuantity = 0,
    this.isLowStock = false,
    this.isOutOfStock = false,
    this.imageUrl,
  });

  String displayName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : title) : ((nameEn != null && nameEn!.isNotEmpty) ? nameEn! : title);

  factory InventoryRow.fromJson(Map<String, dynamic> json) {
    return InventoryRow(
      listingId: (json['listing_id'] as String?) ?? '',
      title: (json['title'] as String?) ?? '',
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: json['name_en'] as String?,
      sellerSku: json['seller_sku'] as String?,
      status: (json['status'] as String?) ?? 'draft',
      price: (json['price'] as num?)?.toDouble() ?? 0.0,
      availableStock: (json['available_stock'] as num?)?.toInt() ?? 0,
      reservedStock: (json['reserved_stock'] as num?)?.toInt() ?? 0,
      soldQuantity: (json['sold_quantity'] as num?)?.toInt() ?? 0,
      isLowStock: (json['is_low_stock'] as bool?) ?? false,
      isOutOfStock: (json['is_out_of_stock'] as bool?) ?? false,
      imageUrl: json['image_url'] as String?,
    );
  }
}

class InventoryMovementItem {
  final String id;
  final String changeType;
  final int quantityBefore;
  final int quantityDelta;
  final int quantityAfter;
  final String? reason;
  final String? actor;
  final String? createdAt;

  const InventoryMovementItem({
    required this.id,
    required this.changeType,
    required this.quantityBefore,
    required this.quantityDelta,
    required this.quantityAfter,
    this.reason,
    this.actor,
    this.createdAt,
  });

  factory InventoryMovementItem.fromJson(Map<String, dynamic> json) {
    return InventoryMovementItem(
      id: (json['id'] as String?) ?? '',
      changeType: (json['change_type'] as String?) ?? '',
      quantityBefore: (json['quantity_before'] as num?)?.toInt() ?? 0,
      quantityDelta: (json['quantity_delta'] as num?)?.toInt() ?? 0,
      quantityAfter: (json['quantity_after'] as num?)?.toInt() ?? 0,
      reason: json['reason'] as String?,
      actor: json['actor'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }
}

class PromoListingRef {
  final String id;
  final String title;
  final double price;
  final double effectivePrice;

  const PromoListingRef({
    required this.id,
    required this.title,
    required this.price,
    required this.effectivePrice,
  });

  factory PromoListingRef.fromJson(Map<String, dynamic> json) {
    return PromoListingRef(
      id: (json['id'] as String?) ?? '',
      title: (json['title'] as String?) ?? '',
      price: (json['price'] as num?)?.toDouble() ?? 0.0,
      effectivePrice: (json['effective_price'] as num?)?.toDouble() ?? 0.0,
    );
  }
}

class MerchantDiscountPromo {
  final String id;
  final String title;
  final double discountPercentage;
  final bool isActive;
  final bool isCurrentlyActive;
  final String? startsAt;
  final String? endsAt;
  final int listingsCount;
  final List<PromoListingRef> listings;

  const MerchantDiscountPromo({
    required this.id,
    required this.title,
    required this.discountPercentage,
    required this.isActive,
    required this.isCurrentlyActive,
    this.startsAt,
    this.endsAt,
    this.listingsCount = 0,
    this.listings = const [],
  });

  factory MerchantDiscountPromo.fromJson(Map<String, dynamic> json) {
    final rawListings = (json['listings'] as List<dynamic>?) ?? const [];
    return MerchantDiscountPromo(
      id: (json['id'] as String?) ?? '',
      title: (json['title'] as String?) ?? '',
      discountPercentage: (json['discount_percentage'] as num?)?.toDouble() ?? 0.0,
      isActive: (json['is_active'] as bool?) ?? false,
      isCurrentlyActive: (json['is_currently_active'] as bool?) ?? false,
      startsAt: json['starts_at'] as String?,
      endsAt: json['ends_at'] as String?,
      listingsCount: (json['listings_count'] as num?)?.toInt() ?? rawListings.length,
      listings: rawListings
          .whereType<Map<String, dynamic>>()
          .map(PromoListingRef.fromJson)
          .toList(),
    );
  }
}
