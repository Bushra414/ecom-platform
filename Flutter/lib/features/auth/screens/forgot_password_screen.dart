import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../providers/auth_provider.dart';

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  ConsumerState<ForgotPasswordScreen> createState() =>
      _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierCtrl = TextEditingController();
  final _codeCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();

  int _step = 0; // 0: identifier, 1: verify code, 2: new password
  bool _isLoading = false;
  bool _obscurePassword = true;
  String? _error;
  String? _debugCode;
  String? _resetToken;

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _codeCtrl.dispose();
    _passwordCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  String _extractDioError(DioException e, bool isAr) {
    final data = e.response?.data;
    if (data is Map<String, dynamic>) {
      if (data['errors'] is Map<String, dynamic>) {
        final errors = data['errors'] as Map<String, dynamic>;
        for (final val in errors.values) {
          if (val is List && val.isNotEmpty) {
            return val.first.toString();
          }
        }
      }
      if (data['message'] != null) {
        return data['message'].toString();
      }
    }
    return isAr
        ? 'تعذر إتمام الطلب. يرجى المحاولة مرة أخرى.'
        : 'Could not complete request. Please try again.';
  }

  Future<void> _requestCode(bool isAr) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final result = await ref
          .read(authProvider.notifier)
          .requestPasswordReset(_identifierCtrl.text.trim());
      if (!mounted) return;
      setState(() {
        _debugCode = result.debugCode;
        _step = 1;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() => _error = _extractDioError(e, isAr));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _verifyCode(bool isAr) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final token = await ref.read(authProvider.notifier).verifyResetCode(
            _identifierCtrl.text.trim(),
            _codeCtrl.text.trim(),
          );
      if (!mounted) return;
      setState(() {
        _resetToken = token;
        _step = 2;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() => _error = _extractDioError(e, isAr));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _submitReset(bool isAr) async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_resetToken == null) return;
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      await ref.read(authProvider.notifier).resetPassword(
            identifier: _identifierCtrl.text.trim(),
            resetToken: _resetToken!,
            password: _passwordCtrl.text,
            passwordConfirmation: _confirmCtrl.text,
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            isAr
                ? 'تمت إعادة تعيين كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.'
                : 'Password reset successfully. You can now sign in.',
          ),
          backgroundColor: AppColors.success,
        ),
      );
      context.go('/login');
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() => _error = _extractDioError(e, isAr));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      appBar: AppBar(
        title: Text(
          isAr ? 'استعادة كلمة المرور' : 'Password Recovery',
        ),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          tooltip: MaterialLocalizations.of(context).backButtonTooltip,
          onPressed: _isLoading
              ? null
              : () {
                  if (_step > 0) {
                    setState(() {
                      _step -= 1;
                      _error = null;
                    });
                  } else {
                    context.pop();
                  }
                },
        ),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Icon(
                      _step == 0
                          ? Icons.lock_reset_rounded
                          : _step == 1
                              ? Icons.mark_email_read_outlined
                              : Icons.verified_user_outlined,
                      size: 48,
                      color: AppColors.accent,
                    ),
                    const SizedBox(height: 16),
                    Text(
                      _step == 0
                          ? (isAr
                              ? 'أدخل بريدك الإلكتروني أو رقم هاتفك'
                              : 'Enter your email or phone number')
                          : _step == 1
                              ? (isAr
                                  ? 'أدخل رمز التحقق المكون من 6 أرقام'
                                  : 'Enter the 6-digit verification code')
                              : (isAr
                                  ? 'تعيين كلمة مرور جديدة'
                                  : 'Create a new password'),
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: titleColor,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      _step == 0
                          ? (isAr
                              ? 'سنرسل رمز تحقق لاستعادة حسابك.'
                              : 'We will generate a 6-digit code to recover your account.')
                          : _step == 1
                              ? (isAr
                                  ? 'تحقق من رسائلك أو سجل الاختبار المحلي.'
                                  : 'Check your email/SMS or local development log.')
                              : (isAr
                                  ? 'اختر كلمة مرور قوية لا تقل عن 8 أحرف.'
                                  : 'Choose a strong password of at least 8 characters.'),
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 13.5, color: mutedColor),
                    ),
                    const SizedBox(height: 24),

                    if (_debugCode != null && _step == 1) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        margin: const EdgeInsets.only(bottom: 16),
                        decoration: BoxDecoration(
                          color: AppColors.accent.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.accent.withValues(alpha: 0.4),
                          ),
                        ),
                        child: Text(
                          isAr
                              ? 'رمز التطوير (لا يوجد مزود OTP نشط): $_debugCode'
                              : 'Dev OTP Code (no live OTP gateway): $_debugCode',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontWeight: FontWeight.w700,
                            color: titleColor,
                          ),
                        ),
                      ),
                    ],

                    if (_error != null) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        margin: const EdgeInsets.only(bottom: 16),
                        decoration: BoxDecoration(
                          color: AppColors.error.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.error.withValues(alpha: 0.3),
                          ),
                        ),
                        child: Text(
                          _error!,
                          style: const TextStyle(color: AppColors.error),
                        ),
                      ),
                    ],

                    if (_step == 0)
                      TextFormField(
                        controller: _identifierCtrl,
                        keyboardType: TextInputType.emailAddress,
                        decoration: InputDecoration(
                          labelText: isAr
                              ? 'البريد الإلكتروني أو رقم الهاتف'
                              : 'Email or Phone',
                          prefixIcon: const Icon(Icons.person_outline_rounded),
                        ),
                        validator: (val) => (val == null || val.trim().isEmpty)
                            ? (isAr
                                ? 'يرجى إدخال البريد الإلكتروني أو الهاتف'
                                : 'Email or phone is required')
                            : null,
                      )
                    else if (_step == 1)
                      TextFormField(
                        controller: _codeCtrl,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        decoration: InputDecoration(
                          labelText: isAr ? 'رمز التحقق' : '6-Digit Code',
                          prefixIcon: const Icon(Icons.pin_outlined),
                        ),
                        validator: (val) =>
                            (val == null || val.trim().length != 6)
                                ? (isAr
                                    ? 'أدخل الرمز المكون من 6 أرقام'
                                    : 'Enter the 6-digit code')
                                : null,
                      )
                    else ...[
                      TextFormField(
                        controller: _passwordCtrl,
                        obscureText: _obscurePassword,
                        decoration: InputDecoration(
                          labelText:
                              isAr ? 'كلمة المرور الجديدة' : 'New Password',
                          prefixIcon: const Icon(Icons.lock_outline_rounded),
                          suffixIcon: IconButton(
                            tooltip: isAr
                                ? (_obscurePassword ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور')
                                : (_obscurePassword ? 'Show password' : 'Hide password'),
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                            ),
                            onPressed: () => setState(
                              () => _obscurePassword = !_obscurePassword,
                            ),
                          ),
                        ),
                        validator: (val) => (val == null || val.length < 8)
                            ? (isAr
                                ? 'يجب أن تكون 8 أحرف على الأقل'
                                : 'Must be at least 8 characters')
                            : null,
                      ),
                      const SizedBox(height: 16),
                      TextFormField(
                        controller: _confirmCtrl,
                        obscureText: _obscurePassword,
                        decoration: InputDecoration(
                          labelText: isAr
                              ? 'تأكيد كلمة المرور'
                              : 'Confirm New Password',
                          prefixIcon: const Icon(Icons.lock_outline_rounded),
                        ),
                        validator: (val) => val != _passwordCtrl.text
                            ? (isAr
                                ? 'كلمتا المرور غير متطابقتين'
                                : 'Passwords do not match')
                            : null,
                      ),
                    ],

                    const SizedBox(height: 24),
                    ElevatedButton(
                      onPressed: _isLoading
                          ? null
                          : () {
                              if (_step == 0) {
                                _requestCode(isAr);
                              } else if (_step == 1) {
                                _verifyCode(isAr);
                              } else {
                                _submitReset(isAr);
                              }
                            },
                      child: _isLoading
                          ? const SizedBox(
                              height: 20,
                              width: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.5,
                                color: Colors.black,
                              ),
                            )
                          : Text(
                              _step == 0
                                  ? (isAr ? 'إرسال الرمز' : 'Send Code')
                                  : _step == 1
                                      ? (isAr ? 'تحقق من الرمز' : 'Verify Code')
                                      : (isAr
                                          ? 'حفظ كلمة المرور'
                                          : 'Reset Password'),
                            ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
