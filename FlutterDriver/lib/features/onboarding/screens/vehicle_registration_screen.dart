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

class VehicleRegistrationScreen extends ConsumerStatefulWidget {
  const VehicleRegistrationScreen({super.key});

  @override
  ConsumerState<VehicleRegistrationScreen> createState() =>
      _VehicleRegistrationScreenState();
}

class _VehicleRegistrationScreenState
    extends ConsumerState<VehicleRegistrationScreen> {
  int? _selectedTypeId;
  final _plateCtrl = TextEditingController();
  final _makeCtrl = TextEditingController();
  final _modelCtrl = TextEditingController();
  final _yearCtrl = TextEditingController();
  final _colorCtrl = TextEditingController();
  String? _regDocPath;
  String? _photoPath;
  bool _submitting = false;

  @override
  void dispose() {
    _plateCtrl.dispose();
    _makeCtrl.dispose();
    _modelCtrl.dispose();
    _yearCtrl.dispose();
    _colorCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit(AppStrings strings) async {
    if (_selectedTypeId == null ||
        _plateCtrl.text.trim().isEmpty ||
        _makeCtrl.text.trim().isEmpty ||
        _modelCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: AppColors.error,
          content: Text(
            strings.isAr
                ? 'يرجى استكمال بيانات المركبة المطلوبة'
                : 'Please complete required vehicle fields',
          ),
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final profile =
          await ref.read(onboardingRepositoryProvider).registerVehicle(
                vehicleTypeId: _selectedTypeId!,
                plateNumber: _plateCtrl.text,
                make: _makeCtrl.text,
                model: _modelCtrl.text,
                year: int.tryParse(_yearCtrl.text.trim()),
                color: _colorCtrl.text,
                registrationDocPath: _regDocPath,
                vehiclePhotoPath: _photoPath,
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
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final asyncTypes = ref.watch(vehicleTypesProvider);

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.vehicleTitle)),
      body: asyncTypes.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: OutlinedButton(
            onPressed: () => ref.invalidate(vehicleTypesProvider),
            child: Text(strings.retry),
          ),
        ),
        data: (types) {
          if (types.isEmpty) {
            return Center(
              child: Padding(
                padding: EdgeInsets.all(tokens.space24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      isAr
                          ? 'لا توجد أنواع مركبات متاحة حالياً'
                          : 'No vehicle types available right now',
                      textAlign: TextAlign.center,
                    ),
                    SizedBox(height: tokens.space12),
                    OutlinedButton(
                      onPressed: () => ref.invalidate(vehicleTypesProvider),
                      child: Text(strings.retry),
                    ),
                  ],
                ),
              ),
            );
          }

          final selectedId = types.any((t) => t.id == _selectedTypeId)
              ? _selectedTypeId
              : null;

          return ListView(
            padding: EdgeInsets.all(tokens.space16),
            children: [
              DropdownButtonFormField<int>(
                initialValue: selectedId,
                isExpanded: true,
                decoration: InputDecoration(
                  labelText: strings.vehicleTypeLabel,
                  border: const OutlineInputBorder(),
                ),
                items: types
                    .map(
                      (t) => DropdownMenuItem<int>(
                        value: t.id,
                        child: Text(
                          '${t.localizedName(isAr)} (${t.maxWeightKg.toStringAsFixed(0)} kg)',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => _selectedTypeId = v),
              ),
              SizedBox(height: tokens.space12),
              TextField(
                controller: _plateCtrl,
                decoration: InputDecoration(
                  labelText: strings.plateNumberLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              SizedBox(height: tokens.space12),
              TextField(
                controller: _makeCtrl,
                decoration: InputDecoration(
                  labelText: strings.makeLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              SizedBox(height: tokens.space12),
              TextField(
                controller: _modelCtrl,
                decoration: InputDecoration(
                  labelText: strings.modelLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              SizedBox(height: tokens.space12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _yearCtrl,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: strings.yearLabel,
                        border: const OutlineInputBorder(),
                      ),
                    ),
                  ),
                  SizedBox(width: tokens.space12),
                  Expanded(
                    child: TextField(
                      controller: _colorCtrl,
                      decoration: InputDecoration(
                        labelText: strings.colorLabel,
                        border: const OutlineInputBorder(),
                      ),
                    ),
                  ),
                ],
              ),
              SizedBox(height: tokens.space12),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final f = await ImagePicker()
                            .pickImage(source: ImageSource.gallery);
                        if (f != null) setState(() => _regDocPath = f.path);
                      },
                      icon: const Icon(Icons.description_outlined),
                      label: Text(
                        _regDocPath != null
                            ? (isAr ? 'تم اختيار الرخصة' : 'Reg Selected')
                            : (isAr ? 'رخصة المركبة' : 'Reg Doc'),
                      ),
                    ),
                  ),
                  SizedBox(width: tokens.space8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final f = await ImagePicker()
                            .pickImage(source: ImageSource.gallery);
                        if (f != null) setState(() => _photoPath = f.path);
                      },
                      icon: const Icon(Icons.directions_car_outlined),
                      label: Text(
                        _photoPath != null
                            ? (isAr ? 'تم اختيار الصورة' : 'Photo Selected')
                            : (isAr ? 'صورة المركبة' : 'Vehicle Photo'),
                      ),
                    ),
                  ),
                ],
              ),
              SizedBox(height: tokens.space24),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _submitting ? null : () => _submit(strings),
                  child: _submitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(strings.registerVehicleBtn),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
