import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../models/dispute_models.dart';
import '../providers/disputes_provider.dart';

class DisputesListScreen extends ConsumerWidget {
  const DisputesListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final filter = ref.watch(disputeStatusFilterProvider);
    final asyncDisputes = ref.watch(disputesProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.disputesTitle)),
      body: Column(
        children: [
          asyncDisputes.maybeWhen(
            data: (data) => _DisputeStatusBar(
              isAr: isAr,
              selected: filter,
              counts: data.counts,
              onSelect: (val) =>
                  ref.read(disputeStatusFilterProvider.notifier).state = val,
            ),
            orElse: () => _DisputeStatusBar(
              isAr: isAr,
              selected: filter,
              counts: const DisputeCounts(),
              onSelect: (val) =>
                  ref.read(disputeStatusFilterProvider.notifier).state = val,
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(disputesProvider.future),
              child: asyncDisputes.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (_, _) => ListView(
                  padding: EdgeInsets.all(tokens.space16),
                  children: [
                    const SizedBox(height: 60),
                    Center(
                      child: OutlinedButton(
                        onPressed: () => ref.invalidate(disputesProvider),
                        child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
                      ),
                    ),
                  ],
                ),
                data: (data) {
                  if (data.items.isEmpty) {
                    return ListView(
                      padding: EdgeInsets.all(tokens.space24),
                      children: [
                        const SizedBox(height: 60),
                        Icon(
                          Icons.gavel_outlined,
                          size: 48,
                          color: tokens.textMuted,
                        ),
                        const SizedBox(height: 12),
                        Center(
                          child: Text(
                            strings.noDisputesFound,
                            style: TextStyle(color: tokens.textMuted),
                          ),
                        ),
                      ],
                    );
                  }
                  return ListView.separated(
                    padding: EdgeInsets.all(tokens.space16),
                    itemCount: data.items.length,
                    separatorBuilder: (_, _) =>
                        SizedBox(height: tokens.space12),
                    itemBuilder: (_, idx) => _DisputeCard(
                      dispute: data.items[idx],
                      isAr: isAr,
                      onTap: () => context.push(
                        '/disputes/${data.items[idx].id}',
                        extra: data.items[idx],
                      ),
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

class _DisputeStatusBar extends StatelessWidget {
  const _DisputeStatusBar({
    required this.isAr,
    required this.selected,
    required this.counts,
    required this.onSelect,
  });

  final bool isAr;
  final String selected;
  final DisputeCounts counts;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final items = [
      ('all', '${isAr ? 'الكل' : 'All'} (${counts.all})'),
      ('pending', '${isAr ? 'بانتظار الرد' : 'Pending'} (${counts.pending})'),
      (
        'under_review',
        '${isAr ? 'قيد المراجعة' : 'Under Review'} (${counts.underReview})'
      ),
      (
        'resolved',
        '${isAr ? 'مغلق' : 'Resolved'} (${counts.resolved})'
      ),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: EdgeInsets.symmetric(
        horizontal: tokens.space16,
        vertical: tokens.space8,
      ),
      child: Row(
        children: items.map((item) {
          return Padding(
            padding: EdgeInsetsDirectional.only(end: tokens.space8),
            child: ChoiceChip(
              label: Text(item.$2),
              selected: selected == item.$1,
              onSelected: (_) => onSelect(item.$1),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _DisputeCard extends StatelessWidget {
  const _DisputeCard({
    required this.dispute,
    required this.isAr,
    required this.onTap,
  });

  final MerchantDispute dispute;
  final bool isAr;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return ShaabyatiPressable(
      onPressed: onTap,
      child: Container(
        padding: EdgeInsets.all(tokens.space16),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(
            color: dispute.canRespond
                ? AppColors.warning.withValues(alpha: 0.5)
                : tokens.borderSubtle,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    dispute.suborderNumber ?? dispute.orderNumber ?? dispute.id,
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: tokens.textPrimary,
                    ),
                  ),
                ),
                _DisputeStatusPill(status: dispute.status, isAr: isAr),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              dispute.reason.replaceAll('_', ' '),
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: tokens.brandAccentText,
              ),
            ),
            if (dispute.description != null &&
                dispute.description!.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                dispute.description!,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontSize: 12, color: tokens.textSecondary),
              ),
            ],
            const SizedBox(height: 10),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  [dispute.customerName, dispute.storeName]
                      .whereType<String>()
                      .where((s) => s.isNotEmpty)
                      .join(' • '),
                  style: TextStyle(fontSize: 12, color: tokens.textMuted),
                ),
                Text(
                  '${dispute.amount.toStringAsFixed(2)} EGP',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: AppColors.error,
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

class _DisputeStatusPill extends StatelessWidget {
  const _DisputeStatusPill({required this.status, required this.isAr});

  final String status;
  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final (Color color, String label) = switch (status) {
      'under_review' => (AppColors.info, isAr ? 'قيد المراجعة' : 'Under Review'),
      'approved' || 'refunded' => (
          AppColors.success,
          isAr ? 'تمت الموافقة' : 'Approved'
        ),
      'rejected' => (AppColors.error, isAr ? 'مرفوض' : 'Rejected'),
      _ => (AppColors.warning, isAr ? 'بانتظار الرد' : 'Pending'),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}
