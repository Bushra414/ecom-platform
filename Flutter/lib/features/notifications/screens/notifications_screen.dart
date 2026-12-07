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
import '../../home/providers/home_provider.dart';

class AppNotificationItem {
  final String id;
  final String type;
  final String titleAr;
  final String titleEn;
  final String bodyAr;
  final String bodyEn;
  final String? orderId;
  final String? orderNumber;
  final String? suborderId;
  final String? negotiationId;
  final String? newStatus;
  final bool isRead;
  final DateTime? createdAt;

  const AppNotificationItem({
    required this.id,
    this.type = 'general',
    required this.titleAr,
    required this.titleEn,
    required this.bodyAr,
    required this.bodyEn,
    this.orderId,
    this.orderNumber,
    this.suborderId,
    this.negotiationId,
    this.newStatus,
    this.isRead = false,
    this.createdAt,
  });

  factory AppNotificationItem.fromJson(Map<String, dynamic> json) {
    final rawCreated = json['created_at'] as String?;
    return AppNotificationItem(
      id: (json['id'] ?? '').toString(),
      type: (json['type'] ?? 'general').toString(),
      titleAr: (json['title_ar'] ?? '').toString(),
      titleEn: (json['title_en'] ?? '').toString(),
      bodyAr: (json['body_ar'] ?? '').toString(),
      bodyEn: (json['body_en'] ?? '').toString(),
      orderId: json['order_id']?.toString(),
      orderNumber: json['order_number']?.toString(),
      suborderId: json['suborder_id']?.toString(),
      negotiationId: json['negotiation_id']?.toString(),
      newStatus: json['new_status']?.toString(),
      isRead: json['is_read'] == true,
      createdAt: rawCreated != null ? DateTime.tryParse(rawCreated) : null,
    );
  }

  AppNotificationItem copyWith({bool? isRead}) => AppNotificationItem(
        id: id,
        type: type,
        titleAr: titleAr,
        titleEn: titleEn,
        bodyAr: bodyAr,
        bodyEn: bodyEn,
        orderId: orderId,
        orderNumber: orderNumber,
        suborderId: suborderId,
        negotiationId: negotiationId,
        newStatus: newStatus,
        isRead: isRead ?? this.isRead,
        createdAt: createdAt,
      );
}

class NotificationsNotifier
    extends StateNotifier<AsyncValue<List<AppNotificationItem>>> {
  NotificationsNotifier(this._ref) : super(const AsyncValue.data([])) {
    load();
  }

  final Ref _ref;

  Future<void> load() async {
    final auth = _ref.read(authProvider);
    if (!auth.isAuthenticated) {
      state = const AsyncValue.data([]);
      _ref.read(unreadNotificationsCountProvider.notifier).state = 0;
      return;
    }

    state = const AsyncValue.loading();
    try {
      final dio = _ref.read(dioProvider);
      final response = await dio.get(ApiEndpoints.notifications);
      final body = response.data;
      final rawList = (body is Map<String, dynamic> ? body['data'] : null)
              as List<dynamic>? ??
          const [];
      final items = rawList
          .whereType<Map<String, dynamic>>()
          .map(AppNotificationItem.fromJson)
          .toList();
      final meta = body is Map<String, dynamic>
          ? body['meta'] as Map<String, dynamic>?
          : null;
      final unreadCount = (meta?['unread_count'] as num?)?.toInt() ??
          items.where((e) => !e.isRead).length;

      state = AsyncValue.data(items);
      _ref.read(unreadNotificationsCountProvider.notifier).state = unreadCount;
    } catch (e, st) {
      state = AsyncValue.error(e, st);
    }
  }

  Future<void> markAsRead(String id) async {
    final current = state.valueOrNull;
    if (current == null) {
      return;
    }

    final updated = current
        .map((item) => item.id == id ? item.copyWith(isRead: true) : item)
        .toList();
    state = AsyncValue.data(updated);
    _ref.read(unreadNotificationsCountProvider.notifier).state =
        updated.where((e) => !e.isRead).length;

    try {
      final dio = _ref.read(dioProvider);
      final response = await dio.patch(ApiEndpoints.notificationRead(id));
      final meta = response.data is Map<String, dynamic>
          ? (response.data as Map<String, dynamic>)['meta']
              as Map<String, dynamic>?
          : null;
      if (meta?['unread_count'] is num) {
        _ref.read(unreadNotificationsCountProvider.notifier).state =
            (meta!['unread_count'] as num).toInt();
      }
    } catch (_) {
      // Keep optimistic read state locally; next refresh reconciles.
    }
  }

  Future<void> markAllRead() async {
    final current = state.valueOrNull;
    if (current == null || current.isEmpty) {
      return;
    }

    state = AsyncValue.data(
      current.map((e) => e.copyWith(isRead: true)).toList(),
    );
    _ref.read(unreadNotificationsCountProvider.notifier).state = 0;

    try {
      await _ref.read(dioProvider).post(ApiEndpoints.notificationsReadAll);
    } catch (_) {
      // Keep optimistic read state locally; next refresh reconciles.
    }
  }
}

final notificationsListProvider = StateNotifierProvider<NotificationsNotifier,
    AsyncValue<List<AppNotificationItem>>>(
  (ref) => NotificationsNotifier(ref),
);

class NotificationsScreen extends ConsumerStatefulWidget {
  const NotificationsScreen({super.key});

  @override
  ConsumerState<NotificationsScreen> createState() =>
      _NotificationsScreenState();
}

class _NotificationsScreenState extends ConsumerState<NotificationsScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(notificationsListProvider.notifier).load());
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final notificationsAsync = ref.watch(notificationsListProvider);
    final items = notificationsAsync.valueOrNull ?? const [];

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.notificationsTitle),
        actions: [
          if (auth.isAuthenticated && items.any((e) => !e.isRead))
            TextButton(
              onPressed: () =>
                  ref.read(notificationsListProvider.notifier).markAllRead(),
              child: Text(strings.markAllRead),
            ),
        ],
      ),
      body: !auth.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.notifications_none_rounded,
                      size: 52,
                      color: AppColors.textMutedLight,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      isAr
                          ? 'سجل الدخول لمتابعة إشعارات طلباتك'
                          : 'Sign in to view your order notifications',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.textMutedLight),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => context.push('/login'),
                      child: Text(isAr ? 'تسجيل الدخول' : 'Sign In'),
                    ),
                  ],
                ),
              ),
            )
          : notificationsAsync.when(
              loading: () => const Center(child: ShaabyatiLoader()),
              error: (_, _) => Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.wifi_off_rounded,
                      size: 48,
                      color: AppColors.textMutedLight,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      isAr
                          ? 'تعذر تحميل الإشعارات'
                          : 'Could not load notifications',
                    ),
                    const SizedBox(height: 12),
                    TextButton(
                      onPressed: () =>
                          ref.read(notificationsListProvider.notifier).load(),
                      child: Text(strings.retry),
                    ),
                  ],
                ),
              ),
              data: (list) {
                if (list.isEmpty) {
                  return RefreshIndicator(
                    onRefresh: () =>
                        ref.read(notificationsListProvider.notifier).load(),
                    child: ListView(
                      children: [
                        SizedBox(
                          height: MediaQuery.of(context).size.height * 0.55,
                          child: Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.notifications_none_rounded,
                                  size: 52,
                                  color: AppColors.textMutedLight,
                                ),
                                const SizedBox(height: 12),
                                Text(
                                  strings.noNewNotifications,
                                  style: const TextStyle(
                                    color: AppColors.textMutedLight,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                return RefreshIndicator(
                  onRefresh: () =>
                      ref.read(notificationsListProvider.notifier).load(),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: list.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 8),
                    itemBuilder: (_, idx) {
                      final n = list[idx];
                      final isDark =
                          Theme.of(context).brightness == Brightness.dark;
                      return Card(
                        child: ListTile(
                          leading: Icon(
                            n.type == 'order_status_updated'
                                ? Icons.local_shipping_outlined
                                : Icons.notifications_rounded,
                            color: n.isRead
                                ? AppColors.textMutedLight
                                : (isDark
                                    ? AppColors.accent
                                    : AppColors.accentTextLight),
                          ),
                          title: Text(
                            isAr ? n.titleAr : n.titleEn,
                            style: TextStyle(
                              fontWeight:
                                  n.isRead ? FontWeight.w500 : FontWeight.w700,
                            ),
                          ),
                          subtitle: Text(isAr ? n.bodyAr : n.bodyEn),
                          trailing: !n.isRead
                              ? Container(
                                  width: 8,
                                  height: 8,
                                  decoration: const BoxDecoration(
                                    color: AppColors.accent,
                                    shape: BoxShape.circle,
                                  ),
                                )
                              : null,
                          onTap: () {
                            if (!n.isRead) {
                              ref
                                  .read(notificationsListProvider.notifier)
                                  .markAsRead(n.id);
                            }
                            if (n.negotiationId != null && n.negotiationId!.isNotEmpty) {
                              context.push('/negotiations/${n.negotiationId}');
                            } else if (n.orderId != null && n.orderId!.isNotEmpty) {
                              context.push('/orders/${n.orderId}');
                            }
                          },
                        ),
                      );
                    },
                  ),
                );
              },
            ),
    );
  }
}
