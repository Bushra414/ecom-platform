import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/order_models.dart';

class OrdersRepository {
  final Dio _dio;

  OrdersRepository(this._dio);

  Future<({
    List<MerchantSuborder> orders,
    OrderCounts counts,
    List<WeightRangeOption> weightRanges,
  })> fetchOrders({
    String? storeId,
    String? merchantId,
    String status = 'all',
    String? query,
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantStoreOrders(storeId)
        : ApiEndpoints.merchantBusinessOrders(merchantId!);

    final res = await _dio.get(
      endpoint,
      queryParameters: {
        'status': status,
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
        'per_page': 50,
      },
    );

    final rawData = (res.data?['data'] as List<dynamic>?) ?? const [];
    final rawCounts =
        (res.data?['counts'] as Map<String, dynamic>?) ?? const {};
    final rawWeights =
        (res.data?['weight_ranges'] as List<dynamic>?) ?? const [];

    return (
      orders: rawData
          .whereType<Map<String, dynamic>>()
          .map(MerchantSuborder.fromJson)
          .toList(),
      counts: OrderCounts.fromJson(rawCounts),
      weightRanges: rawWeights
          .whereType<Map<String, dynamic>>()
          .map(WeightRangeOption.fromJson)
          .toList(),
    );
  }

  Future<({MerchantSuborder order, List<WeightRangeOption> weightRanges})>
      fetchOrderDetail(String suborderId) async {
    final res = await _dio.get(ApiEndpoints.merchantOrder(suborderId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    final rawWeights =
        (res.data?['weight_ranges'] as List<dynamic>?) ?? const [];
    return (
      order: MerchantSuborder.fromJson(data),
      weightRanges: rawWeights
          .whereType<Map<String, dynamic>>()
          .map(WeightRangeOption.fromJson)
          .toList(),
    );
  }

  Future<MerchantSuborder> transitionStatus({
    required String suborderId,
    required String status,
    String? weightRange,
    String? notes,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantOrderStatus(suborderId),
      data: {
        'status': status,
        if (weightRange != null && weightRange.isNotEmpty)
          'weight_range': weightRange,
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantSuborder.fromJson(data);
  }

  Future<MerchantSuborder> verifyPickupOtp({
    required String suborderId,
    required String otp,
    String? notes,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantOrderVerifyOtp(suborderId),
      data: {
        'delivery_otp': otp.trim(),
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantSuborder.fromJson(data);
  }
}
