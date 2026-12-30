import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/notification_models.dart';

class DriverNotificationsRepository {
  final Dio _dio;

  DriverNotificationsRepository(this._dio);

  Future<List<DriverNotificationItem>> fetchNotifications() async {
    final res = await _dio.get(ApiEndpoints.notifications);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(DriverNotificationItem.fromJson)
        .toList();
  }

  Future<void> markRead(String id) =>
      _dio.patch(ApiEndpoints.notificationRead(id));

  Future<void> markAllRead() => _dio.post(ApiEndpoints.notificationsReadAll);
}
