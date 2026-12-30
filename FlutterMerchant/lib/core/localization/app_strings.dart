class AppStrings {
  final bool isAr;

  const AppStrings(this.isAr);

  String get brandName => isAr ? 'شعبياتي للتجار' : 'Shaabyati Merchant';
  String get merchantBadge => isAr ? 'بوابة التاجر' : 'Merchant Portal';

  // Navigation (5 Primary Tabs)
  String get navHome => isAr ? 'الرئيسية' : 'Home';
  String get navOrders => isAr ? 'الطلبات' : 'Orders';
  String get navProducts => isAr ? 'المنتجات' : 'Products';
  String get navFinance => isAr ? 'المالية' : 'Finance';
  String get navMore => isAr ? 'المزيد' : 'More';

  // Auth & Security
  String get loginTitle => isAr ? 'تسجيل دخول التاجر' : 'Merchant Sign In';
  String get loginSubtitle => isAr
      ? 'أدر متاجرك وطلباتك ومنتجاتك وحساباتك مباشرة من هاتفك.'
      : 'Manage your stores, orders, listings, and payouts from your phone.';
  String get identifierLabel =>
      isAr ? 'البريد الإلكتروني أو رقم الهاتف' : 'Email or Phone';
  String get passwordLabel => isAr ? 'كلمة المرور' : 'Password';
  String get confirmPasswordLabel =>
      isAr ? 'تأكيد كلمة المرور' : 'Confirm Password';
  String get signInButton => isAr ? 'تسجيل الدخول' : 'Sign In';
  String get forgotPassword => isAr ? 'نسيت كلمة المرور؟' : 'Forgot password?';
  String get noAccount =>
      isAr ? 'ليس لديك حساب تاجر؟' : 'New merchant on Shaabyati?';
  String get createMerchantAccount =>
      isAr ? 'إنشاء حساب تاجر' : 'Create Merchant Account';
  String get registerTitle =>
      isAr ? 'تسجيل تاجر جديد' : 'Merchant Registration';
  String get registerSubtitle => isAr
      ? 'أنشئ حساب التاجر الخاص بك وابدأ تفعيل نشاطك التجاري.'
      : 'Create your merchant account to start setting up your business.';
  String get firstNameLabel => isAr ? 'الاسم الأول' : 'First Name';
  String get lastNameLabel => isAr ? 'اسم العائلة' : 'Last Name';
  String get phoneLabel => isAr ? 'رقم الهاتف' : 'Phone Number';
  String get emailOptionalLabel =>
      isAr ? 'البريد الإلكتروني (اختياري)' : 'Email (Optional)';
  String get alreadyHaveAccount =>
      isAr ? 'لديك حساب بالفعل؟' : 'Already have an account?';
  String get merchantRoleRequiredError => isAr
      ? 'هذا الحساب مسجل كعميل فقط. يرجى تسجيل الدخول بحساب تاجر أو إنشاء حساب تاجر جديد.'
      : 'This account has customer access only. Sign in with a merchant account or register as a merchant.';

  // Password Reset
  String get resetPasswordTitle =>
      isAr ? 'استعادة كلمة المرور' : 'Reset Password';
  String get sendResetCode => isAr ? 'إرسال رمز التحقق' : 'Send Verification Code';
  String get resetCodeLabel => isAr ? 'رمز التحقق (6 أرقام)' : '6-Digit Code';
  String get verifyCodeButton => isAr ? 'تحقق من الرمز' : 'Verify Code';
  String get newPasswordLabel => isAr ? 'كلمة المرور الجديدة' : 'New Password';
  String get updatePasswordButton =>
      isAr ? 'تحديث كلمة المرور' : 'Update Password';
  String get passwordResetSuccess => isAr
      ? 'تم تغيير كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.'
      : 'Password updated successfully. You can sign in now.';

  // Validation
  String get fieldRequired =>
      isAr ? 'هذا الحقل مطلوب' : 'This field is required';
  String get passwordMin8 => isAr
      ? 'كلمة المرور يجب أن تكون 8 أحرف على الأقل'
      : 'Password must be at least 8 characters';
  String get passwordsMismatch =>
      isAr ? 'كلمات المرور غير متطابقة' : 'Passwords do not match';

  // Active Store Switcher & Business Overview
  String get allStores => isAr ? 'جميع المتاجر' : 'All Stores';
  String get selectStoreTitle => isAr ? 'اختيار المتجر النشط' : 'Select Active Store';
  String get allStoresSubtitle => isAr
      ? 'عرض النظرة العامة لجميع الفروع المصرح بها'
      : 'Overview across all authorized branches';
  String get noBusinessTitle =>
      isAr ? 'ابدأ تفعيل نشاطك التجاري' : 'Set Up Your Merchant Business';
  String get noBusinessSubtitle => isAr
      ? 'أكمل ملف النشاط التجاري والمتجر في الخطوة التالية للبدء في البيع واستقبال الطلبات.'
      : 'Complete your business profile and first store setup in the next phase to start selling.';
  String get businessStatusLabel => isAr ? 'حالة النشاط' : 'Business Status';
  String get verificationStatusLabel => isAr ? 'حالة التوثيق' : 'Verification';
  String get activeStoreLabel => isAr ? 'المتجر النشط' : 'Active Store';
  String get onboardingProgressTitle =>
      isAr ? 'تقدم الإعداد والتوثيق' : 'Onboarding & Verification Progress';
  String get retry => isAr ? 'إعادة المحاولة' : 'Retry';
  String get refresh => isAr ? 'تحديث' : 'Refresh';

  // Settings & Server Configuration (for phone testing)
  String get languageLabel => isAr ? 'اللغة' : 'Language';
  String get appearanceLabel => isAr ? 'المظهر' : 'Appearance';
  String get lightTheme => isAr ? 'فاتح' : 'Light';
  String get darkTheme => isAr ? 'داكن' : 'Dark';
  String get systemTheme => isAr ? 'النظام' : 'System';
  String get serverUrlLabel => isAr ? 'عنوان الخادم (API URL)' : 'Server API URL';
  String get serverUrlUpdated =>
      isAr ? 'تم تحديث عنوان الخادم' : 'Server URL updated';
  String get resetToDefault => isAr ? 'استعادة الافتراضي' : 'Reset Default';
  String get saveButton => isAr ? 'حفظ' : 'Save';
  String get cancelButton => isAr ? 'إلغاء' : 'Cancel';
  String get signOut => isAr ? 'تسجيل الخروج' : 'Sign Out';
  String get signOutConfirm => isAr
      ? 'هل تريد تسجيل الخروج من بوابة التاجر؟'
      : 'Sign out from Shaabyati Merchant?';
  String get appVersion => isAr ? 'الإصدار 1.0.0 · المرحلة 1' : 'Version 1.0.0 · Phase 1';

  // Verification labels
  String verificationLabel(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
      case 'verified':
        return isAr ? 'موثق ومعتمد' : 'Approved';
      case 'pending':
      case 'pending_verification':
        return isAr ? 'قيد المراجعة' : 'Pending Review';
      case 'needs_changes':
        return isAr ? 'يتطلب تعديلات' : 'Needs Changes';
      case 'rejected':
        return isAr ? 'مرفوض' : 'Rejected';
      default:
        return isAr ? 'غير مقدم' : 'Not Submitted';
    }
  }

  // Phase 2: Onboarding, KYC & Multi-Store Management
  String get onboardingHubTitle =>
      isAr ? 'إعداد وتوثيق النشاط' : 'Onboarding & Verification';
  String get setupBusinessCta =>
      isAr ? 'إعداد النشاط التجاري' : 'Set Up Business';
  String get manageStoresTitle =>
      isAr ? 'إدارة المتاجر والفروع' : 'Stores & Branches';
  String get addStoreTitle => isAr ? 'إضافة متجر جديد' : 'Add Store';
  String get editStoreTitle => isAr ? 'تعديل بيانات المتجر' : 'Edit Store';
  String get businessProfileTitle =>
      isAr ? 'بيانات النشاط التجاري' : 'Business Profile';
  String get displayNameLabel =>
      isAr ? 'الاسم التجاري' : 'Business Display Name';
  String get legalNameLabel =>
      isAr ? 'الاسم القانوني (اختياري)' : 'Legal Name (Optional)';
  String get businessTypeLabel => isAr ? 'نوع النشاط' : 'Business Type';
  String get retailLabel => isAr ? 'تجزئة' : 'Retail';
  String get wholesaleLabel => isAr ? 'جملة' : 'Wholesale';
  String get bothLabel => isAr ? 'تجزئة وجملة' : 'Retail & Wholesale';
  String get descriptionLabel => isAr ? 'وصف مختصر' : 'Description';
  String get businessSavedMsg =>
      isAr ? 'تم حفظ بيانات النشاط التجاري' : 'Business profile saved';

  String get kycTitle => isAr ? 'توثيق المستندات (KYC)' : 'KYC Verification';
  String get submitDocsBtn =>
      isAr ? 'إرسال المستندات للمراجعة' : 'Submit Documents for Review';
  String get addDocumentBtn => isAr ? 'إضافة مستند' : 'Add Document';
  String get adminFeedbackTitle =>
      isAr ? 'ملاحظات المراجعة الإدارية' : 'Reviewer Feedback';
  String get docsSubmittedMsg => isAr
      ? 'تم إرسال مستندات التوثيق بنجاح'
      : 'Verification documents submitted';

  String get marketLabel => isAr ? 'السوق / المنطقة التجارية' : 'Commercial Market';
  String get storeTypeLabel => isAr ? 'نوع المتجر' : 'Store Type';
  String get governorateLabel => isAr ? 'المحافظة' : 'Governorate';
  String get cityLabel => isAr ? 'المدينة' : 'City';
  String get storeNameArLabel => isAr ? 'اسم المتجر (بالعربية)' : 'Store Name (Arabic)';
  String get storeNameEnLabel =>
      isAr ? 'اسم المتجر (بالإنجليزية)' : 'Store Name (English)';
  String get addressLabel => isAr ? 'العنوان التفصيلي' : 'Street Address';
  String get storeSavedMsg =>
      isAr ? 'تم حفظ بيانات المتجر بنجاح' : 'Store saved successfully';
  String get operatingHoursTitle =>
      isAr ? 'ساعات العمل الأسبوعية' : 'Operating Hours';
  String get storeLocationTitle =>
      isAr ? 'الموقع والعنوان' : 'Store Location & GPS';
  String get storePhotosTitle =>
      isAr ? 'صور المتجر والواجهة' : 'Storefront & Branding Photos';
  String get activateStoreBtn => isAr ? 'تفعيل المتجر' : 'Activate Store';
  String get deactivateStoreBtn =>
      isAr ? 'إيقاف المتجر مؤقتاً' : 'Deactivate Store';
  String get deactivateWarningTitle =>
      isAr ? 'تأكيد إيقاف المتجر' : 'Deactivate Store?';
  String get deactivateWarningBody => isAr
      ? 'سيتم إيقاف ظهور المتجر وإيقاف جميع العروض النشطة مؤقتاً مع الحفاظ على المخزون والبيانات.'
      : 'This will hide the store and pause all active listings while safely preserving your inventory.';
  String get requestMarketTitle =>
      isAr ? 'طلب إضافة سوق غير مدرج' : 'Request Unlisted Market';

  // Phase 3: Products, Catalog, Inventory & Promos
  String get listingsTab => isAr ? 'المنتجات' : 'Listings';
  String get inventoryTab => isAr ? 'المخزون' : 'Inventory';
  String get proposalsTab => isAr ? 'المقترحات' : 'Proposals';
  String get promosTab => isAr ? 'العروض الترويجية' : 'Promos';
  String get searchProductsHint =>
      isAr ? 'ابحث بالاسم أو SKU أو الموديل...' : 'Search by name, SKU, or model...';
  String get addProductBtn => isAr ? 'إضافة منتج' : 'Add Product';
  String get claimExistingTitle =>
      isAr ? 'بيع منتج موجود في الكتالوج' : 'Claim Existing Catalog Product';
  String get claimExistingSubtitle => isAr
      ? 'ابحث بالاسم أو الماركة أو الباركود وأضف عرض متجرك'
      : 'Search by name, brand, or GTIN barcode and add your store offer';
  String get createNewProductTitle =>
      isAr ? 'إنشاء منتج جديد' : 'Create New Product';
  String get createNewProductSubtitle => isAr
      ? 'اقترح منتجاً جديداً مع مواصفات القسم وصور العرض'
      : 'Propose a new product with dynamic category specs and images';
  String get noListingsFound =>
      isAr ? 'لا توجد منتجات مطابقة للبحث' : 'No matching product listings';
  String get priceLabel => isAr ? 'سعر البيع (ج.م)' : 'Selling Price (EGP)';
  String get compareAtPriceLabel =>
      isAr ? 'السعر قبل الخصم (اختياري)' : 'Compare-at Price (Optional)';
  String get stockLabel => isAr ? 'الكمية المتاحة' : 'Available Stock';
  String get skuLabel => isAr ? 'رمز SKU للمتجر (اختياري)' : 'Merchant SKU (Optional)';
  String get conditionLabel => isAr ? 'حالة المنتج' : 'Condition';
  String get warrantyTypeLabel => isAr ? 'نوع الضمان' : 'Warranty Type';
  String get warrantyMonthsLabel =>
      isAr ? 'مدة الضمان (بالأشهر)' : 'Warranty Duration (Months)';
  String get categoryLabel => isAr ? 'التصنيف' : 'Category';
  String get brandLabel => isAr ? 'الماركة (اختياري)' : 'Brand (Optional)';
  String get modelLabel => isAr ? 'الموديل (اختياري)' : 'Model (Optional)';
  String get gtinLabel =>
      isAr ? 'الباركود / GTIN (اختياري)' : 'GTIN / Barcode (Optional)';
  String get productNameArLabel =>
      isAr ? 'اسم المنتج (بالعربية)' : 'Product Name (Arabic)';
  String get productNameEnLabel =>
      isAr ? 'اسم المنتج (بالإنجليزية)' : 'Product Name (English)';
  String get submitForReviewBtn =>
      isAr ? 'إرسال للمراجعة' : 'Submit for Review';
  String get saveDraftBtn => isAr ? 'حفظ كمسودة' : 'Save as Draft';
  String get adjustStockTitle => isAr ? 'تعديل المخزون' : 'Adjust Stock';
  String get adjustmentReasonLabel =>
      isAr ? 'سبب التعديل (مطلوب)' : 'Adjustment Reason (Required)';
  String get movementHistoryTitle =>
      isAr ? 'سجل حركات المخزون' : 'Inventory Movement History';
  String get createPromoBtn => isAr ? 'إنشاء عرض ترويجي' : 'Create Promo';
  String get promoTitleLabel =>
      isAr ? 'عنوان العرض الترويجي' : 'Promo Campaign Title';
  String get discountPctLabel =>
      isAr ? 'نسبة الخصم (%)' : 'Discount Percentage (%)';
  String get selectPromoProductsLabel =>
      isAr ? 'اختر المنتجات المشمولة في العرض' : 'Select Products Included in Promo';
  String get promoPlacementNote => isAr
      ? 'تظهر العروض النشطة في بانرات التطبيق الرئيسي وقسم العروض بالموقع.'
      : 'Active promos are featured in Customer App home banners and Storefront deals.';

  // Phase 4: Orders & Fulfillment
  String get searchOrdersHint => isAr
      ? 'ابحث برقم الطلب أو اسم العميل أو الهاتف...'
      : 'Search by order #, customer, or phone...';
  String get noOrdersFound =>
      isAr ? 'لا توجد طلبات مطابقة' : 'No matching orders found';
  String get courierDeliveryLabel =>
      isAr ? 'توصيل عبر مندوب' : 'Courier Delivery';
  String get storePickupLabel =>
      isAr ? 'استلام من المتجر' : 'Store Pickup';
  String get confirmOrderBtn => isAr ? 'تأكيد الطلب' : 'Confirm Order';
  String get startPrepBtn => isAr ? 'بدء التجهيز' : 'Start Preparation';
  String get markReadyPickupBtn =>
      isAr ? 'جاهز للاستلام' : 'Ready for Pickup';
  String get handOverDriverBtn =>
      isAr ? 'تسليم للمندوب' : 'Hand Over to Driver';
  String get cancelOrderBtn => isAr ? 'إلغاء الطلب' : 'Cancel Order';
  String get verifyPickupOtpBtn =>
      isAr ? 'تأكيد استلام العميل (OTP)' : 'Verify Pickup OTP';
  String get selectWeightTitle =>
      isAr ? 'اختر نطاق الوزن التقديري للشحنة' : 'Select Estimated Parcel Weight';
  String get awaitingDriverDeliveryNote => isAr
      ? 'تم تسليم الشحنة للمندوب — تأكيد التسليم يتم عبر تطبيق المندوب.'
      : 'Handed over to driver — final delivery OTP is verified in the Driver App.';
  String get orderDetailsTitle => isAr ? 'تفاصيل الطلب' : 'Order Details';
  String get customerInfoTitle => isAr ? 'بيانات العميل' : 'Customer Info';
  String get orderItemsTitle => isAr ? 'المنتجات المطلوبة' : 'Ordered Items';
  String get orderHistoryTitle => isAr ? 'سجل الحالات' : 'Status History';

  // Phase 5 / Notifications: Negotiations, Chat & Notifications
  String get negotiationsTitle =>
      isAr ? 'المفاوضات والمحادثات' : 'Negotiations & Chat';
  String get negotiationsSubtitle => isAr
      ? 'الرد على عروض الأسعار ومراسلة العملاء'
      : 'Respond to price offers and chat with customers';
  String get noNegotiationsFound =>
      isAr ? 'لا توجد مفاوضات حالياً' : 'No negotiations yet';
  String get counterOfferBtn => isAr ? 'عرض مضاد' : 'Counteroffer';
  String get acceptOfferBtn => isAr ? 'قبول العرض' : 'Accept Offer';
  String get rejectOfferBtn => isAr ? 'رفض' : 'Decline';
  String get typeMessageHint =>
      isAr ? 'اكتب رسالة للعميل...' : 'Type a message to customer...';
  String get notificationsTitle => isAr ? 'الإشعارات' : 'Notifications';
  String get markAllReadBtn => isAr ? 'تحديد الكل كمقروء' : 'Mark all read';
  String get clearAllBtn => isAr ? 'مسح الكل' : 'Clear';
  String get noNotificationsFound =>
      isAr ? 'لا توجد إشعارات جديدة' : 'No notifications yet';

  // Phase 6: Finance, Settlements, Refunds & Disputes
  String get financeReadOnlyBadge => isAr
      ? 'سجل مالي موثق من الخادم (للقراءة فقط)'
      : 'Server-Verified Ledger (Read-Only)';
  String get overviewSubTab => isAr ? 'نظرة عامة' : 'Overview';
  String get ledgerSubTab => isAr ? 'دفتر الحسابات' : 'Ledger';
  String get settlementsSubTab => isAr ? 'التسويات' : 'Settlements';
  String get grossSalesLabel => isAr ? 'إجمالي المبيعات' : 'Gross Sales';
  String get platformCommissionLabel =>
      isAr ? 'عمولة المنصة' : 'Platform Commission';
  String get netEarningsLabel => isAr ? 'صافي الأرباح' : 'Net Earnings';
  String get codDebtLabel =>
      isAr ? 'مديونية عمولات الدفع عند الاستلام' : 'COD Commission Due';
  String get payableBalanceLabel =>
      isAr ? 'الرصيد المستحق للصرف' : 'Payable Online Balance';
  String get pendingSettlementsLabel =>
      isAr ? 'تسويات قيد المعالجة' : 'Pending Settlements';
  String get completedSettlementsLabel =>
      isAr ? 'تسويات مصروفة' : 'Completed Settlements';
  String get noLedgerEntries =>
      isAr ? 'لا توجد قيود مالية في هذه الفترة' : 'No financial ledger entries';
  String get noSettlementsFound =>
      isAr ? 'لا توجد دفعات تسوية بعد' : 'No settlement batches yet';
  String get settlementDetailsTitle =>
      isAr ? 'تفاصيل دفعة التسوية' : 'Settlement Details';
  String get netPayoutLabel => isAr ? 'صافي التحويل' : 'Net Payout';
  String get payoutReferenceLabel =>
      isAr ? 'مرجع التحويل البنكي' : 'Payout Reference';
  String get periodLabel => isAr ? 'الفترة' : 'Period';

  String get disputesTitle =>
      isAr ? 'المرتجعات والنزاعات' : 'Refunds & Disputes';
  String get disputesSubtitle => isAr
      ? 'مراجعة طلبات الاسترجاع وتقديم الرد والمستندات'
      : 'Review refund requests and submit merchant responses';
  String get noDisputesFound =>
      isAr ? 'لا توجد طلبات استرجاع أو نزاعات' : 'No refund requests or disputes';
  String get disputeDetailsTitle =>
      isAr ? 'تفاصيل طلب الاسترجاع' : 'Dispute Details';
  String get customerReasonLabel => isAr ? 'سبب العميل' : 'Customer Reason';
  String get customerEvidenceLabel =>
      isAr ? 'مستندات العميل' : 'Customer Evidence';
  String get merchantResponseLabel => isAr ? 'رد التاجر' : 'Merchant Response';
  String get adminDecisionLabel => isAr ? 'قرار الإدارة' : 'Admin Decision';
  String get acceptRefundBtn => isAr ? 'قبول الاسترجاع' : 'Accept Refund';
  String get contestDisputeBtn => isAr ? 'الاعتراض على الطلب' : 'Contest Dispute';
  String get restockItemsLabel =>
      isAr ? 'إرجاع المنتجات للمخزون عند القبول' : 'Restock items upon acceptance';
  String get disputeNotesHint => isAr
      ? 'اكتب ملاحظاتك أو مبرراتك للإدارة...'
      : 'Add notes or justification for admin review...';
  String get addEvidencePhotosBtn =>
      isAr ? 'إرفاق صور إثبات (حتى 3)' : 'Attach Evidence Photos (max 3)';
  String get submitResponseBtn => isAr ? 'إرسال الرد' : 'Submit Response';
  String get disputeReadOnlyNote => isAr
      ? 'القرار المالي النهائي يصدر فقط من إدارة المنصة.'
      : 'Final refund decisions are issued exclusively by platform administration.';

  // Phase 7: Analytics, Team (Phone OTP), Account Settings & Support
  String get analyticsTitle => isAr ? 'التحليلات والتقارير' : 'Analytics & Reports';
  String get analyticsSubtitle => isAr
      ? 'مبيعاتك، متوسط قيمة الطلب، وأداء المنتجات والفروع'
      : 'Sales trends, average order value, and store/product performance';
  String get totalSalesLabel => isAr ? 'إجمالي المبيعات' : 'Total Sales';
  String get totalOrdersLabel => isAr ? 'إجمالي الطلبات' : 'Total Orders';
  String get avgOrderValueLabel =>
      isAr ? 'متوسط قيمة الطلب' : 'Avg Order Value';
  String get cancellationRateLabel =>
      isAr ? 'نسبة الإلغاء' : 'Cancellation Rate';
  String get refundRateLabel => isAr ? 'نسبة المرتجعات' : 'Refund Rate';
  String get negotiationSuccessLabel =>
      isAr ? 'نجاح المفاوضات' : 'Negotiation Success';
  String get topProductsTitle =>
      isAr ? 'المنتجات الأكثر مبيعاً' : 'Top Selling Products';
  String get lowActivityProductsTitle =>
      isAr ? 'منتجات تحتاج متابعة / مخزون منخفض' : 'Low-Activity / Low-Stock Products';
  String get storeComparisonTitle =>
      isAr ? 'مقارنة الفروع' : 'Store Comparison';
  String get categoryPerformanceTitle =>
      isAr ? 'أداء الفئات' : 'Category Performance';
  String get noAnalyticsData =>
      isAr ? 'لا توجد بيانات مبيعات في هذه الفترة' : 'No sales data in this period';

  String get teamTitle => isAr ? 'إدارة الفريق والموظفين' : 'Team & Staff';
  String get teamSubtitle => isAr
      ? 'إضافة موظفين بصلاحيات كاملة عبر رمز التحقق OTP'
      : 'Add staff with full operational access via phone OTP';
  String get addStaffBtn => isAr ? 'إضافة موظف' : 'Add Staff';
  String get staffPhoneLabel =>
      isAr ? 'رقم هاتف الموظف المسجل' : 'Registered Staff Phone';
  String get sendOtpBtn => isAr ? 'إرسال رمز التحقق' : 'Send OTP';
  String get enterOtpLabel => isAr ? 'رمز التحقق (6 أرقام)' : '6-Digit OTP Code';
  String get verifyAndAddBtn => isAr ? 'تأكيد وإضافة الموظف' : 'Verify & Add Staff';
  String get ownerRoleLabel => isAr ? 'المالك' : 'Owner';
  String get staffRoleLabel => isAr ? 'موظف (صلاحية كاملة)' : 'Staff (Full Access)';

  String get accountSecurityTitle =>
      isAr ? 'الحساب والأمان والإشعارات' : 'Account, Security & Alerts';
  String get accountSecuritySubtitle => isAr
      ? 'تعديل البيانات الشخصية، كلمة المرور، وتفضيلات الإشعارات'
      : 'Edit personal info, password, and notification preferences';
  String get saveChangesBtn => isAr ? 'حفظ التغييرات' : 'Save Changes';
  String get changePasswordTitle =>
      isAr ? 'تغيير كلمة المرور' : 'Change Password';
  String get currentPasswordLabel =>
      isAr ? 'كلمة المرور الحالية' : 'Current Password';
  String get notifPrefsTitle =>
      isAr ? 'تفضيلات الإشعارات' : 'Notification Preferences';

  String get supportTitle => isAr ? 'المساعدة والدعم' : 'Help & Support';
  String get supportSubtitle => isAr
      ? 'الأسئلة الشائعة والتواصل مع دعم شعبياتي'
      : 'FAQs and direct Shaabyati merchant support';

  String get pressBackAgainToExit =>
      isAr ? 'اضغط رجوع مرة أخرى للخروج' : 'Press back again to exit';
}
