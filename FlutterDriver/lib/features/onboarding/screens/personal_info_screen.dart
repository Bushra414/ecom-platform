import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../auth/providers/driver_auth_provider.dart';
import '../providers/onboarding_provider.dart';

class PersonalInfoScreen extends ConsumerStatefulWidget {
  const PersonalInfoScreen({super.key});

  @override
  ConsumerState<PersonalInfoScreen> createState() => _PersonalInfoScreenState();
}

class _PersonalInfoScreenState extends ConsumerState<PersonalInfoScreen> {
  final _nameArCtrl = TextEditingController();
  final _nameEnCtrl = TextEditingController();
  final _nationalIdCtrl = TextEditingController();
  final _licenseCtrl = TextEditingController();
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
      _emailCtrl.text = d.email ?? '';
    }
  }

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _nationalIdCtrl.dispose();
    _licenseCtrl.dispose();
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
                email: _emailCtrl.text,
                photoPath: _photoPath,
              );
      ref.read(driverAuthProvider.notifier).setDriverProfile(profile);
      ref.invalidate(driverOnboardingProvider);
      if (mounted) context.pop();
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

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.personalInfoTitle)),
      body: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          Center(
            child: GestureDetector(
              onTap: _pickPhoto,
              child: CircleAvatar(
                radius: 40,
                backgroundColor: tokens.brandAccentSoft,
                backgroundImage:
                    _photoPath != null ? FileImage(File(_photoPath!)) : null,
                child: _photoPath == null
                    ? Icon(
                        Icons.add_a_photo_outlined,
                        color: tokens.brandAccentText,
                      )
                    : null,
              ),
            ),
          ),
          SizedBox(height: tokens.space16),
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
            controller: _emailCtrl,
            keyboardType: TextInputType.emailAddress,
            decoration: InputDecoration(
              labelText: strings.emailLabel,
              border: const OutlineInputBorder(),
            ),
          ),
          SizedBox(height: tokens.space24),
          SizedBox(
            width: double.infinity,
            child: FilledButton(
              onPressed: _saving ? null : () => _save(strings),
              child: _saving
                  ? const SizedBox(
                      width: 20,
                      height: 20,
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
