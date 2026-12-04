import '../../home/models/home_models.dart';

class CategoryNode {
  final int id;
  final int? parentId;
  final String slug;
  final String nameAr;
  final String nameEn;
  final String iconKey;
  final String? imageUrl;
  final bool isAssignable;
  final bool isNavVisible;
  final List<CategoryNode> children;
  final String? recommendedDistrictAr;
  final String? recommendedDistrictEn;
  final String? recommendedDistrictSlug;

  const CategoryNode({
    required this.id,
    this.parentId,
    required this.slug,
    required this.nameAr,
    required this.nameEn,
    required this.iconKey,
    this.imageUrl,
    this.isAssignable = true,
    this.isNavVisible = true,
    this.children = const [],
    this.recommendedDistrictAr,
    this.recommendedDistrictEn,
    this.recommendedDistrictSlug,
  });

  factory CategoryNode.fromJson(Map<String, dynamic> json) {
    final rawChildren = json['children'] as List<dynamic>? ?? [];
    final slug = json['slug'] as String? ?? '';
    return CategoryNode(
      id: (json['id'] as num?)?.toInt() ?? 0,
      parentId: (json['parent_id'] as num?)?.toInt(),
      slug: slug,
      nameAr: json['name_ar'] as String? ?? '',
      nameEn: json['name_en'] as String? ?? '',
      iconKey: json['icon'] as String? ?? slug,
      imageUrl: json['image_url'] as String?,
      isAssignable: json['is_assignable'] as bool? ?? true,
      isNavVisible: json['is_nav_visible'] as bool? ?? true,
      children: rawChildren
          .whereType<Map<String, dynamic>>()
          .map(CategoryNode.fromJson)
          .toList(),
    );
  }
}

enum CategorySortOption {
  recommended,
  priceLowHigh,
  priceHighLow,
  biggestDiscount,
}

class CategoryFilterState {
  final String? selectedSubcategorySlug;
  final String? selectedBrand;
  final bool inStockOnly;
  final CategorySortOption sortOption;

  const CategoryFilterState({
    this.selectedSubcategorySlug,
    this.selectedBrand,
    this.inStockOnly = false,
    this.sortOption = CategorySortOption.recommended,
  });

  CategoryFilterState copyWith({
    String? selectedSubcategorySlug,
    bool clearSubcategory = false,
    String? selectedBrand,
    bool clearBrand = false,
    bool? inStockOnly,
    CategorySortOption? sortOption,
  }) {
    return CategoryFilterState(
      selectedSubcategorySlug: clearSubcategory
          ? null
          : (selectedSubcategorySlug ?? this.selectedSubcategorySlug),
      selectedBrand:
          clearBrand ? null : (selectedBrand ?? this.selectedBrand),
      inStockOnly: inStockOnly ?? this.inStockOnly,
      sortOption: sortOption ?? this.sortOption,
    );
  }
}

class CategoryProductsQuery {
  final int? categoryId;
  final String categorySlug;
  final CategorySortOption sortOption;
  final String? brand;
  final bool inStockOnly;
  final int page;

  const CategoryProductsQuery({
    this.categoryId,
    required this.categorySlug,
    this.sortOption = CategorySortOption.recommended,
    this.brand,
    this.inStockOnly = false,
    this.page = 1,
  });

  String get sortParam {
    switch (sortOption) {
      case CategorySortOption.priceLowHigh:
        return 'price_asc';
      case CategorySortOption.priceHighLow:
        return 'price_desc';
      case CategorySortOption.biggestDiscount:
        return 'discount';
      case CategorySortOption.recommended:
        return 'recommended';
    }
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        other is CategoryProductsQuery &&
            other.categoryId == categoryId &&
            other.categorySlug == categorySlug &&
            other.sortOption == sortOption &&
            other.brand == brand &&
            other.inStockOnly == inStockOnly &&
            other.page == page;
  }

  @override
  int get hashCode => Object.hash(
        categoryId,
        categorySlug,
        sortOption,
        brand,
        inStockOnly,
        page,
      );
}

class CategoryProductsPage {
  final List<ProductItem> items;
  final int currentPage;
  final int lastPage;
  final int total;
  final CategoryNode? category;
  final CategoryNode? parentCategory;
  final List<CategoryNode> siblings;
  final List<String> availableBrands;

  const CategoryProductsPage({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
    this.category,
    this.parentCategory,
    this.siblings = const [],
    this.availableBrands = const [],
  });

  bool get hasMore => currentPage < lastPage;
}
