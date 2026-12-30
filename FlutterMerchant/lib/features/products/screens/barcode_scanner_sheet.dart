import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../providers/products_provider.dart';

class BarcodeScannerSheet extends ConsumerStatefulWidget {
  final bool isAr;

  const BarcodeScannerSheet({super.key, required this.isAr});

  @override
  ConsumerState<BarcodeScannerSheet> createState() =>
      _BarcodeScannerSheetState();
}

class _BarcodeScannerSheetState extends ConsumerState<BarcodeScannerSheet> {
  final _manualController = TextEditingController();
  final _scannerController = MobileScannerController();
  bool _loading = false;
  bool _handledScan = false;
  Map<String, dynamic>? _lookupResult;
  String? _error;

  @override
  void dispose() {
    _manualController.dispose();
    _scannerController.dispose();
    super.dispose();
  }

  Future<void> _lookup(String code, {required String source}) async {
    final trimmed = code.trim();
    if (trimmed.isEmpty || _loading) return;

    setState(() {
      _loading = true;
      _error = null;
      _lookupResult = null;
    });

    try {
      final result = await ref.read(productsRepositoryProvider).lookupBarcode(
            barcode: trimmed,
            source: source,
          );
      if (mounted) {
        setState(() {
          _lookupResult = result;
          _manualController.text = trimmed;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _error = e.toString());
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _reportConflict() async {
    final code = _manualController.text.trim();
    if (code.isEmpty) return;

    try {
      await ref.read(productsRepositoryProvider).lookupBarcode(
            barcode: code,
            reportConflict: true,
            source: 'camera',
          );
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: widget.isAr
              ? 'تم تسجيل تعارض الباركود للمراجعة من قِبل الإدارة'
              : 'Barcode conflict recorded for admin review',
        );
      }
    } catch (e) {
      if (mounted) {
        ShaabyatiToast.show(context, message: e.toString(), isError: true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = widget.isAr;
    final tokens = context.tokens;
    final scenario = _lookupResult?['scenario'] as String?;
    final product = _lookupResult?['product'] as Map<String, dynamic>?;
    final variant = _lookupResult?['variant'] as Map<String, dynamic>?;

    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          16,
          16,
          16,
          MediaQuery.of(context).viewInsets.bottom + 16,
        ),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                isAr ? 'مسح أو إدخال الباركود' : 'Scan or Enter Barcode',
                style: Theme.of(context)
                    .textTheme
                    .titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 12),
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: SizedBox(
                  height: 200,
                  child: MobileScanner(
                    controller: _scannerController,
                    onDetect: (capture) {
                      if (_handledScan || _loading) return;
                      final raw = capture.barcodes.firstOrNull?.rawValue;
                      if (raw != null && raw.trim().isNotEmpty) {
                        _handledScan = true;
                        _lookup(raw, source: 'camera');
                      }
                    },
                  ),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _manualController,
                textInputAction: TextInputAction.search,
                decoration: InputDecoration(
                  labelText:
                      isAr ? 'أدخل الباركود (GTIN)' : 'Enter barcode (GTIN)',
                  hintText: '8806095309613',
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.search),
                    onPressed: () =>
                        _lookup(_manualController.text, source: 'manual'),
                  ),
                ),
                onSubmitted: (value) => _lookup(value, source: 'manual'),
              ),
              if (_loading) ...[
                const SizedBox(height: 16),
                const Center(child: CircularProgressIndicator()),
              ],
              if (_error != null) ...[
                const SizedBox(height: 12),
                Text(_error!, style: const TextStyle(color: Colors.redAccent)),
              ],
              if (scenario == 'invalid') ...[
                const SizedBox(height: 12),
                Text(
                  (_lookupResult?['message'] as String?) ??
                      (isAr ? 'باركود غير صالح' : 'Invalid barcode'),
                  style: const TextStyle(color: Colors.amber),
                ),
                const SizedBox(height: 8),
                OutlinedButton(
                  onPressed: () {
                    setState(() {
                      _handledScan = false;
                      _lookupResult = null;
                    });
                  },
                  child: Text(isAr ? 'إعادة المحاولة' : 'Try Again'),
                ),
              ],
              if (scenario == 'found' && product != null) ...[
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: tokens.surface,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppColors.accent),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isAr
                            ? 'تم العثور على المنتج في الكتالوج'
                            : 'Existing product found in catalog',
                        style: const TextStyle(
                          color: AppColors.accent,
                          fontWeight: FontWeight.w700,
                          fontSize: 12,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        (isAr ? product['name_ar'] : product['name_en'])
                                ?.toString() ??
                            product['name']?.toString() ??
                            '-',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${product['brand'] ?? ''} ${product['model'] ?? ''} · ${variant?['gtin'] ?? ''}',
                        style: TextStyle(color: tokens.textMuted, fontSize: 12),
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: ElevatedButton(
                              onPressed: () {
                                Navigator.pop(context);
                                context.push('/products/claim');
                              },
                              child: Text(
                                isAr
                                    ? 'إضافة عرضي على هذا المنتج'
                                    : 'Add My Offer',
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          TextButton(
                            onPressed: _reportConflict,
                            child: Text(
                              isAr ? 'إبلاغ عن تعارض' : 'Report Conflict',
                              style: const TextStyle(fontSize: 12),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
              if (scenario == 'not_found') ...[
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: tokens.surface,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isAr
                            ? 'المنتج غير موجود في كتالوج شعبيتي بعد.'
                            : 'This product is not yet in Shaabyati catalog.',
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 10),
                      ElevatedButton(
                        onPressed: () {
                          Navigator.pop(context);
                          context.push('/products/create');
                        },
                        child: Text(
                          isAr
                              ? 'متابعة إنشاء المنتج الجديد'
                              : 'Continue to Create Product',
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
