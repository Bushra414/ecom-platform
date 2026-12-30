import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../providers/earnings_provider.dart';

class EarningsTabScreen extends ConsumerStatefulWidget {
  const EarningsTabScreen({super.key, required this.strings});

  final AppStrings strings;

  @override
  ConsumerState<EarningsTabScreen> createState() => _EarningsTabScreenState();
}

class _EarningsTabScreenState extends ConsumerState<EarningsTabScreen> {
  bool _submitting = false;

  Future<void> _submitHandoff(AppStrings strings) async {
    setState(() => _submitting = true);
    try {
      final res =
          await ref.read(earningsRepositoryProvider).submitHandoff();
      ref.invalidate(driverEarningsProvider);
      ref.invalidate(driverReconciliationsProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              res.handoffCode != null
                  ? '${strings.handoffCodeLabel}: ${res.handoffCode}'
                  : (strings.isAr
                      ? 'تم تقديم طلب التسوية'
                      : 'Cash handoff submitted'),
            ),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: AppColors.error, content: Text('$e')),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _showReceipt(String reconciliationId, String currency) async {
    try {
      final receipt = await ref
          .read(earningsRepositoryProvider)
          .fetchReceipt(reconciliationId);
      if (!mounted) return;
      final isAr = widget.strings.isAr;
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(receipt.receiptReference ??
              (isAr ? 'إيصال التسليم' : 'Handoff Receipt')),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                '${isAr ? 'النوع' : 'Type'}: ${(receipt.handoffType ?? '-').toUpperCase()}',
              ),
              Text(
                '${isAr ? 'المبلغ المتوقع' : 'Expected'}: ${receipt.expectedAmount.toStringAsFixed(2)} $currency',
              ),
              Text(
                '${isAr ? 'المبلغ المستلم' : 'Received'}: ${receipt.actualReceived.toStringAsFixed(2)} $currency',
              ),
              if (receipt.difference != 0)
                Text(
                  '${isAr ? 'الفرق' : 'Difference'}: ${receipt.difference.toStringAsFixed(2)} $currency',
                ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: Text(isAr ? 'إغلاق' : 'Close'),
            ),
          ],
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: AppColors.error, content: Text('$e')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final strings = widget.strings;
    final asyncEarnings = ref.watch(driverEarningsProvider);
    final asyncRecons = ref.watch(driverReconciliationsProvider);

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(driverEarningsProvider);
        ref.invalidate(driverReconciliationsProvider);
      },
      child: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          asyncEarnings.when(
            loading: () => const Padding(
              padding: EdgeInsets.only(top: 40),
              child: Center(child: CircularProgressIndicator()),
            ),
            error: (_, _) => Center(
              child: OutlinedButton(
                onPressed: () => ref.invalidate(driverEarningsProvider),
                child: Text(strings.retry),
              ),
            ),
            data: (data) {
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  GridView.count(
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    mainAxisSpacing: 10,
                    crossAxisSpacing: 10,
                    childAspectRatio: 1.75,
                    children: [
                      _StatCard(
                        label: strings.earningsTodayLabel,
                        value:
                            '${data.earningsToday.toStringAsFixed(0)} ${data.currency}',
                        color: AppColors.success,
                      ),
                      _StatCard(
                        label: strings.earnings7dLabel,
                        value:
                            '${data.earnings7d.toStringAsFixed(0)} ${data.currency}',
                        color: AppColors.accent,
                      ),
                      _StatCard(
                        label: strings.earnings30dLabel,
                        value:
                            '${data.earnings30d.toStringAsFixed(0)} ${data.currency}',
                        color: AppColors.info,
                      ),
                      _StatCard(
                        label: strings.cashHeldLabel,
                        value:
                            '${data.outstandingCashHeld.toStringAsFixed(0)} ${data.currency}',
                        color: data.outstandingCashHeld > 0
                            ? AppColors.warning
                            : tokens.textMuted,
                      ),
                    ],
                  ),
                  SizedBox(height: tokens.space12),
                  if (data.exceedsHoldingLimit) ...[
                    Container(
                      width: double.infinity,
                      padding: EdgeInsets.all(tokens.space12),
                      margin: EdgeInsets.only(bottom: tokens.space8),
                      decoration: BoxDecoration(
                        color: AppColors.error.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                        border: Border.all(
                          color: AppColors.error.withValues(alpha: 0.4),
                        ),
                      ),
                      child: Text(
                        strings.isAr
                            ? 'تجاوزت النقدية التي بحوزتك الحد المسموح (${data.maxCashHoldingLimit.toStringAsFixed(0)} ${data.currency}). يرجى التسليم.'
                            : 'Cash held exceeds your holding limit (${data.maxCashHoldingLimit.toStringAsFixed(0)} ${data.currency}). Please hand off cash.',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppColors.error,
                        ),
                      ),
                    ),
                  ],
                  if (data.openDiscrepanciesCount > 0) ...[
                    Container(
                      width: double.infinity,
                      padding: EdgeInsets.all(tokens.space12),
                      margin: EdgeInsets.only(bottom: tokens.space8),
                      decoration: BoxDecoration(
                        color: AppColors.warning.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                        border: Border.all(
                          color: AppColors.warning.withValues(alpha: 0.4),
                        ),
                      ),
                      child: Text(
                        strings.isAr
                            ? 'لديك ${data.openDiscrepanciesCount} فرق نقدي قيد المراجعة مع الإدارة.'
                            : 'You have ${data.openDiscrepanciesCount} open cash discrepancy under review.',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppColors.warning,
                        ),
                      ),
                    ),
                  ],
                  Container(
                    padding: EdgeInsets.all(tokens.space16),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(tokens.radiusLg),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      children: [
                        _Row(
                          strings.cashCollectedLabel,
                          '${data.cashCollectedTotal.toStringAsFixed(2)} ${data.currency}',
                        ),
                        Divider(height: 20, color: tokens.borderSubtle),
                        _Row(
                          strings.cashHandedLabel,
                          '${data.cashHandedOverTotal.toStringAsFixed(2)} ${data.currency}',
                        ),
                      ],
                    ),
                  ),
                  if (data.activeHandoffSubmission != null) ...[
                    SizedBox(height: tokens.space12),
                    Container(
                      width: double.infinity,
                      padding: EdgeInsets.all(tokens.space16),
                      decoration: BoxDecoration(
                        color: tokens.brandAccentSoft,
                        borderRadius: BorderRadius.circular(tokens.radiusLg),
                        border: Border.all(
                          color: AppColors.accent.withValues(alpha: 0.4),
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            strings.handoffCodeLabel,
                            style: TextStyle(
                              fontSize: 12,
                              color: tokens.brandAccentText,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            data.activeHandoffSubmission!.handoffCode ??
                                data.activeHandoffSubmission!.id,
                            style: TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.w800,
                              color: tokens.brandAccentText,
                              fontFeatures: const [FontFeature.tabularFigures()],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ] else if (data.outstandingCashHeld > 0) ...[
                    SizedBox(height: tokens.space12),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        onPressed:
                            _submitting ? null : () => _submitHandoff(strings),
                        child: _submitting
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child:
                                    CircularProgressIndicator(strokeWidth: 2),
                              )
                            : Text(strings.submitHandoffBtn),
                      ),
                    ),
                  ] else if (data.pendingCompensation > 0) ...[
                    SizedBox(height: tokens.space12),
                    Container(
                      width: double.infinity,
                      padding: EdgeInsets.all(tokens.space12),
                      decoration: BoxDecoration(
                        color: tokens.surfaceElevated,
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                        border: Border.all(color: tokens.borderSubtle),
                      ),
                      child: Text(
                        strings.isAr
                            ? 'لا توجد نقدية مستحقة للتسليم؛ مستحقاتك (${data.pendingCompensation.toStringAsFixed(0)} ${data.currency}) بانتظار التسوية.'
                            : 'No cash to hand over; your pending earnings (${data.pendingCompensation.toStringAsFixed(0)} ${data.currency}) are awaiting settlement.',
                        style: TextStyle(
                          fontSize: 12,
                          color: tokens.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ],
              );
            },
          ),
          SizedBox(height: tokens.space24),
          Text(
            strings.reconciliationsTitle,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: tokens.textPrimary,
            ),
          ),
          SizedBox(height: tokens.space8),
          asyncRecons.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (_, _) => Center(
              child: OutlinedButton(
                onPressed: () => ref.invalidate(driverReconciliationsProvider),
                child: Text(strings.retry),
              ),
            ),
            data: (items) {
              if (items.isEmpty) {
                return Text(
                  strings.isAr
                      ? 'لا توجد تسويات مسجلة بعد'
                      : 'No reconciliations yet',
                  style: TextStyle(color: tokens.textMuted),
                );
              }
              final currency = asyncEarnings.valueOrNull?.currency ?? 'EGP';
              return Column(
                children: items
                    .map(
                      (r) {
                        final statusLabel = switch (r.status) {
                          'completed' =>
                            strings.isAr ? 'مكتملة' : 'Completed',
                          'partially_reconciled' =>
                            strings.isAr ? 'جزئية' : 'Partial',
                          'submitted' =>
                            strings.isAr ? 'قيد المراجعة' : 'Submitted',
                          _ => r.status.toUpperCase(),
                        };
                        return Container(
                          margin: EdgeInsets.only(bottom: tokens.space8),
                          padding: EdgeInsets.all(tokens.space12),
                          decoration: BoxDecoration(
                            color: tokens.surfaceElevated,
                            borderRadius:
                                BorderRadius.circular(tokens.radiusMd),
                            border: Border.all(color: tokens.borderSubtle),
                          ),
                          child: Column(
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        r.receiptReference ??
                                            r.handoffCode ??
                                            r.id,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                      Text(
                                        '${r.periodStart ?? ''} → ${r.periodEnd ?? ''}',
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: tokens.textMuted,
                                        ),
                                      ),
                                    ],
                                  ),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      Text(
                                        '${r.totalCashCollected.toStringAsFixed(0)} $currency',
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                      Text(
                                        statusLabel,
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w700,
                                          color: r.status == 'completed'
                                              ? AppColors.success
                                              : AppColors.warning,
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                              if (r.status == 'completed' ||
                                  r.status == 'partially_reconciled') ...[
                                Align(
                                  alignment: AlignmentDirectional.centerEnd,
                                  child: TextButton(
                                    onPressed: () =>
                                        _showReceipt(r.id, currency),
                                    child: Text(
                                      strings.isAr
                                          ? 'عرض الإيصال'
                                          : 'View Receipt',
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                        );
                      },
                    )
                    .toList(),
              );
            },
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({
    required this.label,
    required this.value,
    required this.color,
  });

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space12),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 12, color: tokens.textSecondary),
          ),
          Text(
            value,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: color,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: TextStyle(color: tokens.textSecondary)),
        Text(value, style: const TextStyle(fontWeight: FontWeight.w700)),
      ],
    );
  }
}
