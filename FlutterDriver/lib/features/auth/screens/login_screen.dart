import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/server_url_dialog.dart';
import '../providers/driver_auth_provider.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _phoneCtrl = TextEditingController();
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _phoneCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit(AppStrings strings) async {
    final phone = _phoneCtrl.text.trim();
    if (phone.length < 8) {
      setState(
        () => _error = strings.isAr
            ? 'أدخل رقم هاتف صحيح'
            : 'Enter a valid phone number',
      );
      return;
    }

    setState(() {
      _sending = true;
      _error = null;
    });

    final normalized =
        await ref.read(driverAuthProvider.notifier).sendOtp(phone);
    if (!mounted) return;
    setState(() => _sending = false);

    if (normalized != null) {
      context.push('/verify-otp', extra: normalized);
    } else {
      setState(() {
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
      appBar: AppBar(
        actions: [
          IconButton(
            tooltip: strings.serverUrlLabel,
            icon: const Icon(Icons.dns_outlined),
            onPressed: () =>
                showServerUrlDialog(context: context, ref: ref, strings: strings),
          ),
          TextButton(
            onPressed: () =>
                ref.read(localeProvider.notifier).setLocale(isAr ? 'en' : 'ar'),
            child: Text(isAr ? 'EN' : 'العربية'),
          ),
        ],
      ),
      body: SafeArea(
        child: Padding(
          padding: EdgeInsets.all(tokens.space24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  color: AppColors.accent,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(
                  Icons.local_shipping_rounded,
                  size: 30,
                  color: AppColors.primary,
                ),
              ),
              SizedBox(height: tokens.space24),
              Text(
                strings.loginTitle,
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  color: tokens.textPrimary,
                ),
              ),
              SizedBox(height: tokens.space8),
              Text(
                strings.loginSubtitle,
                style: TextStyle(
                  fontSize: 14,
                  color: tokens.textSecondary,
                ),
              ),
              SizedBox(height: tokens.space24),
              TextField(
                controller: _phoneCtrl,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: strings.phoneLabel,
                  hintText: '010XXXXXXXX',
                  prefixIcon: const Icon(Icons.phone_android_rounded),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(tokens.radiusMd),
                  ),
                ),
              ),
              if (_error != null) ...[
                SizedBox(height: tokens.space12),
                Text(
                  _error!,
                  style: const TextStyle(color: AppColors.error, fontSize: 13),
                ),
              ],
              const Spacer(),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _sending ? null : () => _submit(strings),
                  child: _sending
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(strings.sendOtpBtn),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
