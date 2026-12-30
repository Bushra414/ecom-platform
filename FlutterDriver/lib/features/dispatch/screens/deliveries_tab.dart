import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../active_delivery/providers/active_delivery_provider.dart';
import '../models/dispatch_models.dart';
import '../providers/dispatch_provider.dart' hide activeDeliveryProvider;

class DeliveriesTab extends ConsumerStatefulWidget {
  const DeliveriesTab({super.key, required this.strings});

  final AppStrings strings;

  @override
  ConsumerState<DeliveriesTab> createState() => _DeliveriesTabState();
}

class _DeliveriesTabState extends ConsumerState<DeliveriesTab> {
  int _subTab = 0; // 0 = Offers, 1 = Active, 2 = History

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
          child: Row(
            children: [
              _SubPill(
                label: strings.offersSubTab,
                selected: _subTab == 0,
                onTap: () => setState(() => _subTab = 0),
              ),
              SizedBox(width: tokens.space8),
              _SubPill(
                label: strings.activeSubTab,
                selected: _subTab == 1,
                onTap: () => setState(() => _subTab = 1),
              ),
              SizedBox(width: tokens.space8),
              _SubPill(
                label: strings.historySubTab,
                selected: _subTab == 2,
                onTap: () => setState(() => _subTab = 2),
              ),
            ],
          ),
        ),
        Expanded(
          child: IndexedStack(
            index: _subTab,
            children: [
              _OffersList(strings: strings),
              _ActiveCard(strings: strings),
              _HistoryList(strings: strings),
            ],
          ),
        ),
      ],
    );
  }
}

class _SubPill extends StatelessWidget {
  const _SubPill({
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

class _OffersList extends ConsumerWidget {
  const _OffersList({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final asyncOffers = ref.watch(driverOffersProvider);

    return RefreshIndicator(
      onRefresh: () => ref.refresh(driverOffersProvider.future),
      child: asyncOffers.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => ListView(
          children: [
            const SizedBox(height: 60),
            Center(
              child: OutlinedButton(
                onPressed: () => ref.invalidate(driverOffersProvider),
                child: Text(strings.retry),
              ),
            ),
          ],
        ),
        data: (offers) {
          if (offers.isEmpty) {
            return ListView(
              padding: EdgeInsets.all(tokens.space24),
              children: [
                const SizedBox(height: 60),
                Icon(Icons.local_shipping_outlined, size: 48, color: tokens.textMuted),
                const SizedBox(height: 12),
                Center(
                  child: Text(
                    strings.noOffersFound,
                    style: TextStyle(color: tokens.textMuted),
                  ),
                ),
              ],
            );
          }
          return ListView.separated(
            padding: EdgeInsets.all(tokens.space16),
            itemCount: offers.length,
            separatorBuilder: (_, _) => SizedBox(height: tokens.space12),
            itemBuilder: (_, i) => _AssignmentSummaryCard(
              offer: offers[i],
              strings: strings,
              onTap: () => context.push('/assignments/${offers[i].id}', extra: offers[i]),
            ),
          );
        },
      ),
    );
  }
}

class _ActiveCard extends ConsumerWidget {
  const _ActiveCard({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final asyncActive = ref.watch(activeDeliveryProvider);

    return RefreshIndicator(
      onRefresh: () => ref.refresh(activeDeliveryProvider.future),
      child: asyncActive.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => ListView(
          children: [
            const SizedBox(height: 60),
            Center(
              child: OutlinedButton(
                onPressed: () => ref.invalidate(activeDeliveryProvider),
                child: Text(strings.retry),
              ),
            ),
          ],
        ),
        data: (state) {
          final active = state.assignment;
          if (active == null) {
            return ListView(
              padding: EdgeInsets.all(tokens.space24),
              children: [
                const SizedBox(height: 60),
                Center(
                  child: Text(
                    strings.isAr ? 'لا توجد توصيلة نشطة حالياً' : 'No active delivery right now',
                    style: TextStyle(color: tokens.textMuted),
                  ),
                ),
              ],
            );
          }
          return ListView(
            padding: EdgeInsets.all(tokens.space16),
            children: [
              _AssignmentSummaryCard(
                offer: active,
                strings: strings,
                onTap: () => context.push('/deliveries/${active.id}', extra: active),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _HistoryList extends ConsumerWidget {
  const _HistoryList({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final filter = ref.watch(historyFilterProvider);
    final asyncHist = ref.watch(deliveryHistoryProvider);

    return Column(
      children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: EdgeInsets.symmetric(horizontal: tokens.space16, vertical: 4),
          child: Row(
            children: [
              ('all', strings.isAr ? 'الكل' : 'All'),
              ('completed', strings.isAr ? 'مكتملة' : 'Completed'),
              ('cancelled', strings.isAr ? 'ملغاة' : 'Cancelled'),
              ('rejected', strings.isAr ? 'مرفوضة' : 'Rejected'),
            ].map((item) {
              return Padding(
                padding: EdgeInsetsDirectional.only(end: tokens.space8),
                child: ChoiceChip(
                  label: Text(item.$2),
                  selected: filter == item.$1,
                  onSelected: (_) =>
                      ref.read(historyFilterProvider.notifier).state = item.$1,
                ),
              );
            }).toList(),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => ref.refresh(deliveryHistoryProvider.future),
            child: asyncHist.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => ListView(
                children: [
                  const SizedBox(height: 60),
                  Center(
                    child: OutlinedButton(
                      onPressed: () => ref.invalidate(deliveryHistoryProvider),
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
                      Center(
                        child: Text(
                          strings.noHistoryFound,
                          style: TextStyle(color: tokens.textMuted),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.separated(
                  padding: EdgeInsets.all(tokens.space16),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => SizedBox(height: tokens.space12),
                  itemBuilder: (_, i) => _AssignmentSummaryCard(
                    offer: items[i],
                    strings: strings,
                    onTap: () => context.push(
                      '/deliveries/${items[i].id}',
                      extra: items[i],
                    ),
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

class _AssignmentSummaryCard extends StatelessWidget {
  const _AssignmentSummaryCard({
    required this.offer,
    required this.strings,
    required this.onTap,
  });

  final DeliveryAssignmentOffer offer;
  final AppStrings strings;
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
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    offer.storeName(strings.isAr),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: tokens.textPrimary,
                    ),
                  ),
                ),
                Text(
                  '${offer.estimatedCompensation.toStringAsFixed(0)} ${offer.currency}',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: AppColors.success,
                    fontFeatures: [FontFeature.tabularFigures()],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              offer.dropoffAddress ?? '',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 13, color: tokens.textSecondary),
            ),
            const SizedBox(height: 6),
            Text(
              offer.status.toUpperCase(),
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: tokens.brandAccentText,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
