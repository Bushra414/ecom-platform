class DriverNotificationItem {
  final String id;
  final String type;
  final String titleAr;
  final String titleEn;
  final String bodyAr;
  final String bodyEn;
  final String? assignmentId;
  final String? readAt;

  const DriverNotificationItem({
    required this.id,
    required this.type,
    required this.titleAr,
    required this.titleEn,
    required this.bodyAr,
    required this.bodyEn,
    this.assignmentId,
    this.readAt,
  });

  bool get isRead => readAt != null && readAt!.isNotEmpty;
  String title(bool isAr) => isAr ? titleAr : titleEn;
  String body(bool isAr) => isAr ? bodyAr : bodyEn;

  factory DriverNotificationItem.fromJson(Map<String, dynamic> json) {
    return DriverNotificationItem(
      id: (json['id'] ?? '').toString(),
      type: (json['type'] ?? '').toString(),
      titleAr: (json['title_ar'] ?? '').toString(),
      titleEn: (json['title_en'] ?? '').toString(),
      bodyAr: (json['body_ar'] ?? '').toString(),
      bodyEn: (json['body_en'] ?? '').toString(),
      assignmentId: json['assignment_id']?.toString(),
      readAt: json['read_at']?.toString(),
    );
  }
}
