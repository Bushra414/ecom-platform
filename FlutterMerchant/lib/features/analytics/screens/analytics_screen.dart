import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../finance/providers/finance_provider.dart';
import '../models/analytics_models.dart';
import '../providers/analytics_provider.dart';

class AnalyticsScreen extends ConsumerWidget {
  const AnalyticsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final period = ref.watch(analyticsPeriodProvider);
    final asyncData = ref.watch(merchantAnalyticsProvider);
    final financeOverview = ref.watch(financeOverviewProvider).valueOrNull;

    final periods = [
      ('today', isAr ? 'اليوم' : 'Today'),
      ('7d', isAr ? '7 أيام' : '7D'),
      ('30d', isAr ? '30 يوماً' : '30D'),
      ('90d', isAr ? '90 يوماً' : '90D'),
    ];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.analyticsTitle)),
      body: Column(
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: EdgeInsets.symmetric(
              horizontal: tokens.space16,
              vertical: tokens.space8,
            ),
            child: Row(
              children: periods.map((p) {
                return Padding(
                  padding: EdgeInsetsDirectional.only(end: tokens.space8),
                  child: ChoiceChip(
                    label: Text(p.$2),
                    selected: period == p.$1,
                    onSelected: (_) =>
                        ref.read(analyticsPeriodProvider.notifier).state = p.$1,
                  ),
                );
              }).toList(),
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(merchantAnalyticsProvider.future),
              child: asyncData.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (_, _) => ListView(
                  padding: EdgeInsets.all(tokens.space16),
                  children: [
                    const SizedBox(height: 60),
                    Center(
                      child: Column(
                        children: [
                          Text(
                            isAr
                                ? 'تعذر تحميل تقارير المبيعات'
                                : 'Failed to load sales report',
                            style: TextStyle(color: tokens.textSecondary),
                          ),
                          const SizedBox(height: 12),
                          OutlinedButton(
                            onPressed: () =>
                                ref.invalidate(merchantAnalyticsProvider),
                            child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                data: (data) {
                  if (data == null) {
                    return Center(child: Text(strings.noAnalyticsData));
                  }
                  return ListView(
                    padding: EdgeInsets.all(tokens.space16),
                    children: [
                      _KpiGrid(data: data, strings: strings),
                      if (financeOverview != null) ...[
                        SizedBox(height: tokens.space16),
                        _SectionCard(
                          title: isAr
                              ? 'تقرير عمولة المنصة'
                              : 'Platform Commission Report',
                          child: Column(
                            children: [
                              _KeyValueRow(
                                label: strings.grossSalesLabel,
                                value:
                                    '${financeOverview.grossSales.toStringAsFixed(2)} ${financeOverview.currency}',
                              ),
                              _KeyValueRow(
                                label: strings.platformCommissionLabel,
                                value:
                                    '-${financeOverview.platformCommission.toStringAsFixed(2)} ${financeOverview.currency}',
                                valueColor: AppColors.error,
                              ),
                              _KeyValueRow(
                                label: isAr
                                    ? 'نسبة العمولة الفعلية'
                                    : 'Effective Commission Rate',
                                value: financeOverview.grossSales > 0
                                    ? '${((financeOverview.platformCommission / financeOverview.grossSales) * 100).toStringAsFixed(1)}%'
                                    : '0.0%',
                              ),
                              _KeyValueRow(
                                label: strings.netEarningsLabel,
                                value:
                                    '${financeOverview.netEarnings.toStringAsFixed(2)} ${financeOverview.currency}',
                                valueColor: AppColors.success,
                              ),
                            ],
                          ),
                        ),
                      ],
                      if (data.salesSeries.isNotEmpty) ...[
                        SizedBox(height: tokens.space16),
                        _SalesSeriesCard(
                          series: data.salesSeries,
                          currency: data.currency,
                          title: strings.totalSalesLabel,
                        ),
                      ],
                      if (data.topProducts.isNotEmpty) ...[
                        SizedBox(height: tokens.space16),
                        _SectionCard(
                          title: strings.topProductsTitle,
                          child: Column(
                            children: data.topProducts
                                .map(
                                  (p) => _KeyValueRow(
                                    label:
                                        '${p.localizedName(isAr)} (${p.unitsSold})',
                                    value:
                                        '${p.revenue.toStringAsFixed(2)} ${data.currency}',
                                  ),
                                )
                                .toList(),
                          ),
                        ),
                      ],
                      if (data.storeComparison.isNotEmpty) ...[
                        SizedBox(height: tokens.space16),
                        _SectionCard(
                          title: strings.storeComparisonTitle,
                          child: Column(
                            children: data.storeComparison
                                .map(
                                  (s) => _KeyValueRow(
                                    label:
                                        '${s.localizedName(isAr)} (${s.orders})',
                                    value:
                                        '${s.sales.toStringAsFixed(2)} ${data.currency}',
                                  ),
                                )
                                .toList(),
                          ),
                        ),
                      ],
                      if (data.categoryPerformance.isNotEmpty) ...[
                        SizedBox(height: tokens.space16),
                        _SectionCard(
                          title: strings.categoryPerformanceTitle,
                          child: Column(
                            children: data.categoryPerformance
                                .map(
                                  (c) => _KeyValueRow(
                                    label:
                                        '${c.localizedName(isAr)} (${c.unitsSold})',
                                    value:
                                        '${c.revenue.toStringAsFixed(2)} ${data.currency}',
                                  ),
                                )
                                .toList(),
                          ),
                        ),
                      ],
                      if (data.underperformingProducts.isNotEmpty) ...[
                        SizedBox(height: tokens.space16),
                        _SectionCard(
                          title: strings.lowActivityProductsTitle,
                          child: Column(
                            children: data.underperformingProducts
                                .map(
                                  (p) => _KeyValueRow(
                                    label: p.localizedName(isAr),
                                    value:
                                        '${isAr ? 'المخزون' : 'Stock'}: ${p.stockQuantity}',
                                    valueColor: p.stockQuantity <= 5
                                        ? AppColors.warning
                                        : null,
                                  ),
                                )
                                .toList(),
                          ),
                        ),
                      ],
                    ],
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

class _KpiGrid extends StatelessWidget {
  const _KpiGrid({required this.data, required this.strings});

  final MerchantAnalytics data;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final s = data.summary;
    final cards = [
      (
        strings.totalSalesLabel,
        '${s.totalSales.toStringAsFixed(2)} ${data.currency}',
        AppColors.success,
      ),
      (
        strings.totalOrdersLabel,
        '${s.totalOrders}',
        AppColors.accent,
      ),
      (
        strings.avgOrderValueLabel,
        '${s.averageOrderValue.toStringAsFixed(2)} ${data.currency}',
        AppColors.info,
      ),
      (
        strings.cancellationRateLabel,
        '${s.cancellationRate.toStringAsFixed(1)}%',
        s.cancellationRate > 15 ? AppColors.error : AppColors.warning,
      ),
      (
        strings.refundRateLabel,
        '${s.refundRate.toStringAsFixed(1)}%',
        AppColors.warning,
      ),
      (
        strings.negotiationSuccessLabel,
        s.negotiationSuccessRate == null
            ? '—'
            : '${s.negotiationSuccessRate!.toStringAsFixed(1)}%',
        AppColors.success,
      ),
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
        childAspectRatio: 1.75,
      ),
      itemCount: cards.length,
      itemBuilder: (ctx, i) {
        final tokens = ctx.tokens;
        final item = cards[i];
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
                item.$1,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontSize: 12, color: tokens.textSecondary),
              ),
              Text(
                item.$2,
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                  color: item.$3,
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _SalesSeriesCard extends StatelessWidget {
  const _SalesSeriesCard({
    required this.series,
    required this.currency,
    required this.title,
  });

  final List<SalesPoint> series;
  final String currency;
  final String title;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final maxSales = series.fold<double>(
      1,
      (prev, e) => math.max(prev, e.sales),
    );
    final recent = series.length > 10
        ? series.sublist(series.length - 10)
        : series;

    return _SectionCard(
      title: '$title ($currency)',
      child: SizedBox(
        height: 120,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: recent.map((point) {
            final ratio = (point.sales / maxSales).clamp(0.08, 1.0);
            final shortDate =
                point.date.length >= 10 ? point.date.substring(5) : point.date;
            return Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 3),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Align(
                        alignment: Alignment.bottomCenter,
                        child: FractionallySizedBox(
                          heightFactor: ratio,
                          child: Container(
                            decoration: BoxDecoration(
                              color: AppColors.accent,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      shortDate,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 9, color: tokens.textMuted),
                    ),
                  ],
                ),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }
}

class _SectionCard extends StatelessWidget {
  const _SectionCard({required this.title, required this.child});

  final String title;
  final Widget child;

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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: tokens.textPrimary,
            ),
          ),
          const SizedBox(height: 12),
          child,
        ],
      ),
    );
  }
}

class _KeyValueRow extends StatelessWidget {
  const _KeyValueRow({
    required this.label,
    required this.value,
    this.valueColor,
  });

  final String label;
  final String value;
  final Color? valueColor;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 13, color: tokens.textSecondary),
            ),
          ),
          const SizedBox(width: 8),
          Text(
            value,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: valueColor ?? tokens.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}
