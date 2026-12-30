import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../dispatch/providers/dispatch_provider.dart';
import '../../onboarding/providers/onboarding_provider.dart';
import '../providers/driver_auth_provider.dart';

class EditProfileScreen extends ConsumerStatefulWidget {
  const EditProfileScreen({super.key});

  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  final _nameArCtrl = TextEditingController();
  final _nameEnCtrl = TextEditingController();
  final _nationalIdCtrl = TextEditingController();
  final _licenseCtrl = TextEditingController();
  final _licenseExpiryCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  String? _photoPath;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    final d = ref.read(driverAuthProvider).driver;
    if (d != null) {
      _nameArCtrl.text = d.nameAr;
      _nameEnCtrl.text = d.nameEn ?? '';
      _nationalIdCtrl.text = d.nationalId;
      _licenseCtrl.text = d.licenseNumber;
      _licenseExpiryCtrl.text = d.licenseExpiry ?? '';
      _emailCtrl.text = d.email ?? '';
    }
  }

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _nationalIdCtrl.dispose();
    _licenseCtrl.dispose();
    _licenseExpiryCtrl.dispose();
    _emailCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    final file = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      imageQuality: 80,
    );
    if (file != null) setState(() => _photoPath = file.path);
  }

  Future<void> _pickLicenseExpiry() async {
    final now = DateTime.now();
    final parsed = DateTime.tryParse(_licenseExpiryCtrl.text.trim());
    final picked = await showDatePicker(
      context: context,
      initialDate: parsed ?? now.add(const Duration(days: 365)),
      firstDate: now.subtract(const Duration(days: 365)),
      lastDate: now.add(const Duration(days: 3650)),
    );
    if (picked != null) {
      final y = picked.year.toString().padLeft(4, '0');
      final m = picked.month.toString().padLeft(2, '0');
      final d = picked.day.toString().padLeft(2, '0');
      _licenseExpiryCtrl.text = '$y-$m-$d';
    }
  }

  Future<void> _save(AppStrings strings) async {
    if (_nameArCtrl.text.trim().isEmpty ||
        _nationalIdCtrl.text.trim().isEmpty ||
        _licenseCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: AppColors.error,
          content: Text(
            strings.isAr
                ? 'يرجى استكمال الحقول المطلوبة'
                : 'Please complete all required fields',
          ),
        ),
      );
      return;
    }

    setState(() => _saving = true);
    try {
      final profile =
          await ref.read(onboardingRepositoryProvider).savePersonalInfo(
                nameAr: _nameArCtrl.text,
                nameEn: _nameEnCtrl.text,
                nationalId: _nationalIdCtrl.text,
                licenseNumber: _licenseCtrl.text,
                licenseExpiry: _licenseExpiryCtrl.text,
                email: _emailCtrl.text,
                photoPath: _photoPath,
              );
      ref.read(driverAuthProvider.notifier).setDriverProfile(profile);
      ref.invalidate(driverDashboardProvider);
      ref.invalidate(driverOnboardingProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.success,
            content: Text(strings.profileSavedMessage),
          ),
        );
        context.pop();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: AppColors.error, content: Text('$e')),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final driver = ref.watch(driverAuthProvider).driver;
    final photoUrl = driver?.photoUrl;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.editProfileTitle)),
      body: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          Center(
            child: GestureDetector(
              onTap: _pickPhoto,
              child: Stack(
                children: [
                  CircleAvatar(
                    radius: 44,
                    backgroundColor: tokens.surfaceElevated,
                    backgroundImage: _photoPath != null
                        ? FileImage(File(_photoPath!))
                        : (photoUrl != null && photoUrl.isNotEmpty
                            ? NetworkImage(photoUrl) as ImageProvider
                            : null),
                    child: (_photoPath == null &&
                            (photoUrl == null || photoUrl.isEmpty))
                        ? Icon(
                            Icons.person_rounded,
                            size: 40,
                            color: tokens.textMuted,
                          )
                        : null,
                  ),
                  Positioned(
                    bottom: 0,
                    right: 0,
                    child: Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: tokens.brandAccent,
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: tokens.surfaceCanvas,
                          width: 2,
                        ),
                      ),
                      child: const Icon(
                        Icons.camera_alt_rounded,
                        size: 16,
                        color: AppColors.primary,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          SizedBox(height: tokens.space16),
          if (driver != null && driver.phone.isNotEmpty) ...[
            TextFormField(
              initialValue: driver.phone,
              readOnly: true,
              enabled: false,
              decoration: InputDecoration(
                labelText: strings.phoneLabel,
                prefixIcon: const Icon(Icons.phone_outlined),
                border: const OutlineInputBorder(),
              ),
            ),
            SizedBox(height: tokens.space12),
          ],
          TextField(
            controller: _nameArCtrl,
            decoration: InputDecoration(
              labelText: strings.nameArLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space12),
          TextField(
            controller: _nameEnCtrl,
            decoration: InputDecoration(
              labelText: strings.nameEnLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space12),
          TextField(
            controller: _emailCtrl,
            keyboardType: TextInputType.emailAddress,
            decoration: InputDecoration(
              labelText: strings.emailLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space12),
          TextField(
            controller: _nationalIdCtrl,
            keyboardType: TextInputType.number,
            decoration: InputDecoration(
              labelText: strings.nationalIdLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space12),
          TextField(
            controller: _licenseCtrl,
            decoration: InputDecoration(
              labelText: strings.licenseNumberLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space12),
          TextField(
            controller: _licenseExpiryCtrl,
            readOnly: true,
            onTap: _pickLicenseExpiry,
            decoration: InputDecoration(
              labelText: strings.licenseExpiryLabel,
              suffixIcon: const Icon(Icons.calendar_today_outlined),
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space24),
          SizedBox(
            height: 52,
            child: ElevatedButton(
              onPressed: _saving ? null : () => _save(strings),
              style: ElevatedButton.styleFrom(
                backgroundColor: tokens.brandAccent,
                foregroundColor: AppColors.primary,
              ),
              child: _saving
                  ? const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(strings.save),
            ),
          ),
        ],
      ),
    );
  }
}
