import 'package:dio/dio.dart';
import 'package:shaabyati_customer/features/auth/models/user_model.dart';
import 'package:shaabyati_customer/features/home/models/home_models.dart';
import 'package:shaabyati_customer/features/orders/screens/orders_screen.dart';

class UserFactory {
  static UserModel signedIn({
    String id = '1',
    String name = 'Mona Hassan',
    String email = 'mona@shaabyati.test',
    String phone = '01000000001',
    String locale = 'ar',
  }) {
    return UserModel(
      id: id,
      firstName: name.split(' ').first,
      lastName: name.split(' ').skip(1).join(' '),
      name: name,
      email: email,
      phone: phone,
      locale: locale,
      roles: const ['customer'],
    );
  }
}

class ProductFactory {
  static ProductItem inStock({
    String productId = 'prod-1',
    String slug = 'galaxy-a55',
    double price = 14999,
    int stock = 8,
  }) {
    return ProductItem(
      listingId: 'list-$productId',
      productId: productId,
      slug: slug,
      nameAr: 'سامسونج جالكسي A55',
      nameEn: 'Samsung Galaxy A55',
      brand: 'Samsung',
      keySpec: '256GB · 5G',
      price: price,
      originalPrice: 16999,
      discountPercentage: 12,
      stock: stock,
      offerCount: 3,
    );
  }

  static ProductItem outOfStock({
    String productId = 'prod-oos',
    String slug = 'oos-phone',
  }) {
    return inStock(
      productId: productId,
      slug: slug,
      stock: 0,
    );
  }
}

class OrderSummaryFactory {
  static CustomerOrderSummary single({
    String id = 'ord-1',
    String orderNumber = 'SHB-1001',
    String status = 'confirmed',
    String statusLabel = 'Confirmed',
    double totalAmount = 2500,
  }) {
    return CustomerOrderSummary(
      id: id,
      orderNumber: orderNumber,
      status: status,
      statusLabel: statusLabel,
      totalAmount: totalAmount,
      createdAt: '2026-12-07T12:00:00Z',
    );
  }
}

class FailureFactory {
  static DioException networkError([String path = '/test']) {
    return DioException(
      requestOptions: RequestOptions(path: path),
      type: DioExceptionType.connectionError,
      message: 'Network unreachable',
    );
  }
}
