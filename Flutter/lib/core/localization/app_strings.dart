class AppStrings {
  final bool isAr;

  const AppStrings(this.isAr);

  String get appTitle => isAr ? 'شعبياتي' : 'Shaabyati';
  String get brandTagline => isAr
      ? 'أسواق مصر الشعبية بين يديك'
      : 'Egypt’s Commercial Districts in Your Hands';

  // Login
  String get loginTitle => isAr ? 'تسجيل الدخول' : 'Sign In';
  String get loginSubtitle => isAr
      ? 'ادخل بحسابك للوصول إلى عروض الأسواق وتتبع طلباتك'
      : 'Sign in to access local market deals and track your orders';
  String get identifierLabel => isAr
      ? 'البريد الإلكتروني أو رقم الهاتف'
      : 'Email or Phone Number';
  String get identifierHint => isAr
      ? 'name@example.com أو 010xxxxxxxx'
      : 'name@example.com or 010xxxxxxxx';
  String get identifierRequired => isAr
      ? 'يرجى إدخال البريد الإلكتروني أو رقم الهاتف'
      : 'Please enter your email or phone number';
  String get passwordLabel => isAr ? 'كلمة المرور' : 'Password';
  String get passwordRequired => isAr
      ? 'يرجى إدخال كلمة المرور'
      : 'Please enter your password';
  String get signInButton => isAr ? 'دخول' : 'Sign In';
  String get noAccount => isAr ? 'ليس لديك حساب؟' : "Don't have an account?";
  String get createAccountLink => isAr ? 'إنشاء حساب جديد' : 'Create Account';
  String get continueAsGuest => isAr ? 'المتابعة كزائر' : 'Continue as Guest';

  // Register
  String get registerTitle => isAr ? 'إنشاء حساب جديد' : 'Create Account';
  String get registerSubtitle => isAr
      ? 'انضم إلى شعبياتي واستمتع بمقارنة أسعار المحلات الشعبية'
      : 'Join Shaabyati and compare offers across verified local stores';
  String get fullNameLabel => isAr ? 'الاسم الكامل' : 'Full Name';
  String get fullNameRequired => isAr ? 'يرجى إدخال الاسم الكامل' : 'Please enter your full name';
  String get emailLabel => isAr ? 'البريد الإلكتروني' : 'Email Address';
  String get phoneLabel => isAr ? 'رقم الهاتف' : 'Phone Number';
  String get optionalIfOtherProvided => isAr
      ? '(مطلوب إذا لم تدخل البريد)'
      : '(Required if no email)';
  String get optionalIfPhoneProvided => isAr
      ? '(مطلوب إذا لم تدخل الهاتف)'
      : '(Required if no phone)';
  String get emailOrPhoneRequired => isAr
      ? 'يرجى إدخال البريد الإلكتروني أو رقم الهاتف على الأقل'
      : 'Please provide at least an email or a phone number';
  String get invalidEmail => isAr
      ? 'صيغة البريد الإلكتروني غير صحيحة'
      : 'Please enter a valid email address';
  String get passwordMinLength => isAr
      ? 'كلمة المرور يجب أن لا تقل عن 8 أحرف'
      : 'Password must be at least 8 characters';
  String get confirmPasswordLabel => isAr ? 'تأكيد كلمة المرور' : 'Confirm Password';
  String get passwordMismatch => isAr
      ? 'كلمتا المرور غير متطابقتين'
      : 'Passwords do not match';
  String get registerButton => isAr ? 'تسجيل الحساب' : 'Create Account';
  String get alreadyHaveAccount => isAr ? 'لديك حساب بالفعل؟' : 'Already have an account?';

  // Landing / Post-Auth
  String get welcomeGuest => isAr ? 'أهلاً بك كزائر' : 'Browsing as Guest';
  String get guestDescription => isAr
      ? 'يمكنك تصفح الأسواق بحرية، وسجل دخولك في أي وقت لإتمام الطلبات.'
      : 'You are exploring as a guest. Sign in anytime to place orders and track deliveries.';
  String get welcomeBack => isAr ? 'أهلاً بك،' : 'Welcome back,';
  String get authenticatedBadge => isAr ? 'حساب موثق (Sanctum)' : 'Authenticated (Sanctum)';
  String get nextMilestoneNote => isAr
      ? 'تم تجهيز نظام المصادقة بنجاح. الخطوة التالية: بناء الشاشة الرئيسية واكتشاف الأسواق.'
      : 'Authentication foundation is ready. Next step: Home & Discovery feed.';
  String get logoutButton => isAr ? 'تسجيل الخروج' : 'Sign Out';
  String get languageLabel => isAr ? 'English' : 'العربية';

  // Debug Server Dialog
  String get serverUrlTitle => isAr ? 'عنوان خادم API (للتطوير)' : 'API Server URL (Debug)';
  String get save => isAr ? 'حفظ' : 'Save';
  String get resetDefault => isAr ? 'افتراضي' : 'Reset';
  String get cancel => isAr ? 'إلغاء' : 'Cancel';

  // Homepage Header & Location
  String get deliverTo => isAr ? 'التوصيل إلى' : 'Deliver to';
  String get selectLocationTitle => isAr ? 'اختر منطقة التوصيل' : 'Select Delivery Location';
  String get selectLocationSubtitle => isAr
      ? 'اختر منطقتك لعرض المحلات القريبة وخيارات التوصيل المتاحة'
      : 'Choose your area to see nearby stores and delivery options';
  String get notificationsTitle => isAr ? 'الإشعارات' : 'Notifications';
  String get noNewNotifications => isAr
      ? 'لا توجد إشعارات جديدة حالياً'
      : 'No new notifications right now';

  // Search
  String get searchPlaceholder =>
      isAr ? 'بتدور على إيه؟' : 'Search products, brands, stores...';
  String get searchSheetTitle =>
      isAr ? 'ابحث في شعبياتي' : 'Search Shaabyati';
  String get recentSearches => isAr ? 'عمليات البحث الأخيرة' : 'Recent Searches';
  String get trendingSearches => isAr ? 'الأكثر بحثاً' : 'Trending Now';
  String get searchByDistrict => isAr ? 'ابحث حسب السوق' : 'Browse by District';
  String get barcodeScanNotice => isAr
      ? 'ماسح الباركود متاح على أجهزة الموبايل'
      : 'Barcode scanner is available on mobile devices';

  // Section Titles & Subtitles
  String get exploreDistrictsTitle =>
      isAr ? 'اكتشف الأسواق التجارية' : 'Explore Commercial Districts';
  String get exploreDistrictsSubtitle => isAr
      ? 'تسوق من أشهر شوارع ومناطق التسوق في مصر.'
      : "Shop from Egypt's most famous shopping streets.";
  String get shopByCategoryTitle =>
      isAr ? 'تسوق حسب الفئة' : 'Shop by Category';
  String get todaysBestDealsTitle =>
      isAr ? 'أفضل العروض اليوم' : "Today's Best Deals";
  String get popularProductsTitle =>
      isAr ? 'المنتجات الأكثر شعبية' : 'Popular Products';
  String get compareOffersTitle =>
      isAr ? 'قارن الأسعار بين المحلات' : 'Compare Offers from Street Stores';
  String get compareOffersSubtitle => isAr
      ? 'نفس المنتج بأسعار مختلفة من محلات موثوقة في السوق'
      : 'Same product from multiple verified physical stores';
  String get pickedForYouTitle =>
      isAr ? 'اختيارات تناسبك' : 'Picked for You';
  String get storesNearYouTitle =>
      isAr ? 'محلات قريبة منك' : 'Stores Near You';

  // Common Actions & Badges
  String get viewAll => isAr ? 'عرض الكل' : 'View All';
  String get exploreMarket => isAr ? 'استكشف السوق' : 'Explore';
  String get addToCart => isAr ? 'أضف للسلة' : 'Add to Cart';
  String get addedToCart => isAr ? 'تمت الإضافة إلى السلة' : 'Added to cart';
  String get addedToFavorites => isAr ? 'تمت الإضافة للمفضلة' : 'Added to favorites';
  String get removedFromFavorites => isAr ? 'تمت الإزالة من المفضلة' : 'Removed from favorites';
  String get compareOffersCta => isAr ? 'قارن العروض' : 'Compare Offers';
  String get lowestPriceLabel => isAr ? 'أقل سعر' : 'From';
  String get egpCurrency => isAr ? 'ج.م' : 'EGP';
  String get inStock => isAr ? 'متوفر' : 'In Stock';
  String get limitedStock => isAr ? 'كمية محدودة' : 'Limited';
  String get outOfStock => isAr ? 'غير متوفر' : 'Out of Stock';
  String storesCountLabel(int count) => isAr ? '$count محل' : '$count stores';
  String offersCountLabel(int count) => isAr ? '$count عروض' : '$count offers';
  String discountOffLabel(int pct) => isAr ? 'خصم $pct%' : '$pct% OFF';
  String distanceKmLabel(double km) =>
      isAr ? '${km.toStringAsFixed(1)} كم' : '${km.toStringAsFixed(1)} km';

  // Compare Offers Sheet
  String get availableStoreOffers =>
      isAr ? 'العروض المتاحة من المحلات' : 'Available Store Offers';
  String get bestPriceBadge => isAr ? 'أفضل سعر' : 'Best Price';
  String get visitOrOrder => isAr ? 'اطلب الآن' : 'Order Now';

  // Empty & Error States
  String get emptyFeedTitle =>
      isAr ? 'لا توجد عروض متاحة حالياً' : 'No marketplace items available';
  String get emptyFeedSubtitle => isAr
      ? 'اسحب للأسفل لإعادة المحاولة أو تصفح الأسواق التجارية'
      : 'Pull down to refresh or try again in a moment.';
  String get retry => isAr ? 'إعادة المحاولة' : 'Retry';

  // Bottom Navigation (5 Destinations: Explore, Categories, Cart, Orders, Profile)
  String get navHome => isAr ? 'استكشف' : 'Explore';
  String get navCategories => isAr ? 'الأقسام' : 'Categories';
  String get navMarkets => isAr ? 'الأسواق' : 'Markets';
  String get navCart => isAr ? 'السلة' : 'Cart';
  String get navOrders => isAr ? 'طلباتي' : 'Orders';
  String get navFavorites => isAr ? 'المفضلة' : 'Wishlist';
  String get navAccount => isAr ? 'حسابي' : 'Profile';

  // Placeholder Tab Descriptions
  String get comingSoonSection => isAr
      ? 'هذا القسم قيد التطوير وسيتم ربطه قريباً'
      : 'This section is ready for full catalog integration';

  // Settings Screen
  String get settingsTitle => isAr ? 'الإعدادات' : 'Settings';
  String get preferencesSection => isAr ? 'التفضيلات' : 'Preferences';
  String get languageSetting => isAr ? 'اللغة' : 'Language';
  String get arabicOption => 'العربية';
  String get englishOption => 'English';
  String get appearanceSetting => isAr ? 'المظهر' : 'Appearance';
  String get lightMode => isAr ? 'فاتح' : 'Light';
  String get darkMode => isAr ? 'داكن' : 'Dark';
  String get systemMode => isAr ? 'النظام' : 'System';
  String get shoppingSection =>
      isAr ? 'التسوق والإشعارات' : 'Shopping & Notifications';
  String get defaultDeliveryArea =>
      isAr ? 'منطقة التوصيل الافتراضية' : 'Default Delivery Area';
  String get dealNotifications =>
      isAr ? 'إشعارات العروض والطلبات' : 'Deals & Order Alerts';
  String get dealNotificationsSubtitle => isAr
      ? 'تنبيهات بأفضل الأسعار وتحديثات الطلبات'
      : 'Get notified on price drops and order updates';
  String get aboutSection => isAr ? 'عن التطبيق' : 'About';
  String get appVersion => isAr ? 'إصدار التطبيق' : 'App Version';

  // Account Screen
  String get myOrders => isAr ? 'طلباتي' : 'My Orders';
  String get myWishlist => isAr ? 'المفضلة' : 'My Wishlist';
  String get shaabyatiCredits => isAr ? 'رصيد شعبياتي' : 'Shaabyati Credits';
  String get egpZero => isAr ? '0 ج.م' : 'EGP 0';
  String get addresses => isAr ? 'العناوين' : 'Addresses';
  String get manageCards => isAr ? 'إدارة البطاقات' : 'Manage cards';
  String get returnsLabel => isAr ? 'المرتجعات' : 'Returns';
  String get warrantyClaims => isAr ? 'طلبات الضمان' : 'Warranty claims';
  String get countryLabel => isAr ? 'الدولة / المنطقة' : 'Country';
  String get egyptLabel => isAr ? 'مصر' : 'Egypt';
  String get preferencesLabel => isAr ? 'التفضيلات' : 'Preferences';
  String get notificationsLabel => isAr ? 'الإشعارات' : 'Notifications';
  String get accountSecurity => isAr ? 'أمان الحساب' : 'Account security';
  String get policiesLabel => isAr ? 'السياسات والشروط' : 'Policies';
  String get guestAccountTitle =>
      isAr ? 'سجل الدخول لحسابك' : 'Sign in to your account';
  String get guestAccountSubtitle => isAr
      ? 'تابع طلباتك واحفظ عناوينك وقارن عروض الأسواق بسهولة'
      : 'Track orders, save addresses, and sync your wishlist across devices';
  String get editProfileTitle => isAr ? 'تعديل الملف الشخصي' : 'Edit Profile';
  String get profileUpdatedSuccess =>
      isAr ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully';
  String get currentPasswordLabel =>
      isAr ? 'كلمة المرور الحالية' : 'Current Password';
  String get currentPasswordRequired => isAr
      ? 'كلمة المرور الحالية مطلوبة عند تغيير البريد أو الهاتف'
      : 'Current password is required when changing email or phone';
  String get newPasswordLabel => isAr ? 'كلمة المرور الجديدة' : 'New Password';
  String get confirmNewPasswordLabel =>
      isAr ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password';
  String get changePasswordTitle =>
      isAr ? 'تغيير كلمة المرور' : 'Change Password';
  String get passwordUpdatedSuccess =>
      isAr ? 'تم تغيير كلمة المرور بنجاح' : 'Password updated successfully';
  String get signOutConfirmTitle => isAr ? 'تسجيل الخروج' : 'Sign Out';
  String get signOutConfirmMessage => isAr
      ? 'هل أنت متأكد من رغبتك في تسجيل الخروج؟'
      : 'Are you sure you want to sign out of your account?';
  String get versionLabel => isAr ? 'الإصدار' : 'Version';
  String get comingSoonFeature =>
      isAr ? 'هذه الميزة ستتوفر قريباً' : 'This feature is coming soon';
  String get promoCompareTitle =>
      isAr ? 'قارن أسعار الأسواق الشعبية' : 'Compare local district prices';
  String get promoCompareBullet1 => isAr
      ? 'عروض حقيقية من محلات العتبة والموسكي وشارع عبد العزيز'
      : 'Verified offers from Ataba, El Mosky & Abdel Aziz St.';
  String get promoCompareBullet2 => isAr
      ? 'وفر حتى 25% عند مقارنة أكثر من محل لنفس المنتج'
      : 'Save up to 25% by comparing multiple stores for the same item';
  String get browseMarketsCta => isAr ? 'تصفح الأسواق' : 'Browse Markets';

  // Categories & Sub-screens
  String get searchCategoriesPlaceholder => isAr
      ? 'ابحث في الأقسام والفئات...'
      : 'Search categories & subcategories...';
  String get allInCategory => isAr ? 'عرض الكل' : 'View All';
  String get allSubcategoryChip => isAr ? 'الكل' : 'All';
  String get subcategoriesLabel => isAr ? 'الفئات الفرعية' : 'Subcategories';
  String get recommendedMarketLabel =>
      isAr ? 'أفضل سوق لهذا القسم' : 'Top District for This Category';
  String get noMatchingCategories => isAr
      ? 'لا توجد أقسام مطابقة لبحثك'
      : 'No categories match your search';
  String get sortLabel => isAr ? 'ترتيب' : 'Sort';
  String get sortRecommended => isAr ? 'الأكثر ملاءمة' : 'Recommended';
  String get sortPriceLowHigh =>
      isAr ? 'السعر: من الأقل للأعلى' : 'Price: Low to High';
  String get sortPriceHighLow =>
      isAr ? 'السعر: من الأعلى للأقل' : 'Price: High to Low';
  String get sortBiggestDiscount =>
      isAr ? 'أعلى نسبة خصم' : 'Biggest Discount';
  String get filterBrand => isAr ? 'الماركة' : 'Brand';
  String get allBrands => isAr ? 'كل الماركات' : 'All Brands';
  String get inStockOnly => isAr ? 'المتوفر فقط' : 'In Stock Only';
  String get resetFilters => isAr ? 'إعادة ضبط الفلاتر' : 'Reset Filters';
  String get noMatchingProducts => isAr
      ? 'لا توجد منتجات مطابقة للفلاتر المحددة'
      : 'No products match the selected filters';
  String productsCountLabel(int count) =>
      isAr ? '$count منتج' : '$count products';
  String subcategoriesCountLabel(int count) =>
      isAr ? '$count فئة فرعية' : '$count subcategories';
  String get browseProducts => isAr ? 'تصفح المنتجات' : 'Browse Products';
  String get noSubcategoriesTitle => isAr
      ? 'لا توجد فئات فرعية في هذا القسم'
      : 'No subcategories in this section';

  // Product Detail Screen
  String get productDetailsTitle => isAr ? 'تفاصيل المنتج' : 'Product Details';
  String get selectStoreOffer =>
      isAr ? 'اختر عرض المحل' : 'Choose a Street Store Offer';
  String get selectedStoreLabel => isAr ? 'المحل المختار' : 'Selected Store';
  String get bestPriceTag => isAr ? 'أفضل سعر' : 'Best Price';
  String get verifiedMerchant => isAr ? 'محل موثق' : 'Verified';
  String get conditionNew => isAr ? 'جديد' : 'New';
  String get warrantyLabel => isAr ? 'الضمان' : 'Warranty';
  String get descriptionLabel => isAr ? 'الوصف' : 'Description';
  String get specificationsLabel => isAr ? 'المواصفات' : 'Specifications';
  String get reviewsLabel => isAr ? 'تقييمات المشترين' : 'Customer Reviews';
  String get noReviewsYet =>
      isAr ? 'لا توجد تقييمات بعد لهذا المنتج' : 'No reviews yet for this product';
  String get quantityLabel => isAr ? 'الكمية' : 'Qty';
  String get modelLabel => isAr ? 'الموديل' : 'Model';

  // Markets, Storefronts & Search
  String get marketsDirectoryTitle =>
      isAr ? 'الأسواق التجارية' : 'Commercial Districts';
  String get searchMarketsPlaceholder =>
      isAr ? 'ابحث عن سوق أو شارع تجاري...' : 'Search markets or streets...';
  String get participatingStoresLabel =>
      isAr ? 'المحلات المشاركة' : 'Participating Stores';
  String get storefrontProductsLabel =>
      isAr ? 'منتجات المحل' : 'Store Products';
  String get pickupAvailable => isAr ? 'استلام من المحل' : 'Store Pickup';
  String get deliveryAvailable => isAr ? 'توصيل متاح' : 'Delivery Available';
  String get searchGlobalPlaceholder => isAr
      ? 'ابحث عن منتج، ماركة، محل، أو سوق...'
      : 'Search products, brands, stores, markets...';
  String get noSearchResults =>
      isAr ? 'لا توجد نتائج مطابقة' : 'No matching results found';

  // Cart & Multi-Merchant Checkout
  String get cartTitle => isAr ? 'سلة التسوق' : 'Shopping Cart';
  String get emptyCartTitle => isAr ? 'سلة التسوق فارغة' : 'Your cart is empty';
  String get emptyCartSubtitle => isAr
      ? 'تصفح الأسواق والمنتجات وأضف ما تحتاجه'
      : 'Browse markets and products to add items to your cart';
  String get proceedToCheckout =>
      isAr ? 'إتمام الطلب' : 'Proceed to Checkout';
  String get checkoutTitle => isAr ? 'إتمام الشراء' : 'Checkout';
  String get deliveryAddressLabel =>
      isAr ? 'عنوان التوصيل' : 'Delivery Address';
  String get addNewAddress => isAr ? 'إضافة عنوان جديد' : 'Add New Address';
  String get fulfillmentMethodLabel =>
      isAr ? 'طريقة الاستلام' : 'Fulfillment Method';
  String get deliveryOption => isAr ? 'توصيل للعنوان' : 'Home Delivery';
  String get pickupOption => isAr ? 'استلام من المحل' : 'Store Pickup';
  String get paymentMethodLabel => isAr ? 'طريقة الدفع' : 'Payment Method';
  String get cashOnDelivery => isAr ? 'الدفع عند الاستلام' : 'Cash on Delivery';
  String get cashInStore =>
      isAr ? 'الدفع نقداً في المتجر' : 'Cash at Store Counter';
  String get cardPayment => isAr ? 'بطاقة بنكية' : 'Bank Card';
  String get mobileWallet => isAr ? 'محفظة إلكترونية' : 'Mobile Wallet';
  String get subtotalLabel => isAr ? 'المجموع الفرعي' : 'Subtotal';
  String get shippingFeeLabel => isAr ? 'رسوم التوصيل' : 'Shipping Fee';
  String get totalAmountLabel => isAr ? 'الإجمالي النهائي' : 'Total';
  String get placeOrderCta => isAr ? 'تأكيد الطلب' : 'Place Order';
  String get orderPlacedSuccess =>
      isAr ? 'تم إنشاء طلبك بنجاح' : 'Order placed successfully';
  String get signInRequiredTitle =>
      isAr ? 'تسجيل الدخول مطلوب' : 'Sign In Required';
  String get signInRequiredForCheckout => isAr
      ? 'سجل دخولك لإتمام الطلب وحفظ عناوين التوصيل'
      : 'Sign in to complete checkout and manage delivery addresses';
  String get authRequiredForCheckoutTitle =>
      isAr ? 'مطلوب تسجيل الدخول للمتابعة' : 'Sign in required to checkout';
  String get authRequiredForCheckoutSubtitle => isAr
      ? 'منتجات سلتك محفوظة. سجل دخولك أو أنشئ حساباً جديداً لإتمام الطلب.'
      : 'Your cart items are saved. Sign in or create an account to complete your order.';

  // Orders & Tracking
  String get ordersTitle => isAr ? 'طلباتي' : 'My Orders';
  String get activeOrdersTab => isAr ? 'الحالية' : 'Active';
  String get completedOrdersTab => isAr ? 'المكتملة' : 'Completed';
  String get cancelledOrdersTab => isAr ? 'الملغاة' : 'Cancelled';
  String get noOrdersYet => isAr ? 'لا توجد طلبات بعد' : 'No orders yet';
  String get orderDetailsTitle => isAr ? 'تفاصيل الطلب' : 'Order Details';
  String get pickupOtpLabel => isAr ? 'رمز الاستلام (OTP)' : 'Pickup OTP';
  String get cancelSuborder => isAr ? 'إلغاء الطلب' : 'Cancel';
  String get requestRefund => isAr ? 'طلب استرجاع' : 'Request Refund';

  // Negotiations & Notifications
  String get negotiatePriceCta => isAr ? 'تفاوض على السعر' : 'Negotiate Price';
  String get negotiationsTitle => isAr ? 'المفاوضات' : 'Negotiations';
  String get proposedPriceLabel => isAr ? 'السعر المقترح' : 'Proposed Price';
  String get sendOfferCta => isAr ? 'إرسال العرض' : 'Send Offer';
  String get markAllRead => isAr ? 'تحديد الكل كمقروء' : 'Mark all read';
  String get deleteAccountTitle => isAr ? 'حذف الحساب' : 'Delete Account';
  String get deleteAccountWarning => isAr
      ? 'سيتم حذف حسابك نهائياً ولا يمكن التراجع عن هذا الإجراء.'
      : 'Your account will be permanently deleted. This action cannot be undone.';

  String get pressBackAgainToExit =>
      isAr ? 'اضغط رجوع مرة أخرى للخروج' : 'Press back again to exit';
  String get continueWithGoogle =>
      isAr ? 'المتابعة باستخدام Google' : 'Continue with Google';
  String get orDivider => isAr ? 'أو' : 'OR';
}
