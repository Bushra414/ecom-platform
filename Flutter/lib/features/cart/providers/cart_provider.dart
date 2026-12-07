import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../auth/providers/auth_provider.dart';
import '../../home/models/home_models.dart';
import '../../home/providers/home_provider.dart';

class CartLineItem {
  final int? remoteId;
  final String listingId;
  final String productSlug;
  final String nameAr;
  final String nameEn;
  final String storeId;
  final String storeName;
  final String? district;
  final String? imageUrl;
  final Map<String, dynamic>? selectedColor;
  final double unitPrice;
  final int quantity;
  final int maxStock;
  final bool priceChanged;
  final bool hasIssue;
  final String? issueMessage;

  const CartLineItem({
    this.remoteId,
    required this.listingId,
    required this.productSlug,
    required this.nameAr,
    required this.nameEn,
    required this.storeId,
    required this.storeName,
    this.district,
    this.imageUrl,
    this.selectedColor,
    required this.unitPrice,
    required this.quantity,
    this.maxStock = 10,
    this.priceChanged = false,
    this.hasIssue = false,
    this.issueMessage,
  });

  double get lineTotal => unitPrice * quantity;

  String get colorHexKey =>
      (selectedColor?['hex'] as String? ?? '').trim().toUpperCase();

  String get lineKey => '${listingId}_$colorHexKey';

  CartLineItem copyWith({int? quantity}) {
    return CartLineItem(
      remoteId: remoteId,
      listingId: listingId,
      productSlug: productSlug,
      nameAr: nameAr,
      nameEn: nameEn,
      storeId: storeId,
      storeName: storeName,
      district: district,
      imageUrl: imageUrl,
      selectedColor: selectedColor,
      unitPrice: unitPrice,
      quantity: quantity ?? this.quantity,
      maxStock: maxStock,
      priceChanged: priceChanged,
      hasIssue: hasIssue,
      issueMessage: issueMessage,
    );
  }
}

class CartState {
  final List<CartLineItem> items;
  final bool isSyncing;
  final String? error;

  const CartState({
    this.items = const [],
    this.isSyncing = false,
    this.error,
  });

  int get totalQuantity => items.fold(0, (sum, i) => sum + i.quantity);
  double get subtotal => items.fold(0.0, (sum, i) => sum + i.lineTotal);
  bool get hasBlockingIssues => items.any((i) => i.hasIssue);

  Map<String, List<CartLineItem>> get groupedByStore {
    final map = <String, List<CartLineItem>>{};
    for (final item in items) {
      map.putIfAbsent(item.storeId, () => []).add(item);
    }
    return map;
  }
}

class CartNotifier extends StateNotifier<CartState> {
  final Ref _ref;
  final Dio _dio;

  CartNotifier(this._ref, this._dio) : super(const CartState());

  String _extractDioError(Object error, String fallback) {
    if (error is DioException) {
      final data = error.response?.data;
      if (data is Map<String, dynamic>) {
        final errors = data['errors'];
        if (errors is Map<String, dynamic>) {
          for (final v in errors.values) {
            if (v is List && v.isNotEmpty && v.first is String) {
              return v.first as String;
            }
          }
        }
        final msg = data['message'] as String?;
        if (msg != null && msg.isNotEmpty) {
          return msg;
        }
      }
    }
    return fallback;
  }

  List<CartLineItem> _parseCartItems(Map<String, dynamic>? data) {
    final isAr = _ref.read(localeProvider).languageCode == 'ar';
    final rawStores = data?['stores'];
    final stores = rawStores is List
        ? rawStores
        : rawStores is Map
            ? rawStores.values.toList()
            : const <dynamic>[];
    final parsed = <CartLineItem>[];
    for (final s in stores.whereType<Map<String, dynamic>>()) {
      final storeId = s['store_id']?.toString() ?? '';
      final storeNameAr = s['store_name_ar'] as String?;
      final storeNameEn = s['store_name_en'] as String?;
      final storeName = isAr
          ? (storeNameAr ?? storeNameEn ?? 'Store')
          : (storeNameEn ?? storeNameAr ?? 'Store');
      final district = isAr
          ? (s['market_name_ar'] as String? ?? s['market_name_en'] as String?)
          : (s['market_name_en'] as String? ?? s['market_name_ar'] as String?);
      final rawItems = s['items'];
      final storeItems = rawItems is List
          ? rawItems
          : rawItems is Map
              ? rawItems.values.toList()
              : const <dynamic>[];
      for (final item in storeItems.whereType<Map<String, dynamic>>()) {
        final rawColor = item['selected_color'];
        parsed.add(
          CartLineItem(
            remoteId: (item['id'] as num?)?.toInt(),
            listingId: item['listing_id']?.toString() ?? '',
            productSlug: item['product_slug'] as String? ?? '',
            nameAr: item['product_name_ar'] as String? ?? '',
            nameEn: item['product_name_en'] as String? ?? '',
            storeId: storeId,
            storeName: storeName,
            district: district,
            imageUrl: item['image_url'] as String?,
            selectedColor:
                rawColor is Map<String, dynamic> ? rawColor : null,
            unitPrice: (item['unit_price'] as num?)?.toDouble() ?? 0,
            quantity: (item['quantity'] as num?)?.toInt() ?? 1,
            maxStock: (item['stock_available'] as num?)?.toInt() ?? 10,
            priceChanged: item['price_changed'] as bool? ?? false,
            hasIssue: item['has_issue'] as bool? ?? false,
            issueMessage: item['issue_message'] as String?,
          ),
        );
      }
    }
    return parsed;
  }

  Future<void> syncFromServer() async {
    final auth = _ref.read(authProvider);
    if (!auth.isAuthenticated) return;
    state = CartState(items: state.items, isSyncing: true);
    try {
      final res = await _dio.get(ApiEndpoints.cart);
      final data = res.data?['data'] as Map<String, dynamic>?;
      final parsed = _parseCartItems(data);
      state = CartState(items: parsed);
      _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
    } catch (e) {
      state = CartState(
        items: state.items,
        error: _extractDioError(e, 'Unable to refresh cart.'),
      );
    }
  }

  Future<String?> addProductSummary(
    ProductItem item, {
    required bool isAr,
    int quantity = 1,
  }) async {
    return addItem(
      CartLineItem(
        listingId: item.listingId,
        productSlug: item.slug,
        nameAr: item.nameAr,
        nameEn: item.nameEn,
        storeId: item.storeId ?? item.storeName ?? 'shaabyati-store',
        storeName:
            item.storeName ?? (isAr ? 'متجر شعبياتي' : 'Shaabyati Store'),
        district: item.districtName,
        imageUrl: item.imageUrl,
        unitPrice: item.price,
        quantity: quantity,
        maxStock: item.stock,
      ),
    );
  }

  Future<String?> addItem(CartLineItem item) async {
    final previousItems = [...state.items];
    final idx = state.items.indexWhere((e) => e.lineKey == item.lineKey);
    final updated = [...state.items];
    if (idx >= 0) {
      final existing = updated[idx];
      updated[idx] =
          existing.copyWith(quantity: existing.quantity + item.quantity);
    } else {
      updated.add(item);
    }
    state = CartState(items: updated);
    _ref.read(cartCountProvider.notifier).state = state.totalQuantity;

    if (_ref.read(authProvider).isAuthenticated && item.listingId.isNotEmpty) {
      try {
        final res = await _dio.post(
          ApiEndpoints.cartItems,
          data: {
            'listing_id': item.listingId,
            'quantity': item.quantity,
            if (item.selectedColor != null) 'selected_color': item.selectedColor,
          },
        );
        final data = res.data?['data'] as Map<String, dynamic>?;
        if (data != null) {
          final parsed = _parseCartItems(data);
          state = CartState(items: parsed);
          _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        }
        return null;
      } catch (e) {
        final err = _extractDioError(e, 'Could not add item to cart.');
        state = CartState(items: previousItems, error: err);
        _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        return err;
      }
    }
    return null;
  }

  Future<String?> syncLocalItemsToServer() async {
    final auth = _ref.read(authProvider);
    if (!auth.isAuthenticated) return null;

    final unsynced = state.items.where((i) => i.remoteId == null).toList();
    if (unsynced.isEmpty) {
      await syncFromServer();
      return state.error;
    }

    String? firstError;
    for (final item in unsynced) {
      try {
        await _dio.post(
          ApiEndpoints.cartItems,
          data: {
            'listing_id': item.listingId,
            'quantity': item.quantity,
            if (item.selectedColor != null) 'selected_color': item.selectedColor,
          },
        );
      } catch (e) {
        firstError ??= _extractDioError(
          e,
          'Some cart items could not be synced.',
        );
      }
    }

    await syncFromServer();
    if (firstError != null) {
      state = CartState(items: state.items, error: firstError);
    }
    return firstError;
  }

  Future<String?> updateQuantity(String lineKey, int quantity) async {
    if (quantity <= 0) {
      return removeItem(lineKey);
    }
    final previousItems = [...state.items];
    final target =
        state.items.where((e) => e.lineKey == lineKey).firstOrNull;
    final updated = state.items
        .map((e) => e.lineKey == lineKey ? e.copyWith(quantity: quantity) : e)
        .toList();
    state = CartState(items: updated);
    _ref.read(cartCountProvider.notifier).state = state.totalQuantity;

    if (target?.remoteId != null && _ref.read(authProvider).isAuthenticated) {
      try {
        final res = await _dio.patch(
          ApiEndpoints.cartItem(target!.remoteId!),
          data: {'quantity': quantity},
        );
        final data = res.data?['data'] as Map<String, dynamic>?;
        if (data != null) {
          state = CartState(items: _parseCartItems(data));
          _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        }
        return null;
      } catch (e) {
        final err = _extractDioError(e, 'Unable to update quantity.');
        state = CartState(items: previousItems, error: err);
        _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        return err;
      }
    }
    return null;
  }

  Future<String?> removeItem(String lineKey) async {
    final previousItems = [...state.items];
    final target =
        state.items.where((e) => e.lineKey == lineKey).firstOrNull;
    final updated = state.items.where((e) => e.lineKey != lineKey).toList();
    state = CartState(items: updated);
    _ref.read(cartCountProvider.notifier).state = state.totalQuantity;

    if (target?.remoteId != null && _ref.read(authProvider).isAuthenticated) {
      try {
        final res = await _dio.delete(ApiEndpoints.cartItem(target!.remoteId!));
        final data = res.data?['data'] as Map<String, dynamic>?;
        if (data != null) {
          state = CartState(items: _parseCartItems(data));
          _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        }
        return null;
      } catch (e) {
        final err = _extractDioError(e, 'Unable to remove item.');
        state = CartState(items: previousItems, error: err);
        _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        return err;
      }
    }
    return null;
  }

  Future<String?> clearAll() async {
    final previousItems = [...state.items];
    clear();
    if (_ref.read(authProvider).isAuthenticated) {
      try {
        await _dio.delete(ApiEndpoints.cart);
        return null;
      } catch (e) {
        final err = _extractDioError(e, 'Unable to clear cart.');
        state = CartState(items: previousItems, error: err);
        _ref.read(cartCountProvider.notifier).state = state.totalQuantity;
        return err;
      }
    }
    return null;
  }

  void clear() {
    state = const CartState();
    _ref.read(cartCountProvider.notifier).state = 0;
  }
}

final cartProvider = StateNotifierProvider<CartNotifier, CartState>(
  (ref) => CartNotifier(ref, ref.watch(dioProvider)),
);
