import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/inline_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../models/dispatch_models.dart';
import '../providers/dispatch_provider.dart';

class AssignmentDetailScreen extends ConsumerWidget {
  const AssignmentDetailScreen({
    super.key,
    required this.assignmentId,
    this.seed,
  });

  final String assignmentId;
  final DeliveryAssignmentOffer? seed;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final detailAsync = ref.watch(assignmentDetailProvider(assignmentId));
    final actionState = ref.watch(dispatchActionProvider);

    final offer = detailAsync.valueOrNull ?? seed;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      body: SafeArea(
        child: offer == null
            ? Center(
                child: detailAsync.isLoading
                    ? CircularProgressIndicator(color: tokens.brandAccent)
                    : Text(
                        detailAsync.error?.toString() ?? strings.noOffersFound,
                        style: TextStyle(color: tokens.textSecondary),
                      ),
              )
            : Column(
                children: [
                  // Contextual Header
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: tokens.space16,
                      vertical: tokens.space12,
                    ),
                    decoration: BoxDecoration(
                      color: tokens.shellNeutral,
                      border: Border(
                        bottom: BorderSide(color: tokens.borderSubtle),
                      ),
                    ),
                    child: Row(
                      children: [
                        ShaabyatiPressable(
                          key: const ValueKey<String>('detail-back-btn'),
                          onPressed: () => Navigator.of(context).pop(),
                          child: Container(
                            width: 36,
                            height: 36,
                            decoration: BoxDecoration(
                              color: tokens.surfaceElevated,
                              shape: BoxShape.circle,
                              border: Border.all(color: tokens.borderSubtle),
                            ),
                            child: Icon(
                              Icons.arrow_back_rounded,
                              size: 20,
                              color: tokens.textPrimary,
                            ),
                          ),
                        ),
                        SizedBox(width: tokens.space12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                strings.incomingRequestTitle,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
                                  color: tokens.textPrimary,
                                ),
                              ),
                              Text(
                                strings.orderPickupsSubtitle(
                                  offer.suborderNumber ?? offer.id,
                                  offer.effectivePickupStops.length,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 12,
                                  color: tokens.textSecondary,
                                  fontFeatures: const [
                                    FontFeature.tabularFigures(),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: tokens.space12,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.brandAccentSoft,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(
                              color: tokens.brandAccent.withValues(alpha: 0.4),
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.schedule_rounded,
                                size: 16,
                                color: tokens.brandAccent,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                '00:38',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: tokens.brandAccentText,
                                  fontFeatures: const [
                                    FontFeature.tabularFigures(),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),

                  // Scrollable Body
                  Expanded(
                    child: ListView(
                      padding: EdgeInsets.all(tokens.space16),
                      children: [
                        // Compensation & COD Separation Card
                        _CompensationCodCard(strings: strings, offer: offer),
                        SizedBox(height: tokens.space16),

                        // Multi-Merchant Pickup & Dropoff Sequence
                        _RouteSequenceCard(
                          strings: strings,
                          offer: offer,
                          isAr: isAr,
                        ),

                        if (offer.notes != null && offer.notes!.isNotEmpty) ...[
                          SizedBox(height: tokens.space16),
                          Container(
                            padding: EdgeInsets.all(tokens.space16),
                            decoration: BoxDecoration(
                              color: tokens.surfaceElevated,
                              borderRadius: BorderRadius.circular(tokens.radiusMd),
                              border: Border.all(color: tokens.borderSubtle),
                            ),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Icon(
                                  Icons.warning_amber_rounded,
                                  size: 20,
                                  color: tokens.brandAccentText,
                                ),
                                SizedBox(width: tokens.space12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        strings.specialHandlingTitle,
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w600,
                                          color: tokens.textPrimary,
                                        ),
                                      ),
                                      SizedBox(height: tokens.space4),
                                      Text(
                                        offer.notes!,
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: tokens.textSecondary,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),

                  // Sticky Decision Bar
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: tokens.space16,
                      vertical: tokens.space12,
                    ),
                    decoration: BoxDecoration(
                      color: tokens.surfaceCanvas,
                      border: Border(
                        top: BorderSide(color: tokens.borderSubtle),
                      ),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          flex: 1,
                          child: ShaabyatiPressable(
                            key: const ValueKey<String>('detail-decline-btn'),
                            enabled: !actionState.isSubmitting,
                            onPressed: () async {
                              final ok = await ref
                                  .read(dispatchActionProvider.notifier)
                                  .rejectOffer(offer.id);
                              if (ok && context.mounted) {
                                Navigator.of(context).pop(false);
                              }
                            },
                            child: Container(
                              padding:
                                  EdgeInsets.symmetric(vertical: tokens.space12),
                              decoration: BoxDecoration(
                                color: tokens.surfaceContainer,
                                borderRadius:
                                    BorderRadius.circular(tokens.radiusSm),
                                border: Border.all(color: tokens.borderSubtle),
                              ),
                              alignment: Alignment.center,
                              child: actionState.isSubmitting
                                  ? InlineLoader(color: tokens.textPrimary)
                                  : Text(
                                      strings.rejectAssignmentBtn,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        color: tokens.textPrimary,
                                      ),
                                    ),
                            ),
                          ),
                        ),
                        SizedBox(width: tokens.space8),
                        Expanded(
                          flex: 2,
                          child: ShaabyatiPressable(
                            key: const ValueKey<String>('detail-accept-btn'),
                            enabled: !actionState.isSubmitting,
                            onPressed: () async {
                              final accepted = await ref
                                  .read(dispatchActionProvider.notifier)
                                  .acceptOffer(offer.id);
                              if (accepted != null && context.mounted) {
                                Navigator.of(context).pop(true);
                              }
                            },
                            child: Container(
                              padding:
                                  EdgeInsets.symmetric(vertical: tokens.space12),
                              decoration: BoxDecoration(
                                color: tokens.brandAccent,
                                borderRadius:
                                    BorderRadius.circular(tokens.radiusSm),
                              ),
                              child: actionState.isSubmitting
                                  ? Center(
                                      child: InlineLoader(
                                        color: tokens.onBrandAccent,
                                      ),
                                    )
                                  : Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          strings.acceptAssignmentBtn,
                                          style: TextStyle(
                                            fontSize: 14,
                                            fontWeight: FontWeight.w600,
                                            color: tokens.onBrandAccent,
                                          ),
                                        ),
                                        SizedBox(width: tokens.space8),
                                  Icon(
                                    Icons.arrow_forward_rounded,
                                    size: 18,
                                    color: tokens.onBrandAccent,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

class _CompensationCodCard extends StatelessWidget {
  const _CompensationCodCard({
    required this.strings,
    required this.offer,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.brandAccent.withValues(alpha: 0.4)),
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    strings.yourDeliveryFeeLabel,
                    style: TextStyle(fontSize: 12, color: tokens.textSecondary),
                  ),
                  Text(
                    '${offer.estimatedCompensation.toStringAsFixed(2)} ${offer.currency}',
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: tokens.brandAccent,
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    strings.codToCollectLabel,
                    style: TextStyle(fontSize: 12, color: tokens.textSecondary),
                  ),
                  Text(
                    '${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency}',
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: tokens.brandAccentText,
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                ],
              ),
            ],
          ),
          SizedBox(height: tokens.space12),
          Divider(color: tokens.borderSubtle, height: 1),
          SizedBox(height: tokens.space12),
          Row(
            children: [
              Expanded(
                child: _SmallColumn(
                  label: strings.toPickupLabel,
                  value: '${offer.distanceToPickupKm.toStringAsFixed(1)} km',
                ),
              ),
              Expanded(
                child: _SmallColumn(
                  label: strings.totalRouteLabel,
                  value: offer.totalRouteKm != null
                      ? '${offer.totalRouteKm!.toStringAsFixed(1)} km'
                      : '${(offer.distanceToPickupKm + 1.5).toStringAsFixed(1)} km',
                ),
              ),
              Expanded(
                child: _SmallColumn(
                  label: strings.packagesLabel,
                  value: offer.estimatedWeightKg != null
                      ? '${offer.packageCount} • ${offer.estimatedWeightKg!.toStringAsFixed(1)} kg'
                      : '${offer.packageCount}',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _SmallColumn extends StatelessWidget {
  const _SmallColumn({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 12, color: tokens.textSecondary),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.w600,
            color: tokens.textPrimary,
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
      ],
    );
  }
}

class _RouteSequenceCard extends StatelessWidget {
  const _RouteSequenceCard({
    required this.strings,
    required this.offer,
    required this.isAr,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final stops = offer.effectivePickupStops;
    final totalStops = stops.length + 1;

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                strings.routeSequenceTitle(totalStops),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
              Text(
                stops.length > 1
                    ? strings.multiMerchantBadge
                    : strings.singleStopBadge,
                style: TextStyle(fontSize: 12, color: tokens.textSecondary),
              ),
            ],
          ),
          SizedBox(height: tokens.space16),
          for (var i = 0; i < stops.length; i++) ...[
            _StopTile(
              number: i + 1,
              badgeColor: tokens.brandAccent,
              badgeTextColor: tokens.onBrandAccent,
              tag: strings.pickupMerchantStop(i + 1),
              tagColor: tokens.brandAccentText,
              distance: stops[i].distanceKm != null
                  ? '${stops[i].distanceKm!.toStringAsFixed(1)} km'
                  : '',
              title: stops[i].storeName(isAr).isNotEmpty
                  ? stops[i].storeName(isAr)
                  : strings.pickupFromLabel,
              subtitle: stops[i].address ?? '-',
            ),
            SizedBox(height: tokens.space12),
          ],
          _StopTile(
            number: totalStops,
            badgeColor: tokens.success,
            badgeTextColor: tokens.onBrandAccent,
            tag: strings.dropoffCustomerLabel,
            tagColor: tokens.success,
            distance: '',
            title: offer.customerName?.isNotEmpty == true
                ? offer.customerName!
                : strings.deliverToLabel,
            subtitle:
                '${offer.dropoffAddress ?? '-'} • ${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency} COD',
          ),
        ],
      ),
    );
  }
}

class _StopTile extends StatelessWidget {
  const _StopTile({
    required this.number,
    required this.badgeColor,
    required this.badgeTextColor,
    required this.tag,
    required this.tagColor,
    required this.distance,
    required this.title,
    required this.subtitle,
  });

  final int number;
  final Color badgeColor;
  final Color badgeTextColor;
  final String tag;
  final Color tagColor;
  final String distance;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space12),
      decoration: BoxDecoration(
        color: tokens.surfaceSubtle,
        borderRadius: BorderRadius.circular(tokens.radiusSm),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 24,
            height: 24,
            decoration: BoxDecoration(
              color: badgeColor,
              shape: BoxShape.circle,
            ),
            alignment: Alignment.center,
            child: Text(
              '$number',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: badgeTextColor,
              ),
            ),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      tag,
                      style: TextStyle(fontSize: 12, color: tagColor),
                    ),
                    if (distance.isNotEmpty)
                      Text(
                        distance,
                        style: TextStyle(
                          fontSize: 12,
                          color: tokens.textSecondary,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 2),
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: tokens.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: TextStyle(fontSize: 12, color: tokens.textSecondary),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
