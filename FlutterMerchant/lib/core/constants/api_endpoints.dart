class ApiEndpoints {
  // Authentication & Identity
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';
  static const String forgotPassword = '/auth/forgot-password';
  static const String verifyResetCode = '/auth/verify-reset-code';
  static const String resetPassword = '/auth/reset-password';
  static const String me = '/me';

  // Merchant Business, Onboarding & Stores
  static const String merchantBusinesses = '/merchant/businesses';
  static String merchantBusiness(String merchantId) =>
      '/merchant/businesses/$merchantId';
  static String merchantOnboardingProgress(String merchantId) =>
      '/merchant/businesses/$merchantId/onboarding-progress';
  static String merchantSellingEligibility(String merchantId) =>
      '/merchant/businesses/$merchantId/selling-eligibility';
  static String merchantStores(String merchantId) =>
      '/merchant/businesses/$merchantId/stores';
  static String merchantStore(String storeId) => '/merchant/stores/$storeId';
}
