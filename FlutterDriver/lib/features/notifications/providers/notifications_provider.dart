import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../data/notifications_repository.dart';
import '../models/notification_models.dart';

final driverNotificationsRepositoryProvider =
    Provider<DriverNotificationsRepository>((ref) {
  return DriverNotificationsRepository(ref.watch(dioProvider));
});

final driverNotificationsProvider =
    FutureProvider.autoDispose<List<DriverNotificationItem>>((ref) async {
  return ref.read(driverNotificationsRepositoryProvider).fetchNotifications();
});
