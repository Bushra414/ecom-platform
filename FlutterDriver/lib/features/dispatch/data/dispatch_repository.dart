import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../auth/models/driver_models.dart';
import '../models/dispatch_models.dart';

class DispatchRepository {
  final Dio _dio;

  DispatchRepository(this._dio);

  Future<DriverDashboardData> fetchDashboard() async {
    final res = await _dio.get(ApiEndpoints.dashboard);
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverDashboardData.fromJson(data);
  }

  Future<DriverProfile> updateAvailability(String status) async {
    final res = await _dio.post(
      ApiEndpoints.availability,
      data: {'availability_status': status},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverProfile.fromJson(data);
  }

  Future<void> updateLocation({
    required double lat,
    required double lng,
    double? accuracyM,
  }) async {
    await _dio.post(
      ApiEndpoints.location,
      data: {
        'lat': lat,
        'lng': lng,
        'accuracy_m': ?accuracyM,
        'recorded_at': DateTime.now().toUtc().toIso8601String(),
      },
    );
  }

  Future<List<DeliveryAssignmentOffer>> fetchAssignments() async {
    final res = await _dio.get(ApiEndpoints.assignments);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(DeliveryAssignmentOffer.fromJson)
        .toList();
  }

  Future<DeliveryAssignmentOffer> fetchAssignmentDetail(String id) async {
    final res = await _dio.get(ApiEndpoints.assignment(id));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DeliveryAssignmentOffer.fromJson(data);
  }

  Future<DeliveryAssignmentOffer> acceptAssignment(String id) async {
    final res = await _dio.post(ApiEndpoints.assignmentAccept(id));
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DeliveryAssignmentOffer.fromJson(data);
  }

  Future<void> rejectAssignment(String id, {String? reason}) async {
    await _dio.post(
      ApiEndpoints.assignmentReject(id),
      data: {if (reason != null && reason.isNotEmpty) 'reason': reason},
    );
  }
}
