import '../../auth/models/driver_models.dart';

double _parseD(dynamic v, [double fallback = 0.0]) {
  if (v == null) return fallback;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString()) ?? fallback;
}

int _parseI(dynamic v, [int fallback = 0]) {
  if (v == null) return fallback;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString()) ?? fallback;
}

String? _formatAddress(dynamic raw) {
  if (raw == null) return null;
  if (raw is String) {
    final t = raw.trim();
    return t.isEmpty ? null : t;
  }
  if (raw is Map) {
    final m = raw.map((k, v) => MapEntry(k.toString(), v));
    String? pick(String key) {
      final s = m[key]?.toString().trim();
      if (s == null || s.isEmpty || s == 'null') return null;
      return s;
    }

    final parts = <String>[
      if (pick('title') != null) pick('title')!,
      if (pick('street_address') != null) pick('street_address')!,
      if (pick('building_no') != null) 'Bldg ${pick('building_no')!}',
      if (pick('floor_no') != null) 'Floor ${pick('floor_no')!}',
      if (pick('apartment_no') != null) 'Apt ${pick('apartment_no')!}',
      if (pick('landmark') != null) pick('landmark')!,
      if (pick('city') != null) pick('city')!,
      if (pick('governorate') != null) pick('governorate')!,
    ];
    if (parts.isEmpty) return null;
    return parts.join(', ');
  }
  final s = raw.toString().trim();
  return s.isEmpty ? null : s;
}

class DriverDailySummary {
  final String currency;
  final int completedToday;
  final int failedOrCancelledToday;
  final double earningsToday;
  final double cashHeld;
  final double pendingReconciliationAmount;

  const DriverDailySummary({
    this.currency = 'EGP',
    this.completedToday = 0,
    this.failedOrCancelledToday = 0,
    this.earningsToday = 0.0,
    this.cashHeld = 0.0,
    this.pendingReconciliationAmount = 0.0,
  });

  factory DriverDailySummary.fromJson(Map<String, dynamic> json) {
    return DriverDailySummary(
      currency: (json['currency'] ?? 'EGP').toString(),
      completedToday: _parseI(json['completed_today']),
      failedOrCancelledToday: _parseI(json['failed_or_cancelled_today']),
      earningsToday: _parseD(json['earnings_today']),
      cashHeld: _parseD(json['cash_held']),
      pendingReconciliationAmount:
          _parseD(json['pending_reconciliation_amount']),
    );
  }
}

class PickupStop {
  final String id;
  final int stopOrder;
  final String? suborderNumber;
  final String? storeNameAr;
  final String? storeNameEn;
  final String? address;
  final double? lat;
  final double? lng;
  final String? phone;
  final String? notes;
  final double? distanceKm;
  final int packageCount;
  final double? weightKg;
  final String status;
  final bool isCollected;

  const PickupStop({
    required this.id,
    required this.stopOrder,
    this.suborderNumber,
    this.storeNameAr,
    this.storeNameEn,
    this.address,
    this.lat,
    this.lng,
    this.phone,
    this.notes,
    this.distanceKm,
    this.packageCount = 1,
    this.weightKg,
    this.status = 'pending',
    this.isCollected = false,
  });

  String storeName(bool isAr) {
    if (isAr) {
      return (storeNameAr?.isNotEmpty == true ? storeNameAr : storeNameEn) ?? '';
    }
    return (storeNameEn?.isNotEmpty == true ? storeNameEn : storeNameAr) ?? '';
  }

  bool get hasCoordinates => lat != null && lng != null;

  factory PickupStop.fromJson(Map<String, dynamic> json, {int fallbackOrder = 1}) {
    final status = (json['status'] ?? 'pending').toString();
    final isCollected = json['is_collected'] == true || status == 'collected';
    return PickupStop(
      id: (json['stop_id'] ?? json['id'] ?? 'stop_$fallbackOrder').toString(),
      stopOrder: _parseI(
        json['stop_sequence'] ?? json['stop_order'],
        fallbackOrder,
      ),
      suborderNumber: json['suborder_number']?.toString(),
      storeNameAr: json['store_name_ar']?.toString(),
      storeNameEn: (json['store_name_en'] ?? json['store_name'])?.toString(),
      address: _formatAddress(json['address']),
      lat: json['lat'] == null ? null : _parseD(json['lat']),
      lng: json['lng'] == null ? null : _parseD(json['lng']),
      phone: json['phone']?.toString(),
      notes: json['notes']?.toString(),
      distanceKm: json['distance_km'] == null ? null : _parseD(json['distance_km']),
      packageCount: _parseI(json['items_count'] ?? json['package_count'], 1),
      weightKg: json['weight_kg'] == null ? null : _parseD(json['weight_kg']),
      status: isCollected ? 'collected' : status,
      isCollected: isCollected,
    );
  }
}

class DeliveryAssignmentOffer {
  final String id;
  final String status;
  final int ring;
  final double distanceToPickupKm;
  final double? totalRouteKm;
  final int? estimatedDurationMin;
  final int packageCount;
  final double estimatedCompensation;
  final double cashToCollect;
  final String currency;
  final String? expiresAt;
  final String? suborderNumber;
  final String? weightRange;
  final double? estimatedWeightKg;
  final String? notes;
  final String? storeNameAr;
  final String? storeNameEn;
  final String? marketName;
  final String? pickupAddress;
  final double? pickupLat;
  final double? pickupLng;
  final String? storePhone;
  final String? dropoffAddress;
  final double? dropoffLat;
  final double? dropoffLng;
  final String? customerName;
  final String? customerPhone;
  final List<PickupStop> pickupStops;

  const DeliveryAssignmentOffer({
    required this.id,
    required this.status,
    required this.ring,
    required this.distanceToPickupKm,
    this.totalRouteKm,
    this.estimatedDurationMin,
    this.packageCount = 1,
    required this.estimatedCompensation,
    required this.cashToCollect,
    this.currency = 'EGP',
    this.expiresAt,
    this.suborderNumber,
    this.weightRange,
    this.estimatedWeightKg,
    this.notes,
    this.storeNameAr,
    this.storeNameEn,
    this.marketName,
    this.pickupAddress,
    this.pickupLat,
    this.pickupLng,
    this.storePhone,
    this.dropoffAddress,
    this.dropoffLat,
    this.dropoffLng,
    this.customerName,
    this.customerPhone,
    this.pickupStops = const [],
  });

  String storeName(bool isAr) {
    if (isAr) return (storeNameAr?.isNotEmpty == true ? storeNameAr : storeNameEn) ?? '';
    return (storeNameEn?.isNotEmpty == true ? storeNameEn : storeNameAr) ?? '';
  }

  List<PickupStop> get effectivePickupStops {
    if (pickupStops.isNotEmpty) return pickupStops;
    return [
      PickupStop(
        id: 'stop_1',
        stopOrder: 1,
        storeNameAr: storeNameAr,
        storeNameEn: storeNameEn,
        address: pickupAddress,
        lat: pickupLat,
        lng: pickupLng,
        phone: storePhone,
        distanceKm: distanceToPickupKm,
        packageCount: packageCount,
        weightKg: estimatedWeightKg,
      ),
    ];
  }

  factory DeliveryAssignmentOffer.fromJson(Map<String, dynamic> json) {
    final sub = json['suborder'] as Map<String, dynamic>?;
    final pickup = json['pickup'] as Map<String, dynamic>?;
    final dropoff = json['dropoff'] as Map<String, dynamic>?;
    final rawStops = json['pickup_stops'] as List<dynamic>?;
    final parsedStops = rawStops == null
        ? const <PickupStop>[]
        : rawStops
            .whereType<Map<String, dynamic>>()
            .toList()
            .asMap()
            .entries
            .map((e) => PickupStop.fromJson(e.value, fallbackOrder: e.key + 1))
            .toList();

    return DeliveryAssignmentOffer(
      id: (json['id'] ?? '').toString(),
      status: (json['status'] ?? 'offered').toString(),
      ring: _parseI(json['ring'], 1),
      distanceToPickupKm: _parseD(json['distance_to_pickup_km']),
      totalRouteKm: json['total_route_km'] == null
          ? null
          : _parseD(json['total_route_km']),
      estimatedDurationMin: json['estimated_duration_min'] == null
          ? null
          : _parseI(json['estimated_duration_min']),
      packageCount: _parseI(
        json['package_count'] ?? sub?['package_count'],
        1,
      ),
      estimatedCompensation: _parseD(json['estimated_compensation']),
      cashToCollect: _parseD(json['cash_to_collect']),
      currency: (json['currency'] ?? 'EGP').toString(),
      expiresAt: json['expires_at']?.toString(),
      suborderNumber: sub?['suborder_number']?.toString(),
      weightRange: sub?['weight_range']?.toString(),
      estimatedWeightKg: sub?['estimated_weight_kg'] == null
          ? null
          : _parseD(sub?['estimated_weight_kg']),
      notes: sub?['notes']?.toString(),
      storeNameAr: pickup?['store_name_ar']?.toString(),
      storeNameEn: pickup?['store_name_en']?.toString(),
      marketName: pickup?['market_name']?.toString(),
      pickupAddress: _formatAddress(pickup?['address']),
      pickupLat: pickup?['lat'] == null ? null : _parseD(pickup?['lat']),
      pickupLng: pickup?['lng'] == null ? null : _parseD(pickup?['lng']),
      storePhone: pickup?['phone']?.toString(),
      dropoffAddress: _formatAddress(dropoff?['address']),
      dropoffLat: dropoff?['lat'] == null ? null : _parseD(dropoff?['lat']),
      dropoffLng: dropoff?['lng'] == null ? null : _parseD(dropoff?['lng']),
      customerName: dropoff?['customer_name']?.toString(),
      customerPhone: dropoff?['customer_phone']?.toString(),
      pickupStops: parsedStops,
    );
  }
}

class DriverDashboardData {
  final DriverProfile driver;
  final DriverDailySummary dailySummary;
  final DeliveryAssignmentOffer? activeAssignment;
  final int pendingOffersCount;

  const DriverDashboardData({
    required this.driver,
    required this.dailySummary,
    this.activeAssignment,
    this.pendingOffersCount = 0,
  });

  factory DriverDashboardData.fromJson(Map<String, dynamic> json) {
    return DriverDashboardData(
      driver: DriverProfile.fromJson(
        (json['driver'] as Map<String, dynamic>?) ?? const {},
      ),
      dailySummary: DriverDailySummary.fromJson(
        (json['daily_summary'] as Map<String, dynamic>?) ?? const {},
      ),
      activeAssignment: json['active_assignment'] is Map<String, dynamic>
          ? DeliveryAssignmentOffer.fromJson(
              json['active_assignment'] as Map<String, dynamic>,
            )
          : null,
      pendingOffersCount: _parseI(json['pending_offers_count']),
    );
  }
}
