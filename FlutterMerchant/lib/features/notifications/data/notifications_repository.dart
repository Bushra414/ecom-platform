import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../models/notification_models.dart';

class NotificationsRepository {
  final Dio _dio;

  NotificationsRepository(this._dio);

  Future<({List<MerchantNotificationItem> items, int unreadCount})>
      fetchNotifications() async {
    final res = await _dio.get(
      ApiEndpoints.notifications,
      queryParameters: {'per_page': 40},
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    final meta = (res.data?['meta'] as Map<String, dynamic>?) ?? const {};
    return (
      items: raw
          .whereType<Map<String, dynamic>>()
          .map(MerchantNotificationItem.fromJson)
          .toList(),
      unreadCount: (meta['unread_count'] as num?)?.toInt() ?? 0,
    );
  }

  Future<int> markRead(String notificationId) async {
    final res =
        await _dio.patch(ApiEndpoints.notificationRead(notificationId));
    final meta = (res.data?['meta'] as Map<String, dynamic>?) ?? const {};
    return (meta['unread_count'] as num?)?.toInt() ?? 0;
  }

  Future<void> markAllRead() async {
    await _dio.post(ApiEndpoints.notificationsReadAll);
  }

  Future<void> clearAll() async {
    await _dio.delete(ApiEndpoints.notifications);
  }
}
