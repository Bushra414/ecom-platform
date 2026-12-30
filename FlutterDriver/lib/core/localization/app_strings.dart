class AppStrings {
  final bool isAr;
  const AppStrings(this.isAr);

  String get appTitle =>
      isAr ? 'شعبياتي للسائقين' : 'Shaabyati Driver';
  String get retry => isAr ? 'إعادة المحاولة' : 'Retry';
  String get cancel => isAr ? 'إلغاء' : 'Cancel';
  String get save => isAr ? 'حفظ' : 'Save';
  String get signOut => isAr ? 'تسجيل الخروج' : 'Sign Out';

  // Nav tabs
  String get navHome => isAr ? 'الرئيسية' : 'Home';
  String get navActive => isAr ? 'النشطة' : 'Active';
  String get navTrips => isAr ? 'الرحلات' : 'Trips';
  String get navWallet => isAr ? 'المحفظة' : 'Wallet';
  String get navProfile => isAr ? 'حسابي' : 'Profile';
  String get navDeliveries => isAr ? 'التوصيلات' : 'Deliveries';
  String get navEarnings => isAr ? 'الأرباح' : 'Earnings';
  String get navNotifications => isAr ? 'الإشعارات' : 'Notifications';
  String get navAccount => isAr ? 'حسابي' : 'Account';

  // Auth
  String get loginTitle =>
      isAr ? 'تسجيل دخول السائق' : 'Driver Sign In';
  String get loginSubtitle => isAr
      ? 'أدخل رقم هاتفك لاستلام رمز التحقق والبدء في التوصيل'
      : 'Enter your phone number to receive a verification code';
  String get phoneLabel => isAr ? 'رقم الهاتف' : 'Phone Number';
  String get sendOtpBtn => isAr ? 'إرسال رمز التحقق' : 'Send Verification Code';
  String get verifyOtpTitle => isAr ? 'تأكيد رمز التحقق' : 'Verify OTP';
  String get otpCodeLabel => isAr ? 'رمز التحقق (6 أرقام)' : '6-Digit Code';
  String get verifyBtn => isAr ? 'تحقق ودخول' : 'Verify & Continue';

  // Onboarding & Verification
  String get onboardingTitle =>
      isAr ? 'تفعيل حساب السائق' : 'Driver Onboarding';
  String get personalInfoTitle =>
      isAr ? 'البيانات الشخصية والرخصة' : 'Personal & License Info';
  String get documentsTitle =>
      isAr ? 'مستندات الهوية والرخصة' : 'Identity & License Documents';
  String get vehicleTitle =>
      isAr ? 'تسجيل المركبة' : 'Vehicle Registration';
  String get verificationPendingTitle =>
      isAr ? 'حسابك قيد المراجعة' : 'Verification Under Review';
  String get verificationPendingDesc => isAr
      ? 'فريق شعبياتي يراجع مستنداتك وبيانات المركبة. سيتم تفعيل استلام الطلبات فور الاعتماد.'
      : 'Shaabyati is reviewing your documents and vehicle. Dispatch will unlock once approved.';
  String get verificationRejectedTitle =>
      isAr ? 'مطلوب تعديل المستندات' : 'Action Required';
  String get suspendedTitle =>
      isAr ? 'الحساب موقوف مؤقتاً' : 'Account Suspended';
  String get completeOnboardingAction =>
      isAr ? 'استكمال بيانات التفعيل' : 'Complete Onboarding';

  // Fields
  String get nameArLabel => isAr ? 'الاسم الكامل (عربي)' : 'Full Name (Arabic)';
  String get nameEnLabel => isAr ? 'الاسم (إنجليزي - اختياري)' : 'Name (English - Optional)';
  String get nationalIdLabel => isAr ? 'الرقم القومي' : 'National ID';
  String get licenseNumberLabel => isAr ? 'رقم رخصة القيادة' : 'Driver License Number';
  String get emailLabel => isAr ? 'البريد الإلكتروني (اختياري)' : 'Email (Optional)';

  String get idFrontLabel => isAr ? 'البطاقة الشخصية (أمامي)' : 'National ID (Front)';
  String get idBackLabel => isAr ? 'البطاقة الشخصية (خلفي)' : 'National ID (Back)';
  String get licenseFrontLabel => isAr ? 'رخصة القيادة (أمامي)' : 'Driver License (Front)';
  String get licenseBackLabel => isAr ? 'رخصة القيادة (خلفي)' : 'Driver License (Back)';
  String get uploadDocumentsBtn => isAr ? 'رفع المستندات' : 'Upload Documents';

  String get vehicleTypeLabel => isAr ? 'نوع المركبة' : 'Vehicle Type';
  String get plateNumberLabel => isAr ? 'رقم اللوحة' : 'Plate Number';
  String get makeLabel => isAr ? 'الماركة (مثال: Bajaj)' : 'Make (e.g. Bajaj)';
  String get modelLabel => isAr ? 'الموديل' : 'Model';
  String get yearLabel => isAr ? 'سنة الصنع' : 'Year';
  String get colorLabel => isAr ? 'اللون' : 'Color';
  String get registerVehicleBtn => isAr ? 'إرسال بيانات المركبة' : 'Submit Vehicle';

  // Settings
  String get languageLabel => isAr ? 'اللغة' : 'Language';
  String get appearanceLabel => isAr ? 'المظهر' : 'Appearance';
  String get serverUrlLabel => isAr ? 'رابط الخادم' : 'Server URL';
  String get lightTheme => isAr ? 'فاتح' : 'Light';
  String get darkTheme => isAr ? 'داكن' : 'Dark';
  String get systemTheme => isAr ? 'النظام' : 'System';

  // Phase 2: Availability, GPS, Dashboard & Assignments
  String get onlineLabel => isAr ? 'متاح' : 'Online';
  String get pausedLabel => isAr ? 'متوقف مؤقتاً' : 'Paused';
  String get offlineLabel => isAr ? 'غير متصل' : 'Offline';
  String get completedTodayLabel => isAr ? 'توصيلات اليوم' : 'Completed Today';
  String get earningsTodayLabel => isAr ? 'أرباح اليوم' : 'Earnings Today';
  String get cashHeldLabel => isAr ? 'الكاش المحصل' : 'Cash Held';
  String get pendingReconLabel =>
      isAr ? 'مطلوب تسويته' : 'Pending Reconciliation';
  String get gpsDisabledTitle =>
      isAr ? 'إذن الموقع غير مفعل' : 'Location Permission Disabled';
  String get enableGpsBtn => isAr ? 'تفعيل الموقع' : 'Enable Location';
  String get activeDeliveryTitle => isAr ? 'التوصيلة النشطة' : 'Active Delivery';
  String get availableOffersTitle =>
      isAr ? 'طلبات توصيل متاحة' : 'Available Offers';
  String get noOffersFound =>
      isAr ? 'لا توجد طلبات توصيل متاحة حالياً' : 'No delivery offers right now';
  String get assignmentDetailsTitle =>
      isAr ? 'تفاصيل طلب التوصيل' : 'Assignment Details';
  String get pickupFromLabel => isAr ? 'الاستلام من' : 'Pickup From';
  String get deliverToLabel => isAr ? 'التوصيل إلى' : 'Deliver To';
  String get fixedRateLabel => isAr ? 'العائد المحدد' : 'Fixed Compensation';
  String get codCollectLabel => isAr ? 'تحصيل كاش' : 'Cash to Collect';
  String get acceptAssignmentBtn => isAr ? 'قبول التوصيلة' : 'Accept Delivery';
  String get rejectAssignmentBtn => isAr ? 'رفض' : 'Decline';

  // Phases 3-5: Active Delivery, OTP, History, Earnings, Notifications & Support
  String get navigateMapsBtn => isAr ? 'فتح الخريطة للتوجيه' : 'Navigate in Maps';
  String get arrivePickupBtn => isAr ? 'وصلت إلى المتجر' : 'Arrived at Pickup';
  String get confirmCollectionBtn =>
      isAr ? 'تأكيد استلام الشحنة' : 'Confirm Package Collection';
  String get startDeliveryBtn => isAr ? 'بدء التوصيل للعميل' : 'Start Delivery';
  String get arriveDestBtn =>
      isAr ? 'وصلت إلى عنوان العميل' : 'Arrived at Customer';
  String get verifyHandoverOtpBtn =>
      isAr ? 'تأكيد التسليم برمز العميل (OTP)' : 'Verify Customer Handover OTP';
  String get offersSubTab => isAr ? 'العروض' : 'Offers';
  String get activeSubTab => isAr ? 'النشطة' : 'Active';
  String get historySubTab => isAr ? 'السجل' : 'History';
  String get noHistoryFound =>
      isAr ? 'لا توجد توصيلات سابقة' : 'No delivery history yet';

  String get earnings7dLabel => isAr ? 'أرباح 7 أيام' : '7-Day Earnings';
  String get earnings30dLabel => isAr ? 'أرباح 30 يوماً' : '30-Day Earnings';
  String get cashCollectedLabel => isAr ? 'إجمالي المحصل' : 'Cash Collected';
  String get cashHandedLabel => isAr ? 'المسلّم للإدارة' : 'Cash Handed Over';
  String get submitHandoffBtn =>
      isAr ? 'تقديم تسوية كاش للإدارة' : 'Submit Cash Handoff';
  String get handoffCodeLabel =>
      isAr ? 'كود تأكيد التسليم للإدارة' : 'Handoff Confirmation Code';
  String get reconciliationsTitle =>
      isAr ? 'سجل التسويات' : 'Reconciliation History';

  String get markAllReadBtn => isAr ? 'تحديد الكل كمقروء' : 'Mark all read';
  String get noNotificationsFound =>
      isAr ? 'لا توجد إشعارات جديدة' : 'No notifications yet';
  String get supportTitle => isAr ? 'المساعدة والدعم' : 'Help & Support';
  String get offlineCacheNotice => isAr
      ? 'وضع عدم الاتصال: يتم عرض آخر بيانات محفوظة للقراءة فقط.'
      : 'Offline mode: showing cached active delivery (read-only).';

  // Captain Shell & Home Design
  String get brandShortName => isAr ? 'شعبياتي' : 'Shaabyati';
  String get captainSubtitle => isAr ? 'كابتن • القاهرة' : 'Captain • Cairo';
  String get goOnlineBtn => isAr ? 'تفعيل الاتصال' : 'Go Online';
  String get goOfflineBtn => isAr ? 'إيقاف الاتصال' : 'Go Offline';
  String get goOnlineNowBtn => isAr ? 'اتصل الآن' : 'Go Online Now';
  String get offlineBannerTitle =>
      isAr ? 'أنت غير متصل حالياً' : 'You are currently offline';
  String get offlineBannerSubtitle => isAr
      ? 'قم بتفعيل الاتصال لاستلام طلبات شعبياتي القريبة منك.'
      : 'Go online to receive nearby Shaabyati orders.';
  String get todayEgpLabel => isAr ? 'اليوم (ج.م)' : 'Today (EGP)';
  String get tripsLabel => isAr ? 'الرحلات' : 'Trips';
  String doneCount(int count) => isAr ? '$count مكتملة' : '$count Done';
  String get codEgpLabel => isAr ? 'كاش (ج.م)' : 'COD (EGP)';
  String get newRequestBadge => isAr ? 'طلب جديد' : 'New Request';
  String get toPickupLabel => isAr ? 'للاستلام' : 'To Pickup';
  String get totalRouteLabel => isAr ? 'إجمالي المسار' : 'Total Route';
  String get loadLabel => isAr ? 'الحمولة' : 'Load';
  String get recentTripsTitle => isAr ? 'أحدث الرحلات' : 'Recent Trips';
  String get viewAllLabel => isAr ? 'عرض الكل' : 'View All';
  String get openActiveDeliveryBanner => isAr
      ? 'تم قبول الرحلة — افتح التوصيلة النشطة'
      : 'Trip accepted — open Active Delivery';
  String availableOffersCountText(int count) =>
      isAr ? 'طلبات توصيل متاحة: $count' : 'Available Offers: $count';

  // Incoming Delivery Details Design
  String get incomingRequestTitle =>
      isAr ? 'طلب توصيل وارد' : 'Incoming Request';
  String orderPickupsSubtitle(String orderNum, int pickups) => isAr
      ? 'طلب #$orderNum • $pickups استلام'
      : 'Order #$orderNum • $pickups Pickups';
  String get yourDeliveryFeeLabel =>
      isAr ? 'أجرة التوصيل' : 'Your Delivery Fee';
  String get codToCollectLabel => isAr ? 'مبلغ التحصيل (COD)' : 'COD to Collect';
  String get packagesLabel => isAr ? 'الطرود' : 'Packages';
  String routeSequenceTitle(int stops) =>
      isAr ? 'مسار التوصيل ($stops محطات)' : 'Route Sequence ($stops Stops)';
  String get multiMerchantBadge => isAr ? 'متعدد التجار' : 'Multi-Merchant';
  String get singleStopBadge => isAr ? 'محطة واحدة' : 'Direct';
  String pickupMerchantStop(int index) =>
      isAr ? 'استلام • تاجر $index' : 'Pickup • Merchant $index';
  String get dropoffCustomerLabel =>
      isAr ? 'تسليم • العميل' : 'Dropoff • Customer';
  String get specialHandlingTitle =>
      isAr ? 'تعليمات التعامل الخاص' : 'Special Handling Instructions';

  // Active Delivery 3-Stage Design
  String stagePickups(int count) =>
      isAr ? '1. الاستلام ($count)' : '1. Pickups ($count)';
  String get stageDropoffCod =>
      isAr ? '2. التسليم والكاش' : '2. Dropoff & COD';
  String get stageCompleted => isAr ? '3. مكتمل' : '3. Completed';
  String get navigateBtn => isAr ? 'توجيه' : 'Navigate';
  String get pickupVerificationTitle =>
      isAr ? 'تأكيد الاستلام' : 'Pickup Verification';
  String pickedUpProgress(int done, int total) =>
      isAr ? 'تم استلام $done من $total' : '$done of $total Picked Up';
  String get collectedBadge => isAr ? 'تم الاستلام' : 'Collected';
  String confirmStopPickupBtn(int stopNumber) => isAr
      ? 'تأكيد استلام المحطة $stopNumber'
      : 'Confirm Stop $stopNumber Pickup';
  String get nextLabel => isAr ? 'التالي' : 'Next';
  String get arrivedAtDropoffLabel =>
      isAr ? 'الوصول للعميل • محطة التسليم' : 'Arrived at Dropoff';
  String get cashOnDeliveryTitle =>
      isAr ? 'الدفع عند الاستلام (كاش)' : 'Cash on Delivery';
  String codCollectedCheckLabel(String amount) => isAr
      ? 'تم تحصيل $amount ج.م كاش من العميل'
      : 'I collected $amount EGP cash from customer';
  String get customerHandoverCodeTitle =>
      isAr ? 'رمز تسليم العميل' : 'Customer Handover Code';
  String get askCustomerOtpHint => isAr
      ? 'اطلب من العميل رمز التسليم المكون من 6 أرقام'
      : 'Ask customer for the 6-digit delivery OTP';
  String get addPhotoProofBtn =>
      isAr ? 'إضافة صورة إثبات (اختياري)' : 'Add Photo Proof (Optional)';
  String get photoProofAttached =>
      isAr ? 'تم إرفاق صورة الإثبات' : 'Photo Proof Attached';
  String get completeDeliveryBtn =>
      isAr ? 'إتمام التوصيل' : 'Complete Delivery';
  String get deliveryCompletedTitle =>
      isAr ? 'تم إتمام التوصيل' : 'Delivery Completed';
  String get earnedFeeLabel => isAr ? 'الأجرة المكتسبة' : 'Earned Fee';
  String get codRecordedLabel => isAr ? 'الكاش المسجل' : 'COD Recorded';
  String get backToHomeBtn => isAr ? 'العودة للرئيسية' : 'Back to Home';
  String get noActiveDeliveryTitle =>
      isAr ? 'لا توجد توصيلة نشطة حالياً' : 'No Active Delivery';
  String get noActiveDeliverySubtitle => isAr
      ? 'اقبل طلباً من الصفحة الرئيسية لبدء مسار التوصيل.'
      : 'Accept an incoming request from Home to start your delivery route.';
  String get notificationsEmptyTitle =>
      isAr ? 'لا توجد إشعارات جديدة' : 'No new notifications';
  String get notificationsEmptySubtitle => isAr
      ? 'ستظهر هنا تنبيهات الطلبات والتسويات المالية.'
      : 'Dispatch alerts and settlement updates will appear here.';

  String get editProfileTitle =>
      isAr ? 'تعديل الملف الشخصي' : 'Edit Profile';
  String get profileSavedMessage =>
      isAr ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully';
  String get licenseExpiryLabel =>
      isAr ? 'تاريخ انتهاء الرخصة' : 'License Expiry Date';
  String get merchantPickupCodeTitle =>
      isAr ? 'أدخل رمز استلام التاجر' : 'Enter Merchant Handoff Code';
  String get merchantPickupCodeLabel => isAr
      ? 'رمز التسليم من التاجر (6 أرقام)'
      : '6-digit merchant handoff code';
  String get chooseStartingPickupHint => isAr
      ? 'اختر المتجر الذي تريد البدء بالاستلام منه'
      : 'Tap any pending store to choose where to start your pickup';
  String get selectedStopBadge => isAr ? 'المختار' : 'Selected';
  String get pendingBadge => isAr ? 'قيد الانتظار' : 'Pending';
  String get openGoogleMapsBtn =>
      isAr ? 'الاتجاهات (خرائط جوجل)' : 'Directions (Google Maps)';
  String get openFullRouteBtn =>
      isAr ? 'فتح المسار الكامل في خرائط جوجل' : 'Open Full Route in Google Maps';
  String confirmCollectionForStopBtn(String storeName) => isAr
      ? 'تأكيد الاستلام: $storeName'
      : 'Verify Pickup: $storeName';
  String itemsCountLabel(int count) =>
      isAr ? '$count منتج' : '$count ${count == 1 ? 'item' : 'items'}';
  String get enterCodeShortBtn => isAr ? 'إدخال الرمز' : 'Enter Code';

  String get pressBackAgainToExit =>
      isAr ? 'اضغط رجوع مرة أخرى للخروج' : 'Press back again to exit';
}
