import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../providers/auth_provider.dart';

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _firstNameCtrl = TextEditingController();
  final _lastNameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _firstNameCtrl.dispose();
    _lastNameCtrl.dispose();
    _phoneCtrl.dispose();
    _emailCtrl.dispose();
    _passwordCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    ref.read(authProvider.notifier).clearErrors();
    if (!_formKey.currentState!.validate()) return;

    final locale = ref.read(localeProvider).languageCode;
    await ref.read(authProvider.notifier).register(
          firstName: _firstNameCtrl.text,
          lastName: _lastNameCtrl.text,
          phone: _phoneCtrl.text,
          email: _emailCtrl.text,
          password: _passwordCtrl.text,
          passwordConfirmation: _confirmCtrl.text,
          locale: locale,
        );
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final tokens = context.tokens;
    final bool isLoading = auth.status == AuthStatus.loading;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(strings.registerTitle),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(tokens.space24),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  strings.registerSubtitle,
                  style: TextStyle(
                    fontSize: 13.5,
                    color: tokens.textMuted,
                    height: 1.4,
                  ),
                ),
                SizedBox(height: tokens.space16),
                if (auth.errorMessage != null &&
                    auth.errorMessage!.isNotEmpty) ...[
                  Container(
                    padding: EdgeInsets.all(tokens.space12),
                    decoration: BoxDecoration(
                      color: tokens.statusError.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(tokens.radiusMd),
                      border: Border.all(
                        color: tokens.statusError.withValues(alpha: 0.4),
                      ),
                    ),
                    child: Text(
                      auth.errorMessage!,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: tokens.statusError,
                      ),
                    ),
                  ),
                  SizedBox(height: tokens.space16),
                ],
                Row(
                  children: [
                    Expanded(
                      child: TextFormField(
                        key: const ValueKey<String>('register-first-name'),
                        controller: _firstNameCtrl,
                        textInputAction: TextInputAction.next,
                        decoration: InputDecoration(
                          labelText: strings.firstNameLabel,
                          errorText: auth.fieldErrors['first_name'],
                        ),
                        validator: (val) =>
                            (val == null || val.trim().isEmpty)
                                ? strings.fieldRequired
                                : null,
                      ),
                    ),
                    SizedBox(width: tokens.space12),
                    Expanded(
                      child: TextFormField(
                        key: const ValueKey<String>('register-last-name'),
                        controller: _lastNameCtrl,
                        textInputAction: TextInputAction.next,
                        decoration: InputDecoration(
                          labelText: strings.lastNameLabel,
                          errorText: auth.fieldErrors['last_name'],
                        ),
                        validator: (val) =>
                            (val == null || val.trim().isEmpty)
                                ? strings.fieldRequired
                                : null,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  key: const ValueKey<String>('register-phone'),
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(
                    labelText: strings.phoneLabel,
                    prefixIcon: const Icon(Icons.phone_outlined),
                    errorText: auth.fieldErrors['phone'],
                  ),
                  validator: (val) => (val == null || val.trim().isEmpty)
                      ? strings.fieldRequired
                      : null,
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  key: const ValueKey<String>('register-email'),
                  controller: _emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(
                    labelText: strings.emailOptionalLabel,
                    prefixIcon: const Icon(Icons.email_outlined),
                    errorText: auth.fieldErrors['email'],
                  ),
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  key: const ValueKey<String>('register-password'),
                  controller: _passwordCtrl,
                  obscureText: _obscurePassword,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(
                    labelText: strings.passwordLabel,
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                    errorText: auth.fieldErrors['password'],
                    suffixIcon: IconButton(
                      onPressed: () =>
                          setState(() => _obscurePassword = !_obscurePassword),
                      icon: Icon(
                        _obscurePassword
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                      ),
                    ),
                  ),
                  validator: (val) {
                    if (val == null || val.isEmpty) return strings.fieldRequired;
                    if (val.length < 8) return strings.passwordMin8;
                    return null;
                  },
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  key: const ValueKey<String>('register-password-confirm'),
                  controller: _confirmCtrl,
                  obscureText: _obscurePassword,
                  textInputAction: TextInputAction.done,
                  decoration: InputDecoration(
                    labelText: strings.confirmPasswordLabel,
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                  ),
                  validator: (val) {
                    if (val != _passwordCtrl.text) {
                      return strings.passwordsMismatch;
                    }
                    return null;
                  },
                ),
                SizedBox(height: tokens.space24),
                ElevatedButton(
                  key: const ValueKey<String>('register-submit-btn'),
                  onPressed: isLoading ? null : _submit,
                  child: isLoading
                      ? const ShaabyatiLoader(size: 0.48, color: Colors.black)
                      : Text(strings.createMerchantAccount),
                ),
                SizedBox(height: tokens.space16),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      strings.alreadyHaveAccount,
                      style: TextStyle(fontSize: 13.5, color: tokens.textMuted),
                    ),
                    TextButton(
                      onPressed: () => context.pop(),
                      child: Text(strings.signInButton),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
