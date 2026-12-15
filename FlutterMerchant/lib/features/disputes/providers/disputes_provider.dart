import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/disputes_repository.dart';
import '../models/dispute_models.dart';

final disputesRepositoryProvider = Provider<DisputesRepository>((ref) {
  return DisputesRepository(ref.watch(dioProvider));
});

final disputeStatusFilterProvider = StateProvider<String>((ref) => 'all');

final disputesProvider = FutureProvider.autoDispose<
    ({List<MerchantDispute> items, DisputeCounts counts})>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final merchantId = ctx.activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) {
    return (items: const <MerchantDispute>[], counts: const DisputeCounts());
  }

  final storeId = ctx.activeStore?.id;
  final status = ref.watch(disputeStatusFilterProvider);

  return ref.read(disputesRepositoryProvider).fetchDisputes(
        storeId: storeId,
        merchantId: merchantId,
        status: status,
      );
});

final disputeDetailProvider =
    FutureProvider.autoDispose.family<MerchantDispute, String>((ref, id) async {
  return ref.read(disputesRepositoryProvider).fetchDisputeDetail(id);
});
