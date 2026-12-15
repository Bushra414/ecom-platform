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
import '../../merchant/providers/merchant_context_provider.dart';

class BusinessFormScreen extends ConsumerStatefulWidget {
  const BusinessFormScreen({super.key});

  @override
  ConsumerState<BusinessFormScreen> createState() => _BusinessFormScreenState();
}

class _BusinessFormScreenState extends ConsumerState<BusinessFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _displayNameCtrl;
  late final TextEditingController _legalNameCtrl;
  late final TextEditingController _descCtrl;
  String _businessType = 'retail';
  bool _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    final biz = ref.read(merchantContextProvider).activeBusiness;
    _displayNameCtrl = TextEditingController(text: biz?.displayName ?? '');
    _legalNameCtrl = TextEditingController(text: biz?.legalName ?? '');
    _descCtrl = TextEditingController(text: biz?.description ?? '');
    if (biz != null) {
      _businessType = biz.businessType;
    }
  }

  @override
  void dispose() {
    _displayNameCtrl.dispose();
    _legalNameCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _save(AppStrings strings) async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _error = null;
    });

    final dio = ref.read(dioProvider);
    final biz = ref.read(merchantContextProvider).activeBusiness;
    final payload = {
      'display_name': _displayNameCtrl.text.trim(),
      if (_legalNameCtrl.text.trim().isNotEmpty)
        'legal_name': _legalNameCtrl.text.trim(),
      'business_type': _businessType,
      if (_descCtrl.text.trim().isNotEmpty)
        'description': _descCtrl.text.trim(),
    };

    try {
      if (biz == null) {
        await dio.post(ApiEndpoints.merchantBusinesses, data: payload);
      } else {
        await dio.patch(ApiEndpoints.merchantBusiness(biz.id), data: payload);
      }

      await ref.read(merchantContextProvider.notifier).load();
      if (!mounted) return;
      ShaabyatiToast.show(context, message: strings.businessSavedMsg);
      context.pop();
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error =
            ApiException.fromDioException(e, isArabic: strings.isAr).message,
      );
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
      appBar: AppBar(title: Text(strings.businessProfileTitle)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(tokens.space24),
          child: Form(
            key: _formKey,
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
                      style: TextStyle(color: tokens.statusError),
                    ),
                  ),
                  SizedBox(height: tokens.space16),
                ],
                TextFormField(
                  key: const ValueKey<String>('biz-display-name-field'),
                  controller: _displayNameCtrl,
                  decoration: InputDecoration(labelText: strings.displayNameLabel),
                  validator: (v) => (v == null || v.trim().length < 2)
                      ? strings.fieldRequired
                      : null,
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  controller: _legalNameCtrl,
                  decoration: InputDecoration(labelText: strings.legalNameLabel),
                ),
                SizedBox(height: tokens.space16),
                DropdownButtonFormField<String>(
                  initialValue: _businessType,
                  decoration: InputDecoration(labelText: strings.businessTypeLabel),
                  items: [
                    DropdownMenuItem(value: 'retail', child: Text(strings.retailLabel)),
                    DropdownMenuItem(value: 'wholesale', child: Text(strings.wholesaleLabel)),
                    DropdownMenuItem(value: 'both', child: Text(strings.bothLabel)),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _businessType = v);
                  },
                ),
                SizedBox(height: tokens.space16),
                TextFormField(
                  controller: _descCtrl,
                  maxLines: 3,
                  decoration: InputDecoration(labelText: strings.descriptionLabel),
                ),
                SizedBox(height: tokens.space24),
                ElevatedButton(
                  key: const ValueKey<String>('biz-save-btn'),
                  onPressed: _saving ? null : () => _save(strings),
                  child: _saving
                      ? const ShaabyatiLoader(size: 0.48, color: Colors.black)
                      : Text(strings.saveButton),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
