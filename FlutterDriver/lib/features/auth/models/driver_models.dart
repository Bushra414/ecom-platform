double _parseDouble(dynamic v, [double fallback = 0.0]) {
  if (v == null) return fallback;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString()) ?? fallback;
}

int _parseInt(dynamic v, [int fallback = 0]) {
  if (v == null) return fallback;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString()) ?? fallback;
}

class DriverVehicleType {
  final int id;
  final String publicId;
  final String nameAr;
  final String? nameEn;
  final String fuelType;
  final double maxWeightKg;
  final double baseCompensation;

  const DriverVehicleType({
    required this.id,
    required this.publicId,
    required this.nameAr,
    this.nameEn,
    required this.fuelType,
    required this.maxWeightKg,
    required this.baseCompensation,
  });

  String localizedName(bool isAr) =>
      isAr ? nameAr : (nameEn?.isNotEmpty == true ? nameEn! : nameAr);

  factory DriverVehicleType.fromJson(Map<String, dynamic> json) {
    return DriverVehicleType(
      id: _parseInt(json['id']),
      publicId: (json['public_id'] ?? '').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: json['name_en']?.toString(),
      fuelType: (json['fuel_type'] ?? 'petrol').toString(),
      maxWeightKg: _parseDouble(json['max_weight_kg']),
      baseCompensation: _parseDouble(json['base_compensation']),
    );
  }
}

class DriverVehicleSummary {
  final String id;
  final int vehicleTypeId;
  final DriverVehicleType? vehicleType;
  final String plateNumber;
  final String make;
  final String model;
  final int? year;
  final String? color;
  final String verificationStatus;
  final String? rejectionReason;
  final String? vehiclePhotoUrl;

  const DriverVehicleSummary({
    required this.id,
    required this.vehicleTypeId,
    this.vehicleType,
    required this.plateNumber,
    required this.make,
    required this.model,
    this.year,
    this.color,
    required this.verificationStatus,
    this.rejectionReason,
    this.vehiclePhotoUrl,
  });

  factory DriverVehicleSummary.fromJson(Map<String, dynamic> json) {
    return DriverVehicleSummary(
      id: (json['id'] ?? '').toString(),
      vehicleTypeId: _parseInt(json['vehicle_type_id']),
      vehicleType: json['vehicle_type'] is Map<String, dynamic>
          ? DriverVehicleType.fromJson(
              json['vehicle_type'] as Map<String, dynamic>,
            )
          : null,
      plateNumber: (json['plate_number'] ?? '').toString(),
      make: (json['make'] ?? '').toString(),
      model: (json['model'] ?? '').toString(),
      year: json['year'] == null ? null : _parseInt(json['year']),
      color: json['color']?.toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      vehiclePhotoUrl: json['vehicle_photo_url']?.toString(),
    );
  }
}

class DriverProfile {
  final String id;
  final String nameAr;
  final String? nameEn;
  final String nationalId;
  final String phone;
  final String? email;
  final String? photoUrl;
  final String licenseNumber;
  final String? licenseExpiry;
  final String verificationStatus;
  final String accountStatus;
  final String availabilityStatus;
  final String? rejectionReason;
  final bool canGoOnline;
  final bool hasNationalIdFront;
  final bool hasNationalIdBack;
  final bool hasLicenseFront;
  final bool hasLicenseBack;
  final List<DriverVehicleSummary> vehicles;

  const DriverProfile({
    required this.id,
    required this.nameAr,
    this.nameEn,
    required this.nationalId,
    required this.phone,
    this.email,
    this.photoUrl,
    required this.licenseNumber,
    this.licenseExpiry,
    required this.verificationStatus,
    required this.accountStatus,
    required this.availabilityStatus,
    this.rejectionReason,
    required this.canGoOnline,
    required this.hasNationalIdFront,
    required this.hasNationalIdBack,
    required this.hasLicenseFront,
    required this.hasLicenseBack,
    this.vehicles = const [],
  });

  String localizedName(bool isAr) =>
      isAr ? nameAr : (nameEn?.isNotEmpty == true ? nameEn! : nameAr);

  bool get isVerified => verificationStatus == 'verified';
  bool get isRejected => verificationStatus == 'rejected';
  bool get isSuspended => accountStatus == 'suspended' || verificationStatus == 'suspended';

  factory DriverProfile.fromJson(Map<String, dynamic> json) {
    final rawVehicles = (json['vehicles'] as List<dynamic>?) ?? const [];
    return DriverProfile(
      id: (json['id'] ?? '').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: json['name_en']?.toString(),
      nationalId: (json['national_id'] ?? '').toString(),
      phone: (json['phone'] ?? '').toString(),
      email: json['email']?.toString(),
      photoUrl: json['photo_url']?.toString(),
      licenseNumber: (json['license_number'] ?? '').toString(),
      licenseExpiry: json['license_expiry']?.toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
      accountStatus: (json['account_status'] ?? 'active').toString(),
      availabilityStatus: (json['availability_status'] ?? 'offline').toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      canGoOnline: json['can_go_online'] == true,
      hasNationalIdFront: json['has_national_id_front'] == true,
      hasNationalIdBack: json['has_national_id_back'] == true,
      hasLicenseFront: json['has_license_front'] == true,
      hasLicenseBack: json['has_license_back'] == true,
      vehicles: rawVehicles
          .whereType<Map<String, dynamic>>()
          .map(DriverVehicleSummary.fromJson)
          .toList(),
    );
  }
}

class DriverOnboardingStatus {
  final bool personalCompleted;
  final bool documentsCompleted;
  final bool vehicleCompleted;
  final String verificationStatus;
  final String accountStatus;
  final bool canGoOnline;
  final String? rejectionReason;
  final DriverProfile? driver;

  const DriverOnboardingStatus({
    required this.personalCompleted,
    required this.documentsCompleted,
    required this.vehicleCompleted,
    required this.verificationStatus,
    required this.accountStatus,
    required this.canGoOnline,
    this.rejectionReason,
    this.driver,
  });

  factory DriverOnboardingStatus.fromJson(Map<String, dynamic> json) {
    return DriverOnboardingStatus(
      personalCompleted: json['personal_completed'] == true,
      documentsCompleted: json['documents_completed'] == true,
      vehicleCompleted: json['vehicle_completed'] == true,
      verificationStatus: (json['verification_status'] ?? 'incomplete').toString(),
      accountStatus: (json['account_status'] ?? 'active').toString(),
      canGoOnline: json['can_go_online'] == true,
      rejectionReason: json['rejection_reason']?.toString(),
      driver: json['driver'] is Map<String, dynamic>
          ? DriverProfile.fromJson(json['driver'] as Map<String, dynamic>)
          : null,
    );
  }
}
