import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../providers/driver_auth_provider.dart';

class OtpVerifyScreen extends ConsumerStatefulWidget {
  const OtpVerifyScreen({super.key, required this.phone});

  final String phone;

  @override
  ConsumerState<OtpVerifyScreen> createState() => _OtpVerifyScreenState();
}

class _OtpVerifyScreenState extends ConsumerState<OtpVerifyScreen> {
  final _otpCtrl = TextEditingController();
  bool _verifying = false;
  String? _error;

  @override
  void dispose() {
    _otpCtrl.dispose();
    super.dispose();
  }

  Future<void> _verify(AppStrings strings) async {
    final code = _otpCtrl.text.trim();
    if (code.length != 6) {
      setState(
        () => _error = strings.isAr
            ? 'أدخل رمز التحقق المكون من 6 أرقام'
            : 'Enter the 6-digit verification code',
      );
      return;
    }

    setState(() {
      _verifying = true;
      _error = null;
    });

    final ok = await ref
        .read(driverAuthProvider.notifier)
        .verifyOtp(widget.phone, code);

    if (!mounted) return;
    if (!ok) {
      setState(() {
        _verifying = false;
        _error = ref.read(driverAuthProvider).errorMessage;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.verifyOtpTitle)),
      body: SafeArea(
        child: Padding(
          padding: EdgeInsets.all(tokens.space24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                widget.phone,
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: tokens.brandAccentText,
                ),
              ),
              SizedBox(height: tokens.space16),
              TextField(
                controller: _otpCtrl,
                keyboardType: TextInputType.number,
                maxLength: 6,
                decoration: InputDecoration(
                  labelText: strings.otpCodeLabel,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                  ),
                ),
              ),
              if (_error != null) ...[
                SizedBox(height: tokens.space8),
                Text(
                  _error!,
                  style: const TextStyle(color: AppColors.error, fontSize: 13),
                ),
              ],
              const Spacer(),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _verifying ? null : () => _verify(strings),
                  child: _verifying
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(strings.verifyBtn),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
