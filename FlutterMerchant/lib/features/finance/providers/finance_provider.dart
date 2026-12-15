import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/finance_repository.dart';
import '../models/finance_models.dart';

final financeRepositoryProvider = Provider<FinanceRepository>((ref) {
  return FinanceRepository(ref.watch(dioProvider));
});

final financePeriodFilterProvider = StateProvider<String>((ref) => 'all');
final ledgerEntryTypeFilterProvider = StateProvider<String>((ref) => 'all');
final settlementStatusFilterProvider = StateProvider<String>((ref) => 'all');

final financeOverviewProvider =
    FutureProvider.autoDispose<FinanceOverview?>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final merchantId = ctx.activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) return null;

  final storeId = ctx.activeStore?.id;
  final period = ref.watch(financePeriodFilterProvider);

  return ref.read(financeRepositoryProvider).fetchOverview(
        storeId: storeId,
        merchantId: merchantId,
        period: period,
      );
});

final financeLedgerProvider =
    FutureProvider.autoDispose<List<LedgerEntry>>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final merchantId = ctx.activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) return const [];

  final storeId = ctx.activeStore?.id;
  final period = ref.watch(financePeriodFilterProvider);
  final entryType = ref.watch(ledgerEntryTypeFilterProvider);

  return ref.read(financeRepositoryProvider).fetchLedger(
        storeId: storeId,
        merchantId: merchantId,
        period: period,
        entryType: entryType,
      );
});

final financeSettlementsProvider = FutureProvider.autoDispose<
    ({List<SettlementBatch> items, SettlementCounts counts})>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final merchantId = ctx.activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) {
    return (items: const <SettlementBatch>[], counts: const SettlementCounts());
  }

  final status = ref.watch(settlementStatusFilterProvider);
  return ref.read(financeRepositoryProvider).fetchSettlements(
        merchantId: merchantId,
        status: status,
      );
});

final settlementDetailProvider =
    FutureProvider.autoDispose.family<SettlementBatch, String>((ref, id) async {
  return ref.read(financeRepositoryProvider).fetchSettlementDetail(id);
});
