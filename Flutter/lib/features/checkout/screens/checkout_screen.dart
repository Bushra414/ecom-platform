import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../../addresses/screens/addresses_screen.dart';
import '../../addresses/screens/map_location_picker_screen.dart';
import '../../auth/providers/auth_provider.dart';
import '../../cart/providers/cart_provider.dart';
import '../../home/providers/home_provider.dart';
import '../../orders/screens/orders_screen.dart';

class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  static const String _courierDelivery = 'courier_delivery';
  static const String _storePickup = 'store_pickup';

  final Map<String, String> _fulfillmentByStore = {};
  final TextEditingController _notesController = TextEditingController();
  int? _selectedAddressId;
  String _paymentMethod = 'cash_on_delivery';
  bool _submitting = false;
  bool _quoting = false;
  bool _quoteError = false;

  double? _quotedSubtotal;
  double? _quotedShippingFee;
  double? _quotedTotalAmount;
  double? _quotedDistanceKm;
  double? _quotedRatePerKm;
  double? _quotedGrossCost;
  double? _quotedSubsidy;
  String? _quotedSubsidyTierEn;
  String? _quotedSubsidyTierAr;
  double? _quotedSubsidyPercentage;
  String? _quoteToken;
  double? _quotedWeightKg;
  double? _quotedMaxWeightKg;
  bool _weightEligible = true;
  String? _weightViolationMessage;
  bool _requiresShippingAddress = true;
  Set<String> _allowedPaymentMethods = {'cash_on_delivery'};
  final Map<String, double> _quotedStoreShipping = {};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      final syncErr =
          await ref.read(cartProvider.notifier).syncLocalItemsToServer();
      if (mounted && syncErr != null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(syncErr)),
        );
      }
      if (mounted) {
        await _refreshQuote();
      }
    });
  }

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
  }

  String _formatEgp(double value, AppStrings strings) {
    final str = value.round().toString();
    final buffer = StringBuffer();
    for (int i = 0; i < str.length; i++) {
      final posFromEnd = str.length - i;
      buffer.write(str[i]);
      if (posFromEnd > 1 && posFromEnd % 3 == 1) buffer.write(',');
    }
    return '${buffer.toString()} ${strings.egpCurrency}';
  }

  Map<String, String> _buildFulfillments(CartState cart) {
    final fulfillments = <String, String>{};
    for (final storeId in cart.groupedByStore.keys) {
      fulfillments[storeId] = _fulfillmentByStore[storeId] ?? _courierDelivery;
    }
    return fulfillments;
  }

  bool _allStorePickup(CartState cart) {
    if (cart.groupedByStore.isEmpty) return false;
    return cart.groupedByStore.keys.every(
      (storeId) =>
          (_fulfillmentByStore[storeId] ?? _courierDelivery) == _storePickup,
    );
  }

  Future<void> _refreshQuote({int? addressIdOverride}) async {
    final cart = ref.read(cartProvider);
    if (cart.groupedByStore.isEmpty) return;

    setState(() {
      _quoting = true;
      _quoteError = false;
    });
    try {
      final dio = ref.read(dioProvider);
      final fulfillments = _buildFulfillments(cart);
      final res = await dio.post(
        ApiEndpoints.checkoutQuote,
        data: {
          if ((addressIdOverride ?? _selectedAddressId) != null)
            'address_id': addressIdOverride ?? _selectedAddressId,
          'fulfillments': fulfillments,
        },
      );
      final data = res.data?['data'] as Map<String, dynamic>?;
      if (!mounted || data == null) return;

      final allowed = (data['allowed_payment_methods'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map((m) => m['value'] as String?)
          .whereType<String>()
          .toSet();

      final storeShipping = <String, double>{};
      for (final s in (data['stores'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()) {
        final sid = s['store_id']?.toString();
        final fee = (s['shipping_fee'] as num?)?.toDouble();
        if (sid != null && fee != null) {
          storeShipping[sid] = fee;
        }
      }

      setState(() {
        final tier = data['subsidy_tier'] as Map<String, dynamic>?;
        _quoteToken = data['quote_token']?.toString();
        _quotedSubtotal = (data['subtotal'] as num?)?.toDouble();
        _quotedShippingFee = (data['shipping_fee'] as num?)?.toDouble();
        _quotedTotalAmount = (data['total_amount'] as num?)?.toDouble();
        _quotedDistanceKm = (data['delivery_distance_km'] as num?)?.toDouble();
        _quotedRatePerKm = (data['delivery_rate_per_km'] as num?)?.toDouble() ??
            (data['rate_per_km'] as num?)?.toDouble();
        _quotedGrossCost = (data['gross_delivery_cost'] as num?)?.toDouble();
        _quotedSubsidy = (data['subsidy_amount'] as num?)?.toDouble() ??
            (data['platform_subsidy'] as num?)?.toDouble();
        _quotedSubsidyTierEn = tier?['name_en']?.toString();
        _quotedSubsidyTierAr = tier?['name_ar']?.toString();
        _quotedSubsidyPercentage =
            (data['subsidy_percentage'] as num?)?.toDouble();
        _quotedWeightKg = (data['courier_weight_kg'] as num?)?.toDouble() ??
            (data['total_weight_kg'] as num?)?.toDouble();
        _quotedMaxWeightKg = (data['max_weight_kg'] as num?)?.toDouble();
        _weightEligible = data['weight_eligible'] as bool? ?? true;
        _weightViolationMessage = data['weight_violation_message'] as String?;
        _requiresShippingAddress =
            data['requires_shipping_address'] as bool? ?? true;
        if (allowed.isNotEmpty) {
          _allowedPaymentMethods = allowed;
          if (!_allowedPaymentMethods.contains(_paymentMethod)) {
            _paymentMethod = 'cash_on_delivery';
          }
        }
        _quotedStoreShipping
          ..clear()
          ..addAll(storeShipping);
      });
    } catch (_) {
      if (mounted) {
        setState(() => _quoteError = true);
      }
    } finally {
      if (mounted) setState(() => _quoting = false);
    }
  }

  Future<void> _placeOrder(
    AppStrings strings,
    CustomerAddressItem? selectedAddress,
  ) async {
    final cart = ref.read(cartProvider);
    final fulfillments = _buildFulfillments(cart);
    final needsAddress =
        fulfillments.values.any((v) => v == _courierDelivery);

    if (needsAddress && selectedAddress == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            strings.isAr
                ? 'يرجى إضافة أو اختيار عنوان توصيل أولاً.'
                : 'Please add or select a delivery address first.',
          ),
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final dio = ref.read(dioProvider);
      final notes = _notesController.text.trim();
      final res = await dio.post(
        ApiEndpoints.checkout,
        data: {
          if (selectedAddress != null) 'address_id': selectedAddress.id,
          'payment_method': _paymentMethod,
          'fulfillments': fulfillments,
          if (_quoteToken != null && _quoteToken!.isNotEmpty)
            'quote_token': _quoteToken,
          if (notes.isNotEmpty) 'customer_notes': notes,
        },
      );
      ref.read(cartProvider.notifier).clear();
      ref.invalidate(ordersListProvider);
      if (!mounted) return;

      final orderData = res.data?['data'] as Map<String, dynamic>?;
      final orderId = orderData?['id']?.toString() ?? '';
      final orderNumber = orderData?['order_number']?.toString() ?? '';
      final suborders = (orderData?['suborders'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();

      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (ctx) {
          final tokens = ctx.tokens;
          final reduceMotion = MediaQuery.disableAnimationsOf(ctx);
          return AlertDialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(tokens.radiusXl),
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: TweenAnimationBuilder<double>(
                    tween: Tween<double>(begin: reduceMotion ? 1.0 : 0.72, end: 1.0),
                    duration: reduceMotion ? Duration.zero : tokens.durationStandard,
                    curve: Curves.easeOutBack,
                    builder: (_, scale, child) =>
                        Transform.scale(scale: scale, child: child),
                    child: Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        color: tokens.statusSuccess.withValues(alpha: 0.14),
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: tokens.brandAccent.withValues(alpha: 0.55),
                          width: 2,
                        ),
                      ),
                      child: Icon(
                        Icons.check_rounded,
                        color: tokens.statusSuccess,
                        size: 34,
                      ),
                    ),
                  ),
                ),
                SizedBox(height: tokens.space16),
                Text(
                  strings.orderPlacedSuccess,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                  ),
                ),
                if (orderNumber.isNotEmpty) ...[
                  SizedBox(height: tokens.space8),
                  Center(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: tokens.brandAccentSoft,
                        borderRadius: BorderRadius.circular(tokens.radiusSm),
                      ),
                      child: Text(
                        '${strings.isAr ? 'رقم الطلب:' : 'Order #:'} $orderNumber',
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: tokens.brandAccentText,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                    ),
                  ),
                ],
                if (suborders.isNotEmpty) ...[
                  SizedBox(height: tokens.space12),
                  Container(
                    padding: EdgeInsets.all(tokens.space12),
                    decoration: BoxDecoration(
                      color: tokens.surfaceSubtle,
                      borderRadius: BorderRadius.circular(tokens.radiusMd),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: suborders.map((sub) {
                        final store = sub['store'] as Map<String, dynamic>?;
                        final storeName = strings.isAr
                            ? (store?['name_ar'] as String? ?? '')
                            : (store?['name_en'] as String? ?? '');
                        final pickup = sub['pickup_code'] as String?;
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 4),
                          child: Text(
                            pickup != null && pickup.isNotEmpty
                                ? '$storeName · ${strings.isAr ? 'كود الاستلام:' : 'Pickup:'} $pickup'
                                : '$storeName · ${sub['status_label'] ?? sub['status'] ?? ''}',
                            style: TextStyle(
                              fontSize: 12.5,
                              color: tokens.textPrimary,
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                  ),
                ],
              ],
            ),
            actions: [
              TextButton(
                key: const ValueKey<String>('checkout-my-orders-btn'),
                onPressed: () {
                  Navigator.pop(ctx);
                  context.go('/home');
                  ref.read(activeNavIndexProvider.notifier).state = 3;
                },
                child: Text(strings.isAr ? 'طلباتي' : 'My Orders'),
              ),
              if (orderId.isNotEmpty)
                ElevatedButton(
                  key: const ValueKey<String>('checkout-track-order-btn'),
                  onPressed: () {
                    Navigator.pop(ctx);
                    ref.read(activeNavIndexProvider.notifier).state = 3;
                    context.go('/home');
                    context.push('/orders/$orderId');
                  },
                  child: Text(strings.isAr ? 'تتبع الطلب' : 'Track Order'),
                ),
            ],
          );
        },
      );
    } on DioException catch (e) {
      if (!mounted) return;
      String? serverMessage;
      final data = e.response?.data;
      if (data is Map<String, dynamic>) {
        final errors = data['errors'];
        if (errors is Map<String, dynamic>) {
          for (final val in errors.values) {
            if (val is List && val.isNotEmpty && val.first is String) {
              serverMessage = val.first as String;
              break;
            }
          }
        }
        serverMessage ??= data['message'] as String?;
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            serverMessage?.isNotEmpty == true
                ? serverMessage!
                : (strings.isAr
                    ? 'تعذر تأكيد الطلب. تأكد من الاتصال والعنوان.'
                    : 'Could not place order. Please verify connection and address.'),
          ),
        ),
      );
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            strings.isAr
                ? 'تعذر تأكيد الطلب. تأكد من الاتصال والعنوان.'
                : 'Could not place order. Please verify connection and address.',
          ),
        ),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _showAddressPicker(
    List<CustomerAddressItem> addresses,
    int? currentId,
    bool isAr,
  ) {
    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              title: Text(
                isAr ? 'اختر عنوان التوصيل' : 'Select Delivery Address',
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
              trailing: TextButton.icon(
                onPressed: () async {
                  Navigator.pop(ctx);
                  final created = await Navigator.push<Map<String, dynamic>?>(
                    context,
                    MaterialPageRoute<Map<String, dynamic>?>(
                      builder: (_) => const MapLocationPickerScreen(),
                    ),
                  );
                  if (created != null && mounted) {
                    ref.invalidate(addressesListProvider);
                    final newId = (created['id'] as num?)?.toInt();
                    if (newId != null) {
                      setState(() => _selectedAddressId = newId);
                      _refreshQuote(addressIdOverride: newId);
                    }
                  }
                },
                icon: const Icon(Icons.add_location_alt_outlined, size: 18),
                label: Text(isAr ? 'تحديد بالخريطة' : 'Pick on Map'),
              ),
            ),
            const Divider(height: 1),
            ...addresses.map(
              (addr) => ListTile(
                leading: Icon(
                  addr.id == currentId
                      ? Icons.radio_button_checked_rounded
                      : Icons.radio_button_off_rounded,
                  color: Theme.of(context).brightness == Brightness.dark
                      ? AppColors.accent
                      : AppColors.accentTextLight,
                ),
                title: Text('${addr.label} · ${addr.recipientName}'),
                subtitle: Text('${addr.street}, ${addr.city}'),
                onTap: () {
                  Navigator.pop(ctx);
                  setState(() => _selectedAddressId = addr.id);
                  _refreshQuote(addressIdOverride: addr.id);
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authProvider);
    if (!auth.isAuthenticated) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          context.go('/login?redirect=%2Fcheckout&reason=checkout');
        }
      });
    }

    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final cart = ref.watch(cartProvider);
    final addressesAsync = ref.watch(addressesListProvider);
    final addresses = addressesAsync.valueOrNull ?? const <CustomerAddressItem>[];

    CustomerAddressItem? selectedAddress;
    if (addresses.isNotEmpty) {
      selectedAddress = addresses.firstWhere(
        (a) => a.id == _selectedAddressId,
        orElse: () => addresses.firstWhere(
          (a) => a.isDefault,
          orElse: () => addresses.first,
        ),
      );
      if (_selectedAddressId == null) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted && _selectedAddressId == null) {
            setState(() => _selectedAddressId = selectedAddress!.id);
            _refreshQuote(addressIdOverride: selectedAddress!.id);
          }
        });
      }
    }

    final tokens = context.tokens;
    final cardColor = tokens.surfaceElevated;
    final borderColor = tokens.borderSubtle;

    final storeGroups = cart.groupedByStore.entries.toList();
    final deliveryCount = storeGroups
        .where(
            (e) => (_fulfillmentByStore[e.key] ?? _courierDelivery) == _courierDelivery)
        .length;
    final subtotal = _quotedSubtotal ?? cart.subtotal;
    final shippingFee = _quotedShippingFee ?? (deliveryCount * 50.0);
    final totalAmount = _quotedTotalAmount ?? (subtotal + shippingFee);
    final allowCashInStore =
        _allowedPaymentMethods.contains('cash_in_store') || _allStorePickup(cart);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        backgroundColor: tokens.surfaceCanvas,
        title: Text(strings.checkoutTitle),
      ),
      body: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          // 1. Delivery Address
          Container(
            padding: EdgeInsets.all(tokens.space16),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(tokens.radiusLg),
              border: Border.all(color: borderColor),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: tokens.brandAccentSoft,
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                    border: Border.all(
                      color: tokens.brandAccent.withValues(alpha: 0.25),
                    ),
                  ),
                  child: Icon(
                    Icons.location_on_rounded,
                    size: 20,
                    color: tokens.brandAccentText,
                  ),
                ),
                SizedBox(width: tokens.space12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        strings.deliveryAddressLabel,
                        style: TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.w800,
                          color: tokens.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        selectedAddress != null
                            ? '${selectedAddress.label} · ${selectedAddress.street}, ${selectedAddress.city}'
                            : (_requiresShippingAddress
                                ? (isAr
                                    ? 'لا يوجد عنوان توصيل محفوظ'
                                    : 'No saved delivery address')
                                : (isAr
                                    ? 'غير مطلوب للاستلام من المتجر'
                                    : 'Not required for store pickup')),
                        style: TextStyle(
                          fontSize: 12.5,
                          color: tokens.textMuted,
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                ShaabyatiPressable(
                  key: const ValueKey<String>('checkout-change-address-btn'),
                  semanticLabel: addresses.isNotEmpty
                      ? (isAr ? 'تغيير' : 'Change')
                      : strings.addNewAddress,
                  excludeChildSemantics: true,
                  borderRadius: BorderRadius.circular(tokens.radiusSm),
                  onPressed: () async {
                    if (addresses.isNotEmpty) {
                      _showAddressPicker(addresses, selectedAddress?.id, isAr);
                    } else {
                      final created =
                          await Navigator.push<Map<String, dynamic>?>(
                        context,
                        MaterialPageRoute<Map<String, dynamic>?>(
                          builder: (_) => const MapLocationPickerScreen(),
                        ),
                      );
                      if (created != null && mounted) {
                        ref.invalidate(addressesListProvider);
                        final newId = (created['id'] as num?)?.toInt();
                        if (newId != null) {
                          setState(() => _selectedAddressId = newId);
                          _refreshQuote(addressIdOverride: newId);
                        }
                      }
                    }
                  },
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: tokens.surfaceSubtle,
                      borderRadius: BorderRadius.circular(tokens.radiusSm),
                      border: Border.all(color: borderColor),
                    ),
                    child: Text(
                      addresses.isNotEmpty
                          ? (isAr ? 'تغيير' : 'Change')
                          : strings.addNewAddress,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: tokens.brandAccentText,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space12),

          // 2. Per-Merchant Fulfillment
          ...storeGroups.map((entry) {
            final storeId = entry.key;
            final storeName = entry.value.first.storeName;
            final mode = _fulfillmentByStore[storeId] ?? _courierDelivery;
            final storeShip = _quotedStoreShipping[storeId];
            final isDelivery = mode == _courierDelivery;
            return Container(
              margin: EdgeInsets.only(bottom: tokens.space12),
              padding: EdgeInsets.all(tokens.space16),
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: BorderRadius.circular(tokens.radiusLg),
                border: Border.all(color: borderColor),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 32,
                        height: 32,
                        decoration: BoxDecoration(
                          color: tokens.surfaceSubtle,
                          borderRadius: BorderRadius.circular(tokens.radiusSm),
                          border: Border.all(color: borderColor),
                        ),
                        child: Icon(
                          Icons.storefront_outlined,
                          size: 17,
                          color: tokens.textMuted,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          storeName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 14.5,
                            fontWeight: FontWeight.w800,
                            color: tokens.textPrimary,
                          ),
                        ),
                      ),
                      if (storeShip != null) ...[
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: tokens.brandAccentSoft,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(
                              color:
                                  tokens.brandAccent.withValues(alpha: 0.35),
                            ),
                          ),
                          child: Text(
                            storeShip == 0
                                ? (isAr ? 'مجاني' : 'FREE')
                                : _formatEgp(storeShip, strings),
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: tokens.brandAccentText,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                  SizedBox(height: tokens.space12),
                  Row(
                    children: [
                      Expanded(
                        child: ShaabyatiPressable(
                          selected: isDelivery,
                          semanticLabel: strings.deliveryOption,
                          excludeChildSemantics: true,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          onPressed: () {
                            setState(() {
                              _fulfillmentByStore[storeId] = _courierDelivery;
                              if (_paymentMethod == 'cash_in_store') {
                                _paymentMethod = 'cash_on_delivery';
                              }
                            });
                            _refreshQuote();
                          },
                          child: Container(
                            height: 44,
                            padding:
                                const EdgeInsets.symmetric(horizontal: 10),
                            decoration: BoxDecoration(
                              color: isDelivery
                                  ? tokens.statusSuccess
                                  : tokens.surfaceSubtle,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusMd),
                              border: Border.all(
                                color: isDelivery
                                    ? tokens.statusSuccess
                                    : borderColor,
                              ),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                if (isDelivery) ...[
                                  Icon(
                                    Icons.check_rounded,
                                    size: 16,
                                    color: tokens.brandPrimary,
                                  ),
                                  const SizedBox(width: 6),
                                ],
                                Flexible(
                                  child: Text(
                                    strings.deliveryOption,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                      color: isDelivery
                                          ? tokens.brandPrimary
                                          : tokens.textPrimary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: ShaabyatiPressable(
                          selected: !isDelivery,
                          semanticLabel: strings.pickupOption,
                          excludeChildSemantics: true,
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                          onPressed: () {
                            setState(() =>
                                _fulfillmentByStore[storeId] = _storePickup);
                            _refreshQuote();
                          },
                          child: Container(
                            height: 44,
                            padding:
                                const EdgeInsets.symmetric(horizontal: 10),
                            decoration: BoxDecoration(
                              color: !isDelivery
                                  ? tokens.statusSuccess
                                  : tokens.surfaceSubtle,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusMd),
                              border: Border.all(
                                color: !isDelivery
                                    ? tokens.statusSuccess
                                    : borderColor,
                              ),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                if (!isDelivery) ...[
                                  Icon(
                                    Icons.check_rounded,
                                    size: 16,
                                    color: tokens.brandPrimary,
                                  ),
                                  const SizedBox(width: 6),
                                ],
                                Flexible(
                                  child: Text(
                                    strings.pickupOption,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                      color: !isDelivery
                                          ? tokens.brandPrimary
                                          : tokens.textPrimary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            );
          }),

          // 3. Payment Method & Notes
          Container(
            padding: EdgeInsets.all(tokens.space16),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(tokens.radiusLg),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  strings.paymentMethodLabel,
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w800,
                    color: tokens.textPrimary,
                  ),
                ),
                SizedBox(height: tokens.space12),
                _PaymentOptionTile(
                  title: strings.cashOnDelivery,
                  selected: _paymentMethod == 'cash_on_delivery',
                  enabled: true,
                  onTap: () =>
                      setState(() => _paymentMethod = 'cash_on_delivery'),
                ),
                const SizedBox(height: 8),
                _PaymentOptionTile(
                  title: strings.cashInStore,
                  subtitle: allowCashInStore
                      ? null
                      : (isAr
                          ? 'متاح فقط عند اختيار الاستلام من المحل لجميع الشحنات'
                          : 'Available when all shipments use Store Pickup'),
                  selected: _paymentMethod == 'cash_in_store',
                  enabled: allowCashInStore,
                  onTap: allowCashInStore
                      ? () => setState(() => _paymentMethod = 'cash_in_store')
                      : null,
                ),
                SizedBox(height: tokens.space12),
                TextField(
                  controller: _notesController,
                  maxLines: 2,
                  decoration: InputDecoration(
                    hintText: isAr
                        ? 'ملاحظات التوصيل أو المتجر (اختياري)'
                        : 'Delivery or Store Notes (Optional)',
                    hintStyle: TextStyle(
                      fontSize: 13,
                      color: tokens.textMuted,
                    ),
                    filled: true,
                    fillColor: tokens.surfaceSubtle,
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(tokens.radiusMd),
                      borderSide: BorderSide(color: borderColor),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(tokens.radiusMd),
                      borderSide: BorderSide(color: borderColor),
                    ),
                    isDense: true,
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space12),

          // 4. Order Summary
          Container(
            padding: EdgeInsets.all(tokens.space16),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(tokens.radiusLg),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      strings.subtotalLabel,
                      style: TextStyle(fontSize: 13, color: tokens.textMuted),
                    ),
                    Text(
                      _formatEgp(subtotal, strings),
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w700,
                        color: tokens.textPrimary,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      strings.shippingFeeLabel,
                      style: TextStyle(fontSize: 13, color: tokens.textMuted),
                    ),
                    _quoting
                        ? const SizedBox(
                            width: 14,
                            height: 14,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(
                            shippingFee == 0
                                ? (isAr ? 'مجاني' : 'FREE')
                                : _formatEgp(shippingFee, strings),
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: tokens.textPrimary,
                              fontFeatures: const [
                                FontFeature.tabularFigures(),
                              ],
                            ),
                          ),
                  ],
                ),
                if (_quotedDistanceKm != null) ...[
                  const SizedBox(height: 6),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        _quotedDistanceKm != null
                            ? (isAr
                                ? 'المسافة التقديرية (${(_quotedRatePerKm ?? 11).round()} ج.م/كم)'
                                : 'Est. straight-line distance (${(_quotedRatePerKm ?? 11).round()} EGP/km)')
                            : '',
                        style: TextStyle(
                            fontSize: 12, color: context.tokens.textMuted),
                      ),
                      Text(
                        '${_quotedDistanceKm!.toStringAsFixed(1)} ${isAr ? 'كم' : 'km'}',
                        style: TextStyle(
                            fontSize: 12, color: context.tokens.textMuted),
                      ),
                    ],
                  ),
                ],
                if ((_quotedGrossCost ?? 0) > 0) ...[
                  const SizedBox(height: 4),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        isAr ? 'التكلفة الإجمالية للتوصيل' : 'Gross Delivery Cost',
                        style: TextStyle(
                            fontSize: 12, color: context.tokens.textMuted),
                      ),
                      Text(
                        _formatEgp(_quotedGrossCost!, strings),
                        style: TextStyle(
                            fontSize: 12, color: context.tokens.textMuted),
                      ),
                    ],
                  ),
                ],
                if ((_quotedGrossCost ?? 0) > 0 && (_quotedSubsidy ?? 0) > 0) ...[
                  const SizedBox(height: 4),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          () {
                            final base = isAr
                                ? 'دعم شعبياتي للتوصيل'
                                : 'Shaabyati Delivery Subsidy';
                            final tierName = isAr
                                ? (_quotedSubsidyTierAr ?? _quotedSubsidyTierEn)
                                : _quotedSubsidyTierEn;
                            final pct = _quotedSubsidyPercentage;
                            if (tierName != null &&
                                tierName.isNotEmpty &&
                                pct != null) {
                              return '$base ($tierName · ${pct.round()}%)';
                            }
                            return base;
                          }(),
                          style: const TextStyle(
                              fontSize: 12, color: AppColors.success),
                        ),
                      ),
                      Text(
                        '-${_formatEgp(_quotedSubsidy!, strings)}',
                        style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: AppColors.success),
                      ),
                    ],
                  ),
                ],
                if ((_quotedWeightKg ?? 0) > 0) ...[
                  const SizedBox(height: 4),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        isAr ? 'الوزن التقديري للتوصيل' : 'Estimated Delivery Weight',
                        style: TextStyle(
                          fontSize: 12,
                          color: _weightEligible
                              ? context.tokens.textMuted
                              : context.tokens.statusError,
                        ),
                      ),
                      Text(
                        '${_quotedWeightKg!.toStringAsFixed(1)} / ${(_quotedMaxWeightKg ?? 20).toStringAsFixed(0)} ${isAr ? 'كجم' : 'kg'}',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: _weightEligible
                              ? context.tokens.textMuted
                              : context.tokens.statusError,
                        ),
                      ),
                    ],
                  ),
                ],
                if (!_weightEligible && _weightViolationMessage != null) ...[
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: AppColors.error.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                          color: AppColors.error.withValues(alpha: 0.35)),
                    ),
                    child: Text(
                      _weightViolationMessage!,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppColors.error,
                      ),
                    ),
                  ),
                ],
                if (_quoteError) ...[
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          isAr
                              ? 'تم استخدام تقدير مبدئي للشحن (تعذر تحديث السعر).'
                              : 'Using estimated shipping (live quote unavailable).',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: context.tokens.brandAccentText,
                          ),
                        ),
                      ),
                      TextButton(
                        onPressed: _quoting ? null : () => _refreshQuote(),
                        child: Text(isAr ? 'تحديث' : 'Retry'),
                      ),
                    ],
                  ),
                ],
                const Divider(height: 18),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(strings.totalAmountLabel,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w800)),
                    Text(
                      _formatEgp(totalAmount, strings),
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: context.tokens.brandAccentText,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: ElevatedButton(
            key: const ValueKey<String>('checkout-place-order-btn'),
            onPressed: (_submitting || !_weightEligible)
                ? null
                : () => _placeOrder(strings, selectedAddress),
            style: ElevatedButton.styleFrom(
              backgroundColor: tokens.brandAccent,
              foregroundColor: tokens.brandPrimary,
              minimumSize: const Size.fromHeight(50),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(tokens.radiusMd),
              ),
            ),
            child: _submitting
                ? SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.2,
                      color: tokens.brandPrimary,
                    ),
                  )
                : Text(
                    strings.placeOrderCta,
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
          ),
        ),
      ),
    );
  }
}

class _PaymentOptionTile extends StatelessWidget {
  final String title;
  final String? subtitle;
  final bool selected;
  final bool enabled;
  final VoidCallback? onTap;

  const _PaymentOptionTile({
    required this.title,
    this.subtitle,
    required this.selected,
    required this.enabled,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return ShaabyatiPressable(
      enabled: enabled,
      selected: selected,
      semanticLabel: title,
      excludeChildSemantics: true,
      borderRadius: BorderRadius.circular(tokens.radiusMd),
      onPressed: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: tokens.surfaceSubtle,
          borderRadius: BorderRadius.circular(tokens.radiusMd),
          border: Border.all(
            color: selected ? tokens.brandAccent : tokens.borderSubtle,
            width: selected ? 1.3 : 1,
          ),
        ),
        child: Row(
          children: [
            Icon(
              selected
                  ? Icons.radio_button_checked_rounded
                  : Icons.radio_button_off_rounded,
              size: 20,
              color: selected ? tokens.brandAccentText : tokens.textMuted,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: enabled ? tokens.textPrimary : tokens.textMuted,
                    ),
                  ),
                  if (subtitle != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      subtitle!,
                      style: TextStyle(
                        fontSize: 11,
                        color: tokens.textMuted,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
