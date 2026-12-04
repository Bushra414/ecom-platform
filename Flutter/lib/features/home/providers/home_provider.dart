import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/network/api_client.dart';
import '../data/home_repository.dart';
import '../models/home_models.dart';

final homeRepositoryProvider = Provider<HomeRepository>((ref) {
  return HomeRepository(dio: ref.watch(dioProvider));
});

final homeFeedProvider =
    FutureProvider<HomeFeedData>((ref) async {
  return ref.watch(homeRepositoryProvider).fetchHomeFeed();
});

final availableDeliveryLocationsProvider =
    Provider<List<DeliveryLocation>>((ref) {
  final feed = ref.watch(homeFeedProvider).valueOrNull;
  if (feed == null || feed.districts.isEmpty) {
    return const [];
  }
  return feed.districts
      .map(
        (d) => DeliveryLocation(
          id: d.slug,
          labelAr: d.nameAr,
          labelEn: d.nameEn,
          cityAr: d.cityAr,
          cityEn: d.cityEn,
        ),
      )
      .toList();
});

final selectedLocationProvider = StateProvider<DeliveryLocation>((ref) {
  final locations = ref.watch(availableDeliveryLocationsProvider);
  if (locations.isNotEmpty) {
    return locations.first;
  }
  return const DeliveryLocation(
    id: 'default',
    labelAr: 'اختر المنطقة',
    labelEn: 'Select Area',
    cityAr: 'مصر',
    cityEn: 'Egypt',
  );
});

final unreadNotificationsCountProvider = StateProvider<int>((ref) => 0);

final cartCountProvider = StateProvider<int>((ref) => 0);

final wishlistIdsProvider =
    StateNotifierProvider<WishlistNotifier, Set<String>>((ref) {
  return WishlistNotifier();
});

class WishlistNotifier extends StateNotifier<Set<String>> {
  WishlistNotifier() : super({'prod-1'});

  bool toggle(String productId) {
    if (state.contains(productId)) {
      state = {...state}..remove(productId);
      return false;
    } else {
      state = {...state, productId};
      return true;
    }
  }
}

final activeNavIndexProvider = StateProvider<int>((ref) => 0);
