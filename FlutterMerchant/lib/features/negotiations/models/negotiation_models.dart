double? _parseNegDouble(dynamic v) {
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v);
  return null;
}

class NegotiationOfferItem {
  final String id;
  final String senderRole;
  final String? senderName;
  final double offeredUnitPrice;
  final int quantity;
  final String status;
  final String? note;
  final String? createdAt;

  const NegotiationOfferItem({
    required this.id,
    required this.senderRole,
    this.senderName,
    required this.offeredUnitPrice,
    required this.quantity,
    required this.status,
    this.note,
    this.createdAt,
  });

  factory NegotiationOfferItem.fromJson(Map<String, dynamic> json) {
    return NegotiationOfferItem(
      id: (json['id'] as String?) ?? '',
      senderRole: (json['sender_role'] as String?) ?? 'customer',
      senderName: json['sender_name'] as String?,
      offeredUnitPrice: _parseNegDouble(json['offered_unit_price']) ?? 0.0,
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      status: (json['status'] as String?) ?? 'pending',
      note: json['note'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }
}

class NegotiationMessageItem {
  final String id;
  final String senderRole;
  final String? senderName;
  final String body;
  final bool isRead;
  final String? attachedOrderNumber;
  final String? attachedSuborderId;
  final String? attachedSuborderNumber;
  final String? attachedProductAr;
  final String? attachedProductEn;
  final String? createdAt;

  const NegotiationMessageItem({
    required this.id,
    required this.senderRole,
    this.senderName,
    required this.body,
    this.isRead = false,
    this.attachedOrderNumber,
    this.attachedSuborderId,
    this.attachedSuborderNumber,
    this.attachedProductAr,
    this.attachedProductEn,
    this.createdAt,
  });

  bool get isMerchant => senderRole == 'merchant';

  factory NegotiationMessageItem.fromJson(Map<String, dynamic> json) {
    final attOrder = json['attached_order'] as Map<String, dynamic>?;
    final attSuborder = json['attached_suborder'] as Map<String, dynamic>?;
    final attListing = json['attached_listing'] as Map<String, dynamic>?;

    return NegotiationMessageItem(
      id: (json['id'] as String?) ?? '',
      senderRole: (json['sender_role'] as String?) ?? 'customer',
      senderName: json['sender_name'] as String?,
      body: (json['body'] as String?) ?? '',
      isRead: json['read_at'] != null,
      attachedOrderNumber: attOrder?['order_number'] as String?,
      attachedSuborderId: attSuborder?['id'] as String?,
      attachedSuborderNumber: attSuborder?['suborder_number'] as String?,
      attachedProductAr: attListing?['product_name_ar'] as String?,
      attachedProductEn: attListing?['product_name_en'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }
}

class MerchantNegotiation {
  final String id;
  final String status;
  final String statusLabel;
  final bool isInteractable;
  final String? lastOfferBy;
  final int quantity;
  final double? originalUnitPrice;
  final double? proposedUnitPrice;
  final double? acceptedUnitPrice;
  final String? expiresAt;
  final String? customerName;
  final String? storeId;
  final String? storeNameAr;
  final String? storeNameEn;
  final String? productNameAr;
  final String? productNameEn;
  final String? productImageUrl;
  final String? suborderId;
  final String? suborderNumber;
  final List<NegotiationOfferItem> offers;
  final List<NegotiationMessageItem> messages;
  final String? updatedAt;

  const MerchantNegotiation({
    required this.id,
    required this.status,
    required this.statusLabel,
    this.isInteractable = false,
    this.lastOfferBy,
    this.quantity = 1,
    this.originalUnitPrice,
    this.proposedUnitPrice,
    this.acceptedUnitPrice,
    this.expiresAt,
    this.customerName,
    this.storeId,
    this.storeNameAr,
    this.storeNameEn,
    this.productNameAr,
    this.productNameEn,
    this.productImageUrl,
    this.suborderId,
    this.suborderNumber,
    this.offers = const [],
    this.messages = const [],
    this.updatedAt,
  });

  String productName(bool isAr) {
    if (isAr) return productNameAr ?? productNameEn ?? '';
    return (productNameEn != null && productNameEn!.isNotEmpty)
        ? productNameEn!
        : (productNameAr ?? '');
  }

  bool get hasUnreadMessages =>
      messages.any((m) => !m.isMerchant && !m.isRead);

  factory MerchantNegotiation.fromJson(Map<String, dynamic> json) {
    final customer = json['customer'] as Map<String, dynamic>?;
    final store = json['store'] as Map<String, dynamic>?;
    final listing = json['listing'] as Map<String, dynamic>?;
    final suborder = json['suborder'] as Map<String, dynamic>?;
    final rawOffers = (json['offers'] as List<dynamic>?) ?? const [];
    final rawMessages = (json['messages'] as List<dynamic>?) ?? const [];

    return MerchantNegotiation(
      id: (json['id'] as String?) ?? '',
      status: (json['status'] as String?) ?? 'open',
      statusLabel: (json['status_label'] as String?) ?? '',
      isInteractable: (json['is_interactable'] as bool?) ?? false,
      lastOfferBy: json['last_offer_by'] as String?,
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      originalUnitPrice: _parseNegDouble(json['original_unit_price']),
      proposedUnitPrice: _parseNegDouble(json['proposed_unit_price']),
      acceptedUnitPrice: _parseNegDouble(json['accepted_unit_price']),
      expiresAt: json['expires_at'] as String?,
      customerName: customer?['name'] as String?,
      storeId: store?['id'] as String?,
      storeNameAr: store?['name_ar'] as String?,
      storeNameEn: store?['name_en'] as String?,
      productNameAr: listing?['product_name_ar'] as String?,
      productNameEn: listing?['product_name_en'] as String?,
      productImageUrl: listing?['image_url'] as String?,
      suborderId: suborder?['id'] as String?,
      suborderNumber: suborder?['suborder_number'] as String?,
      offers: rawOffers
          .whereType<Map<String, dynamic>>()
          .map(NegotiationOfferItem.fromJson)
          .toList(),
      messages: rawMessages
          .whereType<Map<String, dynamic>>()
          .map(NegotiationMessageItem.fromJson)
          .toList(),
      updatedAt: json['updated_at'] as String?,
    );
  }
}
