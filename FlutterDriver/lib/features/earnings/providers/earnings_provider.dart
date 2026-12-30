import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../data/earnings_repository.dart';
import '../models/earnings_models.dart';

final earningsRepositoryProvider = Provider<EarningsRepository>((ref) {
  return EarningsRepository(ref.watch(dioProvider));
});

final driverEarningsProvider =
    FutureProvider.autoDispose<DriverEarningsSummary>((ref) async {
  return ref.read(earningsRepositoryProvider).fetchEarnings();
});

final driverReconciliationsProvider =
    FutureProvider.autoDispose<List<DriverReconciliationItem>>((ref) async {
  return ref.read(earningsRepositoryProvider).fetchReconciliations();
});
