import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../models/dispute_models.dart';
import '../providers/disputes_provider.dart';

class DisputeDetailScreen extends ConsumerStatefulWidget {
  const DisputeDetailScreen({
    super.key,
    required this.disputeId,
    this.seed,
  });

  final String disputeId;
  final MerchantDispute? seed;

  @override
  ConsumerState<DisputeDetailScreen> createState() =>
      _DisputeDetailScreenState();
}

class _DisputeDetailScreenState extends ConsumerState<DisputeDetailScreen> {
  final _notesController = TextEditingController();
  final _picker = ImagePicker();
  String _selectedDecision = 'contested';
  bool _restockItems = false;
  final List<String> _pickedPaths = [];
  bool _submitting = false;

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _pickEvidence() async {
    if (_pickedPaths.length >= 3) return;
    final picked = await _picker.pickMultiImage(imageQuality: 82);
    if (picked.isEmpty) return;
    setState(() {
      for (final file in picked) {
        if (_pickedPaths.length >= 3) break;
        _pickedPaths.add(file.path);
      }
    });
  }

  Future<void> _submitResponse(AppStrings strings) async {
    final tokens = context.tokens;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        backgroundColor: tokens.surfaceElevated,
        title: Text(strings.submitResponseBtn),
        content: Text(
          _selectedDecision == 'accepted'
              ? strings.acceptRefundBtn
              : strings.contestDisputeBtn,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(false),
            child: Text(strings.cancelButton),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogCtx).pop(true),
            child: Text(strings.submitResponseBtn),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() => _submitting = true);
    try {
      await ref.read(disputesRepositoryProvider).respondToDispute(
            widget.disputeId,
            response: _selectedDecision,
            notes: _notesController.text,
            restockItems:
                _selectedDecision == 'accepted' ? _restockItems : false,
            imagePaths: _pickedPaths,
          );
      ref.invalidate(disputeDetailProvider(widget.disputeId));
      ref.invalidate(disputesProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              strings.isAr
                  ? 'تم إرسال ردك بنجاح'
                  : 'Response submitted successfully',
            ),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: AppColors.error,
            content: Text(
              strings.isAr
                  ? 'تعذر إرسال الرد: $e'
                  : 'Failed to submit response: $e',
            ),
          ),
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
    final asyncDetail = ref.watch(disputeDetailProvider(widget.disputeId));

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.disputeDetailsTitle)),
      body: asyncDetail.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: OutlinedButton(
            onPressed: () =>
                ref.invalidate(disputeDetailProvider(widget.disputeId)),
            child: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
          ),
        ),
        data: (dispute) => RefreshIndicator(
          onRefresh: () =>
              ref.refresh(disputeDetailProvider(widget.disputeId).future),
          child: ListView(
            padding: EdgeInsets.all(tokens.space16),
            children: [
              Container(
                padding: EdgeInsets.all(tokens.space12),
                decoration: BoxDecoration(
                  color: tokens.brandAccentSoft,
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.info_outline_rounded,
                      size: 18,
                      color: tokens.brandAccentText,
                    ),
                    SizedBox(width: tokens.space8),
                    Expanded(
                      child: Text(
                        strings.disputeReadOnlyNote,
                        style: TextStyle(
                          fontSize: 12,
                          color: tokens.brandAccentText,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: tokens.space12),
              _SectionCard(
                title: dispute.suborderNumber ?? dispute.orderNumber ?? '',
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${strings.customerReasonLabel}: ${dispute.reason.replaceAll('_', ' ')}',
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                    if (dispute.description != null &&
                        dispute.description!.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        dispute.description!,
                        style: TextStyle(color: tokens.textSecondary),
                      ),
                    ],
                    const SizedBox(height: 10),
                    Text(
                      '${dispute.amount.toStringAsFixed(2)} EGP',
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                        color: AppColors.error,
                      ),
                    ),
                    if (dispute.customerName != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        [dispute.customerName, dispute.customerPhone]
                            .whereType<String>()
                            .where((s) => s.isNotEmpty)
                            .join(' • '),
                        style: TextStyle(fontSize: 12, color: tokens.textMuted),
                      ),
                    ],
                  ],
                ),
              ),
              if (dispute.evidenceMedia.isNotEmpty) ...[
                SizedBox(height: tokens.space12),
                _SectionCard(
                  title: strings.customerEvidenceLabel,
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: dispute.evidenceMedia
                        .map(
                          (url) => ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: Image.network(
                              url,
                              width: 84,
                              height: 84,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => Container(
                                width: 84,
                                height: 84,
                                color: tokens.surfaceElevated,
                                child: const Icon(Icons.broken_image_outlined),
                              ),
                            ),
                          ),
                        )
                        .toList(),
                  ),
                ),
              ],
              if (dispute.items.isNotEmpty) ...[
                SizedBox(height: tokens.space12),
                _SectionCard(
                  title: strings.orderItemsTitle,
                  child: Column(
                    children: dispute.items
                        .map(
                          (item) => Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    '${item.quantity}x ${item.localizedName(isAr)}',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                                Text(
                                  '${item.totalPrice.toStringAsFixed(2)} EGP',
                                  style: TextStyle(color: tokens.textSecondary),
                                ),
                              ],
                            ),
                          ),
                        )
                        .toList(),
                  ),
                ),
              ],
              if (dispute.merchantResponse != null &&
                  dispute.merchantResponse != 'pending') ...[
                SizedBox(height: tokens.space12),
                _SectionCard(
                  title: strings.merchantResponseLabel,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        dispute.merchantResponse!.toUpperCase(),
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          color: AppColors.accent,
                        ),
                      ),
                      if (dispute.merchantNotes != null &&
                          dispute.merchantNotes!.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(dispute.merchantNotes!),
                      ],
                      if (dispute.merchantEvidenceMedia.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 8,
                          children: dispute.merchantEvidenceMedia
                              .map(
                                (url) => ClipRRect(
                                  borderRadius: BorderRadius.circular(8),
                                  child: Image.network(
                                    url,
                                    width: 72,
                                    height: 72,
                                    fit: BoxFit.cover,
                                  ),
                                ),
                              )
                              .toList(),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
              if (dispute.adminNotes != null &&
                  dispute.adminNotes!.isNotEmpty) ...[
                SizedBox(height: tokens.space12),
                _SectionCard(
                  title: strings.adminDecisionLabel,
                  child: Text(dispute.adminNotes!),
                ),
              ],
              if (dispute.canRespond) ...[
                SizedBox(height: tokens.space16),
                _SectionCard(
                  title: strings.merchantResponseLabel,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SegmentedButton<String>(
                        segments: [
                          ButtonSegment(
                            value: 'contested',
                            label: Text(strings.contestDisputeBtn),
                          ),
                          ButtonSegment(
                            value: 'accepted',
                            label: Text(strings.acceptRefundBtn),
                          ),
                        ],
                        selected: {_selectedDecision},
                        onSelectionChanged: (sel) => setState(
                          () => _selectedDecision = sel.first,
                        ),
                      ),
                      if (_selectedDecision == 'accepted') ...[
                        const SizedBox(height: 8),
                        SwitchListTile(
                          contentPadding: EdgeInsets.zero,
                          title: Text(strings.restockItemsLabel),
                          value: _restockItems,
                          onChanged: (v) => setState(() => _restockItems = v),
                        ),
                      ],
                      const SizedBox(height: 12),
                      TextField(
                        controller: _notesController,
                        maxLines: 3,
                        decoration: InputDecoration(
                          hintText: strings.disputeNotesHint,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      if (_pickedPaths.isNotEmpty) ...[
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: _pickedPaths.asMap().entries.map((entry) {
                            return Stack(
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(8),
                                  child: Image.file(
                                    File(entry.value),
                                    width: 72,
                                    height: 72,
                                    fit: BoxFit.cover,
                                  ),
                                ),
                                Positioned(
                                  top: 2,
                                  right: 2,
                                  child: GestureDetector(
                                    onTap: () => setState(
                                      () => _pickedPaths.removeAt(entry.key),
                                    ),
                                    child: const CircleAvatar(
                                      radius: 10,
                                      backgroundColor: Colors.black87,
                                      child: Icon(
                                        Icons.close,
                                        size: 12,
                                        color: Colors.white,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 8),
                      ],
                      if (_pickedPaths.length < 3)
                        OutlinedButton.icon(
                          onPressed: _pickEvidence,
                          icon: const Icon(Icons.add_photo_alternate_outlined),
                          label: Text(strings.addEvidencePhotosBtn),
                        ),
                      const SizedBox(height: 14),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          onPressed:
                              _submitting ? null : () => _submitResponse(strings),
                          child: _submitting
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child:
                                      CircularProgressIndicator(strokeWidth: 2),
                                )
                              : Text(strings.submitResponseBtn),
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

class _SectionCard extends StatelessWidget {
  const _SectionCard({required this.title, required this.child});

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
          const SizedBox(height: 10),
          child,
        ],
      ),
    );
  }
}
