double _parseOrderDouble(dynamic v) {
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v) ?? 0.0;
  return 0.0;
}

String? _parseDeliveryAddress(dynamic v) {
  if (v == null) return null;
  if (v is String) return v;
  if (v is Map) {
    final preferredKeys = [
      'label',
      'address_line',
      'street_address',
      'street',
      'address',
      'building',
      'district',
      'area',
      'city',
      'governorate',
    ];
    final parts = <String>[];
    for (final key in preferredKeys) {
      final val = v[key]?.toString().trim();
      if (val != null && val.isNotEmpty) {
        parts.add(val);
      }
    }
    if (parts.isNotEmpty) return parts.join(', ');
    final fallback = v.values
        .where((e) => e is String && e.trim().isNotEmpty)
        .map((e) => e.toString().trim())
        .toList();
    return fallback.isNotEmpty ? fallback.join(', ') : null;
  }
  return v.toString();
}

class WeightRangeOption {
  final String value;
  final String labelAr;
  final String labelEn;
  final double estimatedKg;
  final bool exceedsCourierLimit;

  const WeightRangeOption({
    required this.value,
    required this.labelAr,
    required this.labelEn,
    required this.estimatedKg,
    this.exceedsCourierLimit = false,
  });

  String label(bool isAr) => isAr ? labelAr : labelEn;

  factory WeightRangeOption.fromJson(Map<String, dynamic> json) {
    return WeightRangeOption(
      value: (json['value'] as String?) ?? '',
      labelAr: (json['label_ar'] as String?) ?? '',
      labelEn: (json['label_en'] as String?) ?? '',
      estimatedKg: _parseOrderDouble(json['estimated_kg']),
      exceedsCourierLimit: (json['exceeds_courier_limit'] as bool?) ?? false,
    );
  }
}

class OrderCounts {
  final int all;
  final int pending;
  final int confirmed;
  final int preparing;
  final int ready;
  final int delivered;
  final int cancelled;
  final int disputed;

  const OrderCounts({
    this.all = 0,
    this.pending = 0,
    this.confirmed = 0,
    this.preparing = 0,
    this.ready = 0,
    this.delivered = 0,
    this.cancelled = 0,
    this.disputed = 0,
  });

  factory OrderCounts.fromJson(Map<String, dynamic> json) {
    return OrderCounts(
      all: (json['all'] as num?)?.toInt() ?? 0,
      pending: (json['pending'] as num?)?.toInt() ?? 0,
      confirmed: (json['confirmed'] as num?)?.toInt() ?? 0,
      preparing: (json['preparing'] as num?)?.toInt() ?? 0,
      ready: (json['ready'] as num?)?.toInt() ?? 0,
      delivered: (json['delivered'] as num?)?.toInt() ?? 0,
      cancelled: (json['cancelled'] as num?)?.toInt() ?? 0,
      disputed: (json['disputed'] as num?)?.toInt() ?? 0,
    );
  }
}

class SuborderItem {
  final int id;
  final String productNameAr;
  final String? productNameEn;
  final String? sellerSku;
  final double unitPrice;
  final int quantity;
  final double totalPrice;
  final bool isNegotiated;

  const SuborderItem({
    required this.id,
    required this.productNameAr,
    this.productNameEn,
    this.sellerSku,
    required this.unitPrice,
    required this.quantity,
    required this.totalPrice,
    this.isNegotiated = false,
  });

  String displayName(bool isAr) => isAr
      ? productNameAr
      : ((productNameEn != null && productNameEn!.isNotEmpty)
          ? productNameEn!
          : productNameAr);

  factory SuborderItem.fromJson(Map<String, dynamic> json) {
    return SuborderItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      productNameAr: (json['product_name_ar'] as String?) ?? '',
      productNameEn: json['product_name_en'] as String?,
      sellerSku: json['seller_sku'] as String?,
      unitPrice: _parseOrderDouble(json['unit_price']),
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      totalPrice: _parseOrderDouble(json['total_price']),
      isNegotiated: (json['is_negotiated'] as bool?) ?? false,
    );
  }
}

class SuborderStatusHistoryItem {
  final String? fromStatus;
  final String toStatus;
  final String? actorType;
  final String? actorName;
  final String? notes;
  final String? createdAt;

  const SuborderStatusHistoryItem({
    this.fromStatus,
    required this.toStatus,
    this.actorType,
    this.actorName,
    this.notes,
    this.createdAt,
  });

  factory SuborderStatusHistoryItem.fromJson(Map<String, dynamic> json) {
    return SuborderStatusHistoryItem(
      fromStatus: json['from_status'] as String?,
      toStatus: (json['to_status'] as String?) ?? '',
      actorType: json['actor_type'] as String?,
      actorName: json['actor_name'] as String?,
      notes: json['notes'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }
}

class SuborderNegotiationSummary {
  final String id;
  final String status;
  final String? lastOfferBy;
  final double? originalUnitPrice;
  final double? proposedUnitPrice;
  final double? acceptedUnitPrice;
  final bool isInteractable;

  const SuborderNegotiationSummary({
    required this.id,
    required this.status,
    this.lastOfferBy,
    this.originalUnitPrice,
    this.proposedUnitPrice,
    this.acceptedUnitPrice,
    this.isInteractable = false,
  });

  factory SuborderNegotiationSummary.fromJson(Map<String, dynamic> json) {
    return SuborderNegotiationSummary(
      id: (json['id'] as String?) ?? '',
      status: (json['status'] as String?) ?? 'pending',
      lastOfferBy: json['last_offer_by'] as String?,
      originalUnitPrice: json['original_unit_price'] != null
          ? _parseOrderDouble(json['original_unit_price'])
          : null,
      proposedUnitPrice: json['proposed_unit_price'] != null
          ? _parseOrderDouble(json['proposed_unit_price'])
          : null,
      acceptedUnitPrice: json['accepted_unit_price'] != null
          ? _parseOrderDouble(json['accepted_unit_price'])
          : null,
      isInteractable: (json['is_interactable'] as bool?) ?? false,
    );
  }
}

class SuborderDriverInfo {
  final String id;
  final String nameAr;
  final String? nameEn;
  final String? phone;
  final String? vehiclePlate;
  final String? assignmentStatus;
  final String? pickupHandoffCode;

  const SuborderDriverInfo({
    required this.id,
    required this.nameAr,
    this.nameEn,
    this.phone,
    this.vehiclePlate,
    this.assignmentStatus,
    this.pickupHandoffCode,
  });

  String localizedName(bool isAr) =>
      isAr ? nameAr : (nameEn?.isNotEmpty == true ? nameEn! : nameAr);

  factory SuborderDriverInfo.fromJson(Map<String, dynamic> json) {
    return SuborderDriverInfo(
      id: (json['id'] as String?) ?? '',
      nameAr: (json['name_ar'] as String?) ?? '',
      nameEn: json['name_en'] as String?,
      phone: json['phone'] as String?,
      vehiclePlate: json['vehicle_plate'] as String?,
      assignmentStatus: json['assignment_status'] as String?,
      pickupHandoffCode: json['pickup_handoff_code'] as String?,
    );
  }
}

class MerchantSuborder {
  final String id;
  final String suborderNumber;
  final String? orderNumber;
  final String status;
  final String statusLabelAr;
  final String statusLabelEn;
  final String fulfillmentType;
  final String? paymentMethod;
  final String? paymentStatus;
  final double subtotal;
  final double shippingFee;
  final double totalAmount;
  final String? weightRange;
  final String? weightRangeLabel;
  final double? estimatedWeightKg;
  final String? customerNotes;
  final String? deliveryAddress;
  final String? storeNameAr;
  final String? storeNameEn;
  final String? customerName;
  final String? customerPhone;
  final SuborderDriverInfo? driver;
  final int itemsCount;
  final bool hasOpenDispute;
  final bool canVerifyPickupOtp;
  final SuborderNegotiationSummary? activeNegotiation;
  final List<String> allowedTransitions;
  final List<SuborderItem> items;
  final List<SuborderStatusHistoryItem> statusHistory;
  final String? createdAt;

  const MerchantSuborder({
    required this.id,
    required this.suborderNumber,
    this.orderNumber,
    required this.status,
    required this.statusLabelAr,
    required this.statusLabelEn,
    required this.fulfillmentType,
    this.paymentMethod,
    this.paymentStatus,
    required this.subtotal,
    required this.shippingFee,
    required this.totalAmount,
    this.weightRange,
    this.weightRangeLabel,
    this.estimatedWeightKg,
    this.customerNotes,
    this.deliveryAddress,
    this.storeNameAr,
    this.storeNameEn,
    this.customerName,
    this.customerPhone,
    this.driver,
    this.itemsCount = 0,
    this.hasOpenDispute = false,
    this.canVerifyPickupOtp = false,
    this.activeNegotiation,
    this.allowedTransitions = const [],
    this.items = const [],
    this.statusHistory = const [],
    this.createdAt,
  });

  String statusLabel(bool isAr) => isAr ? statusLabelAr : statusLabelEn;
  String? storeName(bool isAr) =>
      isAr ? (storeNameAr ?? storeNameEn) : (storeNameEn ?? storeNameAr);
  bool get isCourierDelivery => fulfillmentType == 'courier_delivery';

  factory MerchantSuborder.fromJson(Map<String, dynamic> json) {
    final store = json['store'] as Map<String, dynamic>?;
    final customer = json['customer'] as Map<String, dynamic>?;
    final driverJson = json['driver'] as Map<String, dynamic>?;
    final rawItems = (json['items'] as List<dynamic>?) ?? const [];
    final rawHistory = (json['status_history'] as List<dynamic>?) ?? const [];
    final rawTransitions =
        (json['allowed_transitions'] as List<dynamic>?) ?? const [];

    return MerchantSuborder(
      id: (json['id'] as String?) ?? '',
      suborderNumber: (json['suborder_number'] as String?) ?? '',
      orderNumber: json['order_number'] as String?,
      status: (json['status'] as String?) ?? 'pending',
      statusLabelAr: (json['status_label_ar'] as String?) ?? '',
      statusLabelEn: (json['status_label_en'] as String?) ?? '',
      fulfillmentType:
          (json['fulfillment_type'] as String?) ?? 'courier_delivery',
      paymentMethod: json['payment_method'] as String?,
      paymentStatus: json['payment_status'] as String?,
      subtotal: _parseOrderDouble(json['subtotal']),
      shippingFee: _parseOrderDouble(json['shipping_fee']),
      totalAmount: _parseOrderDouble(json['total_amount']),
      weightRange: json['weight_range'] as String?,
      weightRangeLabel: json['weight_range_label'] as String?,
      estimatedWeightKg: (json['estimated_weight_kg'] as num?)?.toDouble(),
      customerNotes: json['customer_notes'] as String?,
      deliveryAddress: _parseDeliveryAddress(json['delivery_address']),
      storeNameAr: store?['name_ar'] as String?,
      storeNameEn: store?['name_en'] as String?,
      customerName: customer?['name'] as String?,
      customerPhone: customer?['phone'] as String?,
      driver: driverJson != null ? SuborderDriverInfo.fromJson(driverJson) : null,
      itemsCount: (json['items_count'] as num?)?.toInt() ?? rawItems.length,
      hasOpenDispute: (json['has_open_dispute'] as bool?) ?? false,
      canVerifyPickupOtp: (json['can_verify_pickup_otp'] as bool?) ?? false,
      activeNegotiation: json['active_negotiation'] is Map<String, dynamic>
          ? SuborderNegotiationSummary.fromJson(
              json['active_negotiation'] as Map<String, dynamic>,
            )
          : null,
      allowedTransitions: rawTransitions.map((e) => e.toString()).toList(),
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map(SuborderItem.fromJson)
          .toList(),
      statusHistory: rawHistory
          .whereType<Map<String, dynamic>>()
          .map(SuborderStatusHistoryItem.fromJson)
          .toList(),
      createdAt: json['created_at'] as String?,
    );
  }
}
