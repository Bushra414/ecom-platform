import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/analytics_models.dart';

class AnalyticsRepository {
  final Dio _dio;

  AnalyticsRepository(this._dio);

  Future<MerchantAnalytics> fetchAnalytics({
    String? storeId,
    String? merchantId,
    String period = '30d',
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantStoreAnalytics(storeId)
        : ApiEndpoints.merchantBusinessAnalytics(merchantId!);

    final res = await _dio.get(
      endpoint,
      queryParameters: {'period': period},
    );

    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantAnalytics.fromJson(data);
  }
}
