import 'package:dio/dio.dart';
import '../../../core/constants/api_endpoints.dart';
import '../models/home_models.dart';

class HomeRepository {
  final Dio dio;

  HomeRepository({required this.dio});

  Future<HomeFeedData> fetchHomeFeed() async {
    final response = await dio.get(ApiEndpoints.home);
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final data = (body['data'] as Map<String, dynamic>?) ?? body;
      return _parseApiResponse(data);
    }

    return const HomeFeedData(
      banners: [],
      districts: [],
      categories: [],
      flashDeals: [],
      popularProducts: [],
      offerComparisons: [],
      recommendedProducts: [],
      nearbyStores: [],
    );
  }

  HomeFeedData _parseApiResponse(Map<String, dynamic> data) {
    final banners = (data['banners'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(PromoBanner.fromJson)
        .toList();

    final districts = (data['districts'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(CommercialDistrict.fromJson)
        .toList();

    final categories = (data['categories'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(CategoryItem.fromJson)
        .toList();

    final featured = (data['featured_products'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .map(ProductItem.fromJson)
        .toList();

    return HomeFeedData(
      banners: banners,
      districts: districts,
      categories: categories,
      flashDeals: featured.where((p) => p.hasDiscount).toList(),
      popularProducts: featured,
      offerComparisons: const [],
      recommendedProducts: featured.length > 2 ? featured.reversed.toList() : const [],
      nearbyStores: const [],
    );
  }
}
