import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../models/notification_models.dart';
import '../providers/notifications_provider.dart';

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  Future<void> _handleNotificationTap(
    BuildContext context,
    WidgetRef ref,
    MerchantNotificationItem item,
  ) async {
    if (!item.isRead) {
      await ref.read(notificationsRepositoryProvider).markRead(item.id);
      ref.invalidate(notificationsProvider);
    }

    if (!context.mounted) return;
    if (item.negotiationId != null && item.negotiationId!.isNotEmpty) {
      context.push('/negotiations/${item.negotiationId}');
    } else if (item.type.toLowerCase().contains('refund') ||
        item.type.toLowerCase().contains('dispute')) {
      context.push('/disputes');
    } else if (item.suborderId != null && item.suborderId!.isNotEmpty) {
      context.push('/orders/${item.suborderId}');
    } else if (item.type.toLowerCase().contains('negotiation')) {
      context.push('/negotiations');
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final asyncNotifs = ref.watch(notificationsProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.notificationsTitle),
        actions: [
          TextButton(
            onPressed: () async {
              await ref.read(notificationsRepositoryProvider).markAllRead();
              ref.invalidate(notificationsProvider);
            },
            child: Text(strings.markAllReadBtn),
          ),
          IconButton(
            tooltip: strings.clearAllBtn,
            icon: const Icon(Icons.delete_outline, color: AppColors.error),
            onPressed: () async {
              await ref.read(notificationsRepositoryProvider).clearAll();
              ref.invalidate(notificationsProvider);
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(notificationsProvider.future),
        child: asyncNotifs.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (_, _) => ListView(
            children: [
              const SizedBox(height: 60),
              Center(
                child: Text(
                  isAr ? 'تعذر تحميل الإشعارات' : 'Failed to load notifications',
                  style: TextStyle(color: tokens.textMuted),
                ),
              ),
            ],
          ),
          data: (data) {
            if (data.items.isEmpty) {
              return ListView(
                children: [
                  const SizedBox(height: 60),
                  Icon(Icons.notifications_none_rounded,
                      size: 48, color: tokens.textMuted),
                  const SizedBox(height: 12),
                  Center(
                    child: Text(
                      strings.noNotificationsFound,
                      style: TextStyle(color: tokens.textMuted),
                    ),
                  ),
                ],
              );
            }
            return ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: data.items.length,
              separatorBuilder: (_, _) => const SizedBox(height: 10),
              itemBuilder: (_, idx) {
                final item = data.items[idx];
                return InkWell(
                  borderRadius: BorderRadius.circular(14),
                  onTap: () => _handleNotificationTap(context, ref, item),
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: item.isRead
                            ? tokens.borderSubtle
                            : AppColors.accent,
                      ),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: AppColors.accent.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(
                            Icons.notifications_active_outlined,
                            color: AppColors.accent,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      item.title(isAr),
                                      style: TextStyle(
                                        fontWeight: item.isRead
                                            ? FontWeight.w600
                                            : FontWeight.w800,
                                      ),
                                    ),
                                  ),
                                  if (!item.isRead)
                                    Container(
                                      width: 8,
                                      height: 8,
                                      decoration: const BoxDecoration(
                                        color: AppColors.accent,
                                        shape: BoxShape.circle,
                                      ),
                                    ),
                                ],
                              ),
                              if (item.body(isAr).isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Text(
                                  item.body(isAr),
                                  style: TextStyle(
                                    color: tokens.textSecondary,
                                    fontSize: 13,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            );
          },
        ),
      ),
    );
  }
}
