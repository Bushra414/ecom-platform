class MerchantNotificationItem {
  final String id;
  final String type;
  final String titleAr;
  final String titleEn;
  final String bodyAr;
  final String bodyEn;
  final String? orderId;
  final String? orderNumber;
  final String? suborderId;
  final String? suborderNumber;
  final String? negotiationId;
  final String? newStatus;
  final bool isRead;
  final String? createdAt;

  const MerchantNotificationItem({
    required this.id,
    required this.type,
    required this.titleAr,
    required this.titleEn,
    required this.bodyAr,
    required this.bodyEn,
    this.orderId,
    this.orderNumber,
    this.suborderId,
    this.suborderNumber,
    this.negotiationId,
    this.newStatus,
    this.isRead = false,
    this.createdAt,
  });

  String title(bool isAr) =>
      isAr ? (titleAr.isNotEmpty ? titleAr : titleEn) : (titleEn.isNotEmpty ? titleEn : titleAr);

  String body(bool isAr) =>
      isAr ? (bodyAr.isNotEmpty ? bodyAr : bodyEn) : (bodyEn.isNotEmpty ? bodyEn : bodyAr);

  factory MerchantNotificationItem.fromJson(Map<String, dynamic> json) {
    return MerchantNotificationItem(
      id: (json['id'] as String?) ?? '',
      type: (json['type'] as String?) ?? '',
      titleAr: (json['title_ar'] as String?) ?? '',
      titleEn: (json['title_en'] as String?) ?? '',
      bodyAr: (json['body_ar'] as String?) ?? '',
      bodyEn: (json['body_en'] as String?) ?? '',
      orderId: json['order_id'] as String?,
      orderNumber: json['order_number'] as String?,
      suborderId: json['suborder_id'] as String?,
      suborderNumber: json['suborder_number'] as String?,
      negotiationId: json['negotiation_id'] as String?,
      newStatus: json['new_status'] as String?,
      isRead: (json['is_read'] as bool?) ?? false,
      createdAt: json['created_at'] as String?,
    );
  }
}
