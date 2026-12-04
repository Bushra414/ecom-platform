import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import '../data/category_repository.dart';
import '../models/category_models.dart';

final categoryRepositoryProvider = Provider<CategoryRepository>((ref) {
  return CategoryRepository(dio: ref.watch(dioProvider));
});

final categoryTreeProvider = FutureProvider<List<CategoryNode>>((ref) async {
  return ref.watch(categoryRepositoryProvider).fetchCategoryTree();
});

final selectedRootCategoryIdProvider = StateProvider<int?>((ref) => null);

final categorySearchQueryProvider = StateProvider<String>((ref) => '');

final categoryProductsProvider =
    FutureProvider.family<CategoryProductsPage, CategoryProductsQuery>(
        (ref, query) async {
  return ref.watch(categoryRepositoryProvider).fetchCategoryProducts(query);
});

final categoryFilterProvider = StateProvider.family<CategoryFilterState, String>(
  (ref, categoryKey) => const CategoryFilterState(),
);
