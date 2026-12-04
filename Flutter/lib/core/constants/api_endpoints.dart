class ApiEndpoints {
  // Mobile Home & Catalog Discovery
  static const String home = '/home';
  static const String markets = '/markets';
  static const String categories = '/categories';
  static const String brands = '/brands';
  static const String catalogSearch = '/catalog/search';
  static const String catalogSuggestions = '/catalog/suggestions';
  static String productDetail(String slug) => '/products/$slug';
  static String storePublic(String slug) => '/stores/$slug/public';

  // Customer Authentication (Sanctum)
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';
  static const String me = '/me';
  static const String devices = '/devices';
  static String device(String id) => '/devices/$id';

  // Customer Account & Shopping Portal
  static const String cart = '/customer/cart';
  static const String cartItems = '/customer/cart/items';
  static String cartItem(int id) => '/customer/cart/items/$id';
  static const String checkoutQuote = '/customer/checkout/quote';
  static const String checkout = '/customer/checkout';
  static const String orders = '/customer/orders';
  static String orderDetail(String id) => '/customer/orders/$id';
  static String cancelSuborder(String orderId, String suborderId) =>
      '/customer/orders/$orderId/suborders/$suborderId/cancel';
  static String refundSuborder(String orderId, String suborderId) =>
      '/customer/orders/$orderId/suborders/$suborderId/refunds';
  static const String addresses = '/customer/addresses';
  static String address(int id) => '/customer/addresses/$id';
  static String addressDefault(int id) => '/customer/addresses/$id/default';
  static const String wishlist = '/customer/wishlist';
  static const String wishlistToggle = '/customer/wishlist/toggle';
  static const String reviews = '/customer/reviews';
  static const String notifications = '/customer/notifications';
  static String notificationRead(String id) => '/customer/notifications/$id/read';
  static const String notificationsReadAll = '/customer/notifications/read-all';
}
