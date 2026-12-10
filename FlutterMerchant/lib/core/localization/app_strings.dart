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
        return isAr ? 'موثق ومعتمد' : 'Approved';
      case 'pending':
        return isAr ? 'قيد المراجعة' : 'Pending Review';
      case 'needs_changes':
        return isAr ? 'يتطلب تعديلات' : 'Needs Changes';
      case 'rejected':
        return isAr ? 'مرفوض' : 'Rejected';
      default:
        return isAr ? 'غير مقدم' : 'Not Submitted';
    }
  }
}
