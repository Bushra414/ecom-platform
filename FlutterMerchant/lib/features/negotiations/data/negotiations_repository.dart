import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/negotiation_models.dart';

class NegotiationsRepository {
  final Dio _dio;

  NegotiationsRepository(this._dio);

  Future<List<MerchantNegotiation>> fetchNegotiations({
    String status = 'all',
  }) async {
    final res = await _dio.get(
      ApiEndpoints.merchantNegotiations,
      queryParameters: {
        'status': status,
        'per_page': 50,
      },
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(MerchantNegotiation.fromJson)
        .toList();
  }

  Future<MerchantNegotiation> fetchNegotiationDetail(String id) async {
    final res = await _dio.get(ApiEndpoints.merchantNegotiation(id));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantNegotiation.fromJson(data);
  }

  Future<MerchantNegotiation> postMessage({
    required String id,
    required String body,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantNegotiationMessages(id),
      data: {'body': body.trim()},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantNegotiation.fromJson(data);
  }

  Future<MerchantNegotiation> submitCounterOffer({
    required String id,
    required double unitPrice,
    int quantity = 1,
    String? note,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantNegotiationOffers(id),
      data: {
        'offered_unit_price': unitPrice,
        'quantity': quantity,
        if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantNegotiation.fromJson(data);
  }

  Future<MerchantNegotiation> acceptOffer(String id) async {
    final res = await _dio.post(ApiEndpoints.merchantNegotiationAccept(id));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantNegotiation.fromJson(data);
  }

  Future<MerchantNegotiation> rejectOffer(String id, {String? reason}) async {
    final res = await _dio.post(
      ApiEndpoints.merchantNegotiationReject(id),
      data: {
        if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return MerchantNegotiation.fromJson(data);
  }
}
