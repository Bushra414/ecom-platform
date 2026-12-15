import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../auth/providers/auth_provider.dart';
import '../data/notifications_repository.dart';
import '../models/notification_models.dart';

final notificationsRepositoryProvider = Provider<NotificationsRepository>((ref) {
  return NotificationsRepository(ref.watch(dioProvider));
});

final notificationsProvider = FutureProvider<
    ({List<MerchantNotificationItem> items, int unreadCount})>((ref) async {
  final auth = ref.watch(authProvider);
  if (!auth.isAuthenticated) {
    return (items: const <MerchantNotificationItem>[], unreadCount: 0);
  }
  return ref.watch(notificationsRepositoryProvider).fetchNotifications();
});
