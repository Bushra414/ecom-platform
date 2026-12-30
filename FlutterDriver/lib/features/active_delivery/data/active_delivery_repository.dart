import 'dart:convert';

import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/storage/token_storage.dart';
import '../../dispatch/models/dispatch_models.dart';

class ActiveDeliveryRepository {
  static const _cachedActiveKey = 'driver_cached_active_assignment';

  final Dio _dio;
  final TokenStorage _storage;

  ActiveDeliveryRepository(this._dio, this._storage);

  Future<({DeliveryAssignmentOffer? assignment, bool fromCache})>
      fetchActive() async {
    try {
      final res = await _dio.get(ApiEndpoints.activeDelivery);
      final raw = res.data?['data'];
      if (raw is Map<String, dynamic>) {
        await _storage.prefs.setString(_cachedActiveKey, jsonEncode(raw));
        return (
          assignment: DeliveryAssignmentOffer.fromJson(raw),
          fromCache: false,
        );
      }
      await _storage.prefs.remove(_cachedActiveKey);
      return (assignment: null, fromCache: false);
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout) {
        final cached = _storage.prefs.getString(_cachedActiveKey);
        if (cached != null && cached.isNotEmpty) {
          final map = jsonDecode(cached) as Map<String, dynamic>;
          return (
            assignment: DeliveryAssignmentOffer.fromJson(map),
            fromCache: true,
          );
        }
      }
      rethrow;
    }
  }

  Future<List<DeliveryAssignmentOffer>> fetchHistory({
    String status = 'all',
  }) async {
    final res = await _dio.get(
      ApiEndpoints.deliveries,
      queryParameters: {'status': status, 'per_page': 40},
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(DeliveryAssignmentOffer.fromJson)
        .toList();
  }

  Future<DeliveryAssignmentOffer> arrivePickup(String id) async {
    final res = await _dio.post(ApiEndpoints.arrivePickup(id));
    return _parseAndCache(res.data?['data']);
  }

  Future<DeliveryAssignmentOffer> confirmCollection(
    String id, {
    required String pickupCode,
    String? stopId,
    String? notes,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.confirmCollection(id),
      data: {
        'pickup_code': pickupCode.trim(),
        if (stopId != null && stopId.isNotEmpty) 'stop_id': stopId,
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );
    return _parseAndCache(res.data?['data']);
  }

  Future<DeliveryAssignmentOffer> startDelivery(String id) async {
    final res = await _dio.post(ApiEndpoints.startDelivery(id));
    return _parseAndCache(res.data?['data']);
  }

  Future<DeliveryAssignmentOffer> arriveDestination(String id) async {
    final res = await _dio.post(ApiEndpoints.arriveDestination(id));
    return _parseAndCache(res.data?['data']);
  }

  Future<DeliveryAssignmentOffer> verifyHandover(
    String id, {
    required String otp,
    String? notes,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.verifyHandover(id),
      data: {
        'delivery_otp': otp.trim(),
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );
    await _storage.prefs.remove(_cachedActiveKey);
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DeliveryAssignmentOffer.fromJson(data);
  }

  Future<DeliveryAssignmentOffer> _parseAndCache(dynamic raw) async {
    final map = (raw as Map<String, dynamic>?) ?? const {};
    await _storage.prefs.setString(_cachedActiveKey, jsonEncode(map));
    return DeliveryAssignmentOffer.fromJson(map);
  }
}
