import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import '../../home/models/home_models.dart';
import '../data/product_detail_repository.dart';
import '../models/product_detail_models.dart';

final productDetailRepositoryProvider = Provider<ProductDetailRepository>((ref) {
  return ProductDetailRepository(dio: ref.watch(dioProvider));
});

final productDetailProvider = FutureProvider.family<ProductDetailData,
    ({String slug, ProductItem? seed})>((ref, args) async {
  return ref
      .watch(productDetailRepositoryProvider)
      .fetchProductDetail(args.slug, seedItem: args.seed);
});

final selectedOfferIndexProvider =
    StateProvider.family<int, String>((ref, slug) => 0);

final productQuantityProvider =
    StateProvider.family<int, String>((ref, slug) => 1);
