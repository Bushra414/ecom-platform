import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/app_colors.dart';
import '../screens/edit_profile_screen.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';

Future<void> showEditProfileSheet({
  required BuildContext context,
  required WidgetRef ref,
  required UserModel user,
  required AppStrings strings,
}) {
  return Navigator.of(context).push<void>(
    MaterialPageRoute(
      builder: (_) => EditProfileScreen(user: user),
    ),
  );
}

Future<void> showChangePasswordSheet({
  required BuildContext context,
  required AppStrings strings,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (ctx) => _ChangePasswordSheet(strings: strings),
  );
}

class _EditProfileSheet extends ConsumerStatefulWidget {
  final UserModel user;
  final AppStrings strings;

  const _EditProfileSheet({
    required this.user,
    required this.strings,
  });

  @override
  ConsumerState<_EditProfileSheet> createState() => _EditProfileSheetState();
}

class _EditProfileSheetState extends ConsumerState<_EditProfileSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameCtrl;
  late final TextEditingController _emailCtrl;
  late final TextEditingController _phoneCtrl;
  final _currentPasswordCtrl = TextEditingController();

  bool _isSaving = false;
  bool _obscurePassword = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _nameCtrl = TextEditingController(text: widget.user.name);
    _emailCtrl = TextEditingController(text: widget.user.email ?? '');
    _phoneCtrl = TextEditingController(text: widget.user.phone ?? '');
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _currentPasswordCtrl.dispose();
    super.dispose();
  }

  bool get _contactChanged {
    final nextEmail = _emailCtrl.text.trim();
    final nextPhone = _phoneCtrl.text.trim();
    return nextEmail != (widget.user.email ?? '') ||
        nextPhone != (widget.user.phone ?? '');
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      final dio = ref.read(dioProvider);
      final payload = <String, dynamic>{
        'name': _nameCtrl.text.trim(),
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

      final response = await dio.patch(ApiEndpoints.me, data: payload);
      final data = response.data['data'] as Map<String, dynamic>?;
      if (data != null) {
        final updated = UserModel.fromJson(data);
        await ref.read(authProvider.notifier).updateUser(updated);
      }

      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(widget.strings.profileUpdatedSuccess),
          backgroundColor: AppColors.success,
        ),
      );
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(
        e,
        isArabic: widget.strings.isAr,
      );
      final firstFieldErr =
          apiErr.fieldErrors.values.isNotEmpty ? apiErr.fieldErrors.values.first : null;
      setState(() {
        _errorMessage = firstFieldErr ?? apiErr.message;
      });
    } catch (_) {
      setState(() {
        _errorMessage = widget.strings.isAr
            ? 'تعذر تحديث الملف الشخصي'
            : 'Could not update profile';
      });
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 12, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.withValues(alpha: 0.35),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                s.editProfileTitle,
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.error.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: AppColors.error.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: const TextStyle(color: AppColors.error, fontSize: 13),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextFormField(
                controller: _nameCtrl,
                decoration: InputDecoration(
                  labelText: s.fullNameLabel,
                  prefixIcon: const Icon(Icons.person_outline_rounded),
                ),
                validator: (val) => (val == null || val.trim().isEmpty)
                    ? s.fullNameRequired
                    : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _emailCtrl,
                keyboardType: TextInputType.emailAddress,
                textDirection: TextDirection.ltr,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  labelText: s.emailLabel,
                  prefixIcon: const Icon(Icons.email_outlined),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _phoneCtrl,
                keyboardType: TextInputType.phone,
                textDirection: TextDirection.ltr,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  labelText: s.phoneLabel,
                  prefixIcon: const Icon(Icons.phone_outlined),
                ),
              ),
              if (_contactChanged) ...[
                const SizedBox(height: 12),
                TextFormField(
                  controller: _currentPasswordCtrl,
                  obscureText: _obscurePassword,
                  decoration: InputDecoration(
                    labelText: s.currentPasswordLabel,
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                    suffixIcon: IconButton(
                      icon: Icon(
                        _obscurePassword
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                      ),
                      onPressed: () =>
                          setState(() => _obscurePassword = !_obscurePassword),
                    ),
                  ),
                  validator: (val) => (_contactChanged &&
                          (val == null || val.trim().isEmpty))
                      ? s.currentPasswordRequired
                      : null,
                ),
              ],
              const SizedBox(height: 20),
              ElevatedButton(
                onPressed: _isSaving ? null : _submit,
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size.fromHeight(50),
                ),
                child: _isSaving
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : Text(s.save),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ChangePasswordSheet extends ConsumerStatefulWidget {
  final AppStrings strings;

  const _ChangePasswordSheet({required this.strings});

  @override
  ConsumerState<_ChangePasswordSheet> createState() =>
      _ChangePasswordSheetState();
}

class _ChangePasswordSheetState extends ConsumerState<_ChangePasswordSheet> {
  final _formKey = GlobalKey<FormState>();
  final _currentCtrl = TextEditingController();
  final _newCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();

  bool _isSaving = false;
  bool _obscureCurrent = true;
  bool _obscureNew = true;
  String? _errorMessage;

  @override
  void dispose() {
    _currentCtrl.dispose();
    _newCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      final dio = ref.read(dioProvider);
      await dio.patch(
        ApiEndpoints.me,
        data: {
          'current_password': _currentCtrl.text,
          'new_password': _newCtrl.text,
          'new_password_confirmation': _confirmCtrl.text,
        },
      );

      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(widget.strings.passwordUpdatedSuccess),
          backgroundColor: AppColors.success,
        ),
      );
    } on DioException catch (e) {
      final apiErr = ApiException.fromDioException(
        e,
        isArabic: widget.strings.isAr,
      );
      final firstFieldErr =
          apiErr.fieldErrors.values.isNotEmpty ? apiErr.fieldErrors.values.first : null;
      setState(() {
        _errorMessage = firstFieldErr ?? apiErr.message;
      });
    } catch (_) {
      setState(() {
        _errorMessage = widget.strings.isAr
            ? 'تعذر تغيير كلمة المرور'
            : 'Could not update password';
      });
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 12, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.withValues(alpha: 0.35),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                s.changePasswordTitle,
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.error.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: AppColors.error.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: const TextStyle(color: AppColors.error, fontSize: 13),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextFormField(
                controller: _currentCtrl,
                obscureText: _obscureCurrent,
                decoration: InputDecoration(
                  labelText: s.currentPasswordLabel,
                  prefixIcon: const Icon(Icons.lock_outline_rounded),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureCurrent
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                    onPressed: () =>
                        setState(() => _obscureCurrent = !_obscureCurrent),
                  ),
                ),
                validator: (val) => (val == null || val.isEmpty)
                    ? s.passwordRequired
                    : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _newCtrl,
                obscureText: _obscureNew,
                decoration: InputDecoration(
                  labelText: s.newPasswordLabel,
                  prefixIcon: const Icon(Icons.vpn_key_outlined),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureNew
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                    onPressed: () => setState(() => _obscureNew = !_obscureNew),
                  ),
                ),
                validator: (val) => (val == null || val.length < 8)
                    ? s.passwordMinLength
                    : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _confirmCtrl,
                obscureText: _obscureNew,
                decoration: InputDecoration(
                  labelText: s.confirmNewPasswordLabel,
                  prefixIcon: const Icon(Icons.vpn_key_outlined),
                ),
                validator: (val) =>
                    val != _newCtrl.text ? s.passwordMismatch : null,
              ),
              const SizedBox(height: 20),
              ElevatedButton(
                onPressed: _isSaving ? null : _submit,
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size.fromHeight(50),
                ),
                child: _isSaving
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : Text(s.save),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

Future<void> showDeleteAccountSheet({
  required BuildContext context,
  required bool isAr,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.transparent,
    builder: (ctx) => _DeleteAccountSheet(isAr: isAr),
  );
}

class _DeleteAccountSheet extends ConsumerStatefulWidget {
  final bool isAr;
  const _DeleteAccountSheet({required this.isAr});

  @override
  ConsumerState<_DeleteAccountSheet> createState() =>
      _DeleteAccountSheetState();
}

class _DeleteAccountSheetState extends ConsumerState<_DeleteAccountSheet> {
  final _formKey = GlobalKey<FormState>();
  final _passwordCtrl = TextEditingController();
  final _confirmationCtrl = TextEditingController();
  bool _isDeleting = false;
  bool _obscurePassword = true;
  String? _error;

  @override
  void dispose() {
    _passwordCtrl.dispose();
    _confirmationCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _isDeleting = true;
      _error = null;
    });

    try {
      await ref.read(authProvider.notifier).deleteAccount(
            currentPassword: _passwordCtrl.text,
            confirmation: _confirmationCtrl.text,
          );
      if (!mounted) return;
      Navigator.of(context).pop();
      context.go('/login');
    } on DioException catch (e) {
      if (!mounted) return;
      final apiErr = ApiException.fromDioException(
        e,
        isArabic: widget.isAr,
      );
      final firstFieldErr = apiErr.fieldErrors.values.isNotEmpty
          ? apiErr.fieldErrors.values.first
          : null;
      setState(() {
        _error = firstFieldErr ?? apiErr.message;
        _isDeleting = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = widget.isAr
            ? 'تعذر حذف الحساب حالياً.'
            : 'Could not delete account right now.';
        _isDeleting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = widget.isAr;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final sheetBg = isDark ? AppColors.surfaceDark : Colors.white;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Container(
      decoration: BoxDecoration(
        color: sheetBg,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(22)),
      ),
      padding: EdgeInsets.fromLTRB(20, 14, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: mutedColor.withValues(alpha: 0.35),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isAr ? 'حذف الحساب نهائياً' : 'Delete Account Permanently',
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: AppColors.error,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                isAr
                    ? 'سيؤدي هذا الإجراء إلى حذف حسابك وجميع طلباتك النشطة وإشعار المتاجر والسائقين المسؤولين. لا يمكن التراجع عن هذا الإجراء.'
                    : 'This will permanently delete your account, cancel any active orders, and notify responsible merchants and drivers. This action cannot be undone.',
                style: TextStyle(fontSize: 13, color: titleColor),
              ),
              if (_error != null) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppColors.error.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    _error!,
                    style:
                        const TextStyle(color: AppColors.error, fontSize: 12.5),
                  ),
                ),
              ],
              const SizedBox(height: 14),
              TextFormField(
                controller: _passwordCtrl,
                obscureText: _obscurePassword,
                decoration: InputDecoration(
                  labelText: isAr
                      ? 'كلمة المرور الحالية (إن وجدت)'
                      : 'Current Password (if set)',
                  prefixIcon: const Icon(Icons.lock_outline_rounded),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscurePassword
                          ? Icons.visibility_off_outlined
                          : Icons.visibility_outlined,
                    ),
                    onPressed: () =>
                        setState(() => _obscurePassword = !_obscurePassword),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _confirmationCtrl,
                decoration: InputDecoration(
                  labelText:
                      isAr ? 'اكتب "حذف" أو "DELETE" للتأكيد' : 'Type DELETE to confirm',
                  prefixIcon: const Icon(Icons.warning_amber_rounded),
                ),
                validator: (val) {
                  final v = (val ?? '').trim();
                  if (v != 'DELETE' && v != 'delete' && v != 'حذف') {
                    return isAr
                        ? 'يرجى كتابة DELETE أو حذف للتأكيد'
                        : 'Please type DELETE to confirm';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 20),
              ElevatedButton(
                onPressed: _isDeleting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.error,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(50),
                ),
                child: _isDeleting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(isAr ? 'تأكيد حذف الحساب' : 'Confirm Account Deletion'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
