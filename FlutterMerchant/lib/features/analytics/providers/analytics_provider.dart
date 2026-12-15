import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/analytics_repository.dart';
import '../models/analytics_models.dart';

final analyticsRepositoryProvider = Provider<AnalyticsRepository>((ref) {
  return AnalyticsRepository(ref.watch(dioProvider));
});

final analyticsPeriodProvider = StateProvider<String>((ref) => '30d');

final merchantAnalyticsProvider =
    FutureProvider.autoDispose<MerchantAnalytics?>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final merchantId = ctx.activeBusiness?.id;
  if (merchantId == null || merchantId.isEmpty) return null;

  final storeId = ctx.activeStore?.id;
  final period = ref.watch(analyticsPeriodProvider);

  return ref.read(analyticsRepositoryProvider).fetchAnalytics(
        storeId: storeId,
        merchantId: merchantId,
        period: period,
      );
});
