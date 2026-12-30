class ApiEndpoints {
  // Authentication & Identity
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';
  static const String forgotPassword = '/auth/forgot-password';
  static const String verifyResetCode = '/auth/verify-reset-code';
  static const String resetPassword = '/auth/reset-password';
  static const String me = '/me';

  // Merchant Business, Onboarding & Verification
  static const String merchantBusinesses = '/merchant/businesses';
  static String merchantBusiness(String merchantId) =>
      '/merchant/businesses/$merchantId';
  static String merchantOnboardingProgress(String merchantId) =>
      '/merchant/businesses/$merchantId/onboarding-progress';
  static String merchantSellingEligibility(String merchantId) =>
      '/merchant/businesses/$merchantId/selling-eligibility';
  static String merchantVerification(String merchantId) =>
      '/merchant/businesses/$merchantId/verification';
  static String merchantVerificationDocs(String merchantId) =>
      '/merchant/businesses/$merchantId/verification-documents';

  // Stores & Taxonomy
  static const String merchantTaxonomyBootstrap = '/merchant/taxonomy/bootstrap';
  static const String merchantMarketRequests = '/merchant/market-requests';
  static String merchantStores(String merchantId) =>
      '/merchant/businesses/$merchantId/stores';
  static String merchantStore(String storeId) => '/merchant/stores/$storeId';
  static String merchantStoreLocation(String storeId) =>
      '/merchant/stores/$storeId/location';
  static String merchantStoreHours(String storeId) =>
      '/merchant/stores/$storeId/hours';
  static String merchantStorePhotos(String storeId) =>
      '/merchant/stores/$storeId/photos';
  static String merchantStoreActivate(String storeId) =>
      '/merchant/stores/$storeId/activate';
  static String merchantStoreDeactivate(String storeId) =>
      '/merchant/stores/$storeId/deactivate';
  static String merchantStoreEligibility(String storeId) =>
      '/merchant/stores/$storeId/publication-eligibility';

  // Catalog, Categories, Brands & Proposals (Phase 3)
  static const String categories = '/categories';
  static const String brands = '/brands';
  static const String merchantCatalogSearch = '/merchant/catalog/search';
  static const String merchantBarcodeLookup = '/merchant/catalog/barcode-lookup';
  static const String merchantBulkImports = '/merchant/bulk-imports';
  static String merchantBulkImportTemplate(String storeId) =>
      '/merchant/stores/$storeId/bulk-imports/template';
  static String merchantStoreBulkImports(String storeId) =>
      '/merchant/stores/$storeId/bulk-imports';
  static String merchantBulkImport(String importId) =>
      '/merchant/bulk-imports/$importId';
  static String merchantBulkImportRow(String importId, int rowId) =>
      '/merchant/bulk-imports/$importId/rows/$rowId';
  static String merchantBulkImportConfirm(String importId) =>
      '/merchant/bulk-imports/$importId/confirm';
  static String merchantBulkImportErrorReport(String importId) =>
      '/merchant/bulk-imports/$importId/error-report';
  static String merchantCategoryAttributes(int categoryId) =>
      '/merchant/categories/$categoryId/attributes';
  static String merchantCatalogProposals(String merchantId) =>
      '/merchant/businesses/$merchantId/catalog/proposals';

  // Listings & Media (Phase 3)
  static String merchantBusinessListings(String merchantId) =>
      '/merchant/businesses/$merchantId/listings';
  static String merchantListings(String storeId) =>
      '/merchant/stores/$storeId/listings';
  static String merchantListing(String listingId) =>
      '/merchant/listings/$listingId';
  static String merchantListingPublish(String listingId) =>
      '/merchant/listings/$listingId/publish';
  static String merchantListingDuplicate(String listingId) =>
      '/merchant/listings/$listingId/duplicate';
  static String merchantListingToggleStatus(String listingId) =>
      '/merchant/listings/$listingId/toggle-status';
  static String merchantListingStatusHistory(String listingId) =>
      '/merchant/listings/$listingId/status-history';
  static String merchantListingMedia(String listingId) =>
      '/merchant/listings/$listingId/media';
  static String merchantListingMediaReorder(String listingId) =>
      '/merchant/listings/$listingId/media/reorder';
  static String merchantListingMediaDelete(String listingId, int mediaId) =>
      '/merchant/listings/$listingId/media/$mediaId';

  // Audited Inventory (Phase 3)
  static String merchantInventory(String storeId) =>
      '/merchant/stores/$storeId/inventory';
  static String merchantInventoryMovements(String listingId) =>
      '/merchant/inventory/$listingId/movements';
  static String merchantInventoryAdjust(String listingId) =>
      '/merchant/inventory/$listingId/adjust';

  // Promotional Discounts (Phase 3)
  static String merchantDiscounts(String storeId) =>
      '/merchant/stores/$storeId/discounts';
  static String merchantDiscount(String discountId) =>
      '/merchant/discounts/$discountId';
  static String merchantDiscountToggle(String discountId) =>
      '/merchant/discounts/$discountId/toggle';

  // Orders & Fulfillment (Phase 4)
  static String merchantBusinessOrders(String merchantId) =>
      '/merchant/businesses/$merchantId/orders';
  static String merchantStoreOrders(String storeId) =>
      '/merchant/stores/$storeId/orders';
  static String merchantOrder(String suborderId) =>
      '/merchant/orders/$suborderId';
  static String merchantOrderStatus(String suborderId) =>
      '/merchant/orders/$suborderId/status';
  static String merchantOrderVerifyOtp(String suborderId) =>
      '/merchant/orders/$suborderId/verify-delivery-otp';

  // Negotiations & Chat
  static const String merchantNegotiations = '/merchant/negotiations';
  static String merchantNegotiation(String id) => '/merchant/negotiations/$id';
  static String merchantNegotiationMessages(String id) =>
      '/merchant/negotiations/$id/messages';
  static String merchantNegotiationOffers(String id) =>
      '/merchant/negotiations/$id/offers';
  static String merchantNegotiationAccept(String id) =>
      '/merchant/negotiations/$id/accept';
  static String merchantNegotiationReject(String id) =>
      '/merchant/negotiations/$id/reject';

  // Notifications & Push Devices
  static const String notifications = '/notifications';
  static String notificationRead(String id) => '/notifications/$id/read';
  static const String notificationsReadAll = '/notifications/read-all';
  static const String devices = '/devices';
  static String device(String deviceIdOrToken) => '/devices/$deviceIdOrToken';

  // Finance & Settlements (Phase 6 - read-only)
  static String merchantBusinessFinanceOverview(String merchantId) =>
      '/merchant/businesses/$merchantId/finance/overview';
  static String merchantStoreFinanceOverview(String storeId) =>
      '/merchant/stores/$storeId/finance/overview';
  static String merchantBusinessLedger(String merchantId) =>
      '/merchant/businesses/$merchantId/finance/ledger';
  static String merchantStoreLedger(String storeId) =>
      '/merchant/stores/$storeId/finance/ledger';
  static String merchantSettlements(String merchantId) =>
      '/merchant/businesses/$merchantId/settlements';
  static String merchantSettlement(String settlementId) =>
      '/merchant/settlements/$settlementId';

  // Refunds & Disputes (Phase 6)
  static String merchantBusinessDisputes(String merchantId) =>
      '/merchant/businesses/$merchantId/disputes';
  static String merchantStoreDisputes(String storeId) =>
      '/merchant/stores/$storeId/disputes';
  static String merchantDispute(String refundId) =>
      '/merchant/disputes/$refundId';
  static String merchantDisputeRespond(String refundId) =>
      '/merchant/disputes/$refundId/respond';

  // Analytics & Team Management (Phase 7)
  static String merchantBusinessAnalytics(String merchantId) =>
      '/merchant/businesses/$merchantId/analytics';
  static String merchantStoreAnalytics(String storeId) =>
      '/merchant/stores/$storeId/analytics';
  static String merchantTeam(String merchantId) =>
      '/merchant/businesses/$merchantId/team';
  static String merchantTeamSendOtp(String merchantId) =>
      '/merchant/businesses/$merchantId/team/send-otp';
  static String merchantTeamMember(String merchantId, int memberId) =>
      '/merchant/businesses/$merchantId/team/$memberId';
}
