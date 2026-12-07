import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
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

    setState(() => _quoting = true);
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
      // Keep local fallback estimate if offline or unauthenticated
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
        builder: (ctx) => AlertDialog(
          title: Row(
            children: [
              const Icon(Icons.check_circle_rounded, color: Colors.green),
              const SizedBox(width: 8),
              Expanded(child: Text(strings.orderPlacedSuccess)),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (orderNumber.isNotEmpty)
                Text(
                  '${strings.isAr ? 'رقم الطلب:' : 'Order #:'} $orderNumber',
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
              if (suborders.isNotEmpty) ...[
                const SizedBox(height: 10),
                ...suborders.map((sub) {
                  final store = sub['store'] as Map<String, dynamic>?;
                  final storeName = strings.isAr
                      ? (store?['name_ar'] as String? ?? '')
                      : (store?['name_en'] as String? ?? '');
                  final pickup = sub['pickup_code'] as String?;
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 6),
                    child: Text(
                      pickup != null && pickup.isNotEmpty
                          ? '$storeName · ${strings.isAr ? 'كود الاستلام:' : 'Pickup:'} $pickup'
                          : '$storeName · ${sub['status_label'] ?? sub['status'] ?? ''}',
                      style: const TextStyle(fontSize: 12.5),
                    ),
                  );
                }),
              ],
            ],
          ),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.pop(ctx);
                context.go('/home');
                ref.read(activeNavIndexProvider.notifier).state = 3;
              },
              child: Text(strings.isAr ? 'طلباتي' : 'My Orders'),
            ),
            if (orderId.isNotEmpty)
              ElevatedButton(
                onPressed: () {
                  Navigator.pop(ctx);
                  ref.read(activeNavIndexProvider.notifier).state = 3;
                  context.go('/home');
                  context.push('/orders/$orderId');
                },
                child: Text(strings.isAr ? 'تتبع الطلب' : 'Track Order'),
              ),
          ],
        ),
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
                  color: AppColors.accentHover,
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

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : AppColors.cardLight;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;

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
      appBar: AppBar(title: Text(strings.checkoutTitle)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // 1. Delivery Address
          Material(
            color: cardColor,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: BorderSide(color: borderColor),
            ),
            clipBehavior: Clip.antiAlias,
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.location_on_rounded,
                  color: AppColors.accentHover),
              title: Text(strings.deliveryAddressLabel,
                  style: const TextStyle(fontWeight: FontWeight.w800)),
              subtitle: Text(
                selectedAddress != null
                    ? '${selectedAddress.label} · ${selectedAddress.street}, ${selectedAddress.city}'
                    : (_requiresShippingAddress
                        ? (isAr
                            ? 'لا يوجد عنوان توصيل محفوظ'
                            : 'No saved delivery address')
                        : (isAr
                            ? 'غير مطلوب للاستلام من المتجر'
                            : 'Not required for store pickup')),
              ),
              trailing: TextButton(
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
                child: Text(
                  addresses.isNotEmpty
                      ? (isAr ? 'تغيير' : 'Change')
                      : strings.addNewAddress,
                ),
              ),
            ),
          ),
          ),
          const SizedBox(height: 14),

          // 2. Per-Merchant Fulfillment
          ...storeGroups.map((entry) {
            final storeId = entry.key;
            final storeName = entry.value.first.storeName;
            final mode = _fulfillmentByStore[storeId] ?? _courierDelivery;
            final storeShip = _quotedStoreShipping[storeId];
            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: borderColor),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(storeName,
                            style: const TextStyle(
                                fontSize: 14.5, fontWeight: FontWeight.w800)),
                      ),
                      if (storeShip != null)
                        Text(
                          storeShip == 0
                              ? (isAr ? 'مجاني' : 'FREE')
                              : _formatEgp(storeShip, strings),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: AppColors.accentHover,
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      ChoiceChip(
                        label: Text(strings.deliveryOption),
                        selected: mode == _courierDelivery,
                        onSelected: (_) {
                          setState(() {
                            _fulfillmentByStore[storeId] = _courierDelivery;
                            if (_paymentMethod == 'cash_in_store') {
                              _paymentMethod = 'cash_on_delivery';
                            }
                          });
                          _refreshQuote();
                        },
                      ),
                      const SizedBox(width: 8),
                      ChoiceChip(
                        label: Text(strings.pickupOption),
                        selected: mode == _storePickup,
                        onSelected: (_) {
                          setState(() => _fulfillmentByStore[storeId] = _storePickup);
                          _refreshQuote();
                        },
                      ),
                    ],
                  ),
                ],
              ),
            );
          }),

          // 3. Payment Method
          Material(
            color: cardColor,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: BorderSide(color: borderColor),
            ),
            clipBehavior: Clip.antiAlias,
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(strings.paymentMethodLabel,
                    style: const TextStyle(
                        fontSize: 14.5, fontWeight: FontWeight.w800)),
                RadioGroup<String>(
                  groupValue: _paymentMethod,
                  onChanged: (v) {
                    if (v != null) setState(() => _paymentMethod = v);
                  },
                  child: Column(
                    children: [
                      RadioListTile<String>(
                        value: 'cash_on_delivery',
                        title: Text(strings.cashOnDelivery),
                      ),
                      RadioListTile<String>(
                        value: 'cash_in_store',
                        enabled: allowCashInStore,
                        title: Text(strings.cashInStore),
                        subtitle: allowCashInStore
                            ? null
                            : Text(
                                isAr
                                    ? 'متاح فقط عند اختيار الاستلام من المحل لجميع الشحنات'
                                    : 'Available when all shipments use Store Pickup',
                                style: const TextStyle(fontSize: 11),
                              ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: _notesController,
                  maxLines: 2,
                  decoration: InputDecoration(
                    labelText: isAr
                        ? 'ملاحظات التوصيل أو المتجر (اختياري)'
                        : 'Delivery or Store Notes (Optional)',
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    isDense: true,
                  ),
                ),
              ],
            ),
          ),
          ),
          const SizedBox(height: 14),

          // 4. Order Summary
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(strings.subtotalLabel),
                    Text(_formatEgp(subtotal, strings)),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(strings.shippingFeeLabel),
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
                          ),
                  ],
                ),
                if (_quotedDistanceKm != null) ...[
                  const SizedBox(height: 6),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        isAr
                            ? 'المسافة التقديرية (${(_quotedRatePerKm ?? 11).round()} ج.م/كم)'
                            : 'Est. straight-line distance (${(_quotedRatePerKm ?? 11).round()} EGP/km)',
                        style: const TextStyle(
                            fontSize: 12, color: AppColors.textMutedLight),
                      ),
                      Text(
                        '${_quotedDistanceKm!.toStringAsFixed(1)} ${isAr ? 'كم' : 'km'}',
                        style: const TextStyle(
                            fontSize: 12, color: AppColors.textMutedLight),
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
                        style: const TextStyle(
                            fontSize: 12, color: AppColors.textMutedLight),
                      ),
                      Text(
                        _formatEgp(_quotedGrossCost!, strings),
                        style: const TextStyle(
                            fontSize: 12, color: AppColors.textMutedLight),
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
                              ? AppColors.textMutedLight
                              : AppColors.error,
                        ),
                      ),
                      Text(
                        '${_quotedWeightKg!.toStringAsFixed(1)} / ${(_quotedMaxWeightKg ?? 20).toStringAsFixed(0)} ${isAr ? 'كجم' : 'kg'}',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: _weightEligible
                              ? AppColors.textMutedLight
                              : AppColors.error,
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
                const Divider(height: 18),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(strings.totalAmountLabel,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w800)),
                    Text(
                      _formatEgp(totalAmount, strings),
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: AppColors.accentHover,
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
            onPressed: (_submitting || !_weightEligible)
                ? null
                : () => _placeOrder(strings, selectedAddress),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.primary,
              foregroundColor: Colors.white,
              minimumSize: const Size.fromHeight(50),
            ),
            child: _submitting
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : Text(strings.placeOrderCta),
          ),
        ),
      ),
    );
  }
}
