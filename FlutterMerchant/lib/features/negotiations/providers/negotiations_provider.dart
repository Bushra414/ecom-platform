import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/negotiations_repository.dart';
import '../models/negotiation_models.dart';

final negotiationsRepositoryProvider = Provider<NegotiationsRepository>((ref) {
  return NegotiationsRepository(ref.watch(dioProvider));
});

final negotiationsStatusFilterProvider = StateProvider<String>((ref) => 'all');

final merchantNegotiationsProvider =
    FutureProvider<List<MerchantNegotiation>>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final status = ref.watch(negotiationsStatusFilterProvider);
  final list = await ref
      .watch(negotiationsRepositoryProvider)
      .fetchNegotiations(status: status);

  final activeStoreId = ctx.activeStore?.id;
  if (activeStoreId == null) return list;
  return list
      .where((n) => n.storeId == null || n.storeId == activeStoreId)
      .toList();
});

final negotiationDetailProvider =
    FutureProvider.family<MerchantNegotiation, String>((ref, id) {
  return ref.watch(negotiationsRepositoryProvider).fetchNegotiationDetail(id);
});
