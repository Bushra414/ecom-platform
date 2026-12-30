import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import '../../../core/config/env_config.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/theme_provider.dart';
import '../../cart/providers/cart_provider.dart';
import '../providers/auth_provider.dart';

class LoginScreen extends ConsumerStatefulWidget {
  final String? redirectTo;
  final String? reason;

  const LoginScreen({
    super.key,
    this.redirectTo,
    this.reason,
  });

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
  void initState() {
    super.initState();
    final draft = ref.read(authFormDraftProvider);
    if (draft.identifier.isNotEmpty) {
      _identifierController.text = draft.identifier;
    }
  }

  @override
  void dispose() {
    _identifierFocus.dispose();
    _passwordFocus.dispose();
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  String _buildRegisterLocation() {
    final params = <String, String>{};
    if (widget.redirectTo != null && widget.redirectTo!.isNotEmpty) {
      params['redirect'] = widget.redirectTo!;
    }
    if (widget.reason != null && widget.reason!.isNotEmpty) {
      params['reason'] = widget.reason!;
    }
    return Uri(
      path: '/register',
      queryParameters: params.isEmpty ? null : params,
    ).toString();
  }

  void _handleBack() {
    ref.read(authProvider.notifier).clearErrors();
    if (context.canPop()) {
      context.pop();
    } else if (ref.read(authProvider).isGuest) {
      context.go('/home');
    }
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

    final success = await ref.read(authProvider.notifier).login(
          _identifierController.text,
          _passwordController.text,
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

  Future<void> _showServerUrlDialog(AppStrings strings) async {
    final currentUrl = ref.read(apiBaseUrlProvider);
    final controller = TextEditingController(text: currentUrl);

    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(strings.serverUrlTitle),
        content: TextField(
          controller: controller,
          textDirection: TextDirection.ltr,
          decoration: const InputDecoration(
            hintText: 'http://192.168.1.9:8000/api/v1',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await ref.read(sharedPreferencesProvider).setApiBaseUrlOverride(null);
              ref.read(apiBaseUrlProvider.notifier).state = EnvConfig.apiBaseUrl;
              if (ctx.mounted) Navigator.pop(ctx);
            },
            child: Text(strings.resetDefault),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(strings.cancel),
          ),
          FilledButton(
            onPressed: () async {
              final next = controller.text.trim();
              await ref.read(sharedPreferencesProvider).setApiBaseUrlOverride(next);
              ref.read(apiBaseUrlProvider.notifier).state =
                  next.isEmpty ? EnvConfig.apiBaseUrl : next;
              if (ctx.mounted) Navigator.pop(ctx);
            },
            child: Text(strings.save),
          ),
        ],
      ),
    );
    controller.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final locale = ref.watch(localeProvider);
    final themeMode = ref.watch(themeModeProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final strings = AppStrings(locale.languageCode == 'ar');
    final isLoading = authState.status == AuthStatus.loading;

    return Scaffold(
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
                    // Top Utility Bar
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            if (context.canPop() || authState.isGuest)
                              IconButton(
                                onPressed: isLoading ? null : _handleBack,
                                icon: const Icon(Icons.arrow_back_rounded),
                                tooltip: MaterialLocalizations.of(context)
                                    .backButtonTooltip,
                              ),
                            IconButton(
                              onPressed: () => ref.read(themeModeProvider.notifier).toggleTheme(),
                              icon: Icon(
                                themeMode == ThemeMode.dark
                                    ? Icons.light_mode_outlined
                                    : Icons.dark_mode_outlined,
                              ),
                              tooltip: 'Theme',
                            ),
                            if (kDebugMode)
                              IconButton(
                                onPressed: () => _showServerUrlDialog(strings),
                                icon: const Icon(Icons.dns_outlined, size: 20),
                                tooltip: strings.serverUrlTitle,
                              ),
                          ],
                        ),
                        OutlinedButton.icon(
                          onPressed: () => ref.read(localeProvider.notifier).toggleLocale(),
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                            side: BorderSide(
                              color: isDark ? AppColors.borderDark : AppColors.borderLight,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(20),
                            ),
                          ),
                          icon: const Icon(Icons.language, size: 16, color: AppColors.accent),
                          label: Text(
                            strings.languageLabel,
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                          ),
                        ),
                      ],
                    ),

                    const SizedBox(height: 24),

                    // Brand Mark & Header
                    Center(
                      child: Container(
                        width: 76,
                        height: 76,
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.surfaceDark : AppColors.surfaceLight,
                          borderRadius: BorderRadius.circular(22),
                          border: Border.all(
                            color: AppColors.accent.withValues(alpha: 0.45),
                            width: 1.5,
                          ),
                        ),
                        child: SvgPicture.asset('assets/images/shaabyati-mark.svg'),
                      ),
                    ),
                    const SizedBox(height: 20),
                    Text(
                      strings.appTitle,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                            fontWeight: FontWeight.bold,
                            color: isDark ? AppColors.accent : AppColors.accentTextLight,
                          ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      strings.loginTitle,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.titleLarge?.copyWith(
                            fontWeight: FontWeight.bold,
                          ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      strings.loginSubtitle,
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

                    // General Error Banner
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

                    // Identifier (Email or Phone)
                    TextFormField(
                      controller: _identifierController,
                      focusNode: _identifierFocus,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.username],
                      textDirection: TextDirection.ltr,
                      onFieldSubmitted: (_) => _passwordFocus.requestFocus(),
                      onChanged: (val) {
                        ref.read(authProvider.notifier).clearErrors();
                        ref.read(authFormDraftProvider.notifier).state =
                            ref.read(authFormDraftProvider).copyWith(identifier: val);
                      },
                      decoration: InputDecoration(
                        labelText: strings.identifierLabel,
                        hintText: strings.identifierHint,
                        prefixIcon: const Icon(Icons.person_outline),
                        errorText: authState.fieldErrors['identifier'] ??
                            authState.fieldErrors['email'] ??
                            authState.fieldErrors['phone'],
                      ),
                      validator: (val) {
                        if (val == null || val.trim().isEmpty) {
                          return strings.identifierRequired;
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
                      textInputAction: TextInputAction.done,
                      autofillHints: const [AutofillHints.password],
                      textDirection: TextDirection.ltr,
                      onChanged: (_) {
                        ref.read(authProvider.notifier).clearErrors();
                      },
                      onFieldSubmitted: (_) => _submit(),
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
                        if (val == null || val.isEmpty) {
                          return strings.passwordRequired;
                        }
                        return null;
                      },
                    ),

                    const SizedBox(height: 8),

                    Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: TextButton(
                        onPressed: isLoading
                            ? null
                            : () => context.push('/forgot-password'),
                        child: Text(
                          strings.isAr ? 'نسيت كلمة المرور؟' : 'Forgot password?',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                      ),
                    ),

                    const SizedBox(height: 12),

                    // Primary Sign In CTA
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
                          : Text(strings.signInButton),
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

                    const SizedBox(height: 20),

                    // Navigate to Register
                    Wrap(
                      alignment: WrapAlignment.center,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text(strings.noAccount),
                        TextButton(
                          onPressed: isLoading
                              ? null
                              : () {
                                  ref.read(authProvider.notifier).clearErrors();
                                  ref.read(authFormDraftProvider.notifier).state =
                                      ref.read(authFormDraftProvider).copyWith(
                                            identifier: _identifierController.text.trim(),
                                          );
                                  context.pushReplacement(_buildRegisterLocation());
                                },
                          child: Text(
                            strings.createAccountLink,
                            style: const TextStyle(fontWeight: FontWeight.bold),
                          ),
                        ),
                      ],
                    ),

                    const SizedBox(height: 8),

                    // Guest Browsing Entry
                    TextButton.icon(
                      onPressed: isLoading
                          ? null
                          : () {
                              ref.read(authProvider.notifier).continueAsGuest();
                              context.go('/home');
                            },
                      icon: const Icon(Icons.explore_outlined, size: 18),
                      label: Text(strings.continueAsGuest),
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
