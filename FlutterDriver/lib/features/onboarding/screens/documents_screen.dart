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

class DocumentsScreen extends ConsumerStatefulWidget {
  const DocumentsScreen({super.key});

  @override
  ConsumerState<DocumentsScreen> createState() => _DocumentsScreenState();
}

class _DocumentsScreenState extends ConsumerState<DocumentsScreen> {
  final _picker = ImagePicker();
  String? _idFront;
  String? _idBack;
  String? _licFront;
  String? _licBack;
  bool _uploading = false;

  Future<void> _pick(ValueChanged<String> onPicked) async {
    final picked =
        await _picker.pickImage(source: ImageSource.gallery, imageQuality: 85);
    if (picked != null) setState(() => onPicked(picked.path));
  }

  Future<void> _upload(AppStrings strings) async {
    if (_idFront == null &&
        _idBack == null &&
        _licFront == null &&
        _licBack == null) {
      return;
    }

    setState(() => _uploading = true);
    try {
      final profile =
          await ref.read(onboardingRepositoryProvider).uploadDocuments(
                nationalIdFrontPath: _idFront,
                nationalIdBackPath: _idBack,
                licenseFrontPath: _licFront,
                licenseBackPath: _licBack,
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
      if (mounted) setState(() => _uploading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final driver = ref.watch(driverAuthProvider).driver;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.documentsTitle)),
      body: ListView(
        padding: EdgeInsets.all(tokens.space16),
        children: [
          _DocSlot(
            label: strings.idFrontLabel,
            alreadyUploaded: driver?.hasNationalIdFront == true,
            localPath: _idFront,
            onTap: () => _pick((p) => _idFront = p),
          ),
          SizedBox(height: tokens.space12),
          _DocSlot(
            label: strings.idBackLabel,
            alreadyUploaded: driver?.hasNationalIdBack == true,
            localPath: _idBack,
            onTap: () => _pick((p) => _idBack = p),
          ),
          SizedBox(height: tokens.space12),
          _DocSlot(
            label: strings.licenseFrontLabel,
            alreadyUploaded: driver?.hasLicenseFront == true,
            localPath: _licFront,
            onTap: () => _pick((p) => _licFront = p),
          ),
          SizedBox(height: tokens.space12),
          _DocSlot(
            label: strings.licenseBackLabel,
            alreadyUploaded: driver?.hasLicenseBack == true,
            localPath: _licBack,
            onTap: () => _pick((p) => _licBack = p),
          ),
          SizedBox(height: tokens.space24),
          SizedBox(
            width: double.infinity,
            child: FilledButton(
              onPressed: _uploading ? null : () => _upload(strings),
              child: _uploading
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(strings.uploadDocumentsBtn),
            ),
          ),
        ],
      ),
    );
  }
}

class _DocSlot extends StatelessWidget {
  const _DocSlot({
    required this.label,
    required this.alreadyUploaded,
    this.localPath,
    required this.onTap,
  });

  final String label;
  final bool alreadyUploaded;
  final String? localPath;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(tokens.radiusLg),
      child: Container(
        padding: EdgeInsets.all(tokens.space16),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(tokens.radiusLg),
          border: Border.all(
            color: (localPath != null || alreadyUploaded)
                ? AppColors.success
                : tokens.borderSubtle,
          ),
        ),
        child: Row(
          children: [
            if (localPath != null)
              ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: Image.file(
                  File(localPath!),
                  width: 48,
                  height: 48,
                  fit: BoxFit.cover,
                ),
              )
            else
              Icon(
                alreadyUploaded
                    ? Icons.check_circle_rounded
                    : Icons.upload_file_rounded,
                color: alreadyUploaded
                    ? AppColors.success
                    : tokens.brandAccentText,
              ),
            SizedBox(width: tokens.space12),
            Expanded(
              child: Text(
                label,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: tokens.textPrimary,
                ),
              ),
            ),
            const Icon(Icons.chevron_right_rounded),
          ],
        ),
      ),
    );
  }
}
