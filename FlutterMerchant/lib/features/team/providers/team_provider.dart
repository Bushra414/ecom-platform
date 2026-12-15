import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/team_repository.dart';
import '../models/team_models.dart';

final teamRepositoryProvider = Provider<TeamRepository>((ref) {
  return TeamRepository(ref.watch(dioProvider));
});

final teamMembersProvider =
    FutureProvider.autoDispose<List<TeamMember>>((ref) async {
  final merchantId = ref.watch(merchantContextProvider).activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) return const [];
  return ref.read(teamRepositoryProvider).fetchMembers(merchantId);
});
