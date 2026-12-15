import '../../finance/models/finance_models.dart';

class DisputeItemSummary {
  final String nameAr;
  final String nameEn;
  final int quantity;
  final double unitPrice;
  final double totalPrice;
  final String? imageUrl;

  const DisputeItemSummary({
    required this.nameAr,
    required this.nameEn,
    required this.quantity,
    required this.unitPrice,
    required this.totalPrice,
    this.imageUrl,
  });

  String localizedName(bool isAr) {
    if (isAr) return nameAr.isNotEmpty ? nameAr : nameEn;
    return nameEn.isNotEmpty ? nameEn : nameAr;
  }

  factory DisputeItemSummary.fromJson(Map<String, dynamic> json) {
    return DisputeItemSummary(
      nameAr: (json['product_name_ar'] ?? json['product_name'] ?? '').toString(),
      nameEn: (json['product_name_en'] ?? json['product_name'] ?? '').toString(),
      quantity: parseFinanceInt(json['quantity'], 1),
      unitPrice: parseFinanceDouble(json['unit_price']),
      totalPrice: parseFinanceDouble(json['total_price']),
      imageUrl: json['image_url']?.toString(),
    );
  }
}

class MerchantDispute {
  final String id;
  final String? orderId;
  final String? suborderId;
  final String? orderNumber;
  final String? suborderNumber;
  final String? suborderStatus;
  final String? storeId;
  final String? storeName;
  final String reason;
  final String? description;
  final double amount;
  final String status;
  final String? merchantResponse;
  final String? merchantNotes;
  final String? adminNotes;
  final List<String> evidenceMedia;
  final List<String> merchantEvidenceMedia;
  final bool canRespond;
  final String? customerName;
  final String? customerPhone;
  final String? createdAt;
  final String? reviewedAt;
  final List<DisputeItemSummary> items;

  const MerchantDispute({
    required this.id,
    this.orderId,
    this.suborderId,
    this.orderNumber,
    this.suborderNumber,
    this.suborderStatus,
    this.storeId,
    this.storeName,
    required this.reason,
    this.description,
    required this.amount,
    required this.status,
    this.merchantResponse,
    this.merchantNotes,
    this.adminNotes,
    this.evidenceMedia = const [],
    this.merchantEvidenceMedia = const [],
    required this.canRespond,
    this.customerName,
    this.customerPhone,
    this.createdAt,
    this.reviewedAt,
    this.items = const [],
  });

  factory MerchantDispute.fromJson(Map<String, dynamic> json) {
    final customer = json['customer'] is Map<String, dynamic>
        ? json['customer'] as Map<String, dynamic>
        : null;
    final rawEvidence =
        (json['evidence_media'] as List<dynamic>?) ?? const [];
    final rawMerchantEvidence =
        (json['merchant_evidence_media'] as List<dynamic>?) ?? const [];
    final rawItems = (json['items'] as List<dynamic>?) ?? const [];

    return MerchantDispute(
      id: (json['id'] ?? '').toString(),
      orderId: json['order_id']?.toString(),
      suborderId: json['suborder_id']?.toString(),
      orderNumber: json['order_number']?.toString(),
      suborderNumber: json['suborder_number']?.toString(),
      suborderStatus: json['suborder_status']?.toString(),
      storeId: json['store_id']?.toString(),
      storeName: json['store_name']?.toString(),
      reason: (json['reason'] ?? '').toString(),
      description: json['description']?.toString(),
      amount: parseFinanceDouble(json['amount']),
      status: (json['status'] ?? 'pending').toString(),
      merchantResponse: json['merchant_response']?.toString(),
      merchantNotes: json['merchant_notes']?.toString(),
      adminNotes: json['admin_notes']?.toString(),
      evidenceMedia: rawEvidence
          .map((e) => e.toString())
          .where((s) => s.isNotEmpty)
          .toList(),
      merchantEvidenceMedia: rawMerchantEvidence
          .map((e) => e.toString())
          .where((s) => s.isNotEmpty)
          .toList(),
      canRespond: json['can_respond'] == true,
      customerName: customer?['name']?.toString(),
      customerPhone: customer?['phone']?.toString(),
      createdAt: json['created_at']?.toString(),
      reviewedAt: json['reviewed_at']?.toString(),
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map(DisputeItemSummary.fromJson)
          .toList(),
    );
  }
}

class DisputeCounts {
  final int all;
  final int pending;
  final int underReview;
  final int resolved;

  const DisputeCounts({
    this.all = 0,
    this.pending = 0,
    this.underReview = 0,
    this.resolved = 0,
  });

  factory DisputeCounts.fromJson(Map<String, dynamic> json) {
    return DisputeCounts(
      all: parseFinanceInt(json['all']),
      pending: parseFinanceInt(json['pending']),
      underReview: parseFinanceInt(json['under_review']),
      resolved: parseFinanceInt(json['resolved']),
    );
  }
}
