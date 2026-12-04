class ProductGalleryImage {
  final String thumbnail;
  final String card;
  final String detail;
  final String zoom;

  const ProductGalleryImage({
    required this.thumbnail,
    required this.card,
    required this.detail,
    required this.zoom,
  });

  factory ProductGalleryImage.fromJson(Map<String, dynamic> json) {
    return ProductGalleryImage(
      thumbnail: json['thumbnail'] as String? ?? '',
      card: json['card'] as String? ?? '',
      detail: json['detail'] as String? ?? '',
      zoom: json['zoom'] as String? ?? '',
    );
  }
}

class ProductVariantInfo {
  final String id;
  final String? gtin;
  final String? optionSignature;
  final String? canonicalSku;
  final String? colorNameAr;
  final String? colorNameEn;
  final String? colorHex;
  final String? status;

  const ProductVariantInfo({
    required this.id,
    this.gtin,
    this.optionSignature,
    this.canonicalSku,
    this.colorNameAr,
    this.colorNameEn,
    this.colorHex,
    this.status,
  });

  factory ProductVariantInfo.fromJson(Map<String, dynamic> json) {
    return ProductVariantInfo(
      id: json['id']?.toString() ?? '',
      gtin: json['gtin'] as String?,
      optionSignature: json['option_signature'] as String?,
      canonicalSku: json['canonical_sku'] as String?,
      colorNameAr: json['color_name_ar'] as String?,
      colorNameEn: json['color_name_en'] as String?,
      colorHex: json['color_hex'] as String?,
      status: json['status'] as String?,
    );
  }
}

class StoreOfferDetail {
  final String listingId;
  final String? variantId;
  final double price;
  final double? originalPrice;
  final int? discountPercentage;
  final int stockQuantity;
  final String condition;
  final String? warranty;
  final bool isBuyBox;
  final String storeId;
  final String storeName;
  final String storeSlug;
  final String? district;
  final String? address;
  final bool isVerified;

  const StoreOfferDetail({
    required this.listingId,
    this.variantId,
    required this.price,
    this.originalPrice,
    this.discountPercentage,
    required this.stockQuantity,
    required this.condition,
    this.warranty,
    required this.isBuyBox,
    required this.storeId,
    required this.storeName,
    required this.storeSlug,
    this.district,
    this.address,
    required this.isVerified,
  });

  bool get hasDiscount =>
      originalPrice != null &&
      originalPrice! > price &&
      (discountPercentage ?? 0) > 0;

  factory StoreOfferDetail.fromJson(Map<String, dynamic> json) {
    final store = json['store'] as Map<String, dynamic>? ?? {};
    final price = (json['price'] as num?)?.toDouble() ?? 0;
    final orig = (json['original_price'] as num?)?.toDouble();

    return StoreOfferDetail(
      listingId: json['listing_id']?.toString() ?? '',
      variantId: json['variant_id']?.toString(),
      price: price,
      originalPrice: (orig != null && orig > price) ? orig : null,
      discountPercentage: (json['discount_percentage'] as num?)?.toInt(),
      stockQuantity: (json['stock_quantity'] as num?)?.toInt() ?? 0,
      condition: json['condition'] as String? ?? 'new',
      warranty: json['warranty'] as String?,
      isBuyBox: json['is_buy_box'] as bool? ?? false,
      storeId: store['id']?.toString() ?? '',
      storeName: store['name'] as String? ?? '',
      storeSlug: store['slug'] as String? ?? '',
      district: store['district'] as String?,
      address: store['address'] as String?,
      isVerified: store['is_verified'] as bool? ?? false,
    );
  }
}

class ProductReviewItem {
  final String id;
  final String authorName;
  final double rating;
  final String comment;

  const ProductReviewItem({
    required this.id,
    required this.authorName,
    required this.rating,
    required this.comment,
  });

  factory ProductReviewItem.fromJson(Map<String, dynamic> json) {
    return ProductReviewItem(
      id: json['id']?.toString() ?? '',
      authorName: json['author_name'] as String? ?? 'Customer',
      rating: (json['rating'] as num?)?.toDouble() ?? 5.0,
      comment: json['comment'] as String? ?? '',
    );
  }
}

class ProductDetailData {
  final String id;
  final String slug;
  final String nameAr;
  final String nameEn;
  final String? model;
  final List<String> colors;
  final List<ProductVariantInfo> variants;
  final String? descriptionAr;
  final String? descriptionEn;
  final String? brandName;
  final String? categorySlug;
  final String? categoryNameAr;
  final String? categoryNameEn;
  final List<ProductGalleryImage> gallery;
  final List<StoreOfferDetail> offers;
  final double? averageRating;
  final int reviewsCount;
  final List<ProductReviewItem> reviews;

  const ProductDetailData({
    required this.id,
    required this.slug,
    required this.nameAr,
    required this.nameEn,
    this.model,
    this.colors = const [],
    this.variants = const [],
    this.descriptionAr,
    this.descriptionEn,
    this.brandName,
    this.categorySlug,
    this.categoryNameAr,
    this.categoryNameEn,
    this.gallery = const [],
    this.offers = const [],
    this.averageRating,
    this.reviewsCount = 0,
    this.reviews = const [],
  });

  factory ProductDetailData.fromJson(Map<String, dynamic> json) {
    final brand = json['brand'] as Map<String, dynamic>?;
    final category = json['category'] as Map<String, dynamic>?;
    final reviewSummary = json['review_summary'] as Map<String, dynamic>?;

    final gallery = (json['gallery'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(ProductGalleryImage.fromJson)
        .toList();

    final variants = (json['variants'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(ProductVariantInfo.fromJson)
        .toList();

    final colors = (json['colors'] as List<dynamic>? ?? [])
        .map((e) => e.toString())
        .where((e) => e.isNotEmpty)
        .toList();

    final offers = (json['offers'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(StoreOfferDetail.fromJson)
        .toList();

    final reviews = (reviewSummary?['recent_reviews'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(ProductReviewItem.fromJson)
        .toList();

    return ProductDetailData(
      id: json['id']?.toString() ?? '',
      slug: json['slug'] as String? ?? '',
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      model: json['model'] as String?,
      colors: colors,
      variants: variants,
      descriptionAr: json['description_ar'] as String?,
      descriptionEn: json['description_en'] as String?,
      brandName: brand?['name'] as String?,
      categorySlug: category?['slug'] as String?,
      categoryNameAr: category?['name_ar'] as String?,
      categoryNameEn: category?['name_en'] as String?,
      gallery: gallery,
      offers: offers,
      averageRating: (reviewSummary?['average_rating'] as num?)?.toDouble(),
      reviewsCount: (reviewSummary?['total_reviews'] as num?)?.toInt() ?? 0,
      reviews: reviews,
    );
  }
}
