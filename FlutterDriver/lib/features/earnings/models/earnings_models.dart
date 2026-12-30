double _d(dynamic v, [double fallback = 0.0]) {
  if (v == null) return fallback;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString()) ?? fallback;
}

int _i(dynamic v, [int fallback = 0]) {
  if (v == null) return fallback;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString()) ?? fallback;
}

class DriverReconciliationItem {
  final String id;
  final String? periodStart;
  final String? periodEnd;
  final double totalCompensation;
  final double totalCashCollected;
  final double totalCashHandedOver;
  final double netBalance;
  final String status;
  final String? handoffCode;
  final String? receiptReference;
  final String? handoffType;
  final String? notes;

  const DriverReconciliationItem({
    required this.id,
    this.periodStart,
    this.periodEnd,
    required this.totalCompensation,
    required this.totalCashCollected,
    required this.totalCashHandedOver,
    required this.netBalance,
    required this.status,
    this.handoffCode,
    this.receiptReference,
    this.handoffType,
    this.notes,
  });

  factory DriverReconciliationItem.fromJson(Map<String, dynamic> json) {
    return DriverReconciliationItem(
      id: (json['id'] ?? '').toString(),
      periodStart: json['period_start']?.toString(),
      periodEnd: json['period_end']?.toString(),
      totalCompensation: _d(json['total_compensation']),
      totalCashCollected: _d(json['total_cash_collected']),
      totalCashHandedOver: _d(json['total_cash_handed_over']),
      netBalance: _d(json['net_balance']),
      status: (json['status'] ?? 'submitted').toString(),
      handoffCode: json['handoff_code']?.toString(),
      receiptReference: json['receipt_reference']?.toString(),
      handoffType: json['handoff_type']?.toString(),
      notes: json['notes']?.toString(),
    );
  }
}

class DriverHandoffReceipt {
  final String id;
  final String? receiptReference;
  final String? handoffType;
  final double expectedAmount;
  final double actualReceived;
  final double difference;
  final String? reconciledByName;
  final String? reconciledAt;

  const DriverHandoffReceipt({
    required this.id,
    this.receiptReference,
    this.handoffType,
    this.expectedAmount = 0,
    this.actualReceived = 0,
    this.difference = 0,
    this.reconciledByName,
    this.reconciledAt,
  });

  factory DriverHandoffReceipt.fromJson(Map<String, dynamic> json) {
    return DriverHandoffReceipt(
      id: (json['id'] ?? '').toString(),
      receiptReference: json['receipt_reference']?.toString(),
      handoffType: json['handoff_type']?.toString(),
      expectedAmount: _d(json['expected_amount']),
      actualReceived: _d(json['actual_received']),
      difference: _d(json['difference']),
      reconciledByName: json['reconciled_by_name']?.toString(),
      reconciledAt: json['reconciled_at']?.toString(),
    );
  }
}

class DriverEarningsSummary {
  final String currency;
  final double earningsToday;
  final double earnings7d;
  final double earnings30d;
  final double pendingCompensation;
  final double paidCompensation;
  final double cashCollectedTotal;
  final double cashHandedOverTotal;
  final double outstandingCashHeld;
  final double maxCashHoldingLimit;
  final bool exceedsHoldingLimit;
  final int openDiscrepanciesCount;
  final int completedDeliveries;
  final DriverReconciliationItem? activeHandoffSubmission;

  const DriverEarningsSummary({
    this.currency = 'EGP',
    this.earningsToday = 0,
    this.earnings7d = 0,
    this.earnings30d = 0,
    this.pendingCompensation = 0,
    this.paidCompensation = 0,
    this.cashCollectedTotal = 0,
    this.cashHandedOverTotal = 0,
    this.outstandingCashHeld = 0,
    this.maxCashHoldingLimit = 5000,
    this.exceedsHoldingLimit = false,
    this.openDiscrepanciesCount = 0,
    this.completedDeliveries = 0,
    this.activeHandoffSubmission,
  });

  factory DriverEarningsSummary.fromJson(Map<String, dynamic> json) {
    return DriverEarningsSummary(
      currency: (json['currency'] ?? 'EGP').toString(),
      earningsToday: _d(json['earnings_today']),
      earnings7d: _d(json['earnings_7d']),
      earnings30d: _d(json['earnings_30d']),
      pendingCompensation: _d(json['pending_compensation']),
      paidCompensation: _d(json['paid_compensation']),
      cashCollectedTotal: _d(json['cash_collected_total']),
      cashHandedOverTotal: _d(json['cash_handed_over_total']),
      outstandingCashHeld: _d(json['outstanding_cash_held']),
      maxCashHoldingLimit: _d(json['max_cash_holding_limit'], 5000),
      exceedsHoldingLimit: json['exceeds_holding_limit'] == true,
      openDiscrepanciesCount: _i(json['open_discrepancies_count']),
      completedDeliveries: _i(json['completed_deliveries']),
      activeHandoffSubmission: json['active_handoff_submission'] is Map<String, dynamic>
          ? DriverReconciliationItem.fromJson(
              json['active_handoff_submission'] as Map<String, dynamic>,
            )
          : null,
    );
  }
}
