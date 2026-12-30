import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/inline_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../auth/providers/driver_auth_provider.dart';
import '../models/dispatch_models.dart';
import '../providers/dispatch_provider.dart';
import 'assignment_detail_screen.dart';

class DriverHomeTab extends ConsumerWidget {
  const DriverHomeTab({
    super.key,
    required this.strings,
    this.onOpenActiveDelivery,
    this.onOpenTrips,
  });

  final AppStrings strings;
  final VoidCallback? onOpenActiveDelivery;
  final VoidCallback? onOpenTrips;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final dashAsync = ref.watch(driverDashboardProvider);
    final offersAsync = ref.watch(driverOffersProvider);
    final actionState = ref.watch(dispatchActionProvider);

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(driverDashboardProvider);
        ref.invalidate(driverOffersProvider);
        final dash = await ref.read(driverDashboardProvider.future);
        ref.read(driverAuthProvider.notifier).setDriverProfile(dash.driver);
      },
      child: dashAsync.when(
        loading: () => ListView(
          padding: EdgeInsets.all(tokens.space16),
          children: [
            SizedBox(height: tokens.space24 * 2),
            Center(
              child: CircularProgressIndicator(color: tokens.brandAccent),
            ),
          ],
        ),
        error: (err, _) => ListView(
          padding: EdgeInsets.all(tokens.space16),
          children: [
            _ErrorBanner(
              message: err.toString(),
              retryLabel: strings.retry,
              onRetry: () => ref.invalidate(driverDashboardProvider),
            ),
          ],
        ),
        data: (dash) {
          final driver = dash.driver;
          final summary = dash.dailySummary;
          final isOnline = driver.availabilityStatus == 'online';
          final active = dash.activeAssignment ??
              ref.watch(activeDeliveryProvider).assignment;
          final offers = offersAsync.valueOrNull ?? const <DeliveryAssignmentOffer>[];
          final topOffer = offers.isNotEmpty ? offers.first : null;

          return ListView(
            padding: EdgeInsets.all(tokens.space16),
            children: [
              // Active Shift Banner
              _ShiftBannerCard(
                strings: strings,
                driverName: driver.localizedName(strings.isAr),
                isOnline: isOnline,
                canGoOnline: driver.canGoOnline,
                isSubmitting: actionState.isSubmitting,
                onToggle: () {
                  final next = isOnline ? 'offline' : 'online';
                  ref
                      .read(dispatchActionProvider.notifier)
                      .toggleAvailability(next);
                },
              ),

              if (!driver.canGoOnline) ...[
                SizedBox(height: tokens.space12),
                _OnboardingGateCard(
                  strings: strings,
                  statusText: strings.verificationPendingTitle,
                  onTap: () => context.push('/onboarding'),
                ),
              ],

              SizedBox(height: tokens.space16),

              // 3-Column Shift Summary Metrics
              IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(
                      child: _MetricCard(
                        label: strings.todayEgpLabel,
                        value: '${summary.earningsToday.toStringAsFixed(0)} EGP',
                        valueColor: tokens.textPrimary,
                      ),
                    ),
                    SizedBox(width: tokens.space8),
                    Expanded(
                      child: _MetricCard(
                        label: strings.tripsLabel,
                        value: strings.doneCount(summary.completedToday),
                        valueColor: tokens.textPrimary,
                      ),
                    ),
                    SizedBox(width: tokens.space8),
                    Expanded(
                      child: _MetricCard(
                        label: strings.codEgpLabel,
                        value: summary.cashHeld.toStringAsFixed(0),
                        valueColor: tokens.brandAccentText,
                      ),
                    ),
                  ],
                ),
              ),

              if (dash.pendingOffersCount > 0) ...[
                SizedBox(height: tokens.space12),
                Text(
                  strings.availableOffersCountText(dash.pendingOffersCount),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: tokens.brandAccentText,
                  ),
                ),
              ],

              SizedBox(height: tokens.space16),

              // Active Delivery Banner if driver already has an active trip
              if (active != null) ...[
                _ActiveTripBanner(
                  strings: strings,
                  offer: active,
                  onTap: onOpenActiveDelivery,
                ),
                SizedBox(height: tokens.space16),
              ],

              // Online Incoming Delivery Request OR Offline State Card
              if (isOnline && topOffer != null)
                _IncomingRequestCard(
                  strings: strings,
                  offer: topOffer,
                  isSubmitting: actionState.isSubmitting,
                  onOpenDetails: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => AssignmentDetailScreen(
                          assignmentId: topOffer.id,
                          seed: topOffer,
                        ),
                      ),
                    );
                  },
                  onDecline: () {
                    ref
                        .read(dispatchActionProvider.notifier)
                        .rejectOffer(topOffer.id);
                  },
                  onAccept: () async {
                    final accepted = await ref
                        .read(dispatchActionProvider.notifier)
                        .acceptOffer(topOffer.id);
                    if (accepted != null && context.mounted) {
                      onOpenActiveDelivery?.call();
                    }
                  },
                )
              else if (!isOnline)
                _OfflineStateCard(
                  strings: strings,
                  isSubmitting: actionState.isSubmitting,
                  onGoOnline: driver.canGoOnline
                      ? () => ref
                          .read(dispatchActionProvider.notifier)
                          .toggleAvailability('online')
                      : () => context.push('/onboarding'),
                )
              else
                _NoOffersCard(strings: strings),

              SizedBox(height: tokens.space16),

              // Recent Completed Trips
              _RecentTripsCard(
                strings: strings,
                completedCount: summary.completedToday,
                onViewAll: onOpenTrips,
              ),
            ],
          );
        },
      ),
    );
  }
}

class _ShiftBannerCard extends StatelessWidget {
  const _ShiftBannerCard({
    required this.strings,
    required this.driverName,
    required this.isOnline,
    required this.canGoOnline,
    required this.isSubmitting,
    required this.onToggle,
  });

  final AppStrings strings;
  final String driverName;
  final bool isOnline;
  final bool canGoOnline;
  final bool isSubmitting;
  final VoidCallback onToggle;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: tokens.surfaceSubtle,
              shape: BoxShape.circle,
              border: Border.all(color: tokens.borderSubtle),
            ),
            child: Icon(
              Icons.two_wheeler_rounded,
              size: 22,
              color: tokens.brandAccent,
            ),
          ),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  driverName,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: tokens.textPrimary,
                  ),
                ),
                SizedBox(height: tokens.space4),
                Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        color: isOnline ? tokens.success : tokens.textMuted,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        isOnline ? strings.onlineLabel : strings.offlineLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                          color: tokens.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          SizedBox(width: tokens.space8),
          ShaabyatiPressable(
            key: const ValueKey<String>('shift-toggle-btn'),
            enabled: canGoOnline && !isSubmitting,
            onPressed: onToggle,
            child: Container(
              padding: EdgeInsets.symmetric(
                horizontal: tokens.space12,
                vertical: tokens.space8,
              ),
              decoration: BoxDecoration(
                color: tokens.surfaceContainer,
                borderRadius: BorderRadius.circular(999),
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: isSubmitting
                  ? InlineLoader(color: tokens.textPrimary, size: 14)
                  : Text(
                      isOnline ? strings.goOfflineBtn : strings.goOnlineBtn,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: tokens.textPrimary,
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _OnboardingGateCard extends StatelessWidget {
  const _OnboardingGateCard({
    required this.strings,
    required this.statusText,
    required this.onTap,
  });

  final AppStrings strings;
  final String statusText;
  final VoidCallback onTap;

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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            statusText,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: tokens.brandAccentText,
            ),
          ),
          SizedBox(height: tokens.space12),
          ShaabyatiPressable(
            key: const ValueKey<String>('complete-onboarding-btn'),
            onPressed: onTap,
            child: Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(vertical: tokens.space12),
              decoration: BoxDecoration(
                color: tokens.brandAccent,
                borderRadius: BorderRadius.circular(tokens.radiusSm),
              ),
              alignment: Alignment.center,
              child: Text(
                strings.completeOnboardingAction,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: tokens.onBrandAccent,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _MetricCard extends StatelessWidget {
  const _MetricCard({
    required this.label,
    required this.value,
    required this.valueColor,
  });

  final String label;
  final String value;
  final Color valueColor;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      padding: EdgeInsets.all(tokens.space12),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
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
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: tokens.textSecondary,
            ),
          ),
          SizedBox(height: tokens.space4),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: valueColor,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _IncomingRequestCard extends StatefulWidget {
  const _IncomingRequestCard({
    required this.strings,
    required this.offer,
    required this.isSubmitting,
    required this.onOpenDetails,
    required this.onDecline,
    required this.onAccept,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final bool isSubmitting;
  final VoidCallback onOpenDetails;
  final VoidCallback onDecline;
  final VoidCallback onAccept;

  @override
  State<_IncomingRequestCard> createState() => _IncomingRequestCardState();
}

class _IncomingRequestCardState extends State<_IncomingRequestCard> {
  Timer? _timer;
  int _secondsLeft = 38;

  @override
  void initState() {
    super.initState();
    _syncExpiry();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      if (_secondsLeft > 0) {
        setState(() => _secondsLeft--);
      }
    });
  }

  void _syncExpiry() {
    final exp = widget.offer.expiresAt;
    if (exp == null) return;
    final parsed = DateTime.tryParse(exp);
    if (parsed != null) {
      final diff = parsed.difference(DateTime.now()).inSeconds;
      _secondsLeft = diff.clamp(0, 999);
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final offer = widget.offer;
    final mins = (_secondsLeft ~/ 60).toString().padLeft(2, '0');
    final secs = (_secondsLeft % 60).toString().padLeft(2, '0');
    final stops = offer.effectivePickupStops;
    final storeTitle = offer.storeName(widget.strings.isAr);

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.brandAccent.withValues(alpha: 0.5)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ShaabyatiPressable(
            key: ValueKey<String>('offer-card-${offer.id}'),
            onPressed: widget.onOpenDetails,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: tokens.space12,
                            vertical: tokens.space4,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.brandAccentSoft,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            widget.strings.newRequestBadge,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: tokens.brandAccentText,
                            ),
                          ),
                        ),
                        SizedBox(width: tokens.space8),
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: tokens.space8,
                            vertical: tokens.space4,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.surfaceSubtle,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: tokens.borderSubtle),
                          ),
                          child: Text(
                            '$mins:$secs',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: tokens.textPrimary,
                              fontFeatures: const [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                      ],
                    ),
                    Text(
                      '${offer.estimatedCompensation.toStringAsFixed(0)} ${offer.currency}',
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: tokens.brandAccent,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ],
                ),
                SizedBox(height: tokens.space12),

                // Distance, Duration & Package Metadata
                Container(
                  padding: EdgeInsets.all(tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceSubtle,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: _SmallMeta(
                          label: widget.strings.toPickupLabel,
                          value:
                              '${offer.distanceToPickupKm.toStringAsFixed(1)} km',
                        ),
                      ),
                      Expanded(
                        child: _SmallMeta(
                          label: widget.strings.totalRouteLabel,
                          value: offer.totalRouteKm != null
                              ? '${offer.totalRouteKm!.toStringAsFixed(1)} km'
                              : '${(offer.distanceToPickupKm + 1.5).toStringAsFixed(1)} km',
                        ),
                      ),
                      Expanded(
                        child: _SmallMeta(
                          label: widget.strings.loadLabel,
                          value: offer.estimatedWeightKg != null
                              ? '${offer.packageCount} • ${offer.estimatedWeightKg!.toStringAsFixed(1)} kg'
                              : '${offer.packageCount} pkgs',
                        ),
                      ),
                    ],
                  ),
                ),
                SizedBox(height: tokens.space12),

                // Pickup & Dropoff Route
                Container(
                  padding: EdgeInsets.all(tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceSubtle,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Container(
                            width: 10,
                            height: 10,
                            decoration: BoxDecoration(
                              color: tokens.brandAccent,
                              shape: BoxShape.circle,
                            ),
                          ),
                          SizedBox(width: tokens.space12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${widget.strings.pickupFromLabel} • ${stops.length}',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: tokens.textSecondary,
                                  ),
                                ),
                                Text(
                                  storeTitle.isNotEmpty
                                      ? storeTitle
                                      : (offer.pickupAddress ?? '-'),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w600,
                                    color: tokens.textPrimary,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      SizedBox(height: tokens.space12),
                      Row(
                        children: [
                          Container(
                            width: 10,
                            height: 10,
                            decoration: BoxDecoration(
                              color: tokens.success,
                              borderRadius: BorderRadius.circular(2),
                            ),
                          ),
                          SizedBox(width: tokens.space12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${widget.strings.deliverToLabel} • ${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency} COD',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: tokens.brandAccentText,
                                  ),
                                ),
                                Text(
                                  offer.dropoffAddress ?? '-',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w600,
                                    color: tokens.textPrimary,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),

                if (offer.notes != null && offer.notes!.isNotEmpty) ...[
                  SizedBox(height: tokens.space12),
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: tokens.space12,
                      vertical: tokens.space8,
                    ),
                    decoration: BoxDecoration(
                      color: tokens.surfaceContainer.withValues(alpha: 0.6),
                      borderRadius: BorderRadius.circular(tokens.radiusSm),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.warning_amber_rounded,
                          size: 18,
                          color: tokens.brandAccentText,
                        ),
                        SizedBox(width: tokens.space8),
                        Expanded(
                          child: Text(
                            offer.notes!,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                              color: tokens.textPrimary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),

          SizedBox(height: tokens.space16),

          // Primary & Secondary Actions
          Row(
            children: [
              Expanded(
                flex: 1,
                child: ShaabyatiPressable(
                  key: const ValueKey<String>('home-decline-btn'),
                  enabled: !widget.isSubmitting,
                  onPressed: widget.onDecline,
                  child: Container(
                    padding: EdgeInsets.symmetric(vertical: tokens.space12),
                    decoration: BoxDecoration(
                      color: tokens.surfaceContainer,
                      borderRadius: BorderRadius.circular(tokens.radiusSm),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    alignment: Alignment.center,
                    child: widget.isSubmitting
                        ? InlineLoader(color: tokens.textPrimary)
                        : Text(
                            widget.strings.rejectAssignmentBtn,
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
                  key: const ValueKey<String>('home-accept-btn'),
                  enabled: !widget.isSubmitting,
                  onPressed: widget.onAccept,
                  child: Container(
                    padding: EdgeInsets.symmetric(vertical: tokens.space12),
                    decoration: BoxDecoration(
                      color: tokens.brandAccent,
                      borderRadius: BorderRadius.circular(tokens.radiusSm),
                    ),
                    child: widget.isSubmitting
                        ? Center(
                            child: InlineLoader(color: tokens.onBrandAccent),
                          )
                        : Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                widget.strings.acceptAssignmentBtn,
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
        ],
      ),
    );
  }
}

class _SmallMeta extends StatelessWidget {
  const _SmallMeta({required this.label, required this.value});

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
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(fontSize: 11, color: tokens.textSecondary),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: tokens.textPrimary,
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
      ],
    );
  }
}

class _OfflineStateCard extends StatelessWidget {
  const _OfflineStateCard({
    required this.strings,
    required this.isSubmitting,
    required this.onGoOnline,
  });

  final AppStrings strings;
  final bool isSubmitting;
  final VoidCallback onGoOnline;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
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
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: tokens.surfaceContainer,
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.bedtime_outlined,
                  size: 22,
                  color: tokens.textSecondary,
                ),
              ),
              SizedBox(width: tokens.space12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      strings.offlineBannerTitle,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: tokens.textPrimary,
                      ),
                    ),
                    Text(
                      strings.offlineBannerSubtitle,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        color: tokens.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: tokens.space12),
          ShaabyatiPressable(
            key: const ValueKey<String>('go-online-now-btn'),
            enabled: !isSubmitting,
            onPressed: onGoOnline,
            child: Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(vertical: tokens.space12),
              decoration: BoxDecoration(
                color: tokens.brandAccent,
                borderRadius: BorderRadius.circular(tokens.radiusSm),
              ),
              alignment: Alignment.center,
              child: isSubmitting
                  ? InlineLoader(color: tokens.onBrandAccent)
                  : Text(
                      strings.goOnlineNowBtn,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: tokens.onBrandAccent,
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _NoOffersCard extends StatelessWidget {
  const _NoOffersCard({required this.strings});

  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        children: [
          Icon(Icons.radar_rounded, color: tokens.brandAccent, size: 28),
          SizedBox(width: tokens.space12),
          Expanded(
            child: Text(
              strings.noOffersFound,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: tokens.textSecondary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _ActiveTripBanner extends StatelessWidget {
  const _ActiveTripBanner({
    required this.strings,
    required this.offer,
    this.onTap,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return ShaabyatiPressable(
      key: const ValueKey<String>('open-active-trip-banner'),
      onPressed: onTap,
      child: Container(
        padding: EdgeInsets.all(tokens.space12),
        decoration: BoxDecoration(
          color: tokens.surfaceSubtle,
          borderRadius: BorderRadius.circular(tokens.radiusSm),
          border: Border.all(color: tokens.success.withValues(alpha: 0.45)),
        ),
        child: Row(
          children: [
            Icon(Icons.check_circle_rounded, color: tokens.success, size: 20),
            SizedBox(width: tokens.space8),
            Expanded(
              child: Text(
                strings.openActiveDeliveryBanner,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
            ),
            Icon(
              Icons.chevron_right_rounded,
              color: tokens.brandAccent,
            ),
          ],
        ),
      ),
    );
  }
}

class _RecentTripsCard extends StatelessWidget {
  const _RecentTripsCard({
    required this.strings,
    required this.completedCount,
    this.onViewAll,
  });

  final AppStrings strings;
  final int completedCount;
  final VoidCallback? onViewAll;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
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
                strings.recentTripsTitle,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
              ShaabyatiPressable(
                key: const ValueKey<String>('recent-trips-view-all'),
                onPressed: onViewAll,
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Text(
                    strings.viewAllLabel,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: tokens.brandAccent,
                    ),
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: tokens.space8),
          Text(
            strings.doneCount(completedCount),
            style: TextStyle(
              fontSize: 13,
              color: tokens.textSecondary,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({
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
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.error.withValues(alpha: 0.5)),
      ),
      child: Column(
        children: [
          Text(message, style: TextStyle(color: tokens.error)),
          SizedBox(height: tokens.space12),
          ShaabyatiPressable(
            onPressed: onRetry,
            child: Container(
              padding: EdgeInsets.symmetric(
                horizontal: tokens.space16,
                vertical: tokens.space8,
              ),
              decoration: BoxDecoration(
                color: tokens.brandAccent,
                borderRadius: BorderRadius.circular(tokens.radiusSm),
              ),
              child: Text(
                retryLabel,
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color: tokens.onBrandAccent,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
