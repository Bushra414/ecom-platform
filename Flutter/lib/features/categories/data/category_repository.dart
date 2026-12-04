import 'package:dio/dio.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../home/models/home_models.dart';
import '../models/category_models.dart';

class CategoryRepository {
  final Dio dio;

  CategoryRepository({required this.dio});

  Future<List<CategoryNode>> fetchCategoryTree() async {
    final response = await dio.get(
      ApiEndpoints.categories,
      queryParameters: {'tree': 1},
    );
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final raw = body['data'] as List<dynamic>? ?? [];
      return raw
          .whereType<Map<String, dynamic>>()
          .map(CategoryNode.fromJson)
          .toList();
    }
    return const [];
  }

  Future<CategoryProductsPage> fetchCategoryProducts(
    CategoryProductsQuery query,
  ) async {
    final response = await dio.get(
      ApiEndpoints.catalogSearch,
      queryParameters: {
        if (query.categoryId != null) 'category_id': query.categoryId,
        if (query.categorySlug.isNotEmpty) 'category': query.categorySlug,
        'sort': query.sortParam,
        if (query.brand != null && query.brand!.isNotEmpty) 'brand': query.brand,
        if (query.inStockOnly) 'in_stock': 1,
        'page': query.page,
        'per_page': 20,
      },
    );
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final raw = body['data'] as List<dynamic>? ?? [];
      final meta = body['meta'] as Map<String, dynamic>? ?? const {};

      final rawCategory = meta['category'] as Map<String, dynamic>?;
      final rawParent = meta['parent_category'] as Map<String, dynamic>?;
      final rawSiblings = meta['siblings'] as List<dynamic>? ?? const [];
      final rawBrands = meta['brands'] as List<dynamic>? ?? const [];

      return CategoryProductsPage(
        items: raw
            .whereType<Map<String, dynamic>>()
            .map(_mapCatalogProduct)
            .toList(),
        currentPage: (meta['current_page'] as num?)?.toInt() ?? 1,
        lastPage: (meta['last_page'] as num?)?.toInt() ?? 1,
        total: (meta['total'] as num?)?.toInt() ?? raw.length,
        category:
            rawCategory != null ? CategoryNode.fromJson(rawCategory) : null,
        parentCategory:
            rawParent != null ? CategoryNode.fromJson(rawParent) : null,
        siblings: rawSiblings
            .whereType<Map<String, dynamic>>()
            .map(CategoryNode.fromJson)
            .toList(),
        availableBrands: rawBrands
            .whereType<Map<String, dynamic>>()
            .map((b) => b['name'] as String? ?? '')
            .where((n) => n.isNotEmpty)
            .toList(),
      );
    }
    return const CategoryProductsPage(
      items: [],
      currentPage: 1,
      lastPage: 1,
      total: 0,
    );
  }

  ProductItem _mapCatalogProduct(Map<String, dynamic> json) {
    final brand = json['brand'] as Map<String, dynamic>?;
    final store = json['store'] as Map<String, dynamic>?;
    final category = json['category'] as Map<String, dynamic>?;
    return ProductItem(
      listingId: json['listing_id']?.toString() ?? json['id']?.toString() ?? '',
      productId: json['id']?.toString() ?? '',
      slug: json['slug'] as String? ?? '',
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      brand: brand?['name'] as String? ?? '',
      keySpec: json['model'] as String?,
      categorySlug: json['category_slug'] as String? ?? category?['slug'] as String?,
      subcategorySlug: json['subcategory_slug'] as String?,
      price: (json['price'] as num?)?.toDouble() ?? 0,
      originalPrice: (json['original_price'] as num?)?.toDouble(),
      discountPercentage: (json['discount_percentage'] as num?)?.toInt(),
      stock: (json['stock'] as num?)?.toInt() ??
          (json['stock_quantity'] as num?)?.toInt() ??
          0,
      storeName: store?['name'] as String?,
      districtName: store?['district'] as String?,
      imageUrl: json['image_url'] as String?,
    );
  }
}
