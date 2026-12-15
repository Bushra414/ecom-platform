import '../../finance/models/finance_models.dart';

class AnalyticsSummary {
  final double totalSales;
  final int totalOrders;
  final int completedOrders;
  final int cancelledOrders;
  final double averageOrderValue;
  final double cancellationRate;
  final double refundRate;
  final double? negotiationSuccessRate;
  final int totalNegotiations;

  const AnalyticsSummary({
    required this.totalSales,
    required this.totalOrders,
    required this.completedOrders,
    required this.cancelledOrders,
    required this.averageOrderValue,
    required this.cancellationRate,
    required this.refundRate,
    this.negotiationSuccessRate,
    required this.totalNegotiations,
  });

  factory AnalyticsSummary.fromJson(Map<String, dynamic> json) {
    return AnalyticsSummary(
      totalSales: parseFinanceDouble(json['total_sales']),
      totalOrders: parseFinanceInt(json['total_orders']),
      completedOrders: parseFinanceInt(json['completed_orders']),
      cancelledOrders: parseFinanceInt(json['cancelled_orders']),
      averageOrderValue: parseFinanceDouble(json['average_order_value']),
      cancellationRate: parseFinanceDouble(json['cancellation_rate']),
      refundRate: parseFinanceDouble(json['refund_rate']),
      negotiationSuccessRate: json['negotiation_success_rate'] == null
          ? null
          : parseFinanceDouble(json['negotiation_success_rate']),
      totalNegotiations: parseFinanceInt(json['total_negotiations']),
    );
  }
}

class SalesPoint {
  final String date;
  final double sales;
  final int orders;

  const SalesPoint({
    required this.date,
    required this.sales,
    required this.orders,
  });

  factory SalesPoint.fromJson(Map<String, dynamic> json) {
    return SalesPoint(
      date: (json['date'] ?? '').toString(),
      sales: parseFinanceDouble(json['sales']),
      orders: parseFinanceInt(json['orders']),
    );
  }
}

class TopProductMetric {
  final String? listingId;
  final String nameAr;
  final String nameEn;
  final int unitsSold;
  final double revenue;

  const TopProductMetric({
    this.listingId,
    required this.nameAr,
    required this.nameEn,
    required this.unitsSold,
    required this.revenue,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory TopProductMetric.fromJson(Map<String, dynamic> json) {
    return TopProductMetric(
      listingId: json['listing_id']?.toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      unitsSold: parseFinanceInt(json['units_sold']),
      revenue: parseFinanceDouble(json['revenue']),
    );
  }
}

class LowActivityProduct {
  final String? listingId;
  final String nameAr;
  final String nameEn;
  final int stockQuantity;
  final String? storeName;

  const LowActivityProduct({
    this.listingId,
    required this.nameAr,
    required this.nameEn,
    required this.stockQuantity,
    this.storeName,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory LowActivityProduct.fromJson(Map<String, dynamic> json) {
    return LowActivityProduct(
      listingId: json['listing_id']?.toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      stockQuantity: parseFinanceInt(json['stock_quantity']),
      storeName: json['store_name']?.toString(),
    );
  }
}

class StoreComparisonMetric {
  final String? storeId;
  final String nameAr;
  final String nameEn;
  final double sales;
  final int orders;

  const StoreComparisonMetric({
    this.storeId,
    required this.nameAr,
    required this.nameEn,
    required this.sales,
    required this.orders,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory StoreComparisonMetric.fromJson(Map<String, dynamic> json) {
    return StoreComparisonMetric(
      storeId: json['store_id']?.toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      sales: parseFinanceDouble(json['sales']),
      orders: parseFinanceInt(json['orders']),
    );
  }
}

class CategoryPerformanceMetric {
  final String? categoryId;
  final String nameAr;
  final String nameEn;
  final int unitsSold;
  final double revenue;

  const CategoryPerformanceMetric({
    this.categoryId,
    required this.nameAr,
    required this.nameEn,
    required this.unitsSold,
    required this.revenue,
  });

  String localizedName(bool isAr) =>
      isAr ? (nameAr.isNotEmpty ? nameAr : nameEn) : (nameEn.isNotEmpty ? nameEn : nameAr);

  factory CategoryPerformanceMetric.fromJson(Map<String, dynamic> json) {
    return CategoryPerformanceMetric(
      categoryId: json['category_id']?.toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      unitsSold: parseFinanceInt(json['units_sold']),
      revenue: parseFinanceDouble(json['revenue']),
    );
  }
}

class MerchantAnalytics {
  final String scope;
  final String period;
  final String currency;
  final AnalyticsSummary summary;
  final List<SalesPoint> salesSeries;
  final List<TopProductMetric> topProducts;
  final List<LowActivityProduct> underperformingProducts;
  final List<StoreComparisonMetric> storeComparison;
  final List<CategoryPerformanceMetric> categoryPerformance;

  const MerchantAnalytics({
    required this.scope,
    required this.period,
    required this.currency,
    required this.summary,
    required this.salesSeries,
    required this.topProducts,
    required this.underperformingProducts,
    required this.storeComparison,
    required this.categoryPerformance,
  });

  factory MerchantAnalytics.fromJson(Map<String, dynamic> json) {
    return MerchantAnalytics(
      scope: (json['scope'] ?? 'business').toString(),
      period: (json['period'] ?? '30d').toString(),
      currency: (json['currency'] ?? 'EGP').toString(),
      summary: AnalyticsSummary.fromJson(
        (json['summary'] as Map<String, dynamic>?) ?? const {},
      ),
      salesSeries: ((json['sales_series'] as List<dynamic>?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(SalesPoint.fromJson)
          .toList(),
      topProducts: ((json['top_products'] as List<dynamic>?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(TopProductMetric.fromJson)
          .toList(),
      underperformingProducts:
          ((json['underperforming_products'] as List<dynamic>?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .map(LowActivityProduct.fromJson)
              .toList(),
      storeComparison:
          ((json['store_comparison'] as List<dynamic>?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .map(StoreComparisonMetric.fromJson)
              .toList(),
      categoryPerformance:
          ((json['category_performance'] as List<dynamic>?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .map(CategoryPerformanceMetric.fromJson)
              .toList(),
    );
  }
}
