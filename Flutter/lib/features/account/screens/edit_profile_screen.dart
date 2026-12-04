import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/app_colors.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';

class EditProfileScreen extends ConsumerStatefulWidget {
  final UserModel user;

  const EditProfileScreen({super.key, required this.user});

  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _firstNameCtrl;
  late final TextEditingController _lastNameCtrl;
  late final TextEditingController _phoneCtrl;
  late final TextEditingController _emailCtrl;
  final _currentPasswordCtrl = TextEditingController();

  late final String _initialFirstName;
  late final String _initialLastName;
  late final String? _initialGender;
  late final String? _initialBirthdate;
  late final String? _initialNationality;

  String? _selectedGender;
  DateTime? _selectedBirthdate;
  String? _selectedNationality;

  bool _isSaving = false;
  bool _obscurePassword = true;
  String? _errorMessage;

  static const _quickNationalities = [
    ('Egypt', 'مصر'),
    ('Sudan', 'السودان'),
    ('Saudi Arabia', 'السعودية'),
    ('Syria', 'سوريا'),
  ];

  static const _allNationalities = [
    ('Egypt', 'مصر'),
    ('Sudan', 'السودان'),
    ('Saudi Arabia', 'السعودية'),
    ('Syria', 'سوريا'),
    ('United Arab Emirates', 'الإمارات'),
    ('Jordan', 'الأردن'),
    ('Kuwait', 'الكويت'),
    ('Lebanon', 'لبنان'),
    ('Morocco', 'المغرب'),
    ('Tunisia', 'تونس'),
    ('Libya', 'ليبيا'),
    ('Yemen', 'اليمن'),
    ('Palestine', 'فلسطين'),
    ('Iraq', 'العراق'),
    ('Other', 'أخرى'),
  ];

  @override
  void initState() {
    super.initState();
    if (widget.user.firstName.isNotEmpty) {
      _initialFirstName = widget.user.firstName;
      _initialLastName = widget.user.lastName;
    } else {
      final parts = widget.user.name.trim().split(RegExp(r'\s+'));
      _initialFirstName = parts.isNotEmpty ? parts.first : '';
      _initialLastName = parts.length > 1 ? parts.sublist(1).join(' ') : '';
    }

    _firstNameCtrl = TextEditingController(text: _initialFirstName);
    _lastNameCtrl = TextEditingController(text: _initialLastName);
    _phoneCtrl = TextEditingController(text: widget.user.phone ?? '');
    _emailCtrl = TextEditingController(text: widget.user.email ?? '');

    _initialGender = widget.user.gender;
    _selectedGender = widget.user.gender;

    _initialBirthdate = widget.user.birthdate;
    if (widget.user.birthdate != null && widget.user.birthdate!.isNotEmpty) {
      _selectedBirthdate = DateTime.tryParse(widget.user.birthdate!);
    }

    _initialNationality = widget.user.nationality;
    _selectedNationality = widget.user.nationality;

    _firstNameCtrl.addListener(_onChanged);
    _lastNameCtrl.addListener(_onChanged);
    _phoneCtrl.addListener(_onChanged);
    _emailCtrl.addListener(_onChanged);
    _currentPasswordCtrl.addListener(_onChanged);
  }

  void _onChanged() {
    if (mounted) {
      setState(() {});
    }
  }

  @override
  void dispose() {
    _firstNameCtrl.dispose();
    _lastNameCtrl.dispose();
    _phoneCtrl.dispose();
    _emailCtrl.dispose();
    _currentPasswordCtrl.dispose();
    super.dispose();
  }

  String? get _formattedBirthdateIso {
    final d = _selectedBirthdate;
    if (d == null) return null;
    final y = d.year.toString().padLeft(4, '0');
    final m = d.month.toString().padLeft(2, '0');
    final day = d.day.toString().padLeft(2, '0');
    return '$y-$m-$day';
  }

  String _formattedBirthdateDisplay(bool isAr) {
    final d = _selectedBirthdate;
    if (d == null) {
      return isAr ? 'اختر تاريخ الميلاد' : 'DD-MM-YYYY';
    }
    final day = d.day.toString().padLeft(2, '0');
    final m = d.month.toString().padLeft(2, '0');
    final y = d.year.toString().padLeft(4, '0');
    return '$day-$m-$y';
  }

  bool get _contactChanged {
    return _emailCtrl.text.trim() != (widget.user.email ?? '') ||
        _phoneCtrl.text.trim() != (widget.user.phone ?? '');
  }

  bool get _hasChanges {
    final nextName =
        '${_firstNameCtrl.text.trim()} ${_lastNameCtrl.text.trim()}'.trim();
    if (nextName != widget.user.name.trim()) return true;
    if (_contactChanged) return true;
    if (_selectedGender != _initialGender) return true;
    if (_formattedBirthdateIso != _initialBirthdate) return true;
    if (_selectedNationality != _initialNationality) return true;
    return false;
  }

  Future<void> _pickBirthday() async {
    final now = DateTime.now();
    final initial = _selectedBirthdate ?? DateTime(now.year - 25, 1, 1);
    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isAfter(now) ? now : initial,
      firstDate: DateTime(1920),
      lastDate: now,
    );
    if (picked != null) {
      setState(() => _selectedBirthdate = picked);
    }
  }

  Future<void> _openNationalitySheet(bool isAr) async {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = isDark ? AppColors.surfaceDark : Colors.white;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;

    final chosen = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: bgColor,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 12),
            Container(
              width: 36,
              height: 4,
              decoration: BoxDecoration(
                color: AppColors.textMutedLight.withValues(alpha: 0.35),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 8),
              child: Row(
                children: [
                  Text(
                    isAr ? 'اختر الجنسية' : 'Select nationality',
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                ],
              ),
            ),
            Flexible(
              child: ListView.separated(
                shrinkWrap: true,
                itemCount: _allNationalities.length,
                separatorBuilder: (_, _) => const Divider(height: 1),
                itemBuilder: (_, idx) {
                  final (en, ar) = _allNationalities[idx];
                  final isSelected = _selectedNationality == en;
                  return ListTile(
                    title: Text(
                      isAr ? ar : en,
                      style: TextStyle(
                        fontWeight:
                            isSelected ? FontWeight.w700 : FontWeight.w500,
                      ),
                    ),
                    trailing: isSelected
                        ? const Icon(
                            Icons.check_circle_rounded,
                            color: AppColors.success,
                          )
                        : null,
                    onTap: () => Navigator.of(ctx).pop(en),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );

    if (chosen != null) {
      setState(() => _selectedNationality = chosen);
    }
  }

  Future<void> _submit(bool isAr) async {
    if (!_formKey.currentState!.validate() || !_hasChanges) return;

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      final dio = ref.read(dioProvider);
      final payload = <String, dynamic>{
        'first_name': _firstNameCtrl.text.trim(),
        'last_name': _lastNameCtrl.text.trim(),
      };

      final nextEmail = _emailCtrl.text.trim();
      final nextPhone = _phoneCtrl.text.trim();
      if (nextEmail != (widget.user.email ?? '')) {
        payload['email'] = nextEmail.isEmpty ? null : nextEmail;
      }
      if (nextPhone != (widget.user.phone ?? '')) {
        payload['phone'] = nextPhone.isEmpty ? null : nextPhone;
      }
      if (_contactChanged && _currentPasswordCtrl.text.isNotEmpty) {
        payload['current_password'] = _currentPasswordCtrl.text;
      }
      if (_selectedGender != null) {
        payload['gender'] = _selectedGender;
      }
      if (_formattedBirthdateIso != null) {
        payload['birthdate'] = _formattedBirthdateIso;
      }
      if (_selectedNationality != null) {
        payload['nationality'] = _selectedNationality;
      }

      final response = await dio.patch(ApiEndpoints.me, data: payload);
      final userData = response.data['data'] as Map<String, dynamic>;
      final updatedUser = UserModel.fromJson(userData);
      await ref.read(authProvider.notifier).updateUser(updatedUser);

      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppStrings(isAr).profileUpdatedSuccess),
          behavior: SnackBarBehavior.floating,
        ),
      );
    } on DioException catch (e) {
      final err = ApiException.fromDioException(e, isArabic: isAr);
      setState(() {
        _errorMessage = err.fieldErrors.values.isNotEmpty
            ? err.fieldErrors.values.first
            : err.message;
      });
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final pageBg =
        isDark ? AppColors.backgroundDark : const Color(0xFFF3F5F8);
    final cardBg = isDark ? AppColors.cardDark : Colors.white;
    final fieldBorder = isDark ? AppColors.borderDark : const Color(0xFFE5E7EB);
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      backgroundColor: pageBg,
      appBar: AppBar(
        backgroundColor: pageBg,
        elevation: 0,
        scrolledUnderElevation: 0,
        leadingWidth: 64,
        leading: Padding(
          padding: const EdgeInsetsDirectional.only(start: 16),
          child: Center(
            child: InkWell(
              onTap: () => Navigator.of(context).pop(),
              customBorder: const CircleBorder(),
              child: Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: cardBg,
                  shape: BoxShape.circle,
                  border: Border.all(color: fieldBorder),
                ),
                child: Icon(
                  Icons.arrow_back_ios_new_rounded,
                  size: 16,
                  color: titleColor,
                ),
              ),
            ),
          ),
        ),
        centerTitle: false,
        title: Text(
          isAr ? 'ملفك الشخصي' : 'Your profile',
          style: TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.w800,
            color: titleColor,
          ),
        ),
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            if (_errorMessage != null) ...[
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.error.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppColors.error.withValues(alpha: 0.4),
                  ),
                ),
                child: Text(
                  _errorMessage!,
                  style: const TextStyle(color: AppColors.error, fontSize: 13),
                ),
              ),
              const SizedBox(height: 12),
            ],

            // 1. First name & Last name side-by-side cards
            Row(
              children: [
                Expanded(
                  child: _ProfileCard(
                    color: cardBg,
                    padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          isAr ? 'الاسم الأول*' : 'First name*',
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w600,
                            color: mutedColor,
                          ),
                        ),
                        const SizedBox(height: 2),
                        TextFormField(
                          controller: _firstNameCtrl,
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: titleColor,
                          ),
                          decoration: const InputDecoration(
                            isDense: true,
                            contentPadding: EdgeInsets.zero,
                            border: InputBorder.none,
                            enabledBorder: InputBorder.none,
                            focusedBorder: InputBorder.none,
                            filled: false,
                          ),
                          validator: (v) => (v == null || v.trim().isEmpty)
                              ? (isAr ? 'هذا الحقل مطلوب' : 'This field is required')
                              : null,
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _ProfileCard(
                    color: cardBg,
                    padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          isAr ? 'اسم العائلة*' : 'Last name*',
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w600,
                            color: mutedColor,
                          ),
                        ),
                        const SizedBox(height: 2),
                        TextFormField(
                          controller: _lastNameCtrl,
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: titleColor,
                          ),
                          decoration: const InputDecoration(
                            isDense: true,
                            contentPadding: EdgeInsets.zero,
                            border: InputBorder.none,
                            enabledBorder: InputBorder.none,
                            focusedBorder: InputBorder.none,
                            filled: false,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // 2. Phone number card
            _ProfileCard(
              color: cardBg,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    strings.phoneLabel,
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    isAr
                        ? 'نستخدم هذا الرقم فقط للتحديثات المهمة لطلباتك'
                        : 'We only use this for important updates',
                    style: TextStyle(fontSize: 12.5, color: mutedColor),
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: fieldBorder),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.phone_outlined,
                          size: 19,
                          color: titleColor,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextFormField(
                            controller: _phoneCtrl,
                            keyboardType: TextInputType.phone,
                            textDirection: TextDirection.ltr,
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w600,
                              color: titleColor,
                            ),
                            decoration: InputDecoration(
                              isDense: true,
                              hintText: '+20 10 0000 0000',
                              hintStyle: TextStyle(color: mutedColor),
                              border: InputBorder.none,
                              enabledBorder: InputBorder.none,
                              focusedBorder: InputBorder.none,
                              filled: false,
                            ),
                          ),
                        ),
                        if (widget.user.phoneVerified)
                          const Icon(
                            Icons.check_circle_rounded,
                            color: AppColors.success,
                            size: 20,
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // 3. Email card
            _ProfileCard(
              color: cardBg,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    strings.emailLabel,
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: fieldBorder),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.mail_outline_rounded,
                          size: 19,
                          color: titleColor,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextFormField(
                            controller: _emailCtrl,
                            keyboardType: TextInputType.emailAddress,
                            textDirection: TextDirection.ltr,
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w600,
                              color: titleColor,
                            ),
                            decoration: InputDecoration(
                              isDense: true,
                              hintText: 'name@example.com',
                              hintStyle: TextStyle(color: mutedColor),
                              border: InputBorder.none,
                              enabledBorder: InputBorder.none,
                              focusedBorder: InputBorder.none,
                              filled: false,
                            ),
                          ),
                        ),
                        if (widget.user.emailVerified)
                          const Icon(
                            Icons.check_circle_rounded,
                            color: AppColors.success,
                            size: 20,
                          ),
                      ],
                    ),
                  ),
                  if (_contactChanged) ...[
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: fieldBorder),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.lock_outline_rounded,
                            size: 19,
                            color: mutedColor,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: TextFormField(
                              controller: _currentPasswordCtrl,
                              obscureText: _obscurePassword,
                              decoration: InputDecoration(
                                isDense: true,
                                hintText: isAr
                                    ? 'كلمة المرور الحالية لتأكيد التغيير'
                                    : 'Current password to confirm change',
                                hintStyle: TextStyle(
                                  fontSize: 13,
                                  color: mutedColor,
                                ),
                                border: InputBorder.none,
                                enabledBorder: InputBorder.none,
                                focusedBorder: InputBorder.none,
                                filled: false,
                              ),
                              validator: (v) {
                                if (_contactChanged &&
                                    (v == null || v.isEmpty)) {
                                  return isAr
                                      ? 'هذا الحقل مطلوب'
                                      : 'This field is required';
                                }
                                return null;
                              },
                            ),
                          ),
                          IconButton(
                            onPressed: () => setState(
                              () => _obscurePassword = !_obscurePassword,
                            ),
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              size: 18,
                              color: mutedColor,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 12),

            // 4. Gender card
            _ProfileCard(
              color: cardBg,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    isAr ? 'النوع' : 'Gender',
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: _GenderOption(
                          label: isAr ? 'ذكر' : 'Male',
                          icon: Icons.male_rounded,
                          selected: _selectedGender == 'male',
                          borderColor: fieldBorder,
                          titleColor: titleColor,
                          onTap: () => setState(() => _selectedGender = 'male'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _GenderOption(
                          label: isAr ? 'أنثى' : 'Female',
                          icon: Icons.female_rounded,
                          selected: _selectedGender == 'female',
                          borderColor: fieldBorder,
                          titleColor: titleColor,
                          onTap: () =>
                              setState(() => _selectedGender = 'female'),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // 5. Birthday card
            _ProfileCard(
              color: cardBg,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    isAr ? 'تاريخ الميلاد' : 'Birthday',
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w800,
                      color: titleColor,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    isAr
                        ? 'عروض حصرية لك في يومك المميز'
                        : 'Exclusive offers for you on your special day',
                    style: TextStyle(fontSize: 12.5, color: mutedColor),
                  ),
                  const SizedBox(height: 12),
                  InkWell(
                    onTap: _pickBirthday,
                    borderRadius: BorderRadius.circular(12),
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 14,
                      ),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: fieldBorder),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.calendar_today_outlined,
                            size: 18,
                            color: mutedColor,
                          ),
                          const SizedBox(width: 10),
                          Text(
                            _formattedBirthdateDisplay(isAr),
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w600,
                              color: _selectedBirthdate == null
                                  ? mutedColor
                                  : titleColor,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // 6. Nationality card
            _ProfileCard(
              color: cardBg,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        isAr ? 'الجنسية' : 'Nationality',
                        style: TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w800,
                          color: titleColor,
                        ),
                      ),
                      TextButton(
                        onPressed: () => _openNationalitySheet(isAr),
                        style: TextButton.styleFrom(
                          padding: const EdgeInsets.symmetric(horizontal: 8),
                          minimumSize: const Size(48, 36),
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        ),
                        child: Text(
                          strings.viewAll,
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: AppColors.info,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    isAr
                        ? 'ساعدنا في تخصيص المنتجات المناسبة لك'
                        : 'Help us curate your catalogue',
                    style: TextStyle(fontSize: 12.5, color: mutedColor),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: _quickNationalities.map((item) {
                      final (en, ar) = item;
                      final isSelected = _selectedNationality == en;
                      return Expanded(
                        child: Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: InkWell(
                            onTap: () =>
                                setState(() => _selectedNationality = en),
                            borderRadius: BorderRadius.circular(12),
                            child: Container(
                              height: 46,
                              alignment: Alignment.center,
                              padding:
                                  const EdgeInsets.symmetric(horizontal: 6),
                              decoration: BoxDecoration(
                                color: isSelected
                                    ? (isDark
                                        ? AppColors.surfaceDark
                                        : const Color(0xFFF3F4F6))
                                    : Colors.transparent,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: isSelected
                                      ? titleColor
                                      : fieldBorder,
                                  width: isSelected ? 1.5 : 1,
                                ),
                              ),
                              child: Text(
                                isAr ? ar : en,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: isSelected
                                      ? FontWeight.w800
                                      : FontWeight.w500,
                                  color: titleColor,
                                ),
                              ),
                            ),
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Container(
          color: pageBg,
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 14),
          child: SizedBox(
            height: 52,
            child: ElevatedButton(
              onPressed: (_hasChanges && !_isSaving)
                  ? () => _submit(isAr)
                  : null,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.accent,
                foregroundColor: AppColors.primary,
                disabledBackgroundColor: isDark
                    ? AppColors.borderDark
                    : const Color(0xFFCBD5E1),
                disabledForegroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
                elevation: 0,
              ),
              child: _isSaving
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(
                      strings.save,
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
            ),
          ),
        ),
      ),
    );
  }
}

class _ProfileCard extends StatelessWidget {
  final Color color;
  final Widget child;
  final EdgeInsetsGeometry padding;

  const _ProfileCard({
    required this.color,
    required this.child,
    this.padding = const EdgeInsets.all(16),
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(16),
      ),
      child: child,
    );
  }
}

class _GenderOption extends StatelessWidget {
  final String label;
  final IconData icon;
  final bool selected;
  final Color borderColor;
  final Color titleColor;
  final VoidCallback onTap;

  const _GenderOption({
    required this.label,
    required this.icon,
    required this.selected,
    required this.borderColor,
    required this.titleColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        height: 48,
        padding: const EdgeInsets.symmetric(horizontal: 12),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: selected ? titleColor.withValues(alpha: 0.45) : borderColor,
          ),
        ),
        child: Row(
          children: [
            Icon(icon, size: 19, color: titleColor),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                  color: titleColor,
                ),
              ),
            ),
            Icon(
              selected ? Icons.check_circle_rounded : Icons.circle_outlined,
              size: 20,
              color: selected ? AppColors.success : borderColor,
            ),
          ],
        ),
      ),
    );
  }
}
