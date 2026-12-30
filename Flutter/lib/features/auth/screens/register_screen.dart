import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../cart/providers/cart_provider.dart';
import '../providers/auth_provider.dart';

class RegisterScreen extends ConsumerStatefulWidget {
  final String? redirectTo;
  final String? reason;

  const RegisterScreen({
    super.key,
    this.redirectTo,
    this.reason,
  });

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _nameFocus = FocusNode();
  final _emailFocus = FocusNode();
  final _phoneFocus = FocusNode();
  final _passwordFocus = FocusNode();
  final _confirmFocus = FocusNode();
  bool _obscurePassword = true;
  bool _obscureConfirm = true;
  bool _inAppOrders = true;
  bool _emailUpdates = false;
  bool _inAppDeals = false;

  @override
  void initState() {
    super.initState();
    final draft = ref.read(authFormDraftProvider);
    if (draft.name.isNotEmpty) _nameController.text = draft.name;
    if (draft.email.isNotEmpty) {
      _emailController.text = draft.email;
    } else if (draft.identifier.contains('@')) {
      _emailController.text = draft.identifier;
    }
    if (draft.phone.isNotEmpty) {
      _phoneController.text = draft.phone;
    } else if (draft.identifier.isNotEmpty && !draft.identifier.contains('@')) {
      _phoneController.text = draft.identifier;
    }
  }

  @override
  void dispose() {
    _nameFocus.dispose();
    _emailFocus.dispose();
    _phoneFocus.dispose();
    _passwordFocus.dispose();
    _confirmFocus.dispose();
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  String _buildLoginLocation() {
    final params = <String, String>{};
    if (widget.redirectTo != null && widget.redirectTo!.isNotEmpty) {
      params['redirect'] = widget.redirectTo!;
    }
    if (widget.reason != null && widget.reason!.isNotEmpty) {
      params['reason'] = widget.reason!;
    }
    return Uri(
      path: '/login',
      queryParameters: params.isEmpty ? null : params,
    ).toString();
  }

  void _navigateToSignIn() {
    ref.read(authProvider.notifier).clearErrors();
    final email = _emailController.text.trim();
    final phone = _phoneController.text.trim();
    ref.read(authFormDraftProvider.notifier).state =
        ref.read(authFormDraftProvider).copyWith(
              name: _nameController.text.trim(),
              email: email,
              phone: phone,
              identifier: email.isNotEmpty ? email : phone,
            );
    context.pushReplacement(_buildLoginLocation());
  }

  Future<void> _submit() async {
    ref.read(authProvider.notifier).clearErrors();
    if (!_formKey.currentState!.validate()) return;

    final fullName = _nameController.text.trim();
    final parts = fullName.split(RegExp(r'\s+'));
    final firstName = parts.isNotEmpty ? parts.first : fullName;
    final lastName = parts.length > 1 ? parts.sublist(1).join(' ') : '';

    final success = await ref.read(authProvider.notifier).register(
          name: fullName,
          firstName: firstName,
          lastName: lastName,
          email: _emailController.text,
          phone: _phoneController.text,
          password: _passwordController.text,
          passwordConfirmation: _confirmPasswordController.text,
          inAppOrders: _inAppOrders,
          emailUpdates: _emailUpdates,
          inAppDeals: _inAppDeals,
        );

    if (success && mounted) {
      TextInput.finishAutofillContext(shouldSave: true);
      ref.read(authFormDraftProvider.notifier).state = const AuthFormDraft();
      await ref.read(cartProvider.notifier).syncLocalItemsToServer();
      if (!mounted) return;
      final target = widget.redirectTo;
      if (target != null && target.isNotEmpty) {
        context.go('/home');
        context.push(target);
      } else {
        context.go('/home');
      }
    }
  }

  Future<void> _submitGoogle() async {
    FocusScope.of(context).unfocus();
    final success = await ref.read(authProvider.notifier).signInWithGoogle();
    if (success && mounted) {
      ref.read(authFormDraftProvider.notifier).state = const AuthFormDraft();
      await ref.read(cartProvider.notifier).syncLocalItemsToServer();
      if (!mounted) return;
      final target = widget.redirectTo;
      if (target != null && target.isNotEmpty) {
        context.go('/home');
        context.push(target);
      } else {
        context.go('/home');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final locale = ref.watch(localeProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final strings = AppStrings(locale.languageCode == 'ar');
    final isLoading = authState.status == AuthStatus.loading;

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.registerTitle),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          tooltip: MaterialLocalizations.of(context).backButtonTooltip,
          onPressed: isLoading ? null : _navigateToSignIn,
        ),
        actions: [
          TextButton(
            onPressed: () => ref.read(localeProvider.notifier).toggleLocale(),
            child: Text(strings.languageLabel),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Form(
                key: _formKey,
                child: AutofillGroup(
                  child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: SvgPicture.asset(
                        'assets/images/shaabyati-mark.svg',
                        width: 56,
                        height: 56,
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      strings.registerSubtitle,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 13,
                        color: isDark ? AppColors.textMutedDark : AppColors.textMutedLight,
                      ),
                    ),
                    const SizedBox(height: 20),

                    if (widget.reason == 'checkout') ...[
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppColors.accent.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: AppColors.accent.withValues(alpha: 0.4),
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(
                              Icons.shopping_bag_outlined,
                              color: AppColors.accentHover,
                              size: 20,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    strings.authRequiredForCheckoutTitle,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w800,
                                      fontSize: 13,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    strings.authRequiredForCheckoutSubtitle,
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: isDark
                                          ? AppColors.textMutedDark
                                          : AppColors.textMutedLight,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],

                    if (authState.errorMessage != null) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppColors.error.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: AppColors.error.withValues(alpha: 0.35)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.error_outline, color: AppColors.error, size: 20),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                authState.errorMessage!,
                                style: const TextStyle(color: AppColors.error, fontSize: 13),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],

                    // Full Name
                    TextFormField(
                      controller: _nameController,
                      focusNode: _nameFocus,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.name],
                      onFieldSubmitted: (_) => _emailFocus.requestFocus(),
                      onChanged: (_) => ref.read(authProvider.notifier).clearErrors(),
                      decoration: InputDecoration(
                        labelText: strings.fullNameLabel,
                        prefixIcon: const Icon(Icons.person_outline),
                        errorText: authState.fieldErrors['name'],
                      ),
                      validator: (val) {
                        if (val == null || val.trim().isEmpty) {
                          return strings.fullNameRequired;
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),

                    // Email
                    TextFormField(
                      controller: _emailController,
                      focusNode: _emailFocus,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.email],
                      textDirection: TextDirection.ltr,
                      onFieldSubmitted: (_) => _phoneFocus.requestFocus(),
                      onChanged: (_) => ref.read(authProvider.notifier).clearErrors(),
                      decoration: InputDecoration(
                        labelText: '${strings.emailLabel} ${strings.optionalIfOtherProvided}',
                        hintText: 'name@example.com',
                        prefixIcon: const Icon(Icons.email_outlined),
                        errorText: authState.fieldErrors['email'],
                      ),
                      validator: (val) {
                        final email = val?.trim() ?? '';
                        final phone = _phoneController.text.trim();
                        if (email.isEmpty && phone.isEmpty) {
                          return strings.emailOrPhoneRequired;
                        }
                        if (email.isNotEmpty && !email.contains('@')) {
                          return strings.invalidEmail;
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),

                    // Phone
                    TextFormField(
                      controller: _phoneController,
                      focusNode: _phoneFocus,
                      keyboardType: TextInputType.phone,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.telephoneNumber],
                      textDirection: TextDirection.ltr,
                      onFieldSubmitted: (_) => _passwordFocus.requestFocus(),
                      onChanged: (_) => ref.read(authProvider.notifier).clearErrors(),
                      decoration: InputDecoration(
                        labelText: '${strings.phoneLabel} ${strings.optionalIfPhoneProvided}',
                        hintText: '010xxxxxxxx',
                        prefixIcon: const Icon(Icons.phone_outlined),
                        errorText: authState.fieldErrors['phone'],
                      ),
                      validator: (val) {
                        final phone = val?.trim() ?? '';
                        final email = _emailController.text.trim();
                        if (email.isEmpty && phone.isEmpty) {
                          return strings.emailOrPhoneRequired;
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),

                    // Password
                    TextFormField(
                      controller: _passwordController,
                      focusNode: _passwordFocus,
                      obscureText: _obscurePassword,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.newPassword],
                      textDirection: TextDirection.ltr,
                      onFieldSubmitted: (_) => _confirmFocus.requestFocus(),
                      onChanged: (_) => ref.read(authProvider.notifier).clearErrors(),
                      decoration: InputDecoration(
                        labelText: strings.passwordLabel,
                        prefixIcon: const Icon(Icons.lock_outline),
                        errorText: authState.fieldErrors['password'],
                        suffixIcon: IconButton(
                          tooltip: strings.isAr
                              ? (_obscurePassword ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور')
                              : (_obscurePassword ? 'Show password' : 'Hide password'),
                          icon: Icon(
                            _obscurePassword
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                          ),
                          onPressed: () {
                            setState(() {
                              _obscurePassword = !_obscurePassword;
                            });
                          },
                        ),
                      ),
                      validator: (val) {
                        if (val == null || val.length < 8) {
                          return strings.passwordMinLength;
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),

                    // Confirm Password
                    TextFormField(
                      controller: _confirmPasswordController,
                      focusNode: _confirmFocus,
                      obscureText: _obscureConfirm,
                      textInputAction: TextInputAction.done,
                      autofillHints: const [AutofillHints.newPassword],
                      textDirection: TextDirection.ltr,
                      onChanged: (_) => ref.read(authProvider.notifier).clearErrors(),
                      onFieldSubmitted: (_) => _submit(),
                      decoration: InputDecoration(
                        labelText: strings.confirmPasswordLabel,
                        prefixIcon: const Icon(Icons.lock_reset_outlined),
                        errorText: authState.fieldErrors['password_confirmation'],
                        suffixIcon: IconButton(
                          tooltip: strings.isAr
                              ? (_obscureConfirm ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور')
                              : (_obscureConfirm ? 'Show password' : 'Hide password'),
                          icon: Icon(
                            _obscureConfirm
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                          ),
                          onPressed: () {
                            setState(() {
                              _obscureConfirm = !_obscureConfirm;
                            });
                          },
                        ),
                      ),
                      validator: (val) {
                        if (val != _passwordController.text) {
                          return strings.passwordMismatch;
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),

                    Container(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isDark
                              ? AppColors.borderDark
                              : AppColors.borderLight,
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          CheckboxListTile(
                            dense: true,
                            contentPadding:
                                const EdgeInsets.symmetric(horizontal: 10),
                            title: Text(
                              locale.languageCode == 'ar'
                                  ? 'إشعارات الطلبات والاستلام داخل التطبيق'
                                  : 'Order & Pickup In-App Updates',
                              style: const TextStyle(fontSize: 12.5),
                            ),
                            value: _inAppOrders,
                            onChanged: (v) =>
                                setState(() => _inAppOrders = v ?? true),
                          ),
                          CheckboxListTile(
                            dense: true,
                            contentPadding:
                                const EdgeInsets.symmetric(horizontal: 10),
                            title: Text(
                              locale.languageCode == 'ar'
                                  ? 'ملخصات البريد الإلكتروني وتأكيد الطلب'
                                  : 'Email Order Receipts & Updates',
                              style: const TextStyle(fontSize: 12.5),
                            ),
                            value: _emailUpdates,
                            onChanged: (v) =>
                                setState(() => _emailUpdates = v ?? false),
                          ),
                          CheckboxListTile(
                            dense: true,
                            contentPadding:
                                const EdgeInsets.symmetric(horizontal: 10),
                            title: Text(
                              locale.languageCode == 'ar'
                                  ? 'عروض الشوارع التجارية والتخفيضات'
                                  : 'Street Deals & Promotions',
                              style: const TextStyle(fontSize: 12.5),
                            ),
                            value: _inAppDeals,
                            onChanged: (v) =>
                                setState(() => _inAppDeals = v ?? false),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),

                    ElevatedButton(
                      onPressed: isLoading ? null : _submit,
                      child: isLoading
                          ? const SizedBox(
                              height: 22,
                              width: 22,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.5,
                                color: Colors.black,
                              ),
                            )
                          : Text(strings.registerButton),
                    ),
                    const SizedBox(height: 16),

                    Row(
                      children: [
                        const Expanded(child: Divider()),
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 12),
                          child: Text(
                            strings.orDivider,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.textMutedDark : AppColors.textMutedLight,
                            ),
                          ),
                        ),
                        const Expanded(child: Divider()),
                      ],
                    ),
                    const SizedBox(height: 16),

                    OutlinedButton.icon(
                      onPressed: isLoading ? null : _submitGoogle,
                      style: OutlinedButton.styleFrom(
                        minimumSize: const Size.fromHeight(48),
                        side: BorderSide(
                          color: isDark ? AppColors.borderDark : AppColors.borderLight,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      icon: const Text(
                        'G',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF4285F4),
                        ),
                      ),
                      label: Text(
                        strings.continueWithGoogle,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                    const SizedBox(height: 16),

                    Wrap(
                      alignment: WrapAlignment.center,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text(strings.alreadyHaveAccount),
                        TextButton(
                          onPressed: isLoading ? null : _navigateToSignIn,
                          child: Text(
                            strings.loginTitle,
                            style: const TextStyle(fontWeight: FontWeight.bold),
                          ),
                        ),
                      ],
                    ),
                  ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
