import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/dispute_models.dart';

class DisputesRepository {
  final Dio _dio;

  DisputesRepository(this._dio);

  Future<({List<MerchantDispute> items, DisputeCounts counts})> fetchDisputes({
    String? storeId,
    String? merchantId,
    String status = 'all',
  }) async {
    final endpoint = storeId != null
        ? ApiEndpoints.merchantStoreDisputes(storeId)
        : ApiEndpoints.merchantBusinessDisputes(merchantId!);

    final res = await _dio.get(
      endpoint,
      queryParameters: {'status': status, 'per_page': 50},
    );

    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    final rawCounts =
        (res.data?['counts'] as Map<String, dynamic>?) ?? const {};

    return (
      items: raw
          .whereType<Map<String, dynamic>>()
          .map(MerchantDispute.fromJson)
          .toList(),
      counts: DisputeCounts.fromJson(rawCounts),
    );
  }

  Future<MerchantDispute> fetchDisputeDetail(String id) async {
    final res = await _dio.get(ApiEndpoints.merchantDispute(id));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantDispute.fromJson(data);
  }

  Future<MerchantDispute> respondToDispute(
    String id, {
    required String response,
    String? notes,
    bool restockItems = false,
    List<String> imagePaths = const [],
  }) async {
    final formMap = <String, dynamic>{
      'response': response,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      'restock_items': restockItems ? '1' : '0',
    };

    if (imagePaths.isNotEmpty) {
      final files = <MultipartFile>[];
      for (final path in imagePaths.take(3)) {
        files.add(await MultipartFile.fromFile(path));
      }
      formMap['merchant_evidence[]'] = files;
    }

    final res = await _dio.post(
      ApiEndpoints.merchantDisputeRespond(id),
      data: FormData.fromMap(formMap),
    );

    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantDispute.fromJson(data);
  }
}
