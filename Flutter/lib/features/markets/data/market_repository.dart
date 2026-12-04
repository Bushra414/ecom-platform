import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/api_client.dart';
import '../../home/models/home_models.dart';

class MarketRepository {
  final Dio dio;
  MarketRepository({required this.dio});

  Future<List<CommercialDistrict>> fetchMarkets() async {
    final response = await dio.get(ApiEndpoints.markets);
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final raw = body['data'] as List<dynamic>? ?? [];
      return raw
          .whereType<Map<String, dynamic>>()
          .map(CommercialDistrict.fromJson)
          .toList();
    }
    return const [];
  }

  Future<CommercialDistrict?> fetchMarketDetail(String slug) async {
    final response = await dio.get('${ApiEndpoints.markets}/$slug');
    final body = response.data;
    if (body is Map<String, dynamic>) {
      final data = body['data'] as Map<String, dynamic>?;
      if (data != null) {
        return CommercialDistrict.fromJson(data);
      }
    }
    return null;
  }
}

final marketRepositoryProvider = Provider<MarketRepository>(
  (ref) => MarketRepository(dio: ref.watch(dioProvider)),
);

final marketsListProvider = FutureProvider<List<CommercialDistrict>>(
  (ref) => ref.watch(marketRepositoryProvider).fetchMarkets(),
);

final marketDetailProvider =
    FutureProvider.family<CommercialDistrict?, String>(
  (ref, slug) => ref.watch(marketRepositoryProvider).fetchMarketDetail(slug),
);
