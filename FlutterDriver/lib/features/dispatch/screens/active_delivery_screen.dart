import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/inline_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../active_delivery/providers/active_delivery_provider.dart'
    hide activeDeliveryProvider;
import '../models/dispatch_models.dart';
import '../providers/dispatch_provider.dart';

class ActiveDeliveryScreen extends ConsumerStatefulWidget {
  const ActiveDeliveryScreen({
    super.key,
    required this.strings,
    this.onBackToHome,
  });

  final AppStrings strings;
  final VoidCallback? onBackToHome;

  @override
  ConsumerState<ActiveDeliveryScreen> createState() =>
      _ActiveDeliveryScreenState();
}

class _ActiveDeliveryScreenState extends ConsumerState<ActiveDeliveryScreen> {
  final List<TextEditingController> _otpControllers =
      List.generate(6, (_) => TextEditingController());
  final List<FocusNode> _otpFocusNodes = List.generate(6, (_) => FocusNode());
  bool _submitting = false;
  String? _lastOfferId;
  String? _selectedStopId;

  String _extractErrorMessage(Object e) {
    if (e is DioException) {
      final data = e.response?.data;
      if (data is Map) {
        final errors = data['errors'];
        if (errors is Map && errors.isNotEmpty) {
          final first = errors.values.first;
          if (first is List && first.isNotEmpty) {
            return first.first.toString();
          }
          if (first != null) return first.toString();
        }
        final msg = data['message']?.toString();
        if (msg != null && msg.isNotEmpty) return msg;
      }
    }
    return e.toString();
  }

  Future<void> _launchMaps(double? lat, double? lng) async {
    if (lat == null || lng == null) return;
    final uri = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=$lat,$lng&travelmode=driving',
    );
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  Future<void> _launchFullRoute(
    List<PickupStop> stops,
    Set<String> collectedStopIds,
    PickupStop selectedStop,
    double? dropLat,
    double? dropLng,
  ) async {
    final pending = stops
        .where((s) => !collectedStopIds.contains(s.id) && s.hasCoordinates)
        .toList();
    if (pending.isEmpty) return;
    final ordered = [
      if (!collectedStopIds.contains(selectedStop.id) &&
          selectedStop.hasCoordinates)
        selectedStop,
      ...pending.where((s) => s.id != selectedStop.id),
    ];
    final hasDrop = dropLat != null && dropLng != null;
    if (ordered.length == 1 && !hasDrop) {
      await _launchMaps(ordered.first.lat, ordered.first.lng);
      return;
    }
    final dest = hasDrop
        ? '$dropLat,$dropLng'
        : '${ordered.last.lat},${ordered.last.lng}';
    final waypoints = hasDrop ? ordered : ordered.sublist(0, ordered.length - 1);
    final uri = Uri.https('www.google.com', '/maps/dir/', <String, String>{
      'api': '1',
      'destination': dest,
      'travelmode': 'driving',
      if (waypoints.isNotEmpty)
        'waypoints': waypoints.map((s) => '${s.lat},${s.lng}').join('|'),
    });
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  void dispose() {
    for (final c in _otpControllers) {
      c.dispose();
    }
    for (final f in _otpFocusNodes) {
      f.dispose();
    }
    super.dispose();
  }

  void _syncOtp() {
    final code = _otpControllers.map((c) => c.text).join();
    ref.read(activeDeliveryProvider.notifier).setOtpCode(code);
  }

  Future<void> _pickPhotoProof() async {
    final picker = ImagePicker();
    final image = await picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 80,
    );
    if (image != null && mounted) {
      ref.read(activeDeliveryProvider.notifier).setPhotoProof(image.path);
    }
  }

  Future<void> _confirmStopWithHandoffCode(
    DeliveryAssignmentOffer offer,
    String stopId,
    AppStrings strings,
  ) async {
    if (_submitting) return;
    var codeText = '';
    final code = await showDialog<String>(
      context: context,
      builder: (dCtx) => AlertDialog(
        backgroundColor: dCtx.tokens.surfaceElevated,
        title: Text(strings.merchantPickupCodeTitle),
        content: TextField(
          key: const ValueKey<String>('merchant-pickup-code-field'),
          keyboardType: TextInputType.number,
          maxLength: 6,
          inputFormatters: [FilteringTextInputFormatter.digitsOnly],
          onChanged: (v) => codeText = v,
          decoration: InputDecoration(
            labelText: strings.merchantPickupCodeLabel,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dCtx).pop(),
            child: Text(strings.cancel),
          ),
          FilledButton(
            key: const ValueKey<String>('merchant-pickup-code-submit'),
            onPressed: () => Navigator.of(dCtx).pop(codeText.trim()),
            child: Text(strings.verifyBtn),
          ),
        ],
      ),
    );
    if (code == null || code.length != 6 || !mounted) return;

    setState(() => _submitting = true);
    try {
      final repo = ref.read(activeDeliveryRepositoryProvider);
      final updated = await repo.confirmCollection(
        offer.id,
        pickupCode: code,
        stopId: stopId,
      );
      if (updated.status == 'collected') {
        await repo.startDelivery(offer.id);
      }
      if (!mounted) return;
      ref.read(activeDeliveryProvider.notifier).confirmStopPickup(stopId);
      ref.invalidate(driverDashboardProvider);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.error,
            content: Text(_extractErrorMessage(e)),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _completeWithCustomerOtp(
    DeliveryAssignmentOffer offer,
    ActiveDeliveryState activeState,
  ) async {
    if (_submitting) return;
    setState(() => _submitting = true);
    try {
      final repo = ref.read(activeDeliveryRepositoryProvider);
      await repo.verifyHandover(offer.id, otp: activeState.otpCode.trim());
      if (!mounted) return;
      ref.read(activeDeliveryProvider.notifier).completeDelivery();
      ref.invalidate(driverDashboardProvider);
      ref.invalidate(driverOffersProvider);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.error,
            content: Text(_extractErrorMessage(e)),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final strings = widget.strings;
    final dashAsync = ref.watch(driverDashboardProvider);
    final dashAssignment = dashAsync.valueOrNull?.activeAssignment;
    final activeState = ref.watch(activeDeliveryProvider);

    if (activeState.assignment == null && dashAssignment != null) {
      Future.microtask(() {
        if (mounted) {
          ref.read(activeDeliveryProvider.notifier).loadAssignment(dashAssignment);
        }
      });
    }

    final offer = activeState.assignment ?? dashAssignment;
    if (offer != null && offer.id != _lastOfferId) {
      _lastOfferId = offer.id;
      for (final c in _otpControllers) {
        c.clear();
      }
    } else if (offer == null && _lastOfferId != null) {
      _lastOfferId = null;
      for (final c in _otpControllers) {
        c.clear();
      }
    }
    if (offer == null) {
      if (dashAsync.isLoading) {
        return Center(
          child: CircularProgressIndicator(color: tokens.brandAccent),
        );
      }
      return _EmptyActiveDelivery(
        strings: strings,
        onBackToHome: widget.onBackToHome,
      );
    }

    final stops = offer.effectivePickupStops;
    final stage = activeState.stageIndex;

    return ListView(
      padding: EdgeInsets.all(tokens.space16),
      children: [
        // Active Order Header & Stage Switcher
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
                    '#${offer.suborderNumber ?? offer.id}',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: tokens.brandAccentText,
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                ),
                SizedBox(width: tokens.space8),
                Text(
                  '${offer.estimatedCompensation.toStringAsFixed(0)} ${offer.currency}',
                  style: TextStyle(
                    fontSize: 12,
                    color: tokens.textSecondary,
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ],
            ),
            Text(
              '${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency} COD',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: tokens.brandAccentText,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ],
        ),
        SizedBox(height: tokens.space8),

        // 3-Stage Interactive Switcher
        Container(
          padding: EdgeInsets.all(tokens.space4),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusSm),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Row(
            children: [
              _StageTabButton(
                key: const ValueKey<String>('stage-tab-pickups'),
                label: strings.stagePickups(stops.length),
                selected: stage == 0,
                enabled: true,
                onTap: () =>
                    ref.read(activeDeliveryProvider.notifier).setStage(0),
              ),
              _StageTabButton(
                key: const ValueKey<String>('stage-tab-dropoff'),
                label: strings.stageDropoffCod,
                selected: stage == 1,
                enabled: activeState.canOpenDropoffStage,
                onTap: () =>
                    ref.read(activeDeliveryProvider.notifier).setStage(1),
              ),
              _StageTabButton(
                key: const ValueKey<String>('stage-tab-completed'),
                label: strings.stageCompleted,
                selected: stage == 2,
                enabled: activeState.canOpenCompletedStage,
                onTap: () =>
                    ref.read(activeDeliveryProvider.notifier).setStage(2),
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space16),

        if (stage == 0)
          _StagePickupsPanel(
            strings: strings,
            offer: offer,
            stops: stops,
            collectedStopIds: activeState.collectedStopIds,
            selectedStopId: _selectedStopId,
            isSubmitting: _submitting,
            onSelectStop: (stopId) => setState(() => _selectedStopId = stopId),
            onNavigateStop: (stop) => _launchMaps(stop.lat, stop.lng),
            onNavigateFullRoute: (selectedStop) => _launchFullRoute(
              stops,
              activeState.collectedStopIds,
              selectedStop,
              offer.dropoffLat,
              offer.dropoffLng,
            ),
            onConfirmStop: (stopId) {
              setState(() => _selectedStopId = stopId);
              _confirmStopWithHandoffCode(offer, stopId, strings);
            },
          )
        else if (stage == 1)
          _StageDropoffPanel(
            strings: strings,
            offer: offer,
            activeState: activeState,
            isSubmitting: _submitting,
            otpControllers: _otpControllers,
            otpFocusNodes: _otpFocusNodes,
            onOtpChanged: _syncOtp,
            onCodChanged: (val) {
              ref.read(activeDeliveryProvider.notifier).setCodConfirmed(val);
            },
            onPickPhoto: _pickPhotoProof,
            onComplete: () {
              _completeWithCustomerOtp(offer, activeState);
            },
          )
        else
          _StageCompletedPanel(
            strings: strings,
            offer: offer,
            elapsedMinutes: activeState.elapsedMinutes,
            onBackToHome: () {
              for (final c in _otpControllers) {
                c.clear();
              }
              _lastOfferId = null;
              ref.read(activeDeliveryProvider.notifier).clearCompleted();
              widget.onBackToHome?.call();
            },
          ),
      ],
    );
  }
}

class _StageTabButton extends StatelessWidget {
  const _StageTabButton({
    super.key,
    required this.label,
    required this.selected,
    required this.enabled,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Expanded(
      child: ShaabyatiPressable(
        enabled: enabled,
        onPressed: onTap,
        child: Container(
          padding: EdgeInsets.symmetric(
            vertical: tokens.space8,
            horizontal: tokens.space4,
          ),
          decoration: BoxDecoration(
            color: selected ? tokens.brandAccent : Colors.transparent,
            borderRadius: BorderRadius.circular(tokens.radiusSm),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: selected
                  ? tokens.onBrandAccent
                  : (enabled
                      ? tokens.textSecondary
                      : tokens.textMuted.withValues(alpha: 0.45)),
            ),
          ),
        ),
      ),
    );
  }
}

class _StagePickupsPanel extends StatelessWidget {
  const _StagePickupsPanel({
    required this.strings,
    required this.offer,
    required this.stops,
    required this.collectedStopIds,
    required this.selectedStopId,
    required this.isSubmitting,
    required this.onSelectStop,
    required this.onNavigateStop,
    required this.onNavigateFullRoute,
    required this.onConfirmStop,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final List<PickupStop> stops;
  final Set<String> collectedStopIds;
  final String? selectedStopId;
  final bool isSubmitting;
  final ValueChanged<String> onSelectStop;
  final ValueChanged<PickupStop> onNavigateStop;
  final ValueChanged<PickupStop> onNavigateFullRoute;
  final ValueChanged<String> onConfirmStop;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final collectedCount =
        stops.where((s) => collectedStopIds.contains(s.id)).length;
    final pendingStops =
        stops.where((s) => !collectedStopIds.contains(s.id)).toList();
    PickupStop nextStop;
    if (selectedStopId != null &&
        pendingStops.any((s) => s.id == selectedStopId)) {
      nextStop = pendingStops.firstWhere((s) => s.id == selectedStopId);
    } else if (pendingStops.isNotEmpty) {
      nextStop = pendingStops.first;
    } else {
      nextStop = stops.last;
    }
    final nextStopName = nextStop.storeName(strings.isAr);
    final hasMultiCoords =
        pendingStops.where((s) => s.hasCoordinates).length > 1;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Route Map Preview Card
        Container(
          height: 160,
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusMd),
            border: Border.all(color: tokens.borderSubtle),
          ),
          clipBehavior: Clip.antiAlias,
          child: Stack(
            children: [
              Positioned.fill(
                child: CustomPaint(
                  painter: _RouteGridPainter(
                    lineColor: tokens.borderSubtle.withValues(alpha: 0.45),
                    routeColor: tokens.brandAccent,
                  ),
                ),
              ),
              Positioned.fill(
                child: ColoredBox(
                  color: tokens.shellNeutral.withValues(alpha: 0.5),
                ),
              ),
              Padding(
                padding: EdgeInsets.all(tokens.space12),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: tokens.space12,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.shellNeutral,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: tokens.borderSubtle),
                          ),
                          child: Text(
                            '${offer.distanceToPickupKm.toStringAsFixed(1)} km',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: tokens.textPrimary,
                              fontFeatures: const [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                        ShaabyatiPressable(
                          key: const ValueKey<String>('active-navigate-btn'),
                          onPressed: () {
                            if (nextStop.hasCoordinates) {
                              onNavigateStop(nextStop);
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    nextStopName.isNotEmpty
                                        ? nextStopName
                                        : (nextStop.address ?? ''),
                                  ),
                                ),
                              );
                            }
                          },
                          child: Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: tokens.space12,
                              vertical: tokens.space8,
                            ),
                            decoration: BoxDecoration(
                              color: tokens.brandAccent,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusSm),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.navigation_rounded,
                                  size: 16,
                                  color: tokens.onBrandAccent,
                                ),
                                const SizedBox(width: 4),
                                Text(
                                  strings.navigateBtn,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: tokens.onBrandAccent,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: tokens.space12,
                        vertical: tokens.space8,
                      ),
                      decoration: BoxDecoration(
                        color: tokens.shellNeutral.withValues(alpha: 0.92),
                        borderRadius: BorderRadius.circular(tokens.radiusSm),
                        border: Border.all(color: tokens.borderSubtle),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              nextStopName.isNotEmpty
                                  ? nextStopName
                                  : (nextStop.address ?? '-'),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                                color: tokens.textPrimary,
                              ),
                            ),
                          ),
                          SizedBox(width: tokens.space8),
                          Text(
                            '${nextStop.stopOrder}/${stops.length + 1}',
                            style: TextStyle(
                              fontSize: 12,
                              color: tokens.brandAccentText,
                              fontFeatures: const [FontFeature.tabularFigures()],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space16),

        // Pickup Verification Checklist
        Container(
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
                    strings.pickupVerificationTitle,
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: tokens.textPrimary,
                    ),
                  ),
                  Text(
                    strings.pickedUpProgress(collectedCount, stops.length),
                    style: TextStyle(
                      fontSize: 12,
                      color: tokens.brandAccentText,
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                ],
              ),
              SizedBox(height: tokens.space12),
              if (pendingStops.length > 1) ...[
                Text(
                  strings.chooseStartingPickupHint,
                  style: TextStyle(
                    fontSize: 12,
                    color: tokens.textSecondary,
                  ),
                ),
                SizedBox(height: tokens.space8),
              ],

              for (var i = 0; i < stops.length; i++) ...[
                _PickupStopCard(
                  strings: strings,
                  stop: stops[i],
                  displayNumber: i + 1,
                  isCollected: collectedStopIds.contains(stops[i].id),
                  isCurrent: !collectedStopIds.contains(stops[i].id) &&
                      stops[i].id == nextStop.id,
                  isSubmitting: isSubmitting,
                  onSelect: collectedStopIds.contains(stops[i].id)
                      ? null
                      : () => onSelectStop(stops[i].id),
                  onNavigate: stops[i].hasCoordinates
                      ? () {
                          if (!collectedStopIds.contains(stops[i].id)) {
                            onSelectStop(stops[i].id);
                          }
                          onNavigateStop(stops[i]);
                        }
                      : null,
                  onConfirm: () => onConfirmStop(stops[i].id),
                ),
                SizedBox(height: tokens.space12),
              ],
              if (hasMultiCoords) ...[
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () => onNavigateFullRoute(nextStop),
                    icon: const Icon(Icons.alt_route_rounded, size: 18),
                    label: Text(strings.openFullRouteBtn),
                  ),
                ),
                SizedBox(height: tokens.space12),
              ],

              // Customer Dropoff Preview (Next)
              Container(
                padding: EdgeInsets.all(tokens.space12),
                decoration: BoxDecoration(
                  color: tokens.surfaceSubtle,
                  borderRadius: BorderRadius.circular(tokens.radiusSm),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 24,
                      height: 24,
                      decoration: BoxDecoration(
                        color: tokens.surfaceContainer,
                        shape: BoxShape.circle,
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        '${stops.length + 1}',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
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
                            offer.customerName?.isNotEmpty == true
                                ? offer.customerName!
                                : strings.deliverToLabel,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: tokens.textPrimary,
                            ),
                          ),
                          Text(
                            '${offer.dropoffAddress ?? '-'} • ${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency} COD',
                            style: TextStyle(
                              fontSize: 12,
                              color: tokens.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      strings.nextLabel,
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
    );
  }
}

class _PickupStopCard extends StatelessWidget {
  const _PickupStopCard({
    required this.strings,
    required this.stop,
    required this.displayNumber,
    required this.isCollected,
    required this.isCurrent,
    required this.isSubmitting,
    this.onSelect,
    this.onNavigate,
    required this.onConfirm,
  });

  final AppStrings strings;
  final PickupStop stop;
  final int displayNumber;
  final bool isCollected;
  final bool isCurrent;
  final bool isSubmitting;
  final VoidCallback? onSelect;
  final VoidCallback? onNavigate;
  final VoidCallback onConfirm;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final title = stop.storeName(strings.isAr);

    return GestureDetector(
      onTap: onSelect,
      child: Container(
        padding: EdgeInsets.all(tokens.space12),
        decoration: BoxDecoration(
          color: tokens.surfaceSubtle,
          borderRadius: BorderRadius.circular(tokens.radiusSm),
          border: Border.all(
            color: isCollected
                ? tokens.success.withValues(alpha: 0.45)
                : (isCurrent
                    ? tokens.brandAccent
                    : tokens.borderSubtle),
            width: isCurrent && !isCollected ? 1.6 : 1.0,
          ),
        ),
        child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (isCollected)
                Icon(
                  Icons.check_circle_rounded,
                  size: 22,
                  color: tokens.success,
                )
              else
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    color: tokens.brandAccent,
                    shape: BoxShape.circle,
                  ),
                  alignment: Alignment.center,
                  child: Text(
                    '$displayNumber',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: tokens.onBrandAccent,
                    ),
                  ),
                ),
              SizedBox(width: tokens.space12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title.isNotEmpty ? title : strings.pickupFromLabel,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: tokens.textPrimary,
                      ),
                    ),
                    Text(
                      stop.address ?? '-',
                      style: TextStyle(
                        fontSize: 12,
                        color: tokens.textSecondary,
                      ),
                    ),
                    Text(
                      strings.isAr
                          ? 'عدد الطرود: ${stop.packageCount}'
                          : '${stop.packageCount} pkgs',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: tokens.textMuted,
                      ),
                    ),
                  ],
                ),
              ),
              if (isCollected)
                Container(
                  padding: EdgeInsets.symmetric(
                    horizontal: tokens.space8,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: tokens.successSoft,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    strings.collectedBadge,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: tokens.success,
                    ),
                  ),
                ),
            ],
          ),
          if (!isCollected) ...[
            SizedBox(height: tokens.space12),
            Row(
              children: [
                if (onNavigate != null) ...[
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: onNavigate,
                      icon: const Icon(Icons.directions_rounded, size: 18),
                      label: Text(
                        strings.navigateBtn,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ),
                  SizedBox(width: tokens.space8),
                ],
                Expanded(
                  flex: 2,
                  child: ShaabyatiPressable(
                    key: ValueKey<String>('confirm-stop-$displayNumber-btn'),
                    enabled: !isSubmitting,
                    onPressed: onConfirm,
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
                              strings.confirmStopPickupBtn(displayNumber),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: tokens.onBrandAccent,
                              ),
                            ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
      ),
    );
  }
}

class _StageDropoffPanel extends StatelessWidget {
  const _StageDropoffPanel({
    required this.strings,
    required this.offer,
    required this.activeState,
    required this.isSubmitting,
    required this.otpControllers,
    required this.otpFocusNodes,
    required this.onOtpChanged,
    required this.onCodChanged,
    required this.onPickPhoto,
    required this.onComplete,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final ActiveDeliveryState activeState;
  final bool isSubmitting;
  final List<TextEditingController> otpControllers;
  final List<FocusNode> otpFocusNodes;
  final VoidCallback onOtpChanged;
  final ValueChanged<bool> onCodChanged;
  final VoidCallback onPickPhoto;
  final VoidCallback onComplete;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final codStr = offer.cashToCollect.toStringAsFixed(0);

    return Column(
      children: [
        // Customer Contact Card
        Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusMd),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      strings.arrivedAtDropoffLabel,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: tokens.success,
                      ),
                    ),
                    Text(
                      offer.customerName?.isNotEmpty == true
                          ? offer.customerName!
                          : strings.deliverToLabel,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: tokens.textPrimary,
                      ),
                    ),
                    Text(
                      offer.dropoffAddress ?? '-',
                      style: TextStyle(
                        fontSize: 12,
                        color: tokens.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: tokens.surfaceContainer,
                  shape: BoxShape.circle,
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Icon(
                  Icons.call_rounded,
                  size: 20,
                  color: tokens.textPrimary,
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: tokens.space16),

        // Explicit COD Collection Card
        if (offer.cashToCollect > 0) ...[
          Container(
            padding: EdgeInsets.all(tokens.space16),
            decoration: BoxDecoration(
              color: tokens.surfaceElevated,
              borderRadius: BorderRadius.circular(tokens.radiusMd),
              border: Border.all(
                color: tokens.brandAccent.withValues(alpha: 0.5),
              ),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        Icon(
                          Icons.payments_outlined,
                          size: 20,
                          color: tokens.brandAccentText,
                        ),
                        SizedBox(width: tokens.space8),
                        Text(
                          strings.cashOnDeliveryTitle,
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                            color: tokens.textPrimary,
                          ),
                        ),
                      ],
                    ),
                    Text(
                      '$codStr ${offer.currency}',
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: tokens.brandAccentText,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ],
                ),
                SizedBox(height: tokens.space12),
                ShaabyatiPressable(
                  key: const ValueKey<String>('cod-confirm-checkbox'),
                  onPressed: () => onCodChanged(!activeState.codConfirmed),
                  child: Container(
                    padding: EdgeInsets.all(tokens.space12),
                    decoration: BoxDecoration(
                      color: tokens.surfaceSubtle,
                      borderRadius: BorderRadius.circular(tokens.radiusSm),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Row(
                      children: [
                        Checkbox.adaptive(
                          value: activeState.codConfirmed,
                          onChanged: (v) => onCodChanged(v ?? false),
                          activeColor: tokens.brandAccent,
                        ),
                        Expanded(
                          child: Text(
                            strings.codCollectedCheckLabel(codStr),
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: tokens.textPrimary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
        ],

        // Customer OTP & Optional Proof
        Container(
          padding: EdgeInsets.all(tokens.space16),
          decoration: BoxDecoration(
            color: tokens.surfaceElevated,
            borderRadius: BorderRadius.circular(tokens.radiusMd),
            border: Border.all(color: tokens.borderSubtle),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                strings.customerHandoverCodeTitle,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space4),
              Text(
                strings.askCustomerOtpHint,
                style: TextStyle(fontSize: 12, color: tokens.textSecondary),
              ),
              SizedBox(height: tokens.space12),
              Directionality(
                textDirection: TextDirection.ltr,
                child: Row(
                  children: List.generate(6, (i) {
                    return Expanded(
                      child: Padding(
                        padding: EdgeInsets.only(
                          right: i < 5 ? tokens.space4 : 0,
                        ),
                        child: TextField(
                          key: ValueKey<String>('handover-otp-digit-$i'),
                          controller: otpControllers[i],
                          focusNode: otpFocusNodes[i],
                          textAlign: TextAlign.center,
                          keyboardType: TextInputType.number,
                          maxLength: 1,
                          inputFormatters: [
                            FilteringTextInputFormatter.digitsOnly,
                          ],
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: tokens.textPrimary,
                            fontFeatures: const [FontFeature.tabularFigures()],
                          ),
                          decoration: InputDecoration(
                            counterText: '',
                            contentPadding:
                                const EdgeInsets.symmetric(vertical: 12),
                            filled: true,
                            fillColor: tokens.surfaceSubtle,
                            border: OutlineInputBorder(
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusSm),
                              borderSide:
                                  BorderSide(color: tokens.borderSubtle),
                            ),
                            enabledBorder: OutlineInputBorder(
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusSm),
                              borderSide:
                                  BorderSide(color: tokens.borderSubtle),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusSm),
                              borderSide: BorderSide(color: tokens.brandAccent),
                            ),
                          ),
                          onChanged: (val) {
                            onOtpChanged();
                            if (val.isNotEmpty && i < 5) {
                              otpFocusNodes[i + 1].requestFocus();
                            } else if (val.isEmpty && i > 0) {
                              otpFocusNodes[i - 1].requestFocus();
                            }
                          },
                        ),
                      ),
                    );
                  }),
                ),
              ),
              SizedBox(height: tokens.space12),
              ShaabyatiPressable(
                key: const ValueKey<String>('add-photo-proof-btn'),
                onPressed: onPickPhoto,
                child: Container(
                  width: double.infinity,
                  padding: EdgeInsets.symmetric(vertical: tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceContainer,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        activeState.photoProofPath != null
                            ? Icons.check_circle_outline_rounded
                            : Icons.photo_camera_outlined,
                        size: 18,
                        color: activeState.photoProofPath != null
                            ? tokens.success
                            : tokens.textPrimary,
                      ),
                      SizedBox(width: tokens.space8),
                      Text(
                        activeState.photoProofPath != null
                            ? strings.photoProofAttached
                            : strings.addPhotoProofBtn,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: tokens.textPrimary,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: tokens.space12),
              ShaabyatiPressable(
                key: const ValueKey<String>('complete-delivery-btn'),
                enabled: activeState.canCompleteDelivery && !isSubmitting,
                onPressed: onComplete,
                child: Container(
                  width: double.infinity,
                  padding: EdgeInsets.symmetric(vertical: tokens.space12),
                  decoration: BoxDecoration(
                    color: activeState.canCompleteDelivery
                        ? tokens.brandAccent
                        : tokens.surfaceContainer,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                  ),
                  child: isSubmitting
                      ? Center(
                          child: InlineLoader(color: tokens.onBrandAccent),
                        )
                      : Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.verified_rounded,
                              size: 18,
                              color: activeState.canCompleteDelivery
                                  ? tokens.onBrandAccent
                                  : tokens.textMuted,
                            ),
                            SizedBox(width: tokens.space8),
                            Text(
                              strings.completeDeliveryBtn,
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                                color: activeState.canCompleteDelivery
                                    ? tokens.onBrandAccent
                                    : tokens.textMuted,
                              ),
                            ),
                          ],
                        ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _StageCompletedPanel extends StatelessWidget {
  const _StageCompletedPanel({
    required this.strings,
    required this.offer,
    required this.elapsedMinutes,
    required this.onBackToHome,
  });

  final AppStrings strings;
  final DeliveryAssignmentOffer offer;
  final int elapsedMinutes;
  final VoidCallback onBackToHome;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      padding: EdgeInsets.all(tokens.space24),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusMd),
        border: Border.all(color: tokens.success.withValues(alpha: 0.5)),
      ),
      child: Column(
        children: [
          Container(
            width: 56,
            height: 56,
            decoration: BoxDecoration(
              color: tokens.successSoft,
              shape: BoxShape.circle,
            ),
            child: Icon(
              Icons.check_circle_rounded,
              size: 32,
              color: tokens.success,
            ),
          ),
          SizedBox(height: tokens.space12),
          Text(
            strings.deliveryCompletedTitle,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.w600,
              color: tokens.textPrimary,
            ),
          ),
          SizedBox(height: tokens.space4),
          Text(
            '#${offer.suborderNumber ?? offer.id} • $elapsedMinutes min',
            style: TextStyle(
              fontSize: 12,
              color: tokens.textSecondary,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
          SizedBox(height: tokens.space16),
          Row(
            children: [
              Expanded(
                child: Container(
                  padding: EdgeInsets.all(tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceSubtle,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Column(
                    children: [
                      Text(
                        strings.earnedFeeLabel,
                        style: TextStyle(
                          fontSize: 12,
                          color: tokens.textSecondary,
                        ),
                      ),
                      SizedBox(height: tokens.space4),
                      Text(
                        '+${offer.estimatedCompensation.toStringAsFixed(0)} ${offer.currency}',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: tokens.brandAccent,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(width: tokens.space8),
              Expanded(
                child: Container(
                  padding: EdgeInsets.all(tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceSubtle,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Column(
                    children: [
                      Text(
                        strings.codRecordedLabel,
                        style: TextStyle(
                          fontSize: 12,
                          color: tokens.textSecondary,
                        ),
                      ),
                      SizedBox(height: tokens.space4),
                      Text(
                        '${offer.cashToCollect.toStringAsFixed(0)} ${offer.currency}',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: tokens.brandAccentText,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: tokens.space16),
          ShaabyatiPressable(
            key: const ValueKey<String>('completed-back-home-btn'),
            onPressed: onBackToHome,
            child: Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(vertical: tokens.space12),
              decoration: BoxDecoration(
                color: tokens.brandAccent,
                borderRadius: BorderRadius.circular(tokens.radiusSm),
              ),
              alignment: Alignment.center,
              child: Text(
                strings.backToHomeBtn,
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

class _EmptyActiveDelivery extends StatelessWidget {
  const _EmptyActiveDelivery({required this.strings, this.onBackToHome});

  final AppStrings strings;
  final VoidCallback? onBackToHome;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Center(
      child: Padding(
        padding: EdgeInsets.all(tokens.space24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.local_shipping_outlined,
              size: 56,
              color: tokens.textMuted,
            ),
            SizedBox(height: tokens.space16),
            Text(
              strings.noActiveDeliveryTitle,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: tokens.textPrimary,
              ),
            ),
            SizedBox(height: tokens.space8),
            Text(
              strings.noActiveDeliverySubtitle,
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 14, color: tokens.textSecondary),
            ),
            if (onBackToHome != null) ...[
              SizedBox(height: tokens.space16),
              ShaabyatiPressable(
                key: const ValueKey<String>('empty-active-home-btn'),
                onPressed: onBackToHome,
                child: Container(
                  padding: EdgeInsets.symmetric(
                    horizontal: tokens.space24,
                    vertical: tokens.space12,
                  ),
                  decoration: BoxDecoration(
                    color: tokens.brandAccent,
                    borderRadius: BorderRadius.circular(tokens.radiusSm),
                  ),
                  child: Text(
                    strings.backToHomeBtn,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: tokens.onBrandAccent,
                    ),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _RouteGridPainter extends CustomPainter {
  final Color lineColor;
  final Color routeColor;

  _RouteGridPainter({required this.lineColor, required this.routeColor});

  @override
  void paint(Canvas canvas, Size size) {
    final gridPaint = Paint()
      ..color = lineColor
      ..strokeWidth = 1;

    const step = 28.0;
    for (double x = 0; x < size.width; x += step) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), gridPaint);
    }
    for (double y = 0; y < size.height; y += step) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    final routePaint = Paint()
      ..color = routeColor
      ..strokeWidth = 3
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round;

    final path = Path()
      ..moveTo(size.width * 0.15, size.height * 0.72)
      ..quadraticBezierTo(
        size.width * 0.45,
        size.height * 0.25,
        size.width * 0.82,
        size.height * 0.45,
      );
    canvas.drawPath(path, routePaint);
  }

  @override
  bool shouldRepaint(covariant _RouteGridPainter oldDelegate) =>
      oldDelegate.lineColor != lineColor ||
      oldDelegate.routeColor != routeColor;
}
