import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/earnings_models.dart';

class EarningsRepository {
  final Dio _dio;

  EarningsRepository(this._dio);

  Future<DriverEarningsSummary> fetchEarnings() async {
    final res = await _dio.get(ApiEndpoints.earnings);
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverEarningsSummary.fromJson(data);
  }

  Future<List<DriverReconciliationItem>> fetchReconciliations() async {
    final res = await _dio.get(ApiEndpoints.reconciliation);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(DriverReconciliationItem.fromJson)
        .toList();
  }

  Future<DriverReconciliationItem> submitHandoff({String? notes}) async {
    final res = await _dio.post(
      ApiEndpoints.reconciliation,
      data: {if (notes != null && notes.isNotEmpty) 'notes': notes},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverReconciliationItem.fromJson(data);
  }

  Future<DriverHandoffReceipt> fetchReceipt(String reconciliationId) async {
    final res =
        await _dio.get('${ApiEndpoints.reconciliation}/$reconciliationId/receipt');
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverHandoffReceipt.fromJson(data);
  }
}
