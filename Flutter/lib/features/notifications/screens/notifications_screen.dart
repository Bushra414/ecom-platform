import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../../core/widgets/shaabyati_toast.dart';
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

  Future<void> clearAll() async {
    final current = state.valueOrNull;
    if (current == null || current.isEmpty) {
      return;
    }

    state = const AsyncValue.data([]);
    _ref.read(unreadNotificationsCountProvider.notifier).state = 0;

    try {
      await _ref.read(dioProvider).delete(ApiEndpoints.notificationsClear);
    } catch (_) {
      // Keep optimistic empty state locally; next refresh reconciles.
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
    final tokens = context.tokens;
    final notificationsAsync = ref.watch(notificationsListProvider);
    final items = notificationsAsync.valueOrNull ?? const [];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        backgroundColor: tokens.surfaceCanvas,
        surfaceTintColor: Colors.transparent,
        centerTitle: true,
        title: Text(
          strings.notificationsTitle,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: tokens.textPrimary,
          ),
        ),
        actions: [
          if (auth.isAuthenticated && items.any((e) => !e.isRead))
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 4),
              child: ShaabyatiPressable(
                onPressed: () =>
                    ref.read(notificationsListProvider.notifier).markAllRead(),
                borderRadius: BorderRadius.circular(999),
                minTouchTarget: false,
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: tokens.brandAccentSoft,
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: tokens.brandAccent.withValues(alpha: 0.35),
                    ),
                  ),
                  child: Text(
                    strings.markAllRead,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: tokens.brandAccentText,
                    ),
                  ),
                ),
              ),
            ),
          if (auth.isAuthenticated && items.isNotEmpty)
            IconButton(
              key: const ValueKey<String>('notifications-clear-btn'),
              tooltip: isAr ? 'مسح الإشعارات' : 'Clear notifications',
              onPressed: () async {
                await ref.read(notificationsListProvider.notifier).clearAll();
                if (!context.mounted) return;
                ShaabyatiToast.show(
                  context,
                  message: isAr
                      ? 'تم مسح جميع الإشعارات'
                      : 'Notifications cleared',
                );
              },
              icon: Icon(
                Icons.delete_outline_rounded,
                color: tokens.statusError,
              ),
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
                  color: tokens.brandAccent,
                  onRefresh: () =>
                      ref.read(notificationsListProvider.notifier).load(),
                  child: ListView.separated(
                    padding: EdgeInsets.fromLTRB(
                      tokens.space16,
                      tokens.space8,
                      tokens.space16,
                      tokens.space24,
                    ),
                    itemCount: list.length + 1,
                    separatorBuilder: (_, _) =>
                        SizedBox(height: tokens.space12),
                    itemBuilder: (_, idx) {
                      if (idx == list.length) {
                        return _CaughtUpFooter(isAr: isAr);
                      }
                      final n = list[idx];
                      return _NotificationCard(
                        item: n,
                        isAr: isAr,
                        onTap: () {
                          if (!n.isRead) {
                            ref
                                .read(notificationsListProvider.notifier)
                                .markAsRead(n.id);
                          }
                          if (n.negotiationId != null &&
                              n.negotiationId!.isNotEmpty) {
                            context.push('/negotiations/${n.negotiationId}');
                          } else if (n.orderId != null &&
                              n.orderId!.isNotEmpty) {
                            context.push('/orders/${n.orderId}');
                          }
                        },
                      );
                    },
                  ),
                );
              },
            ),
    );
  }
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    required this.item,
    required this.isAr,
    required this.onTap,
  });

  final AppNotificationItem item;
  final bool isAr;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final bool unread = !item.isRead;
    final String title = isAr ? item.titleAr : item.titleEn;
    final String body = isAr ? item.bodyAr : item.bodyEn;
    final String timeLabel = _formatRelativeTime(item.createdAt, isAr: isAr);

    return ShaabyatiPressable(
      onPressed: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      child: Container(
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (unread)
                Container(
                  width: 3.5,
                  color: tokens.brandAccent,
                ),
              Expanded(
                child: Padding(
                  padding: EdgeInsets.all(tokens.space16),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: unread
                              ? tokens.brandAccentSoft
                              : tokens.surfaceSubtle,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          border: Border.all(
                            color: unread
                                ? tokens.brandAccent.withValues(alpha: 0.30)
                                : tokens.borderSubtle,
                          ),
                        ),
                        child: Icon(
                          item.type == 'order_status_updated'
                              ? Icons.local_shipping_outlined
                              : Icons.notifications_rounded,
                          size: 20,
                          color: unread
                              ? tokens.brandAccentText
                              : tokens.textMuted,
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
                                    title,
                                    style: TextStyle(
                                      fontSize: 15,
                                      fontWeight: unread
                                          ? FontWeight.w800
                                          : FontWeight.w600,
                                      color: tokens.textPrimary,
                                    ),
                                  ),
                                ),
                                if (unread) ...[
                                  const SizedBox(width: 8),
                                  Container(
                                    width: 10,
                                    height: 10,
                                    decoration: BoxDecoration(
                                      color: tokens.brandAccent,
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                            if (body.isNotEmpty) ...[
                              const SizedBox(height: 6),
                              Text(
                                body,
                                style: TextStyle(
                                  fontSize: 13.5,
                                  height: 1.4,
                                  color: tokens.textSecondary,
                                ),
                              ),
                            ],
                            const SizedBox(height: 12),
                            Divider(
                              height: 1,
                              thickness: 1,
                              color: tokens.borderSubtle,
                            ),
                            const SizedBox(height: 8),
                            Text(
                              timeLabel,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w500,
                                color: tokens.textMuted,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  static String _formatRelativeTime(DateTime? createdAt, {required bool isAr}) {
    if (createdAt == null) {
      return isAr ? 'الآن' : 'Just now';
    }
    final Duration diff = DateTime.now().difference(createdAt.toLocal());
    if (diff.inMinutes < 1) {
      return isAr ? 'الآن' : 'Just now';
    }
    if (diff.inMinutes < 60) {
      return isAr ? 'منذ ${diff.inMinutes} دقيقة' : '${diff.inMinutes}m ago';
    }
    if (diff.inHours < 24) {
      return isAr ? 'منذ ${diff.inHours} ساعة' : '${diff.inHours}h ago';
    }
    if (diff.inDays < 7) {
      return isAr ? 'منذ ${diff.inDays} يوم' : '${diff.inDays}d ago';
    }
    final y = createdAt.year.toString().padLeft(4, '0');
    final m = createdAt.month.toString().padLeft(2, '0');
    final d = createdAt.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }
}

class _CaughtUpFooter extends StatelessWidget {
  const _CaughtUpFooter({required this.isAr});

  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Padding(
      padding: EdgeInsets.symmetric(vertical: tokens.space24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: tokens.surfaceElevated,
              shape: BoxShape.circle,
              border: Border.all(color: tokens.borderSubtle),
            ),
            child: Icon(
              Icons.check_circle_outline_rounded,
              size: 22,
              color: tokens.textMuted,
            ),
          ),
          SizedBox(height: tokens.space12),
          Text(
            isAr ? 'أنت مطلع على كل شيء' : "You're all caught up",
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: tokens.textSecondary,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isAr ? 'لا توجد إشعارات أقدم' : 'No older notifications',
            style: TextStyle(
              fontSize: 12.5,
              color: tokens.textMuted,
            ),
          ),
        ],
      ),
    );
  }
}
