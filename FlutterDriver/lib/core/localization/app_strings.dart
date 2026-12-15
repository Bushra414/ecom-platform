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
}
