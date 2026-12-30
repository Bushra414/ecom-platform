import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../auth/models/driver_models.dart';

class OnboardingRepository {
  final Dio _dio;

  OnboardingRepository(this._dio);

  Future<DriverOnboardingStatus> fetchOnboarding() async {
    final res = await _dio.get(ApiEndpoints.onboarding);
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverOnboardingStatus.fromJson(data);
  }

  Future<DriverProfile> savePersonalInfo({
    required String nameAr,
    String? nameEn,
    required String nationalId,
    required String licenseNumber,
    String? licenseExpiry,
    String? email,
    String? photoPath,
  }) async {
    final formMap = <String, dynamic>{
      'name_ar': nameAr.trim(),
      if (nameEn != null && nameEn.trim().isNotEmpty) 'name_en': nameEn.trim(),
      'national_id': nationalId.trim(),
      'license_number': licenseNumber.trim(),
      if (licenseExpiry != null && licenseExpiry.trim().isNotEmpty)
        'license_expiry': licenseExpiry.trim(),
      if (email != null && email.trim().isNotEmpty) 'email': email.trim(),
      if (photoPath != null && photoPath.isNotEmpty)
        'photo': await MultipartFile.fromFile(photoPath),
      '_method': 'PATCH',
    };

    final res = await _dio.post(
      ApiEndpoints.profile,
      data: FormData.fromMap(formMap),
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverProfile.fromJson(data);
  }

  Future<DriverProfile> uploadDocuments({
    String? nationalIdFrontPath,
    String? nationalIdBackPath,
    String? licenseFrontPath,
    String? licenseBackPath,
  }) async {
    final formMap = <String, dynamic>{};
    if (nationalIdFrontPath != null) {
      formMap['national_id_front'] =
          await MultipartFile.fromFile(nationalIdFrontPath);
    }
    if (nationalIdBackPath != null) {
      formMap['national_id_back'] =
          await MultipartFile.fromFile(nationalIdBackPath);
    }
    if (licenseFrontPath != null) {
      formMap['license_front'] = await MultipartFile.fromFile(licenseFrontPath);
    }
    if (licenseBackPath != null) {
      formMap['license_back'] = await MultipartFile.fromFile(licenseBackPath);
    }

    final res = await _dio.post(
      ApiEndpoints.documents,
      data: FormData.fromMap(formMap),
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverProfile.fromJson(data);
  }

  Future<List<DriverVehicleType>> fetchVehicleTypes() async {
    final res = await _dio.get(ApiEndpoints.vehicleTypes);
    final raw = (res.data?['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(DriverVehicleType.fromJson)
        .toList();
  }

  Future<DriverProfile> registerVehicle({
    required int vehicleTypeId,
    required String plateNumber,
    required String make,
    required String model,
    int? year,
    String? color,
    String? registrationDocPath,
    String? vehiclePhotoPath,
  }) async {
    final formMap = <String, dynamic>{
      'vehicle_type_id': vehicleTypeId,
      'plate_number': plateNumber.trim(),
      'make': make.trim(),
      'model': model.trim(),
      'year': ?year,
      if (color != null && color.trim().isNotEmpty) 'color': color.trim(),
      if (registrationDocPath != null)
        'registration_doc': await MultipartFile.fromFile(registrationDocPath),
      if (vehiclePhotoPath != null)
        'vehicle_photo': await MultipartFile.fromFile(vehiclePhotoPath),
    };

    final res = await _dio.post(
      ApiEndpoints.vehicles,
      data: FormData.fromMap(formMap),
    );
    final data = (res.data?['data'] as Map<String, dynamic>?) ?? const {};
    return DriverProfile.fromJson(data);
  }
}
