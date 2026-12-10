import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/storage/token_storage.dart';
import '../../auth/providers/auth_provider.dart';
import '../models/merchant_models.dart';

class MerchantContextState {
  final bool loading;
  final String? errorMessage;
  final List<MerchantBusinessSummary> businesses;
  final MerchantBusinessSummary? activeBusiness;
  final List<MerchantStoreSummary> stores;
  final String? selectedStoreId; // null or 'all' => All Stores overview

  const MerchantContextState({
    this.loading = false,
    this.errorMessage,
    this.businesses = const [],
    this.activeBusiness,
    this.stores = const [],
    this.selectedStoreId,
  });

  MerchantStoreSummary? get activeStore {
    if (selectedStoreId == null || selectedStoreId == 'all') {
      return null;
    }
    for (final s in stores) {
      if (s.id == selectedStoreId) return s;
    }
    return null;
  }

  MerchantContextState copyWith({
    bool? loading,
    String? errorMessage,
    List<MerchantBusinessSummary>? businesses,
    MerchantBusinessSummary? activeBusiness,
    List<MerchantStoreSummary>? stores,
    String? selectedStoreId,
    bool clearSelectedStore = false,
    bool clearActiveBusiness = false,
  }) {
    return MerchantContextState(
      loading: loading ?? this.loading,
      errorMessage: errorMessage,
      businesses: businesses ?? this.businesses,
      activeBusiness:
          clearActiveBusiness ? null : (activeBusiness ?? this.activeBusiness),
      stores: stores ?? this.stores,
      selectedStoreId: clearSelectedStore
          ? null
          : (selectedStoreId ?? this.selectedStoreId),
    );
  }
}

class MerchantContextNotifier extends StateNotifier<MerchantContextState> {
  final Dio _dio;
  final TokenStorage _storage;

  MerchantContextNotifier(this._dio, this._storage)
      : super(const MerchantContextState());

  Future<void> load() async {
    final isAr = _storage.getLocale() == 'ar';
    state = state.copyWith(loading: true, errorMessage: null);

    try {
      final bizRes = await _dio.get(ApiEndpoints.merchantBusinesses);
      if (!mounted) return;

      final rawBiz = (bizRes.data?['data'] as List<dynamic>?) ?? const [];
      final businesses = rawBiz
          .whereType<Map<String, dynamic>>()
          .map(MerchantBusinessSummary.fromJson)
          .toList();

      if (businesses.isEmpty) {
        state = const MerchantContextState(loading: false);
        return;
      }

      final savedBizId = _storage.getActiveBusinessId();
      final activeBiz = businesses.firstWhere(
        (b) => b.id == savedBizId,
        orElse: () => businesses.first,
      );
      await _storage.setActiveBusinessId(activeBiz.id);

      final storesRes = await _dio.get(
        ApiEndpoints.merchantStores(activeBiz.id),
      );
      if (!mounted) return;

      final rawStores =
          (storesRes.data?['data'] as List<dynamic>?) ?? const [];
      final stores = rawStores
          .whereType<Map<String, dynamic>>()
          .map(MerchantStoreSummary.fromJson)
          .toList();

      final savedStoreId = _storage.getActiveStoreId();
      String? resolvedStoreId;
      if (savedStoreId == 'all') {
        resolvedStoreId = 'all';
      } else if (savedStoreId != null &&
          stores.any((s) => s.id == savedStoreId)) {
        resolvedStoreId = savedStoreId;
      } else if (stores.isNotEmpty) {
        resolvedStoreId = stores.first.id;
        await _storage.setActiveStoreId(resolvedStoreId);
      }

      state = MerchantContextState(
        loading: false,
        businesses: businesses,
        activeBusiness: activeBiz,
        stores: stores,
        selectedStoreId: resolvedStoreId,
      );
    } on DioException catch (e) {
      if (!mounted) return;
      state = state.copyWith(
        loading: false,
        errorMessage: ApiException.fromDioException(e, isArabic: isAr).message,
      );
    } catch (_) {
      if (!mounted) return;
      state = state.copyWith(
        loading: false,
        errorMessage: isAr
            ? 'تعذر تحميل بيانات النشاط التجاري.'
            : 'Could not load merchant workspace.',
      );
    }
  }

  Future<void> selectStore(String? storeId) async {
    final clean = storeId ?? 'all';
    await _storage.setActiveStoreId(clean);
    if (!mounted) return;
    state = state.copyWith(selectedStoreId: clean);
  }

  void clear() {
    state = const MerchantContextState();
  }
}

final merchantContextProvider =
    StateNotifierProvider<MerchantContextNotifier, MerchantContextState>((ref) {
  final notifier = MerchantContextNotifier(
    ref.watch(dioProvider),
    ref.watch(sharedPreferencesProvider),
  );

  final auth = ref.watch(authProvider);
  if (auth.isAuthenticated) {
    Future.microtask(notifier.load);
  } else if (auth.status == AuthStatus.unauthenticated) {
    Future.microtask(notifier.clear);
  }

  return notifier;
});
