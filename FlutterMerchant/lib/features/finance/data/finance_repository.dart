import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/finance_models.dart';

class FinanceRepository {
  final Dio _dio;

  FinanceRepository(this._dio);

  Future<FinanceOverview> fetchOverview({
    String? storeId,
    String? merchantId,
    String period = 'all',
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantStoreFinanceOverview(storeId)
        : ApiEndpoints.merchantBusinessFinanceOverview(merchantId!);

    final res = await _dio.get(
      endpoint,
      queryParameters: {'period': period},
    );

    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return FinanceOverview.fromJson(data);
  }

  Future<List<LedgerEntry>> fetchLedger({
    String? storeId,
    String? merchantId,
    String period = 'all',
    String entryType = 'all',
    int page = 1,
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantStoreLedger(storeId)
        : ApiEndpoints.merchantBusinessLedger(merchantId!);

    final res = await _dio.get(
      endpoint,
      queryParameters: {
        'period': period,
        'entry_type': entryType,
        'page': page,
        'per_page': 30,
      },
    );

    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(LedgerEntry.fromJson)
        .toList();
  }

  Future<({List<SettlementBatch> items, SettlementCounts counts})>
      fetchSettlements({
    required String merchantId,
    String status = 'all',
    int page = 1,
  }) async {
    final res = await _dio.get(
      ApiEndpoints.merchantSettlements(merchantId),
      queryParameters: {
        'status': status,
        'page': page,
        'per_page': 30,
      },
    );

    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    final rawCounts =
        (res.data?['counts'] as Map<String, dynamic>?) ?? const {};

    return (
      items: raw
          .whereType<Map<String, dynamic>>()
          .map(SettlementBatch.fromJson)
          .toList(),
      counts: SettlementCounts.fromJson(rawCounts),
    );
  }

  Future<SettlementBatch> fetchSettlementDetail(String settlementId) async {
    final res = await _dio.get(ApiEndpoints.merchantSettlement(settlementId));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return SettlementBatch.fromJson(data);
  }
}
