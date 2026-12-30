import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../models/finance_models.dart';
import '../providers/finance_provider.dart';

class FinanceTabScreen extends ConsumerStatefulWidget {
  const FinanceTabScreen({super.key, required this.strings});

  final AppStrings strings;

  @override
  ConsumerState<FinanceTabScreen> createState() => _FinanceTabScreenState();
}

class _FinanceTabScreenState extends ConsumerState<FinanceTabScreen> {
  int _subTab = 0; // 0 = Overview, 1 = Ledger, 2 = Settlements

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final strings = widget.strings;

    return Column(
      children: [
        Padding(
          padding: EdgeInsets.fromLTRB(
            tokens.space16,
            tokens.space12,
            tokens.space16,
            tokens.space8,
          ),
          child: Column(
            children: [
              Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(
                  horizontal: tokens.space12,
                  vertical: tokens.space8,
                ),
                decoration: BoxDecoration(
                  color: tokens.brandAccentSoft,
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                  border: Border.all(
                    color: AppColors.accent.withValues(alpha: 0.3),
                  ),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.verified_user_outlined,
                      size: 16,
                      color: tokens.brandAccentText,
                    ),
                    SizedBox(width: tokens.space8),
                    Expanded(
                      child: Text(
                        strings.financeReadOnlyBadge,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: tokens.brandAccentText,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: tokens.space12),
              Row(
                children: [
                  _SubTabButton(
                    label: strings.overviewSubTab,
                    selected: _subTab == 0,
                    onTap: () => setState(() => _subTab = 0),
                  ),
                  SizedBox(width: tokens.space8),
                  _SubTabButton(
                    label: strings.ledgerSubTab,
                    selected: _subTab == 1,
                    onTap: () => setState(() => _subTab = 1),
                  ),
                  SizedBox(width: tokens.space8),
                  _SubTabButton(
                    label: strings.settlementsSubTab,
                    selected: _subTab == 2,
                    onTap: () => setState(() => _subTab = 2),
                  ),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child: IndexedStack(
            index: _subTab,
            children: [
              _OverviewSection(strings: strings),
              _LedgerSection(strings: strings),
              _SettlementsSection(strings: strings),
            ],
          ),
        ),
      ],
    );
  }
}

class _SubTabButton extends StatelessWidget {
  const _SubTabButton({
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
    return Expanded(
      child: ShaabyatiPressable(
        onPressed: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: selected ? AppColors.accent : tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusMd),
            border: Border.all(
              color: selected ? AppColors.accent : tokens.borderSubtle,
            ),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: selected ? AppColors.primary : tokens.textSecondary,
            ),
          ),
        ),
      ),
    );
  }
}

class _OverviewSection extends ConsumerWidget {
  const _OverviewSection({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final period = ref.watch(financePeriodFilterProvider);
    final asyncOverview = ref.watch(financeOverviewProvider);

    return RefreshIndicator(
      onRefresh: () => ref.refresh(financeOverviewProvider.future),
      child: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          _PeriodChips(
            isAr: strings.isAr,
            selected: period,
            onSelect: (val) =>
                ref.read(financePeriodFilterProvider.notifier).state = val,
          ),
          SizedBox(height: tokens.space16),
          asyncOverview.when(
            loading: () => const Padding(
              padding: EdgeInsets.only(top: 60),
              child: Center(child: CircularProgressIndicator()),
            ),
            error: (_, _) => _ErrorReloadCard(
              message: strings.isAr
                  ? 'تعذر تحميل الملخص المالي'
                  : 'Failed to load financial overview',
              retryLabel: strings.isAr ? 'إعادة المحاولة' : 'Retry',
              onRetry: () => ref.invalidate(financeOverviewProvider),
            ),
            data: (overview) {
              if (overview == null) {
                return Center(child: Text(strings.noLedgerEntries));
              }
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: _BalanceCard(
                          label: strings.payableBalanceLabel,
                          amount: overview.payableOnlineBalance,
                          currency: overview.currency,
                          accent: AppColors.success,
                        ),
                      ),
                      SizedBox(width: tokens.space12),
                      Expanded(
                        child: _BalanceCard(
                          label: strings.codDebtLabel,
                          amount: overview.outstandingCodDebt,
                          currency: overview.currency,
                          accent: overview.outstandingCodDebt > 0
                              ? AppColors.warning
                              : tokens.textMuted,
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: tokens.space12),
                  Container(
                    padding: EdgeInsets.all(tokens.space16),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(tokens.radiusLg),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      children: [
                        _MetricRow(
                          label: strings.grossSalesLabel,
                          value:
                              '${overview.grossSales.toStringAsFixed(2)} ${overview.currency}',
                        ),
                        Divider(height: 20, color: tokens.borderSubtle),
                        _MetricRow(
                          label: strings.platformCommissionLabel,
                          value:
                              '-${overview.platformCommission.toStringAsFixed(2)} ${overview.currency}',
                          valueColor: AppColors.error,
                        ),
                        Divider(height: 20, color: tokens.borderSubtle),
                        _MetricRow(
                          label: strings.netEarningsLabel,
                          value:
                              '${overview.netEarnings.toStringAsFixed(2)} ${overview.currency}',
                          valueColor: AppColors.success,
                          bold: true,
                        ),
                      ],
                    ),
                  ),
                  SizedBox(height: tokens.space12),
                  Container(
                    padding: EdgeInsets.all(tokens.space16),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(tokens.radiusLg),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      children: [
                        _MetricRow(
                          label:
                              '${strings.pendingSettlementsLabel} (${overview.pendingSettlementsCount})',
                          value:
                              '${overview.pendingSettlementsAmount.toStringAsFixed(2)} ${overview.currency}',
                          valueColor: AppColors.warning,
                        ),
                        Divider(height: 20, color: tokens.borderSubtle),
                        _MetricRow(
                          label:
                              '${strings.completedSettlementsLabel} (${overview.completedSettlementsCount})',
                          value:
                              '${overview.completedSettlementsAmount.toStringAsFixed(2)} ${overview.currency}',
                          valueColor: AppColors.success,
                        ),
                      ],
                    ),
                  ),
                  if (overview.recentEntries.isNotEmpty) ...[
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
                    ...overview.recentEntries.map(
                      (entry) => Padding(
                        padding: EdgeInsets.only(bottom: tokens.space8),
                        child: _LedgerEntryCard(
                          entry: entry,
                          isAr: strings.isAr,
                        ),
                      ),
                    ),
                  ],
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}

class _LedgerSection extends ConsumerWidget {
  const _LedgerSection({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final entryType = ref.watch(ledgerEntryTypeFilterProvider);
    final asyncLedger = ref.watch(financeLedgerProvider);

    final filters = [
      ('all', strings.isAr ? 'الكل' : 'All'),
      ('order_credit', strings.isAr ? 'مبيعات' : 'Credits'),
      ('commission_obligation', strings.isAr ? 'عمولة COD' : 'COD Fee'),
      ('refund_debit', strings.isAr ? 'مرتجعات' : 'Refunds'),
      ('settlement_payout', strings.isAr ? 'تسويات' : 'Payouts'),
    ];

    return Column(
      children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: EdgeInsets.symmetric(
            horizontal: tokens.space16,
            vertical: tokens.space8,
          ),
          child: Row(
            children: filters.map((item) {
              final selected = entryType == item.$1;
              return Padding(
                padding: EdgeInsetsDirectional.only(end: tokens.space8),
                child: ChoiceChip(
                  label: Text(item.$2),
                  selected: selected,
                  onSelected: (_) => ref
                      .read(ledgerEntryTypeFilterProvider.notifier)
                      .state = item.$1,
                ),
              );
            }).toList(),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => ref.refresh(financeLedgerProvider.future),
            child: asyncLedger.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => ListView(
                padding: EdgeInsets.all(tokens.space16),
                children: [
                  _ErrorReloadCard(
                    message: strings.isAr
                        ? 'تعذر تحميل دفتر الحسابات'
                        : 'Failed to load financial ledger',
                    retryLabel: strings.isAr ? 'إعادة المحاولة' : 'Retry',
                    onRetry: () => ref.invalidate(financeLedgerProvider),
                  ),
                ],
              ),
              data: (entries) {
                if (entries.isEmpty) {
                  return ListView(
                    padding: EdgeInsets.all(tokens.space24),
                    children: [
                      const SizedBox(height: 48),
                      Icon(
                        Icons.receipt_long_outlined,
                        size: 48,
                        color: tokens.textMuted,
                      ),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          strings.noLedgerEntries,
                          style: TextStyle(color: tokens.textMuted),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.separated(
                  padding: EdgeInsets.all(tokens.space16),
                  itemCount: entries.length,
                  separatorBuilder: (_, _) => SizedBox(height: tokens.space8),
                  itemBuilder: (_, idx) => _LedgerEntryCard(
                    entry: entries[idx],
                    isAr: strings.isAr,
                  ),
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}

class _SettlementsSection extends ConsumerWidget {
  const _SettlementsSection({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final statusFilter = ref.watch(settlementStatusFilterProvider);
    final asyncSettlements = ref.watch(financeSettlementsProvider);

    return Column(
      children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: EdgeInsets.symmetric(
            horizontal: tokens.space16,
            vertical: tokens.space8,
          ),
          child: Row(
            children: [
              ('all', strings.isAr ? 'الكل' : 'All'),
              ('under_review', strings.isAr ? 'قيد المراجعة' : 'Review'),
              ('approved', strings.isAr ? 'معتمد' : 'Approved'),
              ('processing', strings.isAr ? 'قيد الصرف' : 'Processing'),
              ('paid', strings.isAr ? 'تم الصرف' : 'Paid'),
              ('held', strings.isAr ? 'معلّق' : 'Held'),
              ('failed', strings.isAr ? 'فشل الصرف' : 'Failed'),
            ].map((item) {
              return Padding(
                padding: EdgeInsetsDirectional.only(end: tokens.space8),
                child: ChoiceChip(
                  label: Text(item.$2),
                  selected: statusFilter == item.$1,
                  onSelected: (_) => ref
                      .read(settlementStatusFilterProvider.notifier)
                      .state = item.$1,
                ),
              );
            }).toList(),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => ref.refresh(financeSettlementsProvider.future),
            child: asyncSettlements.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => ListView(
                padding: EdgeInsets.all(tokens.space16),
                children: [
                  _ErrorReloadCard(
                    message: strings.isAr
                        ? 'تعذر تحميل التسويات'
                        : 'Failed to load settlements',
                    retryLabel: strings.isAr ? 'إعادة المحاولة' : 'Retry',
                    onRetry: () => ref.invalidate(financeSettlementsProvider),
                  ),
                ],
              ),
              data: (data) {
                if (data.items.isEmpty) {
                  return ListView(
                    padding: EdgeInsets.all(tokens.space24),
                    children: [
                      const SizedBox(height: 48),
                      Icon(
                        Icons.account_balance_outlined,
                        size: 48,
                        color: tokens.textMuted,
                      ),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          strings.noSettlementsFound,
                          style: TextStyle(color: tokens.textMuted),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.separated(
                  padding: EdgeInsets.all(tokens.space16),
                  itemCount: data.items.length,
                  separatorBuilder: (_, _) => SizedBox(height: tokens.space12),
                  itemBuilder: (_, idx) {
                    final batch = data.items[idx];
                    return ShaabyatiPressable(
                      onPressed: () => context.push(
                        '/finance/settlements/${batch.id}',
                        extra: batch,
                      ),
                      child: Container(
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
                                    fontSize: 15,
                                    fontWeight: FontWeight.w800,
                                    color: tokens.textPrimary,
                                  ),
                                ),
                                _SettlementStatusBadge(
                                  status: batch.status,
                                  isAr: strings.isAr,
                                ),
                              ],
                            ),
                            SizedBox(height: tokens.space8),
                            if (batch.periodStart != null &&
                                batch.periodEnd != null)
                              Text(
                                '${batch.periodStart} → ${batch.periodEnd}',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: tokens.textMuted,
                                ),
                              ),
                            SizedBox(height: tokens.space12),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  strings.netPayoutLabel,
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: tokens.textSecondary,
                                  ),
                                ),
                                Text(
                                  '${batch.netPayout.toStringAsFixed(2)} EGP',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                    color: AppColors.success,
                                  ),
                                ),
                              ],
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
        ),
      ],
    );
  }
}

class _PeriodChips extends StatelessWidget {
  const _PeriodChips({
    required this.isAr,
    required this.selected,
    required this.onSelect,
  });

  final bool isAr;
  final String selected;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final options = [
      ('all', isAr ? 'الكل' : 'All Time'),
      ('today', isAr ? 'اليوم' : 'Today'),
      ('7d', isAr ? '7 أيام' : '7 Days'),
      ('30d', isAr ? '30 يوماً' : '30 Days'),
    ];
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: options.map((opt) {
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              label: Text(opt.$2),
              selected: selected == opt.$1,
              onSelected: (_) => onSelect(opt.$1),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _BalanceCard extends StatelessWidget {
  const _BalanceCard({
    required this.label,
    required this.amount,
    required this.currency,
    required this.accent,
  });

  final String label;
  final double amount;
  final String currency;
  final Color accent;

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
        children: [
          Text(
            label,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 12, color: tokens.textSecondary),
          ),
          SizedBox(height: tokens.space8),
          Text(
            '${amount.toStringAsFixed(2)} $currency',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: accent,
            ),
          ),
        ],
      ),
    );
  }
}

class _MetricRow extends StatelessWidget {
  const _MetricRow({
    required this.label,
    required this.value,
    this.valueColor,
    this.bold = false,
  });

  final String label;
  final String value;
  final Color? valueColor;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Expanded(
          child: Text(
            label,
            style: TextStyle(
              fontSize: 13,
              fontWeight: bold ? FontWeight.w700 : FontWeight.w500,
              color: tokens.textSecondary,
            ),
          ),
        ),
        Text(
          value,
          style: TextStyle(
            fontSize: bold ? 15 : 14,
            fontWeight: bold ? FontWeight.w800 : FontWeight.w700,
            color: valueColor ?? tokens.textPrimary,
          ),
        ),
      ],
    );
  }
}

class _LedgerEntryCard extends StatelessWidget {
  const _LedgerEntryCard({required this.entry, required this.isAr});

  final LedgerEntry entry;
  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final isDebit = entry.entryType == 'refund_debit' ||
        entry.entryType == 'commission_obligation' ||
        entry.netMerchantAmount < 0;
    final displayAmount = entry.entryType == 'commission_obligation'
        ? -entry.commissionAmount
        : entry.netMerchantAmount;

    return Container(
      padding: EdgeInsets.all(tokens.space12),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: (isDebit ? AppColors.error : AppColors.success)
                  .withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(tokens.radiusSm),
            ),
            child: Icon(
              isDebit ? Icons.arrow_downward_rounded : Icons.arrow_upward_rounded,
              size: 18,
              color: isDebit ? AppColors.error : AppColors.success,
            ),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  entry.localizedLabel(isAr),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  entry.localizedDescription(isAr),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 12, color: tokens.textSecondary),
                ),
                if (entry.suborderNumber != null || entry.storeName != null) ...[
                  const SizedBox(height: 4),
                  Text(
                    [entry.suborderNumber, entry.storeName]
                        .whereType<String>()
                        .where((s) => s.isNotEmpty)
                        .join(' • '),
                    style: TextStyle(fontSize: 11, color: tokens.textMuted),
                  ),
                ],
              ],
            ),
          ),
          SizedBox(width: tokens.space8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${displayAmount >= 0 ? '+' : ''}${displayAmount.toStringAsFixed(2)} EGP',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                  color: isDebit ? AppColors.error : AppColors.success,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                '${isAr ? 'الرصيد' : 'Bal'}: ${entry.runningBalanceNet.toStringAsFixed(2)}',
                style: TextStyle(fontSize: 11, color: tokens.textMuted),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _SettlementStatusBadge extends StatelessWidget {
  const _SettlementStatusBadge({required this.status, required this.isAr});

  final String status;
  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final (Color color, String label) = switch (status) {
      'draft' => (AppColors.info, isAr ? 'مسودة' : 'Draft'),
      'under_review' || 'pending' => (
          AppColors.warning,
          isAr ? 'قيد المراجعة' : 'Under Review'
        ),
      'approved' => (AppColors.info, isAr ? 'معتمد' : 'Approved'),
      'processing' => (AppColors.accent, isAr ? 'قيد الصرف' : 'Processing'),
      'partially_paid' => (
          AppColors.warning,
          isAr ? 'مدفوع جزئياً' : 'Partial'
        ),
      'paid' || 'reconciled' => (
          AppColors.success,
          isAr ? 'تم الصرف' : 'Paid'
        ),
      'held' => (AppColors.warning, isAr ? 'معلّق' : 'Held'),
      'failed' || 'rejected' => (
          AppColors.error,
          isAr ? 'فشل الصرف' : 'Failed'
        ),
      'cancelled' => (AppColors.error, isAr ? 'ملغي' : 'Cancelled'),
      _ => (AppColors.warning, isAr ? 'قيد المراجعة' : 'Pending'),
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

class _ErrorReloadCard extends StatelessWidget {
  const _ErrorReloadCard({
    required this.message,
    required this.retryLabel,
    required this.onRetry,
  });

  final String message;
  final String retryLabel;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Column(
        children: [
          Text(message, style: TextStyle(color: tokens.textSecondary)),
          SizedBox(height: tokens.space8),
          OutlinedButton(onPressed: onRetry, child: Text(retryLabel)),
        ],
      ),
    );
  }
}
