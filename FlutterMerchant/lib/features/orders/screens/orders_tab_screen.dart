import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../models/order_models.dart';
import '../providers/orders_provider.dart';

class OrdersTabScreen extends ConsumerStatefulWidget {
  final AppStrings strings;

  const OrdersTabScreen({super.key, required this.strings});

  @override
  ConsumerState<OrdersTabScreen> createState() => _OrdersTabScreenState();
}

class _OrdersTabScreenState extends ConsumerState<OrdersTabScreen> {
  final _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final strings = widget.strings;
    final isAr = strings.isAr;
    final tokens = context.tokens;
    final filter = ref.watch(ordersFilterProvider);
    final ordersAsync = ref.watch(merchantOrdersProvider);

    final counts = ordersAsync.valueOrNull?.counts ?? const OrderCounts();

    final tabs = [
      (key: 'all', label: '${isAr ? 'الكل' : 'All'} (${counts.all})'),
      (key: 'pending', label: '${isAr ? 'جديد' : 'Pending'} (${counts.pending})'),
      (key: 'preparing', label: '${isAr ? 'تجهيز' : 'Preparing'} (${counts.preparing})'),
      (key: 'ready', label: '${isAr ? 'جاهز/تسليم' : 'Ready'} (${counts.ready})'),
      (key: 'delivered', label: '${isAr ? 'مكتمل' : 'Delivered'} (${counts.delivered})'),
      (key: 'cancelled', label: '${isAr ? 'ملغي' : 'Cancelled'} (${counts.cancelled})'),
      if (counts.disputed > 0)
        (key: 'disputed', label: '${isAr ? 'نزاع' : 'Disputed'} (${counts.disputed})'),
    ];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
            child: TextField(
              controller: _searchController,
              onSubmitted: (q) => ref.read(ordersFilterProvider.notifier).state =
                  filter.copyWith(query: q),
              decoration: InputDecoration(
                hintText: strings.searchOrdersHint,
                prefixIcon: const Icon(Icons.search, size: 19),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear, size: 18),
                        onPressed: () {
                          _searchController.clear();
                          ref.read(ordersFilterProvider.notifier).state =
                              filter.copyWith(query: '');
                        },
                      )
                    : null,
                isDense: true,
                contentPadding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
          ),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.fromLTRB(16, 2, 16, 8),
            child: Row(
              children: [
                for (final t in tabs) ...[
                  ChoiceChip(
                    label: Text(
                      t.label,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: filter.status == t.key
                            ? FontWeight.w700
                            : FontWeight.w500,
                        color: filter.status == t.key
                            ? AppColors.primary
                            : tokens.textPrimary,
                      ),
                    ),
                    selected: filter.status == t.key,
                    showCheckmark: false,
                    selectedColor: AppColors.accent,
                    backgroundColor: tokens.surfaceElevated,
                    side: BorderSide(
                      color: filter.status == t.key
                          ? AppColors.accent
                          : tokens.borderSubtle,
                    ),
                    onSelected: (_) => ref
                        .read(ordersFilterProvider.notifier)
                        .state = filter.copyWith(status: t.key),
                  ),
                  const SizedBox(width: 6),
                ],
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(merchantOrdersProvider.future),
              child: ordersAsync.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (_, _) => ListView(
                  children: [
                    const SizedBox(height: 60),
                    Center(
                      child: Text(
                        isAr ? 'تعذر تحميل الطلبات' : 'Failed to load orders',
                        style: TextStyle(color: tokens.textMuted),
                      ),
                    ),
                  ],
                ),
                data: (data) {
                  if (data.orders.isEmpty) {
                    return ListView(
                      children: [
                        const SizedBox(height: 60),
                        Icon(Icons.receipt_long_outlined,
                            size: 48, color: tokens.textMuted),
                        const SizedBox(height: 12),
                        Center(
                          child: Text(
                            strings.noOrdersFound,
                            style: TextStyle(color: tokens.textMuted),
                          ),
                        ),
                      ],
                    );
                  }
                  return ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                    itemCount: data.orders.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) => _OrderCard(
                      order: data.orders[idx],
                      strings: strings,
                    ),
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderCard extends StatelessWidget {
  final MerchantSuborder order;
  final AppStrings strings;

  const _OrderCard({required this.order, required this.strings});

  Color _statusColor(String status) => switch (status) {
        'delivered' || 'completed' => AppColors.success,
        'confirmed' || 'in_preparation' || 'preparing' => AppColors.info,
        'ready_for_pickup' || 'handed_to_courier' || 'out_for_delivery' =>
          AppColors.accent,
        'cancelled' || 'rejected' || 'disputed' => AppColors.error,
        _ => AppColors.warning,
      };

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isAr = strings.isAr;
    final statusColor = _statusColor(order.status);

    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () => context.push('/orders/${order.id}', extra: order),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    '#${order.suborderNumber}',
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                ),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    order.statusLabel(isAr),
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(
                  order.isCourierDelivery
                      ? Icons.local_shipping_outlined
                      : Icons.storefront_outlined,
                  size: 15,
                  color: tokens.textMuted,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    [
                      if (order.customerName != null &&
                          order.customerName!.isNotEmpty)
                        order.customerName!,
                      order.isCourierDelivery
                          ? strings.courierDeliveryLabel
                          : strings.storePickupLabel,
                    ].join(' · '),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(color: tokens.textSecondary, fontSize: 13),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Text(
                  '${order.itemsCount} ${isAr ? 'منتجات' : 'items'}',
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                if (order.activeNegotiation != null) ...[
                  const SizedBox(width: 8),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: AppColors.info.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isAr ? 'طلب تعديل سعر' : 'Price Request',
                      style: const TextStyle(
                        color: AppColors.info,
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
                if (order.hasOpenDispute) ...[
                  const SizedBox(width: 8),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: AppColors.error.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isAr ? 'نزاع مفتوح' : 'Disputed',
                      style: const TextStyle(
                        color: AppColors.error,
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
                const Spacer(),
                Text(
                  '${order.totalAmount.toStringAsFixed(2)} EGP',
                  style: const TextStyle(
                    color: AppColors.accent,
                    fontWeight: FontWeight.w800,
                    fontSize: 15,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
