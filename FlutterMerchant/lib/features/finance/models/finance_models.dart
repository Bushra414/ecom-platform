double parseFinanceDouble(dynamic value, [double fallback = 0.0]) {
  if (value == null) return fallback;
  if (value is num) return value.toDouble();
  return double.tryParse(value.toString()) ?? fallback;
}

int parseFinanceInt(dynamic value, [int fallback = 0]) {
  if (value == null) return fallback;
  if (value is int) return value;
  if (value is num) return value.toInt();
  return int.tryParse(value.toString()) ?? fallback;
}

class LedgerEntry {
  final String id;
  final String entryType;
  final String entryLabelAr;
  final String entryLabelEn;
  final String? paymentMethod;
  final double grossAmount;
  final double commissionRate;
  final double commissionAmount;
  final double netMerchantAmount;
  final double runningBalanceNet;
  final double runningBalanceCodDebt;
  final String? descriptionAr;
  final String? descriptionEn;
  final String? referenceId;
  final String? storeId;
  final String? storeName;
  final String? suborderId;
  final String? suborderNumber;
  final String? settlementId;
  final String? settlementBatchNumber;
  final String? createdAt;

  const LedgerEntry({
    required this.id,
    required this.entryType,
    required this.entryLabelAr,
    required this.entryLabelEn,
    this.paymentMethod,
    required this.grossAmount,
    required this.commissionRate,
    required this.commissionAmount,
    required this.netMerchantAmount,
    required this.runningBalanceNet,
    required this.runningBalanceCodDebt,
    this.descriptionAr,
    this.descriptionEn,
    this.referenceId,
    this.storeId,
    this.storeName,
    this.suborderId,
    this.suborderNumber,
    this.settlementId,
    this.settlementBatchNumber,
    this.createdAt,
  });

  String localizedLabel(bool isAr) => isAr ? entryLabelAr : entryLabelEn;

  String localizedDescription(bool isAr) {
    final desc = isAr ? descriptionAr : descriptionEn;
    if (desc != null && desc.trim().isNotEmpty) return desc;
    return localizedLabel(isAr);
  }

  factory LedgerEntry.fromJson(Map<String, dynamic> json) {
    return LedgerEntry(
      id: (json['id'] ?? '').toString(),
      entryType: (json['entry_type'] ?? '').toString(),
      entryLabelAr: (json['entry_label_ar'] ?? '').toString(),
      entryLabelEn: (json['entry_label_en'] ?? '').toString(),
      paymentMethod: json['payment_method']?.toString(),
      grossAmount: parseFinanceDouble(json['gross_amount']),
      commissionRate: parseFinanceDouble(json['commission_rate']),
      commissionAmount: parseFinanceDouble(json['commission_amount']),
      netMerchantAmount: parseFinanceDouble(json['net_merchant_amount']),
      runningBalanceNet: parseFinanceDouble(json['running_balance_net']),
      runningBalanceCodDebt:
          parseFinanceDouble(json['running_balance_cod_debt']),
      descriptionAr: json['description_ar']?.toString(),
      descriptionEn: json['description_en']?.toString(),
      referenceId: json['reference_id']?.toString(),
      storeId: json['store_id']?.toString(),
      storeName: json['store_name']?.toString(),
      suborderId: json['suborder_id']?.toString(),
      suborderNumber: json['suborder_number']?.toString(),
      settlementId: json['settlement_id']?.toString(),
      settlementBatchNumber: json['settlement_batch_number']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class FinanceOverview {
  final String scope;
  final String? storeId;
  final String currency;
  final bool isReadOnly;
  final double grossSales;
  final double platformCommission;
  final double netEarnings;
  final double outstandingCodDebt;
  final double payableOnlineBalance;
  final double pendingSettlementsAmount;
  final double completedSettlementsAmount;
  final int pendingSettlementsCount;
  final int completedSettlementsCount;
  final List<LedgerEntry> recentEntries;

  const FinanceOverview({
    required this.scope,
    this.storeId,
    required this.currency,
    required this.isReadOnly,
    required this.grossSales,
    required this.platformCommission,
    required this.netEarnings,
    required this.outstandingCodDebt,
    required this.payableOnlineBalance,
    required this.pendingSettlementsAmount,
    required this.completedSettlementsAmount,
    required this.pendingSettlementsCount,
    required this.completedSettlementsCount,
    required this.recentEntries,
  });

  factory FinanceOverview.fromJson(Map<String, dynamic> json) {
    final rawRecent = (json['recent_entries'] as List<dynamic>?) ?? const [];
    return FinanceOverview(
      scope: (json['scope'] ?? 'business').toString(),
      storeId: json['store_id']?.toString(),
      currency: (json['currency'] ?? 'EGP').toString(),
      isReadOnly: json['is_read_only'] != false,
      grossSales: parseFinanceDouble(json['gross_sales']),
      platformCommission: parseFinanceDouble(json['platform_commission']),
      netEarnings: parseFinanceDouble(json['net_earnings']),
      outstandingCodDebt: parseFinanceDouble(json['outstanding_cod_debt']),
      payableOnlineBalance: parseFinanceDouble(json['payable_online_balance']),
      pendingSettlementsAmount:
          parseFinanceDouble(json['pending_settlements_amount']),
      completedSettlementsAmount:
          parseFinanceDouble(json['completed_settlements_amount']),
      pendingSettlementsCount:
          parseFinanceInt(json['pending_settlements_count']),
      completedSettlementsCount:
          parseFinanceInt(json['completed_settlements_count']),
      recentEntries: rawRecent
          .whereType<Map<String, dynamic>>()
          .map(LedgerEntry.fromJson)
          .toList(),
    );
  }
}

class SettlementBatch {
  final String id;
  final String batchNumber;
  final String? periodStart;
  final String? periodEnd;
  final double grossSales;
  final double commissionFee;
  final double gatewayFee;
  final double refundAdjustments;
  final double manualAdjustments;
  final double netPayout;
  final String status;
  final String? payoutReference;
  final String? handoutCode;
  final String? rejectionReason;
  final String? adjustmentNotes;
  final String? createdAt;
  final List<LedgerEntry> ledgerEntries;

  const SettlementBatch({
    required this.id,
    required this.batchNumber,
    this.periodStart,
    this.periodEnd,
    required this.grossSales,
    required this.commissionFee,
    required this.gatewayFee,
    required this.refundAdjustments,
    required this.manualAdjustments,
    required this.netPayout,
    required this.status,
    this.payoutReference,
    this.handoutCode,
    this.rejectionReason,
    this.adjustmentNotes,
    this.createdAt,
    this.ledgerEntries = const [],
  });

  factory SettlementBatch.fromJson(Map<String, dynamic> json) {
    final rawEntries = (json['ledger_entries'] as List<dynamic>?) ?? const [];
    return SettlementBatch(
      id: (json['id'] ?? '').toString(),
      batchNumber: (json['batch_number'] ?? '').toString(),
      periodStart: json['period_start']?.toString(),
      periodEnd: json['period_end']?.toString(),
      grossSales: parseFinanceDouble(json['gross_sales']),
      commissionFee: parseFinanceDouble(json['commission_fee']),
      gatewayFee: parseFinanceDouble(json['gateway_fee']),
      refundAdjustments: parseFinanceDouble(json['refund_adjustments']),
      manualAdjustments: parseFinanceDouble(json['manual_adjustments']),
      netPayout: parseFinanceDouble(json['net_payout']),
      status: (json['status'] ?? 'pending').toString(),
      payoutReference: json['payout_reference']?.toString(),
      handoutCode: json['handout_code']?.toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      adjustmentNotes: json['adjustment_notes']?.toString(),
      createdAt: json['created_at']?.toString(),
      ledgerEntries: rawEntries
          .whereType<Map<String, dynamic>>()
          .map(LedgerEntry.fromJson)
          .toList(),
    );
  }
}

class SettlementCounts {
  final int all;
  final int pending;
  final int approved;
  final int paid;
  final int rejected;

  const SettlementCounts({
    this.all = 0,
    this.pending = 0,
    this.approved = 0,
    this.paid = 0,
    this.rejected = 0,
  });

  factory SettlementCounts.fromJson(Map<String, dynamic> json) {
    return SettlementCounts(
      all: parseFinanceInt(json['all']),
      pending: parseFinanceInt(json['pending']),
      approved: parseFinanceInt(json['approved']),
      paid: parseFinanceInt(json['paid']),
      rejected: parseFinanceInt(json['rejected']),
    );
  }
}
