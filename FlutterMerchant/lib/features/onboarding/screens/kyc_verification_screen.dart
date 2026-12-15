import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/models/merchant_models.dart';
import '../../merchant/providers/merchant_context_provider.dart';

class _QueuedDoc {
  final String type;
  final XFile file;
  _QueuedDoc({required this.type, required this.file});
}

class KycVerificationScreen extends ConsumerStatefulWidget {
  const KycVerificationScreen({super.key});

  @override
  ConsumerState<KycVerificationScreen> createState() =>
      _KycVerificationScreenState();
}

class _KycVerificationScreenState
    extends ConsumerState<KycVerificationScreen> {
  final ImagePicker _picker = ImagePicker();
  final List<_QueuedDoc> _queued = [];
  String _selectedType = 'national_id';
  bool _loading = false;
  bool _submitting = false;
  String? _error;
  VerificationStatusModel? _status;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final biz = ref.read(merchantContextProvider).activeBusiness;
    if (biz == null) return;
    final isAr = ref.read(localeProvider).languageCode == 'ar';
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ref
          .read(dioProvider)
          .get(ApiEndpoints.merchantVerification(biz.id));
      if (!mounted) return;
      setState(() {
        _status = VerificationStatusModel.fromJson(
          res.data['data'] as Map<String, dynamic>,
        );
        _loading = false;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = ApiException.fromDioException(e, isArabic: isAr).message;
      });
    }
  }

  Future<void> _pickImage(ImageSource source) async {
    final picked = await _picker.pickImage(
      source: source,
      imageQuality: 82,
      maxWidth: 1600,
    );
    if (picked == null || !mounted) return;
    setState(() {
      _queued.add(_QueuedDoc(type: _selectedType, file: picked));
    });
  }

  Future<void> _submit(AppStrings strings) async {
    final biz = ref.read(merchantContextProvider).activeBusiness;
    if (biz == null || _queued.isEmpty) return;

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final formMap = <String, dynamic>{};
      for (int i = 0; i < _queued.length; i++) {
        formMap['documents[$i][document_type]'] = _queued[i].type;
        formMap['documents[$i][file]'] = await MultipartFile.fromFile(
          _queued[i].file.path,
          filename: _queued[i].file.name,
        );
      }
      final formData = FormData.fromMap(formMap);

      await ref.read(dioProvider).post(
            ApiEndpoints.merchantVerificationDocs(biz.id),
            data: formData,
          );
      _queued.clear();
      await ref.read(merchantContextProvider.notifier).load();
      await _load();
      if (!mounted) return;
      ShaabyatiToast.show(context, message: strings.docsSubmittedMsg);
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error =
            ApiException.fromDioException(e, isArabic: strings.isAr).message,
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  String _docTypeLabel(String type, bool isAr) {
    switch (type) {
      case 'national_id':
        return isAr ? 'بطاقة الرقم القومي' : 'National ID';
      case 'commercial_register':
        return isAr ? 'السجل التجاري' : 'Commercial Register';
      case 'tax_card':
        return isAr ? 'البطاقة الضريبية' : 'Tax Card';
      case 'utility_bill':
        return isAr ? 'إيصال مرافق' : 'Utility Bill';
      default:
        return isAr ? 'مستند آخر' : 'Other Document';
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.kycTitle)),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : ListView(
              padding: EdgeInsets.all(tokens.space16),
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
                  SizedBox(height: tokens.space12),
                ],
                if (_status != null) ...[
                  Container(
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
                          '${strings.verificationStatusLabel}: ${strings.verificationLabel(_status!.verificationStatus)}',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: tokens.textPrimary,
                          ),
                        ),
                        if (_status!.reviews.isNotEmpty &&
                            _status!.reviews.first.reason != null) ...[
                          SizedBox(height: tokens.space8),
                          Text(
                            '${strings.adminFeedbackTitle}: ${_status!.reviews.first.reason}',
                            style: TextStyle(
                              fontSize: 13,
                              color: tokens.brandAccentText,
                            ),
                          ),
                        ],
                        if (_status!.documents.isNotEmpty) ...[
                          SizedBox(height: tokens.space12),
                          Divider(height: 1, color: tokens.borderSubtle),
                          SizedBox(height: tokens.space8),
                          for (final d in _status!.documents)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 4),
                              child: Row(
                                children: [
                                  Icon(
                                    Icons.description_outlined,
                                    size: 18,
                                    color: tokens.textMuted,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      _docTypeLabel(d.documentType, isAr),
                                      style: TextStyle(
                                        fontSize: 13,
                                        color: tokens.textPrimary,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ],
                    ),
                  ),
                  SizedBox(height: tokens.space16),
                ],
                DropdownButtonFormField<String>(
                  initialValue: _selectedType,
                  decoration: InputDecoration(
                    labelText: isAr ? 'نوع المستند' : 'Document Type',
                  ),
                  items: const [
                    'national_id',
                    'commercial_register',
                    'tax_card',
                    'utility_bill',
                    'other',
                  ]
                      .map(
                        (t) => DropdownMenuItem(
                          value: t,
                          child: Text(_docTypeLabel(t, isAr)),
                        ),
                      )
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setState(() => _selectedType = v);
                  },
                ),
                SizedBox(height: tokens.space12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _pickImage(ImageSource.gallery),
                        icon: const Icon(Icons.photo_library_outlined),
                        label: Text(isAr ? 'المعرض' : 'Gallery'),
                      ),
                    ),
                    SizedBox(width: tokens.space12),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _pickImage(ImageSource.camera),
                        icon: const Icon(Icons.camera_alt_outlined),
                        label: Text(isAr ? 'الكاميرا' : 'Camera'),
                      ),
                    ),
                  ],
                ),
                if (_queued.isNotEmpty) ...[
                  SizedBox(height: tokens.space12),
                  for (int i = 0; i < _queued.length; i++)
                    ListTile(
                      dense: true,
                      leading: const Icon(Icons.attach_file_rounded),
                      title: Text(_docTypeLabel(_queued[i].type, isAr)),
                      subtitle: Text(_queued[i].file.name),
                      trailing: IconButton(
                        icon: Icon(Icons.close, color: tokens.statusError),
                        onPressed: () => setState(() => _queued.removeAt(i)),
                      ),
                    ),
                  SizedBox(height: tokens.space12),
                  ElevatedButton(
                    key: const ValueKey<String>('kyc-submit-btn'),
                    onPressed: _submitting ? null : () => _submit(strings),
                    child: _submitting
                        ? const ShaabyatiLoader(size: 0.48, color: Colors.black)
                        : Text(strings.submitDocsBtn),
                  ),
                ],
              ],
            ),
    );
  }
}
