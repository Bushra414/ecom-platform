import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../auth/models/driver_models.dart';
import '../data/onboarding_repository.dart';

final onboardingRepositoryProvider = Provider<OnboardingRepository>((ref) {
  return OnboardingRepository(ref.watch(dioProvider));
});

final driverOnboardingProvider =
    FutureProvider.autoDispose<DriverOnboardingStatus>((ref) async {
  return ref.read(onboardingRepositoryProvider).fetchOnboarding();
});

final vehicleTypesProvider =
    FutureProvider.autoDispose<List<DriverVehicleType>>((ref) async {
  return ref.read(onboardingRepositoryProvider).fetchVehicleTypes();
});
