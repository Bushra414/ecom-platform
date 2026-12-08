import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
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
});

class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final tokens = context.tokens;
    final ordersAsync = ref.watch(ordersListProvider);
    final activeFilter = ref.watch(ordersFilterProvider);

    final filters = [
      ('all', isAr ? 'الكل' : 'All'),
      ('active', isAr ? 'نشطة' : 'Active'),
      ('completed', isAr ? 'مكتملة' : 'Completed'),
      ('cancelled', isAr ? 'ملغاة' : 'Cancelled'),
    ];

    return ColoredBox(
      color: tokens.surfaceCanvas,
      child: SafeArea(
        bottom: false,
        child: Column(
          children: [
            Padding(
              padding: EdgeInsets.fromLTRB(
                tokens.space16,
                tokens.space12,
                tokens.space16,
                tokens.space8,
              ),
              child: Center(
                child: Text(
                  strings.ordersTitle,
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                    letterSpacing: -0.2,
                  ),
                ),
              ),
            ),
            if (auth.isAuthenticated)
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                padding: EdgeInsets.fromLTRB(
                  tokens.space16,
                  tokens.space4,
                  tokens.space16,
                  tokens.space12,
                ),
                child: Row(
                  children: filters.map((entry) {
                    final selected = activeFilter == entry.$1;
                    return Padding(
                      padding: EdgeInsetsDirectional.only(end: tokens.space8),
                      child: _OrderFilterPill(
                        key: ValueKey<String>('orders-filter-${entry.$1}'),
                        label: entry.$2,
                        selected: selected,
                        onTap: () {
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
                  ? _GuestOrdersState(strings: strings)
                  : ordersAsync.when(
                      loading: () => const Center(child: ShaabyatiLoader()),
                      error: (_, _) => _OrdersErrorState(
                        isAr: isAr,
                        onRetry: () => ref.invalidate(ordersListProvider),
                      ),
                      data: (orders) {
                        if (orders.isEmpty) {
                          return Center(
                            child: Padding(
                              padding: EdgeInsets.all(tokens.space24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Container(
                                    width: 56,
                                    height: 56,
                                    decoration: BoxDecoration(
                                      color: tokens.surfaceElevated,
                                      borderRadius:
                                          BorderRadius.circular(tokens.radiusLg),
                                      border: Border.all(
                                        color: tokens.borderSubtle,
                                      ),
                                    ),
                                    child: Icon(
                                      Icons.receipt_long_outlined,
                                      size: 26,
                                      color: tokens.textMuted,
                                    ),
                                  ),
                                  SizedBox(height: tokens.space12),
                                  Text(
                                    strings.noOrdersYet,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w600,
                                      color: tokens.textMuted,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        }
                        return RefreshIndicator(
                          color: tokens.brandAccent,
                          onRefresh: () =>
                              ref.refresh(ordersListProvider.future),
                          child: ListView.separated(
                            padding: EdgeInsets.fromLTRB(
                              tokens.space16,
                              tokens.space4,
                              tokens.space16,
                              tokens.space24,
                            ),
                            itemCount: orders.length,
                            separatorBuilder: (_, _) =>
                                SizedBox(height: tokens.space12),
                            itemBuilder: (_, idx) {
                              final order = orders[idx];
                              return _OrderSummaryCard(
                                order: order,
                                isAr: isAr,
                                currency: strings.egpCurrency,
                                onTap: () => context.push(
                                  '/orders/${order.id}',
                                  extra: order,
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
      ),
    );
  }
}

class _OrderFilterPill extends StatelessWidget {
  const _OrderFilterPill({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final Color foreground =
        selected ? const Color(0xFF061B12) : tokens.textSecondary;

    return ShaabyatiPressable(
      onPressed: onTap,
      semanticLabel: label,
      borderRadius: BorderRadius.circular(999),
      minTouchTarget: false,
      child: Container(
        decoration: BoxDecoration(
          color: selected ? tokens.statusSuccess : tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: selected ? tokens.statusSuccess : tokens.borderSubtle,
          ),
        ),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (selected) ...[
              Icon(
                Icons.check_rounded,
                size: 16,
                color: foreground,
              ),
              const SizedBox(width: 6),
            ],
            Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
                color: foreground,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _OrderSummaryCard extends StatelessWidget {
  const _OrderSummaryCard({
    required this.order,
    required this.isAr,
    required this.currency,
    required this.onTap,
  });

  final CustomerOrderSummary order;
  final bool isAr;
  final String currency;
  final VoidCallback onTap;

  bool get _isCancelled {
    final s = order.status.toLowerCase();
    return s == 'cancelled' ||
        s == 'canceled' ||
        s == 'refunded' ||
        s == 'failed';
  }

  bool get _isCompleted {
    final s = order.status.toLowerCase();
    return s == 'delivered' || s == 'completed';
  }

  Color _statusColor(ShaabyatiTokens tokens) {
    if (_isCancelled) return tokens.statusError;
    if (_isCompleted) return tokens.statusSuccess;
    return tokens.brandAccent;
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final statusColor = _statusColor(tokens);
    final dateText =
        order.createdAt.length >= 10 ? order.createdAt.substring(0, 10) : '';
    final priceColor =
        _isCancelled ? tokens.textPrimary : tokens.brandAccentText;

    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      child: Container(
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(color: tokens.borderSubtle),
        ),
        padding: EdgeInsets.all(tokens.space16),
        child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(tokens.radiusMd),
              border: Border.all(
                color: statusColor.withValues(alpha: 0.28),
              ),
            ),
            child: Icon(
              Icons.local_shipping_outlined,
              size: 22,
              color: statusColor,
            ),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(
                      child: Text(
                        '#${order.orderNumber}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: tokens.textPrimary,
                          letterSpacing: 0.1,
                        ),
                      ),
                    ),
                    SizedBox(width: tokens.space8),
                    Text(
                      '${_formatAmount(order.totalAmount)} $currency',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: priceColor,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: statusColor.withValues(alpha: 0.30),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 6,
                        height: 6,
                        decoration: BoxDecoration(
                          color: statusColor,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Flexible(
                        child: Text(
                          order.statusLabel,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: statusColor,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    if (dateText.isNotEmpty)
                      Text(
                        dateText,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: tokens.textMuted,
                        ),
                      ),
                    const Spacer(),
                    if (!_isCancelled) ...[
                      Text(
                        isAr ? 'عرض التفاصيل' : 'View Details',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: tokens.textMuted,
                        ),
                      ),
                      const SizedBox(width: 2),
                    ],
                    Icon(
                      isAr
                          ? Icons.chevron_left_rounded
                          : Icons.chevron_right_rounded,
                      size: 18,
                      color: tokens.textMuted,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

  static String _formatAmount(double amount) {
    final String raw = amount.round().toString();
    return raw.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+$)'),
      (Match m) => '${m[1]},',
    );
  }
}

class _GuestOrdersState extends StatelessWidget {
  const _GuestOrdersState({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.receipt_long_outlined,
              size: 56,
              color: tokens.brandAccent,
            ),
            SizedBox(height: tokens.space16),
            Text(
              strings.signInRequiredTitle,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: tokens.textPrimary,
              ),
            ),
            SizedBox(height: tokens.space8),
            Text(
              strings.guestAccountSubtitle,
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 13, color: tokens.textMuted),
            ),
            SizedBox(height: tokens.space24),
            ElevatedButton(
              onPressed: () => context.push('/login'),
              child: Text(strings.signInButton),
            ),
          ],
        ),
      ),
    );
  }
}

class _OrdersErrorState extends StatelessWidget {
  const _OrdersErrorState({
    required this.isAr,
    required this.onRetry,
  });

  final bool isAr;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              isAr
                  ? 'تعذر تحميل الطلبات. يرجى المحاولة مرة أخرى.'
                  : 'Could not load orders. Please try again.',
              textAlign: TextAlign.center,
              style: TextStyle(color: tokens.textMuted),
            ),
            SizedBox(height: tokens.space12),
            OutlinedButton.icon(
              key: const ValueKey<String>('orders-retry-btn'),
              onPressed: onRetry,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
            ),
          ],
        ),
      ),
    );
  }
}
