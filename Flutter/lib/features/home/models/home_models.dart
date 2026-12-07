class DeliveryLocation {
  final String id;
  final String labelAr;
  final String labelEn;
  final String cityAr;
  final String cityEn;

  const DeliveryLocation({
    required this.id,
    required this.labelAr,
    required this.labelEn,
    required this.cityAr,
    required this.cityEn,
  });

  String displayLabel(bool isAr) => isAr ? '$labelAr، $cityAr' : '$labelEn, $cityEn';
}

class PromoBanner {
  final int id;
  final String titleAr;
  final String titleEn;
  final String subtitleAr;
  final String subtitleEn;
  final String ctaAr;
  final String ctaEn;
  final String tagAr;
  final String tagEn;
  final String? imageUrl;
  final String targetType;
  final String targetSlug;

  const PromoBanner({
    required this.id,
    required this.titleAr,
    required this.titleEn,
    required this.subtitleAr,
    required this.subtitleEn,
    required this.ctaAr,
    required this.ctaEn,
    required this.tagAr,
    required this.tagEn,
    this.imageUrl,
    required this.targetType,
    required this.targetSlug,
  });

  factory PromoBanner.fromJson(Map<String, dynamic> json) {
    return PromoBanner(
      id: (json['id'] as num?)?.toInt() ?? 0,
      titleAr: json['title_ar'] as String? ?? '',
      titleEn: json['title_en'] as String? ?? '',
      subtitleAr: json['subtitle_ar'] as String? ?? '',
      subtitleEn: json['subtitle_en'] as String? ?? '',
      ctaAr: json['cta_ar'] as String? ?? 'تسوق الآن',
      ctaEn: json['cta_en'] as String? ?? 'Shop Now',
      tagAr: json['tag_ar'] as String? ?? json['tag'] as String? ?? '',
      tagEn: json['tag_en'] as String? ?? json['tag'] as String? ?? '',
      imageUrl: json['image_url'] as String?,
      targetType: json['target_type'] as String? ?? 'market',
      targetSlug: json['target_slug'] as String? ?? '',
    );
  }
}

class CommercialDistrict {
  final String id;
  final String nameAr;
  final String nameEn;
  final String slug;
  final String cityAr;
  final String cityEn;
  final String categoriesSummaryAr;
  final String categoriesSummaryEn;
  final int? storesCount;
  final String? imageUrl;

  const CommercialDistrict({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    required this.cityAr,
    required this.cityEn,
    required this.categoriesSummaryAr,
    required this.categoriesSummaryEn,
    this.storesCount,
    this.imageUrl,
  });

  factory CommercialDistrict.fromJson(Map<String, dynamic> json) {
    final rawCount = (json['stores_count'] as num?)?.toInt();
    return CommercialDistrict(
      id: json['id']?.toString() ?? '',
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      cityAr: json['city_ar'] as String? ?? json['city'] as String? ?? 'القاهرة',
      cityEn: json['city_en'] as String? ?? json['city'] as String? ?? 'Cairo',
      categoriesSummaryAr:
          json['categories_summary_ar'] as String? ?? 'إلكترونيات وأجهزة',
      categoriesSummaryEn:
          json['categories_summary_en'] as String? ?? 'Electronics & Retail',
      storesCount: (rawCount != null && rawCount > 0) ? rawCount : null,
      imageUrl: json['image_url'] as String?,
    );
  }
}

class CategoryItem {
  final int id;
  final String nameAr;
  final String nameEn;
  final String slug;
  final String iconKey;
  final String? imageUrl;

  const CategoryItem({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    required this.iconKey,
    this.imageUrl,
  });

  factory CategoryItem.fromJson(Map<String, dynamic> json) {
    return CategoryItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      iconKey: json['icon'] as String? ?? json['slug'] as String? ?? 'devices',
      imageUrl: json['image_url'] as String?,
    );
  }
}

class ProductItem {
  final String listingId;
  final String productId;
  final String slug;
  final String nameAr;
  final String nameEn;
  final String brand;
  final String? keySpec;
  final double price;
  final double? originalPrice;
  final int? discountPercentage;
  final int stock;
  final int? offerCount;
  final String? storeId;
  final String? storeName;
  final String? districtName;
  final String? imageUrl;
  final String? categorySlug;
  final String? subcategorySlug;

  const ProductItem({
    required this.listingId,
    required this.productId,
    required this.slug,
    required this.nameAr,
    required this.nameEn,
    required this.brand,
    this.keySpec,
    required this.price,
    this.originalPrice,
    this.discountPercentage,
    required this.stock,
    this.offerCount,
    this.storeId,
    this.storeName,
    this.districtName,
    this.imageUrl,
    this.categorySlug,
    this.subcategorySlug,
  });

  bool get hasDiscount =>
      originalPrice != null &&
      originalPrice! > price &&
      (discountPercentage ?? 0) > 0;

  factory ProductItem.fromJson(Map<String, dynamic> json) {
    final store = json['store'] as Map<String, dynamic>?;
    final rawPrice = (json['price'] as num?)?.toDouble() ?? 0;
    final rawOrig = (json['original_price'] as num?)?.toDouble();
    final rawDiscount = (json['discount_percentage'] as num?)?.toInt();

    final productId = json['product_id']?.toString() ?? json['id']?.toString() ?? '';
    final rawSlug = (json['slug'] as String?)?.trim() ?? '';
    final rawBrand = json['brand'];
    final brandName = rawBrand is Map<String, dynamic>
        ? (rawBrand['name'] as String? ?? '')
        : (rawBrand?.toString() ?? '');

    return ProductItem(
      listingId: json['listing_id']?.toString() ?? '',
      productId: productId,
      slug: rawSlug.isNotEmpty ? rawSlug : productId,
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      brand: brandName,
      keySpec: json['model'] as String? ?? json['key_spec'] as String?,
      price: rawPrice,
      originalPrice: (rawOrig != null && rawOrig > rawPrice) ? rawOrig : null,
      discountPercentage: rawDiscount,
      stock: (json['stock'] as num?)?.toInt() ?? 0,
      offerCount: (json['offers_count'] as num?)?.toInt(),
      storeId: store?['id']?.toString(),
      storeName: store?['name'] as String?,
      districtName: store?['district'] as String?,
      imageUrl: json['image_url'] as String? ?? json['thumbnail_url'] as String?,
      categorySlug: json['category_slug'] as String?,
      subcategorySlug: json['subcategory_slug'] as String?,
    );
  }
}

class MerchantOffer {
  final String storeId;
  final String storeName;
  final String districtAr;
  final String districtEn;
  final double price;
  final bool inStock;
  final String? warrantyAr;
  final String? warrantyEn;

  const MerchantOffer({
    required this.storeId,
    required this.storeName,
    required this.districtAr,
    required this.districtEn,
    required this.price,
    required this.inStock,
    this.warrantyAr,
    this.warrantyEn,
  });
}

class OfferComparisonItem {
  final String productId;
  final String nameAr;
  final String nameEn;
  final String model;
  final String brand;
  final String? imageUrl;
  final double lowestPrice;
  final int offersCount;
  final String primaryDistrictAr;
  final String primaryDistrictEn;
  final List<MerchantOffer> offers;

  const OfferComparisonItem({
    required this.productId,
    required this.nameAr,
    required this.nameEn,
    required this.model,
    required this.brand,
    this.imageUrl,
    required this.lowestPrice,
    required this.offersCount,
    required this.primaryDistrictAr,
    required this.primaryDistrictEn,
    required this.offers,
  });
}

class NearbyStoreItem {
  final String id;
  final String nameAr;
  final String nameEn;
  final String categoryAr;
  final String categoryEn;
  final String districtAr;
  final String districtEn;
  final double? distanceKm;
  final double? rating;
  final int? reviewCount;
  final String? logoUrl;

  const NearbyStoreItem({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.categoryAr,
    required this.categoryEn,
    required this.districtAr,
    required this.districtEn,
    this.distanceKm,
    this.rating,
    this.reviewCount,
    this.logoUrl,
  });

  bool get hasVerifiedRating =>
      rating != null && reviewCount != null && reviewCount! >= 5;
}

class HomeFeedData {
  final List<PromoBanner> banners;
  final List<CommercialDistrict> districts;
  final List<CategoryItem> categories;
  final List<ProductItem> flashDeals;
  final List<ProductItem> popularProducts;
  final List<OfferComparisonItem> offerComparisons;
  final List<ProductItem> recommendedProducts;
  final List<NearbyStoreItem> nearbyStores;

  const HomeFeedData({
    required this.banners,
    required this.districts,
    required this.categories,
    required this.flashDeals,
    required this.popularProducts,
    required this.offerComparisons,
    required this.recommendedProducts,
    required this.nearbyStores,
  });

  bool get isEmpty =>
      banners.isEmpty &&
      districts.isEmpty &&
      categories.isEmpty &&
      flashDeals.isEmpty &&
      popularProducts.isEmpty &&
      offerComparisons.isEmpty &&
      recommendedProducts.isEmpty &&
      nearbyStores.isEmpty;
}
