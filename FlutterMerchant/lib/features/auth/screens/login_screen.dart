import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/server_url_dialog.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_pressable.dart';
import '../providers/auth_provider.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();
  final _identifierFocus = FocusNode();
  final _passwordFocus = FocusNode();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _identifierFocus.dispose();
    _passwordFocus.dispose();
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    ref.read(authProvider.notifier).clearErrors();
    final invalid = _formKey.currentState!.validateGranularly();
    if (invalid.isNotEmpty) {
      if (_identifierController.text.trim().isEmpty) {
        _identifierFocus.requestFocus();
      } else {
        _passwordFocus.requestFocus();
      }
      return;
    }

    final ok = await ref.read(authProvider.notifier).login(
          _identifierController.text,
          _passwordController.text,
        );
    if (ok && mounted) {
      TextInput.finishAutofillContext(shouldSave: true);
    }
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
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(tokens.space24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  ShaabyatiPressable(
                    key: const ValueKey<String>('login-server-url-btn'),
                    semanticLabel: strings.serverUrlLabel,
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                    onPressed: () => showServerUrlDialog(
                      context: context,
                      ref: ref,
                      strings: strings,
                    ),
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 8,
                      ),
                      decoration: BoxDecoration(
                        color: tokens.surfaceElevated,
                        borderRadius: BorderRadius.circular(tokens.radiusMd),
                        border: Border.all(color: tokens.borderSubtle),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.dns_outlined,
                            size: 16,
                            color: tokens.textMuted,
                          ),
                          const SizedBox(width: 6),
                          Text(
                            'API',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: tokens.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  ShaabyatiPressable(
                    key: const ValueKey<String>('login-locale-toggle'),
                    semanticLabel: strings.languageLabel,
                    borderRadius: BorderRadius.circular(999),
                    onPressed: () =>
                        ref.read(localeProvider.notifier).toggleLocale(),
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                      decoration: BoxDecoration(
                        color: tokens.surfaceElevated,
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: tokens.borderSubtle),
                      ),
                      child: Text(
                        isAr ? 'English' : 'العربية',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: tokens.brandAccentText,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
              SizedBox(height: tokens.space24),
              Center(
                child: SvgPicture.asset(
                  'assets/images/shaabyati-mark.svg',
                  width: 58,
                  height: 58,
                  excludeFromSemantics: true,
                ),
              ),
              SizedBox(height: tokens.space16),
              Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: tokens.brandAccentSoft,
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: tokens.brandAccent.withValues(alpha: 0.35),
                    ),
                  ),
                  child: Text(
                    strings.merchantBadge,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: tokens.brandAccentText,
                    ),
                  ),
                ),
              ),
              SizedBox(height: tokens.space12),
              Text(
                strings.loginTitle,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space8),
              Text(
                strings.loginSubtitle,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 13.5,
                  color: tokens.textMuted,
                  height: 1.4,
                ),
              ),
              SizedBox(height: tokens.space24),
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
                  child: Row(
                    children: [
                      Icon(
                        Icons.error_outline_rounded,
                        size: 20,
                        color: tokens.statusError,
                      ),
                      SizedBox(width: tokens.space8),
                      Expanded(
                        child: Text(
                          auth.errorMessage!,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: tokens.statusError,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                SizedBox(height: tokens.space16),
              ],
              AutofillGroup(
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      TextFormField(
                        key: const ValueKey<String>('login-identifier-field'),
                        controller: _identifierController,
                        focusNode: _identifierFocus,
                        keyboardType: TextInputType.emailAddress,
                        textInputAction: TextInputAction.next,
                        autofillHints: const [
                          AutofillHints.username,
                          AutofillHints.email,
                          AutofillHints.telephoneNumber,
                        ],
                        decoration: InputDecoration(
                          labelText: strings.identifierLabel,
                          prefixIcon: const Icon(Icons.person_outline_rounded),
                          errorText: auth.fieldErrors['identifier'],
                        ),
                        validator: (val) =>
                            (val == null || val.trim().isEmpty)
                                ? strings.fieldRequired
                                : null,
                      ),
                      SizedBox(height: tokens.space16),
                      TextFormField(
                        key: const ValueKey<String>('login-password-field'),
                        controller: _passwordController,
                        focusNode: _passwordFocus,
                        obscureText: _obscurePassword,
                        textInputAction: TextInputAction.done,
                        autofillHints: const [AutofillHints.password],
                        onFieldSubmitted: (_) => _submit(),
                        decoration: InputDecoration(
                          labelText: strings.passwordLabel,
                          prefixIcon: const Icon(Icons.lock_outline_rounded),
                          errorText: auth.fieldErrors['password'],
                          suffixIcon: IconButton(
                            onPressed: () => setState(
                              () => _obscurePassword = !_obscurePassword,
                            ),
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility_outlined
                                  : Icons.visibility_off_outlined,
                            ),
                          ),
                        ),
                        validator: (val) => (val == null || val.isEmpty)
                            ? strings.fieldRequired
                            : null,
                      ),
                      Align(
                        alignment: AlignmentDirectional.centerEnd,
                        child: TextButton(
                          onPressed: () => context.push('/forgot-password'),
                          child: Text(strings.forgotPassword),
                        ),
                      ),
                      SizedBox(height: tokens.space8),
                      ElevatedButton(
                        key: const ValueKey<String>('login-submit-btn'),
                        onPressed: isLoading ? null : _submit,
                        child: isLoading
                            ? const ShaabyatiLoader(
                                size: 0.48,
                                color: Colors.black,
                              )
                            : Text(strings.signInButton),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: tokens.space24),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(
                    strings.noAccount,
                    style: TextStyle(fontSize: 13.5, color: tokens.textMuted),
                  ),
                  TextButton(
                    key: const ValueKey<String>('login-register-link'),
                    onPressed: () => context.push('/register'),
                    child: Text(
                      strings.createMerchantAccount,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
