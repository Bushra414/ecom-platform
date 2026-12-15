import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/team_models.dart';

class TeamRepository {
  final Dio _dio;

  TeamRepository(this._dio);

  Future<List<TeamMember>> fetchMembers(String merchantId) async {
    final res = await _dio.get(ApiEndpoints.merchantTeam(merchantId));
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(TeamMember.fromJson)
        .toList();
  }

  Future<({String phone, String? userName})> sendStaffOtp(
    String merchantId,
    String phone,
  ) async {
    final res = await _dio.post(
      ApiEndpoints.merchantTeamSendOtp(merchantId),
      data: {'phone': phone.trim()},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return (
      phone: (data['phone'] ?? phone).toString(),
      userName: data['user_name']?.toString(),
    );
  }

  Future<TeamMember> verifyAndAddStaff(
    String merchantId, {
    required String phone,
    required String otpCode,
  }) async {
    final res = await _dio.post(
      ApiEndpoints.merchantTeam(merchantId),
      data: {
        'phone': phone.trim(),
        'otp_code': otpCode.trim(),
      },
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return TeamMember.fromJson(data);
  }

  Future<TeamMember> updateStatus(
    String merchantId,
    int memberId,
    String status,
  ) async {
    final res = await _dio.patch(
      ApiEndpoints.merchantTeamMember(merchantId, memberId),
      data: {'status': status},
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return TeamMember.fromJson(data);
  }

  Future<void> removeMember(String merchantId, int memberId) async {
    await _dio.delete(ApiEndpoints.merchantTeamMember(merchantId, memberId));
  }
}
