class ApiEndpoints {
  static const String sendOtp = '/driver/auth/send-otp';
  static const String verifyOtp = '/driver/auth/verify-otp';
  static const String logout = '/driver/auth/logout';
  static const String me = '/driver/me';

  static const String onboarding = '/driver/onboarding';
  static const String profile = '/driver/profile';
  static const String documents = '/driver/documents';
  static const String vehicleTypes = '/driver/vehicle-types';
  static const String vehicles = '/driver/vehicles';

  // Phase 2: Availability, GPS & Uber-style Dispatch
  static const String dashboard = '/driver/dashboard';
  static const String availability = '/driver/availability';
  static const String location = '/driver/location';
  static const String assignments = '/driver/assignments';
  static String assignment(String id) => '/driver/assignments/$id';
  static String assignmentAccept(String id) => '/driver/assignments/$id/accept';
  static String assignmentReject(String id) => '/driver/assignments/$id/reject';

  // Phase 3: Active Delivery Lifecycle & History
  static const String activeDelivery = '/driver/deliveries/active';
  static const String deliveries = '/driver/deliveries';
  static String delivery(String id) => '/driver/deliveries/$id';
  static String arrivePickup(String id) => '/driver/deliveries/$id/arrive-pickup';
  static String confirmCollection(String id) =>
      '/driver/deliveries/$id/confirm-collection';
  static String startDelivery(String id) => '/driver/deliveries/$id/start';
  static String arriveDestination(String id) =>
      '/driver/deliveries/$id/arrive-destination';
  static String verifyHandover(String id) =>
      '/driver/deliveries/$id/verify-handover';

  // Phase 4: Earnings & Cash Reconciliation
  static const String earnings = '/driver/earnings';
  static const String transactions = '/driver/transactions';
  static const String reconciliation = '/driver/reconciliation';

  // Phase 5: Notifications & Devices
  static const String notifications = '/driver/notifications';
  static String notificationRead(String id) => '/driver/notifications/$id/read';
  static const String notificationsReadAll = '/driver/notifications/read-all';
  static const String devices = '/driver/devices';
  static String device(String deviceIdOrToken) =>
      '/driver/devices/$deviceIdOrToken';
}
