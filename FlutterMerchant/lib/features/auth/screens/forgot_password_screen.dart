import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  ConsumerState<ForgotPasswordScreen> createState() =>
      _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _identifierCtrl = TextEditingController();
  final _codeCtrl = TextEditingController();
  final _newPassCtrl = TextEditingController();
  int _step = 0; // 0 = request code, 1 = verify code, 2 = reset password
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _codeCtrl.dispose();
    _newPassCtrl.dispose();
    super.dispose();
  }

  Future<void> _sendCode(bool isAr) async {
    if (_identifierCtrl.text.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(dioProvider).post(
        ApiEndpoints.forgotPassword,
        data: {'identifier': _identifierCtrl.text.trim()},
      );
      if (!mounted) return;
      setState(() => _step = 1);
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error = ApiException.fromDioException(e, isArabic: isAr).message,
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verifyCode(bool isAr) async {
    if (_codeCtrl.text.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(dioProvider).post(
        ApiEndpoints.verifyResetCode,
        data: {
          'identifier': _identifierCtrl.text.trim(),
          'code': _codeCtrl.text.trim(),
        },
      );
      if (!mounted) return;
      setState(() => _step = 2);
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error = ApiException.fromDioException(e, isArabic: isAr).message,
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _resetPassword(AppStrings strings) async {
    if (_newPassCtrl.text.length < 8) {
      setState(() => _error = strings.passwordMin8);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(dioProvider).post(
        ApiEndpoints.resetPassword,
        data: {
          'identifier': _identifierCtrl.text.trim(),
          'code': _codeCtrl.text.trim(),
          'password': _newPassCtrl.text,
          'password_confirmation': _newPassCtrl.text,
        },
      );
      if (!mounted) return;
      ShaabyatiToast.show(context, message: strings.passwordResetSuccess);
      context.pop();
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error =
            ApiException.fromDioException(e, isArabic: strings.isAr).message,
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.resetPasswordTitle)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(tokens.space24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null) ...[
                Container(
                  padding: EdgeInsets.all(tokens.space12),
                  decoration: BoxDecoration(
                    color: tokens.statusError.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                  ),
                  child: Text(
                    _error!,
                    style: TextStyle(color: tokens.statusError, fontSize: 13),
                  ),
                ),
                SizedBox(height: tokens.space16),
              ],
              TextField(
                controller: _identifierCtrl,
                enabled: _step == 0 && !_busy,
                decoration: InputDecoration(
                  labelText: strings.identifierLabel,
                  prefixIcon: const Icon(Icons.person_outline_rounded),
                ),
              ),
              if (_step >= 1) ...[
                SizedBox(height: tokens.space16),
                TextField(
                  controller: _codeCtrl,
                  enabled: _step == 1 && !_busy,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: strings.resetCodeLabel,
                    prefixIcon: const Icon(Icons.pin_outlined),
                  ),
                ),
              ],
              if (_step == 2) ...[
                SizedBox(height: tokens.space16),
                TextField(
                  controller: _newPassCtrl,
                  obscureText: true,
                  enabled: !_busy,
                  decoration: InputDecoration(
                    labelText: strings.newPasswordLabel,
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                  ),
                ),
              ],
              SizedBox(height: tokens.space24),
              ElevatedButton(
                onPressed: _busy
                    ? null
                    : () {
                        if (_step == 0) {
                          _sendCode(isAr);
                        } else if (_step == 1) {
                          _verifyCode(isAr);
                        } else {
                          _resetPassword(strings);
                        }
                      },
                child: _busy
                    ? const ShaabyatiLoader(size: 0.48, color: Colors.black)
                    : Text(
                        _step == 0
                            ? strings.sendResetCode
                            : (_step == 1
                                ? strings.verifyCodeButton
                                : strings.updatePasswordButton),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
