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

class StoreHoursEntry {
  final int weekday;
  final String? opensAt;
  final String? closesAt;
  final bool isClosed;

  const StoreHoursEntry({
    required this.weekday,
    this.opensAt,
    this.closesAt,
    this.isClosed = false,
  });

  factory StoreHoursEntry.fromJson(Map<String, dynamic> json) {
    return StoreHoursEntry(
      weekday: (json['weekday'] as num?)?.toInt() ?? 0,
      opensAt: json['opens_at']?.toString(),
      closesAt: json['closes_at']?.toString(),
      isClosed: json['is_closed'] == true,
    );
  }

  Map<String, dynamic> toJson() => {
        'weekday': weekday,
        if (!isClosed && opensAt != null) 'opens_at': opensAt,
        if (!isClosed && closesAt != null) 'closes_at': closesAt,
        'is_closed': isClosed,
      };
}

class MerchantStoreSummary {
  final String id;
  final String? merchantId;
  final int? storeTypeId;
  final int? governorateId;
  final int? cityId;
  final String? district;
  final String nameAr;
  final String nameEn;
  final String slug;
  final String? description;
  final String? contactPhone;
  final String status;
  final String verificationStatus;
  final String? rejectionReason;
  final String visibility;
  final int? marketId;
  final String? marketNameAr;
  final String? marketNameEn;
  final String? addressText;
  final String? plusCode;
  final double? latitude;
  final double? longitude;
  final List<StoreHoursEntry> hours;

  const MerchantStoreSummary({
    required this.id,
    this.merchantId,
    this.storeTypeId,
    this.governorateId,
    this.cityId,
    this.district,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    this.description,
    this.contactPhone,
    this.status = 'draft',
    this.verificationStatus = 'draft',
    this.rejectionReason,
    this.visibility = 'hidden',
    this.marketId,
    this.marketNameAr,
    this.marketNameEn,
    this.addressText,
    this.plusCode,
    this.latitude,
    this.longitude,
    this.hours = const [],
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
  bool get isVerified => verificationStatus == 'verified';

  factory MerchantStoreSummary.fromJson(Map<String, dynamic> json) {
    final market = json['market'] is Map<String, dynamic>
        ? json['market'] as Map<String, dynamic>
        : null;
    final location = json['location'] is Map<String, dynamic>
        ? json['location'] as Map<String, dynamic>
        : null;
    final rawHours = json['hours'] as List<dynamic>? ?? const [];

    return MerchantStoreSummary(
      id: json['id']?.toString() ?? '',
      merchantId: json['merchant_id']?.toString(),
      storeTypeId: (json['store_type_id'] as num?)?.toInt(),
      governorateId: (json['governorate_id'] as num?)?.toInt(),
      cityId: (json['city_id'] as num?)?.toInt(),
      district: json['district']?.toString(),
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      description: json['description']?.toString(),
      contactPhone: json['contact_phone']?.toString(),
      status: json['status']?.toString() ?? 'draft',
      verificationStatus: json['verification_status']?.toString() ?? 'draft',
      rejectionReason: json['rejection_reason']?.toString(),
      visibility: json['visibility']?.toString() ?? 'hidden',
      marketId: (market?['id'] as num?)?.toInt(),
      marketNameAr: market?['name_ar']?.toString(),
      marketNameEn: market?['name_en']?.toString(),
      addressText: location?['address_text']?.toString(),
      plusCode: location?['plus_code']?.toString(),
      latitude: (location?['latitude'] as num?)?.toDouble(),
      longitude: (location?['longitude'] as num?)?.toDouble(),
      hours: rawHours
          .whereType<Map<String, dynamic>>()
          .map(StoreHoursEntry.fromJson)
          .toList(),
    );
  }
}

class OnboardingStepItem {
  final String key;
  final String label;
  final bool done;

  const OnboardingStepItem({
    required this.key,
    required this.label,
    required this.done,
  });

  factory OnboardingStepItem.fromJson(Map<String, dynamic> json) {
    return OnboardingStepItem(
      key: json['key']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
      done: json['done'] == true,
    );
  }
}

class OnboardingMilestone {
  final String key;
  final String label;
  final String status;
  final List<OnboardingStepItem> steps;

  const OnboardingMilestone({
    required this.key,
    required this.label,
    required this.status,
    required this.steps,
  });

  factory OnboardingMilestone.fromJson(String key, Map<String, dynamic> json) {
    final rawSteps = json['steps'] as List<dynamic>? ?? const [];
    return OnboardingMilestone(
      key: key,
      label: json['label']?.toString() ?? key,
      status: json['status']?.toString() ?? 'in_progress',
      steps: rawSteps
          .whereType<Map<String, dynamic>>()
          .map(OnboardingStepItem.fromJson)
          .toList(),
    );
  }
}

class OnboardingProgressModel {
  final String verificationStatus;
  final List<OnboardingMilestone> milestones;
  final String? nextActionKey;
  final String? nextActionLabel;

  const OnboardingProgressModel({
    required this.verificationStatus,
    required this.milestones,
    this.nextActionKey,
    this.nextActionLabel,
  });

  factory OnboardingProgressModel.fromJson(Map<String, dynamic> json) {
    final rawMilestones =
        json['milestones'] as Map<String, dynamic>? ?? const {};
    final list = <OnboardingMilestone>[];
    for (final entry in rawMilestones.entries) {
      if (entry.value is Map<String, dynamic>) {
        list.add(
          OnboardingMilestone.fromJson(
            entry.key,
            entry.value as Map<String, dynamic>,
          ),
        );
      }
    }
    final next = json['next_action'] as Map<String, dynamic>?;
    return OnboardingProgressModel(
      verificationStatus:
          json['verification_status']?.toString() ?? 'not_submitted',
      milestones: list,
      nextActionKey: next?['key']?.toString(),
      nextActionLabel: next?['label']?.toString(),
    );
  }
}

class VerificationDocumentItem {
  final String id;
  final String documentType;
  final String? status;
  final String? createdAt;

  const VerificationDocumentItem({
    required this.id,
    required this.documentType,
    this.status,
    this.createdAt,
  });

  factory VerificationDocumentItem.fromJson(Map<String, dynamic> json) {
    return VerificationDocumentItem(
      id: json['id']?.toString() ?? '',
      documentType: json['document_type']?.toString() ?? 'other',
      status: json['status']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class VerificationReviewItem {
  final String decision;
  final String? reason;
  final String? reviewedAt;

  const VerificationReviewItem({
    required this.decision,
    this.reason,
    this.reviewedAt,
  });

  factory VerificationReviewItem.fromJson(Map<String, dynamic> json) {
    return VerificationReviewItem(
      decision: json['decision']?.toString() ?? '',
      reason: json['reason']?.toString(),
      reviewedAt: json['reviewed_at']?.toString(),
    );
  }
}

class VerificationStatusModel {
  final String verificationStatus;
  final List<VerificationDocumentItem> documents;
  final List<VerificationReviewItem> reviews;

  const VerificationStatusModel({
    required this.verificationStatus,
    required this.documents,
    required this.reviews,
  });

  factory VerificationStatusModel.fromJson(Map<String, dynamic> json) {
    final docs = (json['documents'] as List<dynamic>? ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(VerificationDocumentItem.fromJson)
        .toList();
    final revs = (json['reviews'] as List<dynamic>? ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(VerificationReviewItem.fromJson)
        .toList();

    return VerificationStatusModel(
      verificationStatus:
          json['verification_status']?.toString() ?? 'not_submitted',
      documents: docs,
      reviews: revs,
    );
  }
}

class StoreTypeOption {
  final int id;
  final String nameAr;
  final String nameEn;
  final List<int> presetCategoryIds;

  const StoreTypeOption({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    this.presetCategoryIds = const [],
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory StoreTypeOption.fromJson(Map<String, dynamic> json) {
    final rawIds = json['preset_category_ids'] as List<dynamic>? ?? const [];
    return StoreTypeOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      presetCategoryIds: rawIds.whereType<num>().map((e) => e.toInt()).toList(),
    );
  }
}

class CityOption {
  final int id;
  final String nameAr;
  final String nameEn;

  const CityOption({
    required this.id,
    required this.nameAr,
    required this.nameEn,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory CityOption.fromJson(Map<String, dynamic> json) {
    return CityOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
    );
  }
}

class GovernorateOption {
  final int id;
  final String nameAr;
  final String nameEn;
  final List<CityOption> cities;

  const GovernorateOption({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    this.cities = const [],
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory GovernorateOption.fromJson(Map<String, dynamic> json) {
    final rawCities = json['cities'] as List<dynamic>? ?? const [];
    return GovernorateOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      cities: rawCities
          .whereType<Map<String, dynamic>>()
          .map(CityOption.fromJson)
          .toList(),
    );
  }
}

class MarketOption {
  final int id;
  final String nameAr;
  final String nameEn;
  final int? cityId;

  const MarketOption({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    this.cityId,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory MarketOption.fromJson(Map<String, dynamic> json) {
    return MarketOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      cityId: (json['city_id'] as num?)?.toInt(),
    );
  }
}

class StoreTaxonomyBootstrap {
  final List<StoreTypeOption> storeTypes;
  final List<GovernorateOption> governorates;
  final List<MarketOption> markets;

  const StoreTaxonomyBootstrap({
    required this.storeTypes,
    required this.governorates,
    required this.markets,
  });

  factory StoreTaxonomyBootstrap.fromJson(Map<String, dynamic> json) {
    return StoreTaxonomyBootstrap(
      storeTypes: (json['store_types'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(StoreTypeOption.fromJson)
          .toList(),
      governorates: (json['governorates'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(GovernorateOption.fromJson)
          .toList(),
      markets: (json['markets'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(MarketOption.fromJson)
          .toList(),
    );
  }
}
