import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/env_config.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../providers/products_provider.dart';

class BulkImportScreen extends ConsumerStatefulWidget {
  final bool isAr;

  const BulkImportScreen({super.key, required this.isAr});

  @override
  ConsumerState<BulkImportScreen> createState() => _BulkImportScreenState();
}

class _BulkImportScreenState extends ConsumerState<BulkImportScreen> {
  bool _loading = true;
  bool _uploading = false;
  List<Map<String, dynamic>> _imports = const [];
  Map<String, dynamic>? _activeDetail;
  List<Map<String, dynamic>> _activeRows = const [];
  String _filter = 'all';

  @override
  void initState() {
    super.initState();
    _loadImports();
  }

  Future<void> _loadImports() async {
    setState(() => _loading = true);
    try {
      final list = await ref.read(productsRepositoryProvider).fetchBulkImports();
      if (mounted) {
        setState(() => _imports = list);
      }
    } catch (e) {
      if (mounted) {
        ShaabyatiToast.show(context, message: e.toString(), isError: true);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _pickAndUpload() async {
    final ctx = ref.read(merchantContextProvider);
    final store =
        ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);
    if (store == null) return;

    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['xlsx', 'csv'],
    );
    final file = result?.files.firstOrNull;
    if (file == null || file.path == null) return;

    setState(() => _uploading = true);
    try {
      final created =
          await ref.read(productsRepositoryProvider).uploadBulkImportFile(
                storeId: store.id,
                filePath: file.path!,
                fileName: file.name,
              );
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: widget.isAr
              ? 'تم رفع الملف وجاري فحص المنتجات'
              : 'File uploaded. Checking products now.',
        );
        final publicId = created['public_id']?.toString();
        if (publicId != null) {
          await _openImport(publicId);
        }
        await _loadImports();
      }
    } catch (e) {
      if (mounted) {
        ShaabyatiToast.show(context, message: e.toString(), isError: true);
      }
    } finally {
      if (mounted) {
        setState(() => _uploading = false);
      }
    }
  }

  Future<void> _openImport(String importId, {String filter = 'all'}) async {
    setState(() {
      _loading = true;
      _filter = filter;
    });
    try {
      final detail = await ref
          .read(productsRepositoryProvider)
          .fetchBulkImportDetail(importId: importId, filter: filter);
      final rawRows = (detail['rows'] as List<dynamic>?) ?? const [];
      if (mounted) {
        setState(() {
          _activeDetail = detail['import'] as Map<String, dynamic>?;
          _activeRows = rawRows.whereType<Map<String, dynamic>>().toList();
        });
      }
    } catch (e) {
      if (mounted) {
        ShaabyatiToast.show(context, message: e.toString(), isError: true);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _openWebPortal() async {
    final base = EnvConfig.baseUrl.replaceAll(RegExp(r'/api/v1/?$'), '');
    final prefix = widget.isAr ? '/ar' : '';
    final uri = Uri.parse('$base$prefix/merchant/products/bulk');
    await launchUrl(uri, mode: LaunchMode.inAppBrowserView);
  }

  @override
  Widget build(BuildContext context) {
    final isAr = widget.isAr;
    final tokens = context.tokens;

    return Scaffold(
      appBar: AppBar(
        title: Text(isAr ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk'),
        actions: [
          IconButton(
            tooltip: isAr ? 'فتح على الويب' : 'Open on Web',
            icon: const Icon(Icons.open_in_browser),
            onPressed: _openWebPortal,
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _activeDetail != null
              ? _buildReviewView(isAr, tokens)
              : _buildIndexView(isAr, tokens),
    );
  }

  Widget _buildIndexView(bool isAr, ShaabyatiTokens tokens) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  isAr
                      ? 'ارفع ملف Excel (.xlsx) أو CSV (.csv)'
                      : 'Upload an Excel (.xlsx) or CSV (.csv) file',
                  style: const TextStyle(
                      fontWeight: FontWeight.w700, fontSize: 15),
                ),
                const SizedBox(height: 6),
                Text(
                  isAr
                      ? 'سنبحث عن المنتجات المطابقة في الكتالوج قبل إضافة أي منتج.'
                      : 'We will check for Relevant Products in the catalog before adding anything.',
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                const SizedBox(height: 12),
                ElevatedButton.icon(
                  onPressed: _uploading ? null : _pickAndUpload,
                  icon: const Icon(Icons.upload_file),
                  label: Text(
                    _uploading
                        ? (isAr ? 'جاري الرفع...' : 'Uploading...')
                        : (isAr ? 'اختيار ملف ورفعه' : 'Choose & Upload File'),
                  ),
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  onPressed: _openWebPortal,
                  icon: const Icon(Icons.open_in_browser),
                  label: Text(
                    isAr
                        ? 'فتح صفحة الرفع على الويب'
                        : 'Open Full Review on Web',
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Text(
          isAr ? 'الملفات السابقة' : 'Recent Uploads',
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
        ),
        const SizedBox(height: 8),
        if (_imports.isEmpty)
          Padding(
            padding: const EdgeInsets.all(24),
            child: Center(
              child: Text(
                isAr ? 'لا توجد ملفات مرفوعة بعد' : 'No uploads yet',
                style: TextStyle(color: tokens.textMuted),
              ),
            ),
          )
        else
          ..._imports.map(
            (item) => Card(
              child: ListTile(
                title: Text(item['original_filename']?.toString() ?? '-'),
                subtitle: Text(
                  '${item['status']} · ${item['total_rows'] ?? 0} ${isAr ? 'صف' : 'rows'}',
                ),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => _openImport(item['public_id'].toString()),
              ),
            ),
          ),
      ],
    );
  }

  Widget _buildReviewView(bool isAr, ShaabyatiTokens tokens) {
    final importId = _activeDetail!['public_id'].toString();
    final status = _activeDetail!['status']?.toString() ?? '';

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: Row(
            children: [
              TextButton.icon(
                onPressed: () => setState(() => _activeDetail = null),
                icon: const Icon(Icons.arrow_back),
                label: Text(isAr ? 'رجوع' : 'Back'),
              ),
              const Spacer(),
              if (status == 'ready_for_review')
                ElevatedButton(
                  onPressed: () async {
                    await ref
                        .read(productsRepositoryProvider)
                        .confirmBulkImport(importId);
                    if (mounted) {
                      ShaabyatiToast.show(
                        context,
                        message: isAr
                            ? 'تم تأكيد الإضافة وجاري المعالجة'
                            : 'Import confirmed and processing',
                      );
                      await _openImport(importId, filter: _filter);
                    }
                  },
                  child: Text(isAr ? 'تأكيد وإضافة' : 'Confirm Import'),
                ),
            ],
          ),
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Row(
            children: [
              for (final entry in [
                ('all', isAr ? 'الكل' : 'All'),
                ('matched', isAr ? 'منتجات ذات صلة' : 'Relevant'),
                ('review', isAr ? 'مراجعة' : 'Review'),
                ('new', isAr ? 'جديد' : 'New'),
                ('errors', isAr ? 'أخطاء' : 'Errors'),
              ])
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(entry.$2),
                    selected: _filter == entry.$1,
                    onSelected: (_) =>
                        _openImport(importId, filter: entry.$1),
                  ),
                ),
            ],
          ),
        ),
        Expanded(
          child: ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: _activeRows.length,
            itemBuilder: (context, index) {
              final row = _activeRows[index];
              final raw = (row['raw_payload'] as Map<String, dynamic>?) ?? {};
              final candidates =
                  (row['match_candidates'] as List<dynamic>?) ?? const [];
              final errors =
                  (row['validation_errors'] as List<dynamic>?) ?? const [];

              return Card(
                margin: const EdgeInsets.only(bottom: 12),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '#${row['row_number']} · ${raw['name_en'] ?? raw['name_ar'] ?? '-'}',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      Text(
                        '${raw['price'] ?? '-'} EGP · ${isAr ? 'المخزون:' : 'Stock:'} ${raw['stock_quantity'] ?? '-'}',
                        style: TextStyle(color: tokens.textMuted, fontSize: 12),
                      ),
                      if (errors.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Text(
                            errors.join(' · '),
                            style: const TextStyle(
                                color: Colors.redAccent, fontSize: 12),
                          ),
                        ),
                      if (candidates.isNotEmpty &&
                          status == 'ready_for_review') ...[
                        const SizedBox(height: 8),
                        Text(
                          isAr ? 'منتجات ذات صلة:' : 'Relevant Products:',
                          style: const TextStyle(
                            color: AppColors.accent,
                            fontWeight: FontWeight.w700,
                            fontSize: 12,
                          ),
                        ),
                        ...candidates.take(3).map((c) {
                          final cand = c as Map<String, dynamic>;
                          return ListTile(
                            dense: true,
                            contentPadding: EdgeInsets.zero,
                            title: Text(
                              (cand['name_en'] ?? cand['name_ar'] ?? '-')
                                  .toString(),
                            ),
                            subtitle: Text(
                              ((cand['reasons'] as List?) ?? const []).join(' '),
                              style: const TextStyle(fontSize: 11),
                            ),
                            trailing: TextButton(
                              onPressed: () async {
                                await ref
                                    .read(productsRepositoryProvider)
                                    .updateBulkImportRow(
                                      importId: importId,
                                      rowId: row['id'] as int,
                                      decision: 'use_existing',
                                      selectedVariantId:
                                          cand['variant_id'] as int?,
                                    );
                                await _openImport(importId, filter: _filter);
                              },
                              child: Text(isAr ? 'اختيار' : 'Use'),
                            ),
                          );
                        }),
                      ],
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}
