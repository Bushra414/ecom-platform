import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/products_repository.dart';
import '../models/product_models.dart';

final productsRepositoryProvider = Provider<ProductsRepository>((ref) {
  return ProductsRepository(ref.watch(dioProvider));
});

final categoriesProvider = FutureProvider<List<CategoryOption>>((ref) {
  return ref.watch(productsRepositoryProvider).fetchCategories();
});

final brandsProvider = FutureProvider<List<BrandOption>>((ref) {
  return ref.watch(productsRepositoryProvider).fetchBrands();
});

final categoryAttributesProvider =
    FutureProvider.family<List<CategoryAttributeGroup>, int>((ref, categoryId) {
  return ref
      .watch(productsRepositoryProvider)
      .fetchCategoryAttributes(categoryId);
});

class ListingsFilter {
  final String query;
  final String? status;
  final String? stockFilter;
  final int? categoryId;
  final String sort;

  const ListingsFilter({
    this.query = '',
    this.status,
    this.stockFilter,
    this.categoryId,
    this.sort = 'newest',
  });

  ListingsFilter copyWith({
    String? query,
    String? status,
    bool clearStatus = false,
    String? stockFilter,
    bool clearStockFilter = false,
    int? categoryId,
    bool clearCategoryId = false,
    String? sort,
  }) {
    return ListingsFilter(
      query: query ?? this.query,
      status: clearStatus ? null : (status ?? this.status),
      stockFilter: clearStockFilter ? null : (stockFilter ?? this.stockFilter),
      categoryId: clearCategoryId ? null : (categoryId ?? this.categoryId),
      sort: sort ?? this.sort,
    );
  }
}

final listingsFilterProvider =
    StateProvider<ListingsFilter>((ref) => const ListingsFilter());

final storeListingsProvider = FutureProvider<List<MerchantListing>>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final store = ctx.activeStore;
  final business = ctx.activeBusiness;
  if (store == null && business == null) return const [];

  final filter = ref.watch(listingsFilterProvider);
  return ref.watch(productsRepositoryProvider).fetchListings(
        storeId: store?.id,
        merchantId: business?.id,
        query: filter.query,
        status: filter.status,
        stockFilter: filter.stockFilter,
        categoryId: filter.categoryId,
        sort: filter.sort,
      );
});

final storeProposalsProvider =
    FutureProvider<List<CatalogProposalItem>>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final business = ctx.activeBusiness;
  if (business == null) return const [];
  return ref.watch(productsRepositoryProvider).fetchProposals(business.id);
});

final inventoryFilterProvider =
    StateProvider<({String query, String? stockFilter})>(
        (ref) => (query: '', stockFilter: null));

final storeInventoryProvider =
    FutureProvider<({InventorySummary summary, List<InventoryRow> items})>(
        (ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final store = ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);
  if (store == null) {
    return (summary: const InventorySummary(), items: const <InventoryRow>[]);
  }
  final filter = ref.watch(inventoryFilterProvider);
  return ref.watch(productsRepositoryProvider).fetchInventory(
        storeId: store.id,
        query: filter.query,
        stockFilter: filter.stockFilter,
      );
});

final storeDiscountsProvider =
    FutureProvider<List<MerchantDiscountPromo>>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final store = ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);
  if (store == null) return const [];
  return ref.watch(productsRepositoryProvider).fetchDiscounts(store.id);
});
