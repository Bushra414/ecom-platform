class MerchantBusinessSummary {
  final String id;
  final String displayName;
  final String? legalName;
  final String businessType;
  final String? description;
  final String verificationStatus;
  final String status;

  const MerchantBusinessSummary({
    required this.id,
    required this.displayName,
    this.legalName,
    this.businessType = 'retail',
    this.description,
    this.verificationStatus = 'not_submitted',
    this.status = 'active',
  });

  bool get isVerified => verificationStatus == 'approved';

  factory MerchantBusinessSummary.fromJson(Map<String, dynamic> json) {
    return MerchantBusinessSummary(
      id: json['id']?.toString() ?? '',
      displayName: json['display_name']?.toString() ?? '',
      legalName: json['legal_name']?.toString(),
      businessType: json['business_type']?.toString() ?? 'retail',
      description: json['description']?.toString(),
      verificationStatus:
          json['verification_status']?.toString() ?? 'not_submitted',
      status: json['status']?.toString() ?? 'active',
    );
  }
}

class MerchantStoreSummary {
  final String id;
  final String? merchantId;
  final String nameAr;
  final String nameEn;
  final String slug;
  final String? contactPhone;
  final String status;
  final String visibility;
  final String? marketNameAr;
  final String? marketNameEn;
  final String? addressText;

  const MerchantStoreSummary({
    required this.id,
    this.merchantId,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    this.contactPhone,
    this.status = 'draft',
    this.visibility = 'hidden',
    this.marketNameAr,
    this.marketNameEn,
    this.addressText,
  });

  String localizedName(bool isAr) {
    if (isAr) return nameAr.isNotEmpty ? nameAr : nameEn;
    return nameEn.isNotEmpty ? nameEn : nameAr;
  }

  String? localizedMarket(bool isAr) {
    if (isAr) return marketNameAr ?? marketNameEn;
    return marketNameEn ?? marketNameAr;
  }

  bool get isActive => status == 'active';

  factory MerchantStoreSummary.fromJson(Map<String, dynamic> json) {
    final market = json['market'] is Map<String, dynamic>
        ? json['market'] as Map<String, dynamic>
        : null;
    final location = json['location'] is Map<String, dynamic>
        ? json['location'] as Map<String, dynamic>
        : null;

    return MerchantStoreSummary(
      id: json['id']?.toString() ?? '',
      merchantId: json['merchant_id']?.toString(),
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      contactPhone: json['contact_phone']?.toString(),
      status: json['status']?.toString() ?? 'draft',
      visibility: json['visibility']?.toString() ?? 'hidden',
      marketNameAr: market?['name_ar']?.toString(),
      marketNameEn: market?['name_en']?.toString(),
      addressText: location?['address_text']?.toString(),
    );
  }
}
