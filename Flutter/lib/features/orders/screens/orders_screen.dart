import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../auth/providers/auth_provider.dart';

class CustomerOrderSummary {
  final String id;
  final String orderNumber;
  final String status;
  final String statusLabel;
  final double totalAmount;
  final String createdAt;

  const CustomerOrderSummary({
    required this.id,
    required this.orderNumber,
    required this.status,
    required this.statusLabel,
    required this.totalAmount,
    required this.createdAt,
  });

  factory CustomerOrderSummary.fromJson(Map<String, dynamic> json) {
    final status = json['status'] as String? ?? 'pending';
    return CustomerOrderSummary(
      id: json['id']?.toString() ?? '',
      orderNumber:
          json['order_number'] as String? ?? json['id']?.toString() ?? '',
      status: status,
      statusLabel: json['status_label'] as String? ?? status,
      totalAmount: (json['total_amount'] as num?)?.toDouble() ?? 0,
      createdAt: json['created_at'] as String? ?? '',
    );
  }
}

final ordersFilterProvider = StateProvider<String>((ref) => 'all');

final ordersListProvider =
    FutureProvider<List<CustomerOrderSummary>>((ref) async {
  final auth = ref.watch(authProvider);
  if (!auth.isAuthenticated) return const [];
  final filter = ref.watch(ordersFilterProvider);
  try {
    final res = await ref.read(dioProvider).get(
      ApiEndpoints.orders,
      queryParameters: {
        if (filter != 'all') 'status': filter,
      },
    );
    final raw = (res.data?['data'] as List<dynamic>?) ?? [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(CustomerOrderSummary.fromJson)
        .toList();
  } catch (_) {
    return const [];
  }
});

class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final ordersAsync = ref.watch(ordersListProvider);
    final activeFilter = ref.watch(ordersFilterProvider);

    final filters = [
      ('all', isAr ? 'الكل' : 'All'),
      ('active', isAr ? 'نشطة' : 'Active'),
      ('completed', isAr ? 'مكتملة' : 'Completed'),
      ('cancelled', isAr ? 'ملغاة' : 'Cancelled'),
    ];

    return SafeArea(
      bottom: false,
      child: Column(
        children: [
          AppBar(
            title: Text(strings.ordersTitle),
            automaticallyImplyLeading: false,
          ),
          if (auth.isAuthenticated)
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
              child: Row(
                children: filters.map((entry) {
                  final selected = activeFilter == entry.$1;
                  return Padding(
                    padding: const EdgeInsetsDirectional.only(end: 8),
                    child: ChoiceChip(
                      label: Text(entry.$2),
                      selected: selected,
                      onSelected: (_) {
                        ref.read(ordersFilterProvider.notifier).state =
                            entry.$1;
                      },
                    ),
                  );
                }).toList(),
              ),
            ),
          Expanded(
            child: !auth.isAuthenticated
                ? Center(
                    child: Padding(
                      padding: const EdgeInsets.all(32),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.receipt_long_outlined,
                              size: 56, color: AppColors.accent),
                          const SizedBox(height: 16),
                          Text(
                            strings.signInRequiredTitle,
                            style: const TextStyle(
                                fontSize: 18, fontWeight: FontWeight.w800),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            strings.guestAccountSubtitle,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                                fontSize: 13, color: AppColors.textMutedLight),
                          ),
                          const SizedBox(height: 20),
                          ElevatedButton(
                            onPressed: () => context.push('/login'),
                            child: Text(strings.signInButton),
                          ),
                        ],
                      ),
                    ),
                  )
                : ordersAsync.when(
                    loading: () =>
                        const Center(child: ShaabyatiLoader()),
                    error: (_, _) => Center(child: Text(strings.noOrdersYet)),
                    data: (orders) {
                      if (orders.isEmpty) {
                        return Center(
                          child: Text(
                            strings.noOrdersYet,
                            style: const TextStyle(
                                color: AppColors.textMutedLight),
                          ),
                        );
                      }
                      return RefreshIndicator(
                        onRefresh: () => ref.refresh(ordersListProvider.future),
                        child: ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: orders.length,
                          separatorBuilder: (_, _) =>
                              const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final order = orders[idx];
                            final dateText = order.createdAt.length >= 10
                                ? order.createdAt.substring(0, 10)
                                : '';
                            return Card(
                              child: ListTile(
                                onTap: () => context.push(
                                  '/orders/${order.id}',
                                  extra: order,
                                ),
                                leading: const Icon(
                                    Icons.local_shipping_outlined,
                                    color: AppColors.accentHover),
                                title: Text('#${order.orderNumber}'),
                                subtitle: Text(
                                  dateText.isNotEmpty
                                      ? '${order.statusLabel} · $dateText'
                                      : order.statusLabel,
                                ),
                                trailing: Text(
                                  '${order.totalAmount.round()} ${strings.egpCurrency}',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                    color: AppColors.accentHover,
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
