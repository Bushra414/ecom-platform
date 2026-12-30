import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../dispatch/models/dispatch_models.dart';
import '../../dispatch/providers/dispatch_provider.dart'
    hide activeDeliveryProvider;
import '../providers/active_delivery_provider.dart';

class ActiveDeliveryScreen extends ConsumerStatefulWidget {
  const ActiveDeliveryScreen({
    super.key,
    required this.assignmentId,
    this.seed,
  });

  final String assignmentId;
  final DeliveryAssignmentOffer? seed;

  @override
  ConsumerState<ActiveDeliveryScreen> createState() =>
      _ActiveDeliveryScreenState();
}

class _ActiveDeliveryScreenState extends ConsumerState<ActiveDeliveryScreen> {
  bool _busy = false;
  String? _selectedStopId;

  Future<void> _launchMaps(double? lat, double? lng) async {
    if (lat == null || lng == null) return;
    final uri = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=$lat,$lng&travelmode=driving',
    );
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  Future<void> _launchMultiStopRoute(
    List<PickupStop> orderedPendingStops,
    double? dropLat,
    double? dropLng,
  ) async {
    final coordStops =
        orderedPendingStops.where((s) => s.hasCoordinates).toList();
    if (coordStops.isEmpty) return;

    final hasDrop = dropLat != null && dropLng != null;
    if (coordStops.length == 1 && !hasDrop) {
      await _launchMaps(coordStops.first.lat, coordStops.first.lng);
      return;
    }

    final dest = hasDrop
        ? '$dropLat,$dropLng'
        : '${coordStops.last.lat},${coordStops.last.lng}';
    final waypointStops = hasDrop
        ? coordStops
        : coordStops.sublist(0, coordStops.length - 1);

    final params = <String, String>{
      'api': '1',
      'destination': dest,
      'travelmode': 'driving',
      if (waypointStops.isNotEmpty)
        'waypoints': waypointStops.map((s) => '${s.lat},${s.lng}').join('|'),
    };
    final uri = Uri.https('www.google.com', '/maps/dir/', params);
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  PickupStop? _resolveSelectedStop(List<PickupStop> stops) {
    if (stops.isEmpty) return null;
    if (_selectedStopId != null) {
      for (final s in stops) {
        if (s.id == _selectedStopId && !s.isCollected) {
          return s;
        }
      }
    }
    for (final s in stops) {
      if (!s.isCollected) return s;
    }
    return stops.first;
  }

  List<PickupStop> _orderedPendingStops(
    List<PickupStop> stops,
    PickupStop? selected,
  ) {
    final pending = stops.where((s) => !s.isCollected).toList();
    if (selected == null || pending.length <= 1) return pending;
    return [
      selected,
      ...pending.where((s) => s.id != selected.id),
    ];
  }

  Future<void> _callPhone(String? phone) async {
    if (phone == null || phone.isEmpty) return;
    await launchUrl(Uri.parse('tel:$phone'));
  }

  Future<void> _runAction(Future<DeliveryAssignmentOffer> Function() fn) async {
    setState(() => _busy = true);
    try {
      await fn();
      ref.invalidate(activeDeliveryProvider);
      ref.invalidate(assignmentDetailProvider(widget.assignmentId));
      ref.invalidate(driverDashboardProvider);
      ref.invalidate(deliveryHistoryProvider);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: AppColors.error, content: Text('$e')),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _showCodeDialog({
    required AppStrings strings,
    required String title,
    required String label,
    required Future<DeliveryAssignmentOffer> Function(String code) onSubmit,
  }) async {
    final otpCtrl = TextEditingController();
    final ok = await showDialog<String>(
      context: context,
      builder: (dCtx) => AlertDialog(
        backgroundColor: dCtx.tokens.surfaceElevated,
        title: Text(title),
        content: TextField(
          controller: otpCtrl,
          keyboardType: TextInputType.number,
          maxLength: 6,
          decoration: InputDecoration(
            labelText: label,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dCtx).pop(),
            child: Text(strings.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dCtx).pop(otpCtrl.text.trim()),
            child: Text(strings.verifyBtn),
          ),
        ],
      ),
    );
    otpCtrl.dispose();
    if (ok != null && ok.length == 6) {
      await _runAction(() => onSubmit(ok));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final asyncDetail = ref.watch(assignmentDetailProvider(widget.assignmentId));
    final activeState = ref.watch(activeDeliveryProvider).valueOrNull;

    final offer = asyncDetail.valueOrNull ?? widget.seed;
    final stops = offer?.effectivePickupStops ?? const <PickupStop>[];
    final selectedStop = _resolveSelectedStop(stops);
    final collectedCount = stops.where((s) => s.isCollected).length;
    final pendingStops = _orderedPendingStops(stops, selectedStop);
    final canVerifyPickup = offer != null &&
        (offer.status == 'accepted' || offer.status == 'arrived_pickup');
    final hasMultiStopCoords =
        pendingStops.where((s) => s.hasCoordinates).length > 1;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.activeDeliveryTitle)),
      body: offer == null
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                if (activeState?.fromCache == true)
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    color: AppColors.warning.withValues(alpha: 0.16),
                    child: Text(
                      strings.offlineCacheNotice,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppColors.warning,
                      ),
                    ),
                  ),
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: () => ref.refresh(
                      assignmentDetailProvider(widget.assignmentId).future,
                    ),
                    child: ListView(
                      padding: EdgeInsets.all(tokens.space16),
                      children: [
                        if (offer.status == 'delivered')
                          _CompletionCard(offer: offer, strings: strings)
                        else
                          _StageProgressCard(
                            status: offer.status,
                            isAr: isAr,
                          ),
                        SizedBox(height: tokens.space16),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              strings.pickupVerificationTitle,
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: tokens.textPrimary,
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: collectedCount == stops.length
                                    ? AppColors.success.withValues(alpha: 0.16)
                                    : AppColors.accent.withValues(alpha: 0.16),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                strings.pickedUpProgress(
                                  collectedCount,
                                  stops.length,
                                ),
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: collectedCount == stops.length
                                      ? AppColors.success
                                      : AppColors.accent,
                                ),
                              ),
                            ),
                          ],
                        ),
                        if (pendingStops.length > 1) ...[
                          const SizedBox(height: 6),
                          Text(
                            strings.chooseStartingPickupHint,
                            style: TextStyle(
                              fontSize: 12,
                              color: tokens.textSecondary,
                            ),
                          ),
                        ],
                        SizedBox(height: tokens.space8),
                        ...stops.map(
                          (stop) => Padding(
                            padding: EdgeInsets.only(bottom: tokens.space12),
                            child: _PickupStopCard(
                              stop: stop,
                              isAr: isAr,
                              strings: strings,
                              isSelected: selectedStop?.id == stop.id &&
                                  !stop.isCollected,
                              canVerify: canVerifyPickup && !stop.isCollected,
                              onSelect: stop.isCollected
                                  ? null
                                  : () => setState(
                                        () => _selectedStopId = stop.id,
                                      ),
                              onNavigate: stop.hasCoordinates
                                  ? () {
                                      if (!stop.isCollected) {
                                        setState(
                                          () => _selectedStopId = stop.id,
                                        );
                                      }
                                      _launchMaps(stop.lat, stop.lng);
                                    }
                                  : null,
                              onCall: stop.phone != null &&
                                      stop.phone!.isNotEmpty
                                  ? () => _callPhone(stop.phone)
                                  : null,
                              onVerify: (canVerifyPickup && !stop.isCollected)
                                  ? () {
                                      setState(() => _selectedStopId = stop.id);
                                      final repo = ref.read(
                                        activeDeliveryRepositoryProvider,
                                      );
                                      final useStopId =
                                          offer.pickupStops.isNotEmpty
                                              ? stop.id
                                              : null;
                                      _showCodeDialog(
                                        strings: strings,
                                        title:
                                            '${strings.merchantPickupCodeTitle} — ${stop.storeName(isAr)}',
                                        label: strings.merchantPickupCodeLabel,
                                        onSubmit: (code) =>
                                            repo.confirmCollection(
                                          offer.id,
                                          pickupCode: code,
                                          stopId: useStopId,
                                        ),
                                      );
                                    }
                                  : null,
                            ),
                          ),
                        ),
                        if (hasMultiStopCoords) ...[
                          OutlinedButton.icon(
                            onPressed: () => _launchMultiStopRoute(
                              pendingStops,
                              offer.dropoffLat,
                              offer.dropoffLng,
                            ),
                            icon: const Icon(Icons.alt_route_rounded, size: 18),
                            label: Text(strings.openFullRouteBtn),
                          ),
                          SizedBox(height: tokens.space12),
                        ],
                        _LocationCard(
                          title: strings.deliverToLabel,
                          name: offer.customerName ?? '',
                          address: offer.dropoffAddress ?? '',
                          phone: offer.customerPhone,
                          onNavigate: offer.dropoffLat != null
                              ? () => _launchMaps(
                                    offer.dropoffLat,
                                    offer.dropoffLng,
                                  )
                              : null,
                          onCall: offer.customerPhone != null
                              ? () => _callPhone(offer.customerPhone)
                              : null,
                          navLabel: strings.openGoogleMapsBtn,
                        ),
                        if (offer.cashToCollect > 0) ...[
                          SizedBox(height: tokens.space12),
                          Container(
                            padding: EdgeInsets.all(tokens.space16),
                            decoration: BoxDecoration(
                              color: AppColors.warning.withValues(alpha: 0.12),
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusLg),
                              border: Border.all(
                                color: AppColors.warning.withValues(alpha: 0.4),
                              ),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  strings.codCollectLabel,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                Text(
                                  '${offer.cashToCollect.toStringAsFixed(2)} ${offer.currency}',
                                  style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w800,
                                    color: AppColors.warning,
                                    fontFeatures: [
                                      FontFeature.tabularFigures()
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
                ),
                if (offer.status != 'delivered' && offer.status != 'cancelled')
                  SafeArea(
                    child: Padding(
                      padding: EdgeInsets.all(tokens.space16),
                      child: SizedBox(
                        width: double.infinity,
                        child: _buildPrimaryAction(
                          offer,
                          strings,
                          isAr,
                          selectedStop,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
    );
  }

  Widget _buildPrimaryAction(
    DeliveryAssignmentOffer offer,
    AppStrings strings,
    bool isAr,
    PickupStop? selectedStop,
  ) {
    final repo = ref.read(activeDeliveryRepositoryProvider);
    final useStopId =
        offer.pickupStops.isNotEmpty ? selectedStop?.id : null;
    final selectedName = selectedStop?.storeName(isAr) ?? '';

    final (String label, VoidCallback? onTap) = switch (offer.status) {
      'accepted' => (
          selectedStop != null && offer.pickupStops.length > 1
              ? strings.confirmCollectionForStopBtn(selectedName)
              : strings.arrivePickupBtn,
          selectedStop != null && offer.pickupStops.length > 1
              ? () => _showCodeDialog(
                    strings: strings,
                    title:
                        '${strings.merchantPickupCodeTitle} — $selectedName',
                    label: strings.merchantPickupCodeLabel,
                    onSubmit: (code) => repo.confirmCollection(
                      offer.id,
                      pickupCode: code,
                      stopId: useStopId,
                    ),
                  )
              : () => _runAction(() => repo.arrivePickup(offer.id)),
        ),
      'arrived_pickup' => (
          selectedName.isNotEmpty && offer.pickupStops.length > 1
              ? strings.confirmCollectionForStopBtn(selectedName)
              : strings.confirmCollectionBtn,
          () => _showCodeDialog(
                strings: strings,
                title: selectedName.isNotEmpty
                    ? '${strings.merchantPickupCodeTitle} — $selectedName'
                    : strings.merchantPickupCodeTitle,
                label: strings.merchantPickupCodeLabel,
                onSubmit: (code) => repo.confirmCollection(
                  offer.id,
                  pickupCode: code,
                  stopId: useStopId,
                ),
              )
        ),
      'collected' => (
          strings.startDeliveryBtn,
          () => _runAction(() => repo.startDelivery(offer.id))
        ),
      'in_transit' => (
          strings.arriveDestBtn,
          () => _runAction(() => repo.arriveDestination(offer.id))
        ),
      'arrived_destination' => (
          strings.verifyHandoverOtpBtn,
          () => _showCodeDialog(
                strings: strings,
                title: strings.verifyHandoverOtpBtn,
                label: strings.otpCodeLabel,
                onSubmit: (code) => repo.verifyHandover(
                  offer.id,
                  otp: code,
                ),
              )
        ),
      _ => (strings.retry, null),
    };

    return FilledButton(
      onPressed: _busy ? null : onTap,
      child: _busy
          ? const SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          : Text(label),
    );
  }
}

class _StageProgressCard extends StatelessWidget {
  const _StageProgressCard({required this.status, required this.isAr});

  final String status;
  final bool isAr;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final stages = [
      ('accepted', isAr ? 'تم القبول' : 'Accepted'),
      ('arrived_pickup', isAr ? 'في المتجر' : 'At Pickup'),
      ('collected', isAr ? 'تم الاستلام' : 'Collected'),
      ('in_transit', isAr ? 'في الطريق' : 'In Transit'),
      ('arrived_destination', isAr ? 'عند العميل' : 'At Customer'),
    ];
    final currentIdx = stages.indexWhere((s) => s.$1 == status);

    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Row(
        children: stages.asMap().entries.map((entry) {
          final done = currentIdx >= entry.key;
          return Expanded(
            child: Column(
              children: [
                CircleAvatar(
                  radius: 12,
                  backgroundColor: done ? AppColors.accent : tokens.surfaceSubtle,
                  child: Icon(
                    done ? Icons.check : Icons.circle,
                    size: 12,
                    color: done ? AppColors.primary : tokens.textMuted,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  entry.value.$2,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: done ? FontWeight.w700 : FontWeight.w500,
                    color: done ? tokens.textPrimary : tokens.textMuted,
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _CompletionCard extends StatelessWidget {
  const _CompletionCard({required this.offer, required this.strings});

  final DeliveryAssignmentOffer offer;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.success.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.success.withValues(alpha: 0.4)),
      ),
      child: Column(
        children: [
          const Icon(Icons.check_circle_rounded, size: 48, color: AppColors.success),
          const SizedBox(height: 10),
          Text(
            strings.deliveryCompletedTitle,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AppColors.success,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            '${strings.fixedRateLabel}: ${offer.estimatedCompensation.toStringAsFixed(2)} ${offer.currency}',
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}

class _LocationCard extends StatelessWidget {
  const _LocationCard({
    required this.title,
    required this.name,
    required this.address,
    this.phone,
    this.onNavigate,
    this.onCall,
    required this.navLabel,
  });

  final String title;
  final String name;
  final String address;
  final String? phone;
  final VoidCallback? onNavigate;
  final VoidCallback? onCall;
  final String navLabel;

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
          Text(title, style: TextStyle(fontSize: 12, color: tokens.textMuted)),
          const SizedBox(height: 4),
          if (name.isNotEmpty)
            Text(
              name,
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: tokens.textPrimary,
              ),
            ),
          if (address.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(address, style: TextStyle(color: tokens.textSecondary)),
          ],
          if (onNavigate != null || onCall != null) ...[
            const SizedBox(height: 10),
            Row(
              children: [
                if (onNavigate != null)
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: onNavigate,
                      icon: const Icon(Icons.directions_rounded, size: 18),
                      label: Text(navLabel),
                    ),
                  ),
                if (onNavigate != null && onCall != null)
                  const SizedBox(width: 8),
                if (onCall != null)
                  IconButton.filledTonal(
                    onPressed: onCall,
                    icon: const Icon(Icons.call_rounded),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _PickupStopCard extends StatelessWidget {
  const _PickupStopCard({
    required this.stop,
    required this.isAr,
    required this.strings,
    required this.isSelected,
    required this.canVerify,
    this.onSelect,
    this.onNavigate,
    this.onCall,
    this.onVerify,
  });

  final PickupStop stop;
  final bool isAr;
  final AppStrings strings;
  final bool isSelected;
  final bool canVerify;
  final VoidCallback? onSelect;
  final VoidCallback? onNavigate;
  final VoidCallback? onCall;
  final VoidCallback? onVerify;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final collected = stop.isCollected;
    final borderColor = collected
        ? AppColors.success.withValues(alpha: 0.45)
        : isSelected
            ? AppColors.accent
            : tokens.borderSubtle;
    final badgeBg = collected
        ? AppColors.success.withValues(alpha: 0.16)
        : isSelected
            ? AppColors.accent.withValues(alpha: 0.18)
            : tokens.surfaceSubtle;
    final badgeColor = collected
        ? AppColors.success
        : isSelected
            ? AppColors.accent
            : tokens.textMuted;
    final badgeLabel = collected
        ? strings.collectedBadge
        : isSelected
            ? strings.selectedStopBadge
            : strings.pendingBadge;

    return Material(
      color: tokens.surfaceElevated,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      child: InkWell(
        onTap: onSelect,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        child: Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(tokens.radiusLg),
            border: Border.all(
              color: borderColor,
              width: isSelected && !collected ? 1.8 : 1.0,
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  CircleAvatar(
                    radius: 14,
                    backgroundColor: badgeBg,
                    child: collected
                        ? const Icon(
                            Icons.check_rounded,
                            size: 16,
                            color: AppColors.success,
                          )
                        : Text(
                            '${stop.stopOrder}',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              color: badgeColor,
                            ),
                          ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          stop.storeName(isAr),
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            color: tokens.textPrimary,
                          ),
                        ),
                        Text(
                          [
                            if (stop.suborderNumber != null)
                              '#${stop.suborderNumber}',
                            strings.itemsCountLabel(stop.packageCount),
                          ].join(' • '),
                          style: TextStyle(
                            fontSize: 11,
                            color: tokens.textMuted,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: badgeBg,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      badgeLabel,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: badgeColor,
                      ),
                    ),
                  ),
                ],
              ),
              if (stop.address != null && stop.address!.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(
                  stop.address!,
                  style: TextStyle(
                    fontSize: 13,
                    color: tokens.textSecondary,
                  ),
                ),
              ],
              if (stop.notes != null && stop.notes!.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text(
                  stop.notes!,
                  style: TextStyle(
                    fontSize: 12,
                    fontStyle: FontStyle.italic,
                    color: tokens.textMuted,
                  ),
                ),
              ],
              if (onNavigate != null || onCall != null || onVerify != null) ...[
                const SizedBox(height: 12),
                Row(
                  children: [
                    if (onNavigate != null)
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: onNavigate,
                          icon: const Icon(Icons.directions_rounded, size: 18),
                          label: Text(
                            strings.openGoogleMapsBtn,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ),
                    if (onNavigate != null && canVerify && onVerify != null)
                      const SizedBox(width: 8),
                    if (canVerify && onVerify != null)
                      FilledButton.tonalIcon(
                        onPressed: onVerify,
                        icon: const Icon(Icons.pin_rounded, size: 18),
                        label: Text(strings.enterCodeShortBtn),
                      ),
                    if (onCall != null) ...[
                      const SizedBox(width: 6),
                      IconButton.filledTonal(
                        onPressed: onCall,
                        icon: const Icon(Icons.call_rounded, size: 18),
                      ),
                    ],
                  ],
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
