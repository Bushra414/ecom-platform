import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../data/orders_repository.dart';
import '../models/order_models.dart';

final ordersRepositoryProvider = Provider<OrdersRepository>((ref) {
  return OrdersRepository(ref.watch(dioProvider));
});

class OrdersFilter {
  final String status;
  final String query;

  const OrdersFilter({this.status = 'all', this.query = ''});

  OrdersFilter copyWith({String? status, String? query}) {
    return OrdersFilter(
      status: status ?? this.status,
      query: query ?? this.query,
    );
  }
}

final ordersFilterProvider =
    StateProvider<OrdersFilter>((ref) => const OrdersFilter());

final merchantOrdersProvider = FutureProvider<
    ({
      List<MerchantSuborder> orders,
      OrderCounts counts,
      List<WeightRangeOption> weightRanges,
    })>((ref) async {
  final ctx = ref.watch(merchantContextProvider);
  final store = ctx.activeStore;
  final business = ctx.activeBusiness;

  if (store == null && business == null) {
    return (
      orders: const <MerchantSuborder>[],
      counts: const OrderCounts(),
      weightRanges: const <WeightRangeOption>[],
    );
  }

  final filter = ref.watch(ordersFilterProvider);
  return ref.watch(ordersRepositoryProvider).fetchOrders(
        storeId: store?.id,
        merchantId: business?.id,
        status: filter.status,
        query: filter.query,
      );
});

final orderDetailProvider = FutureProvider.family<
    ({MerchantSuborder order, List<WeightRangeOption> weightRanges}),
    String>((ref, suborderId) {
  return ref.watch(ordersRepositoryProvider).fetchOrderDetail(suborderId);
});
