import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../auth/providers/auth_provider.dart';

class AccountSettingsScreen extends ConsumerStatefulWidget {
  const AccountSettingsScreen({super.key});

  @override
  ConsumerState<AccountSettingsScreen> createState() =>
      _AccountSettingsScreenState();
}

class _AccountSettingsScreenState extends ConsumerState<AccountSettingsScreen> {
  late final TextEditingController _firstNameCtrl;
  late final TextEditingController _lastNameCtrl;
  late final TextEditingController _emailCtrl;
  late final TextEditingController _phoneCtrl;
  final _currentPasswordCtrl = TextEditingController();
  final _newPasswordCtrl = TextEditingController();
  final _confirmPasswordCtrl = TextEditingController();

  bool _ordersPush = true;
  bool _negotiationsPush = true;
  bool _disputesPush = true;
  bool _lowStockPush = true;
  bool _savingProfile = false;
  bool _savingPassword = false;

  @override
  void initState() {
    super.initState();
    final user = ref.read(authProvider).user;
    _firstNameCtrl = TextEditingController(text: user?.firstName ?? '');
    _lastNameCtrl = TextEditingController(text: user?.lastName ?? '');
    _emailCtrl = TextEditingController(text: user?.email ?? '');
    _phoneCtrl = TextEditingController(text: user?.phone ?? '');
  }

  @override
  void dispose() {
    _firstNameCtrl.dispose();
    _lastNameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _currentPasswordCtrl.dispose();
    _newPasswordCtrl.dispose();
    _confirmPasswordCtrl.dispose();
    super.dispose();
  }

  Future<void> _saveProfile(AppStrings strings) async {
    setState(() => _savingProfile = true);
    try {
      await ref.read(dioProvider).patch(
        ApiEndpoints.me,
        data: {
          'first_name': _firstNameCtrl.text.trim(),
          'last_name': _lastNameCtrl.text.trim(),
          if (_emailCtrl.text.trim().isNotEmpty) 'email': _emailCtrl.text.trim(),
          if (_phoneCtrl.text.trim().isNotEmpty) 'phone': _phoneCtrl.text.trim(),
          if (_currentPasswordCtrl.text.isNotEmpty)
            'current_password': _currentPasswordCtrl.text,
          'preferences': {
            'orders_push': _ordersPush,
            'negotiations_push': _negotiationsPush,
            'disputes_push': _disputesPush,
            'low_stock_push': _lowStockPush,
          },
        },
      );
      await ref.read(authProvider.notifier).checkAuth();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              strings.isAr
                  ? 'تم تحديث بيانات الحساب'
                  : 'Account settings saved',
            ),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.error,
            content: Text(e.toString()),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _savingProfile = false);
    }
  }

  Future<void> _savePassword(AppStrings strings) async {
    setState(() => _savingPassword = true);
    try {
      await ref.read(dioProvider).patch(
        ApiEndpoints.me,
        data: {
          'current_password': _currentPasswordCtrl.text,
          'new_password': _newPasswordCtrl.text,
          'new_password_confirmation': _confirmPasswordCtrl.text,
        },
      );
      _currentPasswordCtrl.clear();
      _newPasswordCtrl.clear();
      _confirmPasswordCtrl.clear();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              strings.isAr
                  ? 'تم تغيير كلمة المرور بنجاح'
                  : 'Password updated successfully',
            ),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.error,
            content: Text(e.toString()),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _savingPassword = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.accountSecurityTitle)),
      body: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          _SettingsCard(
            title: isAr ? 'البيانات الشخصية' : 'Personal Information',
            child: Column(
              children: [
                TextField(
                  controller: _firstNameCtrl,
                  decoration: InputDecoration(
                    labelText: isAr ? 'الاسم الأول' : 'First Name',
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _lastNameCtrl,
                  decoration: InputDecoration(
                    labelText: isAr ? 'اسم العائلة' : 'Last Name',
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration: InputDecoration(
                    labelText: isAr ? 'البريد الإلكتروني' : 'Email',
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    labelText: isAr ? 'رقم الهاتف' : 'Phone',
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed:
                        _savingProfile ? null : () => _saveProfile(strings),
                    child: _savingProfile
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(strings.saveChangesBtn),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
          _SettingsCard(
            title: strings.notifPrefsTitle,
            child: Column(
              children: [
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(isAr ? 'تنبيهات الطلبات' : 'Order Alerts'),
                  value: _ordersPush,
                  onChanged: (v) => setState(() => _ordersPush = v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                    isAr ? 'تنبيهات المفاوضات والرسائل' : 'Negotiations & Chat',
                  ),
                  value: _negotiationsPush,
                  onChanged: (v) => setState(() => _negotiationsPush = v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(isAr ? 'تنبيهات النزاعات' : 'Refund Disputes'),
                  value: _disputesPush,
                  onChanged: (v) => setState(() => _disputesPush = v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(isAr ? 'تنبيهات انخفاض المخزون' : 'Low Stock'),
                  value: _lowStockPush,
                  onChanged: (v) => setState(() => _lowStockPush = v),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
          _SettingsCard(
            title: strings.changePasswordTitle,
            child: Column(
              children: [
                TextField(
                  controller: _currentPasswordCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    labelText: strings.currentPasswordLabel,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _newPasswordCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    labelText: strings.newPasswordLabel,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _confirmPasswordCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    labelText: strings.confirmPasswordLabel,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton(
                    onPressed:
                        _savingPassword ? null : () => _savePassword(strings),
                    child: Text(strings.changePasswordTitle),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: tokens.space16),
          Center(
            child: Text(
              'Shaabyati Merchant',
              style: TextStyle(fontSize: 12, color: tokens.textMuted),
            ),
          ),
        ],
      ),
    );
  }
}

class _SettingsCard extends StatelessWidget {
  const _SettingsCard({required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Container(
      padding: EdgeInsets.all(tokens.space16),
      decoration: BoxDecoration(
        color: tokens.surfaceElevated,
        borderRadius: BorderRadius.circular(tokens.radiusLg),
        border: Border.all(color: tokens.borderSubtle),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: tokens.textPrimary,
            ),
          ),
          const SizedBox(height: 12),
          child,
        ],
      ),
    );
  }
}
