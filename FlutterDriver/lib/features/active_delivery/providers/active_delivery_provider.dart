import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../dispatch/models/dispatch_models.dart';
import '../data/active_delivery_repository.dart';

final activeDeliveryRepositoryProvider =
    Provider<ActiveDeliveryRepository>((ref) {
  return ActiveDeliveryRepository(
    ref.watch(dioProvider),
    ref.watch(sharedPreferencesProvider),
  );
});

final activeDeliveryProvider = FutureProvider.autoDispose<
    ({DeliveryAssignmentOffer? assignment, bool fromCache})>((ref) async {
  return ref.read(activeDeliveryRepositoryProvider).fetchActive();
});

final historyFilterProvider = StateProvider<String>((ref) => 'all');

final deliveryHistoryProvider =
    FutureProvider.autoDispose<List<DeliveryAssignmentOffer>>((ref) async {
  final status = ref.watch(historyFilterProvider);
  return ref.read(activeDeliveryRepositoryProvider).fetchHistory(status: status);
});
