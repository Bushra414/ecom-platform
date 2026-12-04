import 'package:dio/dio.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../home/models/home_models.dart';
import '../models/product_detail_models.dart';

class ProductDetailRepository {
  final Dio dio;

  ProductDetailRepository({required this.dio});

  Future<ProductDetailData> fetchProductDetail(
    String slug, {
    ProductItem? seedItem,
  }) async {
    final response = await dio.get(ApiEndpoints.productDetail(slug));
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final data = body['data'] as Map<String, dynamic>? ?? body;
      return ProductDetailData.fromJson(data);
    }

    throw StateError('Invalid product detail response for $slug');
  }
}
