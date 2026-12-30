import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';

import '../../../core/network/api_client.dart';
import '../../auth/providers/driver_auth_provider.dart';
import '../data/dispatch_repository.dart';
import '../models/dispatch_models.dart';

final dispatchRepositoryProvider = Provider<DispatchRepository>((ref) {
  return DispatchRepository(ref.watch(dioProvider));
});

final driverDashboardProvider =
    FutureProvider.autoDispose<DriverDashboardData>((ref) async {
  return ref.read(dispatchRepositoryProvider).fetchDashboard();
});

final driverOffersProvider =
    FutureProvider.autoDispose<List<DeliveryAssignmentOffer>>((ref) async {
  return ref.read(dispatchRepositoryProvider).fetchAssignments();
});

final assignmentDetailProvider = FutureProvider.autoDispose
    .family<DeliveryAssignmentOffer, String>((ref, id) async {
  return ref.read(dispatchRepositoryProvider).fetchAssignmentDetail(id);
});

class DispatchActionState {
  final bool isSubmitting;
  final String? errorMessage;

  const DispatchActionState({
    this.isSubmitting = false,
    this.errorMessage,
  });
}

class DispatchActionNotifier extends StateNotifier<DispatchActionState> {
  final DispatchRepository _repo;
  final Ref _ref;

  DispatchActionNotifier(this._repo, this._ref)
      : super(const DispatchActionState());

  Future<bool> syncCurrentLocation() async {
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) return false;

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        return false;
      }

      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );
      await _repo.updateLocation(
        lat: position.latitude,
        lng: position.longitude,
        accuracyM: position.accuracy,
      );
      return true;
    } catch (_) {
      return false;
    }
  }

  Future<bool> toggleAvailability(String nextStatus) async {
    state = const DispatchActionState(isSubmitting: true);
    try {
      await _repo.updateAvailability(nextStatus);
      if (nextStatus == 'online') {
        await syncCurrentLocation();
      }
      _ref.invalidate(driverDashboardProvider);
      _ref.invalidate(driverOffersProvider);
      _ref.read(driverAuthProvider.notifier).checkAuth();
      state = const DispatchActionState();
      return true;
    } catch (e) {
      state = DispatchActionState(errorMessage: e.toString());
      return false;
    }
  }

  Future<DeliveryAssignmentOffer?> acceptOffer(String id) async {
    state = const DispatchActionState(isSubmitting: true);
    try {
      final accepted = await _repo.acceptAssignment(id);
      _ref.read(activeDeliveryProvider.notifier).loadAssignment(accepted);
      _ref.invalidate(driverDashboardProvider);
      _ref.invalidate(driverOffersProvider);
      state = const DispatchActionState();
      return accepted;
    } catch (e) {
      state = DispatchActionState(errorMessage: e.toString());
      return null;
    }
  }

  Future<bool> rejectOffer(String id, {String? reason}) async {
    state = const DispatchActionState(isSubmitting: true);
    try {
      await _repo.rejectAssignment(id, reason: reason);
      _ref.invalidate(driverDashboardProvider);
      _ref.invalidate(driverOffersProvider);
      state = const DispatchActionState();
      return true;
    } catch (e) {
      state = DispatchActionState(errorMessage: e.toString());
      return false;
    }
  }
}

final dispatchActionProvider =
    StateNotifierProvider<DispatchActionNotifier, DispatchActionState>((ref) {
  return DispatchActionNotifier(ref.watch(dispatchRepositoryProvider), ref);
});

class ActiveDeliveryState {
  final DeliveryAssignmentOffer? assignment;
  final int stageIndex; // 0 = Pickups, 1 = Dropoff & COD, 2 = Completed
  final Set<String> collectedStopIds;
  final bool codConfirmed;
  final String otpCode;
  final String? photoProofPath;
  final DateTime? startedAt;
  final int elapsedMinutes;
  final bool deliveryCompleted;

  const ActiveDeliveryState({
    this.assignment,
    this.stageIndex = 0,
    this.collectedStopIds = const {},
    this.codConfirmed = false,
    this.otpCode = '',
    this.photoProofPath,
    this.startedAt,
    this.elapsedMinutes = 14,
    this.deliveryCompleted = false,
  });

  bool get allPickupsCollected {
    final stops = assignment?.effectivePickupStops ?? const [];
    if (stops.isEmpty) return false;
    return stops.every((s) => collectedStopIds.contains(s.id));
  }

  bool get canOpenDropoffStage =>
      allPickupsCollected || stageIndex >= 1 || deliveryCompleted;

  bool get canOpenCompletedStage => deliveryCompleted || stageIndex >= 2;

  bool get canCompleteDelivery {
    final needsCod = (assignment?.cashToCollect ?? 0) > 0;
    final codOk = !needsCod || codConfirmed;
    final otpOk = otpCode.trim().length == 6;
    return codOk && otpOk;
  }

  ActiveDeliveryState copyWith({
    DeliveryAssignmentOffer? assignment,
    bool clearAssignment = false,
    int? stageIndex,
    Set<String>? collectedStopIds,
    bool? codConfirmed,
    String? otpCode,
    String? photoProofPath,
    bool clearPhotoProof = false,
    DateTime? startedAt,
    int? elapsedMinutes,
    bool? deliveryCompleted,
  }) {
    return ActiveDeliveryState(
      assignment: clearAssignment ? null : (assignment ?? this.assignment),
      stageIndex: stageIndex ?? this.stageIndex,
      collectedStopIds: collectedStopIds ?? this.collectedStopIds,
      codConfirmed: codConfirmed ?? this.codConfirmed,
      otpCode: otpCode ?? this.otpCode,
      photoProofPath:
          clearPhotoProof ? null : (photoProofPath ?? this.photoProofPath),
      startedAt: startedAt ?? this.startedAt,
      elapsedMinutes: elapsedMinutes ?? this.elapsedMinutes,
      deliveryCompleted: deliveryCompleted ?? this.deliveryCompleted,
    );
  }
}

class ActiveDeliveryNotifier extends StateNotifier<ActiveDeliveryState> {
  ActiveDeliveryNotifier() : super(const ActiveDeliveryState());

  void loadAssignment(DeliveryAssignmentOffer offer) {
    if (state.assignment?.id == offer.id) return;
    final postPickup = const {
      'collected',
      'in_transit',
      'arrived_destination',
      'delivered',
    }.contains(offer.status);

    final initialCollected = postPickup
        ? offer.effectivePickupStops.map((s) => s.id).toSet()
        : offer.effectivePickupStops
            .where((s) => s.isCollected)
            .map((s) => s.id)
            .toSet();

    final isDone = offer.status == 'delivered';
    state = ActiveDeliveryState(
      assignment: offer,
      stageIndex: isDone ? 2 : (postPickup ? 1 : 0),
      collectedStopIds: initialCollected,
      codConfirmed: offer.cashToCollect <= 0,
      startedAt: DateTime.now(),
      deliveryCompleted: isDone,
    );
  }

  void setStage(int index) {
    if (index < 0 || index > 2) return;
    if (index == 1 && !state.canOpenDropoffStage) return;
    if (index == 2 && !state.canOpenCompletedStage) return;
    state = state.copyWith(stageIndex: index);
  }

  void confirmStopPickup(String stopId) {
    final updated = {...state.collectedStopIds, stopId};
    final stops = state.assignment?.effectivePickupStops ?? const [];
    final allDone = stops.isNotEmpty && stops.every((s) => updated.contains(s.id));
    state = state.copyWith(
      collectedStopIds: updated,
      stageIndex: allDone ? 1 : state.stageIndex,
    );
  }

  void setCodConfirmed(bool value) {
    state = state.copyWith(codConfirmed: value);
  }

  void setOtpCode(String code) {
    state = state.copyWith(otpCode: code);
  }

  void setPhotoProof(String path) {
    state = state.copyWith(photoProofPath: path);
  }

  void completeDelivery() {
    final started = state.startedAt;
    final mins = started == null
        ? 14
        : DateTime.now().difference(started).inMinutes.clamp(1, 240);
    state = state.copyWith(
      stageIndex: 2,
      elapsedMinutes: mins,
      deliveryCompleted: true,
    );
  }

  void clearCompleted() {
    state = const ActiveDeliveryState();
  }
}

final activeDeliveryProvider =
    StateNotifierProvider<ActiveDeliveryNotifier, ActiveDeliveryState>((ref) {
  return ActiveDeliveryNotifier();
});
