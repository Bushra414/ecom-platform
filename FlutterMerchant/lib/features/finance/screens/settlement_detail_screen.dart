import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../models/finance_models.dart';
import '../providers/finance_provider.dart';

class SettlementDetailScreen extends ConsumerWidget {
  const SettlementDetailScreen({
    super.key,
    required this.settlementId,
    this.seed,
  });

  final String settlementId;
  final SettlementBatch? seed;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final asyncDetail = ref.watch(settlementDetailProvider(settlementId));

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.settlementDetailsTitle)),
      body: asyncDetail.when(
        loading: () => seed != null
            ? _SettlementDetailBody(
                batch: seed!,
                strings: strings,
              )
            : const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: OutlinedButton(
            onPressed: () =>
                ref.invalidate(settlementDetailProvider(settlementId)),
            child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
          ),
        ),
        data: (batch) => RefreshIndicator(
          onRefresh: () =>
              ref.refresh(settlementDetailProvider(settlementId).future),
          child: _SettlementDetailBody(batch: batch, strings: strings),
        ),
      ),
    );
  }
}

class _SettlementDetailBody extends StatelessWidget {
  const _SettlementDetailBody({required this.batch, required this.strings});

  final SettlementBatch batch;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isAr = strings.isAr;

    return ListView(
      padding: EdgeInsets.all(tokens.space16),
      children: [
        if (batch.handoutCode != null &&
            batch.handoutCode!.isNotEmpty &&
            batch.status == 'approved') ...[
          Container(
            padding: EdgeInsets.all(tokens.space16),
            decoration: BoxDecoration(
              color: AppColors.accent.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(tokens.radiusLg),
              border: Border.all(
                color: AppColors.accent.withValues(alpha: 0.45),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  isAr
                      ? 'رمز استلام التسوية النقدية'
                      : 'Cash Handout Code Ready',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppColors.accent,
                  ),
                ),
                const SizedBox(height: 6),
                SelectableText(
                  batch.handoutCode!,
                  style: TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w900,
                    letterSpacing: 1.5,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  isAr
                      ? 'أظهر هذا الرمز لمسؤول شعبياتي عند استلام مستحقاتك.'
                      : 'Show this code to the Shaabyati admin when receiving your payout.',
                  style: TextStyle(fontSize: 12, color: tokens.textSecondary),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space12),
        ],
        Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    batch.batchNumber,
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: tokens.textPrimary,
                    ),
                  ),
                  Text(
                    batch.status.toUpperCase(),
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: AppColors.accent,
                    ),
                  ),
                ],
              ),
              if (batch.periodStart != null && batch.periodEnd != null) ...[
                const SizedBox(height: 6),
                Text(
                  '${strings.periodLabel}: ${batch.periodStart} → ${batch.periodEnd}',
                  style: TextStyle(fontSize: 13, color: tokens.textSecondary),
                ),
              ],
              if (batch.payoutReference != null &&
                  batch.payoutReference!.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text(
                  '${strings.payoutReferenceLabel}: ${batch.payoutReference}',
                  style: TextStyle(fontSize: 13, color: tokens.textSecondary),
                ),
              ],
              if (batch.rejectionReason != null &&
                  batch.rejectionReason!.isNotEmpty) ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppColors.error.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                  ),
                  child: Text(
                    batch.rejectionReason!,
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppColors.error,
                    ),
                  ),
                ),
              ],
              Divider(height: 24, color: tokens.borderSubtle),
              _AmountRow(strings.grossSalesLabel, batch.grossSales),
              const SizedBox(height: 8),
              _AmountRow(
                strings.platformCommissionLabel,
                -batch.commissionFee,
                color: AppColors.error,
              ),
              if (batch.gatewayFee != 0) ...[
                const SizedBox(height: 8),
                _AmountRow(
                  isAr ? 'رسوم الدفع الإلكتروني' : 'Gateway Fee',
                  -batch.gatewayFee,
                  color: AppColors.error,
                ),
              ],
              if (batch.refundAdjustments != 0) ...[
                const SizedBox(height: 8),
                _AmountRow(
                  isAr ? 'تسوية مرتجعات' : 'Refund Adjustments',
                  batch.refundAdjustments,
                ),
              ],
              if (batch.manualAdjustments != 0) ...[
                const SizedBox(height: 8),
                _AmountRow(
                  isAr ? 'تسويات إدارية' : 'Manual Adjustments',
                  batch.manualAdjustments,
                ),
              ],
              Divider(height: 24, color: tokens.borderSubtle),
              _AmountRow(
                strings.netPayoutLabel,
                batch.netPayout,
                color: AppColors.success,
                bold: true,
              ),
            ],
          ),
        ),
        if (batch.ledgerEntries.isNotEmpty) ...[
          SizedBox(height: tokens.space24),
          Text(
            strings.ledgerSubTab,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: tokens.textPrimary,
            ),
          ),
          SizedBox(height: tokens.space8),
          ...batch.ledgerEntries.map(
            (entry) => Container(
              margin: EdgeInsets.only(bottom: tokens.space8),
              padding: EdgeInsets.all(tokens.space12),
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(tokens.radiusMd),
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          entry.localizedLabel(isAr),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        if (entry.suborderNumber != null)
                          Text(
                            entry.suborderNumber!,
                            style: TextStyle(
                              fontSize: 12,
                              color: tokens.textMuted,
                            ),
                          ),
                      ],
                    ),
                  ),
                  Text(
                    '${entry.netMerchantAmount.toStringAsFixed(2)} EGP',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}

class _AmountRow extends StatelessWidget {
  const _AmountRow(
    this.label,
    this.amount, {
    this.color,
    this.bold = false,
  });

  final String label;
  final double amount;
  final Color? color;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: bold ? 15 : 13,
            fontWeight: bold ? FontWeight.w700 : FontWeight.w500,
            color: tokens.textSecondary,
          ),
        ),
        Text(
          '${amount.toStringAsFixed(2)} EGP',
          style: TextStyle(
            fontSize: bold ? 16 : 14,
            fontWeight: bold ? FontWeight.w800 : FontWeight.w700,
            color: color ?? tokens.textPrimary,
          ),
        ),
      ],
    );
  }
}
