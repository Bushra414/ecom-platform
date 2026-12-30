import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/inline_loader.dart';
import '../providers/notifications_provider.dart';

class NotificationsTabScreen extends ConsumerStatefulWidget {
  const NotificationsTabScreen({super.key, required this.strings});

  final AppStrings strings;

  @override
  ConsumerState<NotificationsTabScreen> createState() =>
      _NotificationsTabScreenState();
}

class _NotificationsTabScreenState
    extends ConsumerState<NotificationsTabScreen> {
  bool _markingAll = false;

  Future<void> _markAllRead() async {
    if (_markingAll) return;
    setState(() => _markingAll = true);
    try {
      await ref.read(driverNotificationsRepositoryProvider).markAllRead();
      ref.invalidate(driverNotificationsProvider);
    } finally {
      if (mounted) setState(() => _markingAll = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final strings = widget.strings;
    final asyncNotifs = ref.watch(driverNotificationsProvider);

    return Column(
      children: [
        Padding(
          padding: EdgeInsets.fromLTRB(
            tokens.space16,
            tokens.space8,
            tokens.space16,
            0,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              TextButton(
                onPressed: _markingAll ? null : _markAllRead,
                child: _markingAll
                    ? InlineLoader(color: tokens.brandAccent, size: 14)
                    : Text(strings.markAllReadBtn),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => ref.refresh(driverNotificationsProvider.future),
            child: asyncNotifs.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => ListView(
                children: [
                  const SizedBox(height: 60),
                  Center(
                    child: OutlinedButton(
                      onPressed: () =>
                          ref.invalidate(driverNotificationsProvider),
                      child: Text(strings.retry),
                    ),
                  ),
                ],
              ),
              data: (items) {
                if (items.isEmpty) {
                  return ListView(
                    padding: EdgeInsets.all(tokens.space24),
                    children: [
                      const SizedBox(height: 60),
                      Icon(
                        Icons.notifications_none_rounded,
                        size: 48,
                        color: tokens.textMuted,
                      ),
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
                  padding: EdgeInsets.all(tokens.space16),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => SizedBox(height: tokens.space8),
                  itemBuilder: (_, i) {
                    final n = items[i];
                    return InkWell(
                      borderRadius: BorderRadius.circular(tokens.radiusMd),
                      onTap: () async {
                        if (!n.isRead) {
                          await ref
                              .read(driverNotificationsRepositoryProvider)
                              .markRead(n.id);
                          ref.invalidate(driverNotificationsProvider);
                        }
                        if (context.mounted &&
                            n.assignmentId != null &&
                            n.assignmentId!.isNotEmpty) {
                          context.push('/assignments/${n.assignmentId}');
                        }
                      },
                      child: Container(
                        padding: EdgeInsets.all(tokens.space12),
                        decoration: BoxDecoration(
                          color: tokens.surfaceElevated,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          border: Border.all(
                            color: n.isRead
                                ? tokens.borderSubtle
                                : AppColors.accent,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              n.title(strings.isAr),
                              style: TextStyle(
                                fontWeight: n.isRead
                                    ? FontWeight.w600
                                    : FontWeight.w800,
                              ),
                            ),
                            if (n.body(strings.isAr).isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                n.body(strings.isAr),
                                style: TextStyle(
                                  fontSize: 13,
                                  color: tokens.textSecondary,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}
