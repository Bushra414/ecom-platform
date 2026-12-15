import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/reverb_socket_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../notifications/providers/notifications_provider.dart';
import '../../orders/providers/orders_provider.dart';
import '../models/negotiation_models.dart';
import '../providers/negotiations_provider.dart';

class NegotiationChatScreen extends ConsumerStatefulWidget {
  final String negotiationId;
  final MerchantNegotiation? seed;

  const NegotiationChatScreen({
    super.key,
    required this.negotiationId,
    this.seed,
  });

  @override
  ConsumerState<NegotiationChatScreen> createState() =>
      _NegotiationChatScreenState();
}

class _NegotiationChatScreenState extends ConsumerState<NegotiationChatScreen> {
  final _msgController = TextEditingController();
  bool _sending = false;
  bool _wsConnected = false;
  ReverbSocketSubscription? _socketSub;

  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      if (!mounted) return;
      final factory = ref.read(reverbSocketFactoryProvider);
      _socketSub = factory(
        channelName: 'private-negotiations.${widget.negotiationId}',
        onConnectionChanged: (connected) {
          if (mounted) setState(() => _wsConnected = connected);
        },
        onEvent: (event) {
          if (!mounted) return;
          ref.invalidate(negotiationDetailProvider(widget.negotiationId));
          ref.invalidate(merchantNegotiationsProvider);
          ref.invalidate(merchantOrdersProvider);
          ref.invalidate(notificationsProvider);
        },
      )..connect();
    });
  }

  @override
  void dispose() {
    _socketSub?.dispose();
    _msgController.dispose();
    super.dispose();
  }

  Future<void> _sendMessage(AppStrings strings) async {
    final text = _msgController.text.trim();
    if (text.isEmpty) return;

    setState(() => _sending = true);
    try {
      await ref.read(negotiationsRepositoryProvider).postMessage(
            id: widget.negotiationId,
            body: text,
          );
      _msgController.clear();
      ref.invalidate(negotiationDetailProvider(widget.negotiationId));
      ref.invalidate(merchantNegotiationsProvider);
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: (e.response?.data is Map
                  ? e.response?.data['message']?.toString()
                  : null) ??
              'Failed to send message',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _openCounterOfferSheet(
    AppStrings strings,
    MerchantNegotiation neg,
  ) async {
    final isAr = strings.isAr;
    final priceCtrl = TextEditingController(
      text: (neg.proposedUnitPrice ?? neg.originalUnitPrice ?? 0)
          .toStringAsFixed(0),
    );
    final noteCtrl = TextEditingController();
    final tokens = context.tokens;

    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: tokens.surfaceElevated,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetCtx) => Padding(
        padding: EdgeInsets.only(
          left: 20,
          right: 20,
          top: 16,
          bottom: MediaQuery.of(sheetCtx).viewInsets.bottom + 24,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              strings.counterOfferBtn,
              style: Theme.of(context)
                  .textTheme
                  .titleMedium
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: priceCtrl,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText:
                    isAr ? 'سعر الوحدة المقترح (ج.م)' : 'Offered Unit Price (EGP)',
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: noteCtrl,
              decoration: InputDecoration(
                labelText: isAr ? 'ملاحظة (اختياري)' : 'Note (Optional)',
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              onPressed: () => Navigator.pop(sheetCtx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.accent,
                foregroundColor: AppColors.primary,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: Text(
                isAr ? 'إرسال العرض المضاد' : 'Send Counteroffer',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ],
        ),
      ),
    );

    if (confirmed == true) {
      final parsedPrice = double.tryParse(priceCtrl.text.trim());
      if (parsedPrice != null && parsedPrice > 0) {
        setState(() => _sending = true);
        try {
          await ref.read(negotiationsRepositoryProvider).submitCounterOffer(
                id: widget.negotiationId,
                unitPrice: parsedPrice,
                quantity: neg.quantity,
                note: noteCtrl.text,
              );
          ref.invalidate(negotiationDetailProvider(widget.negotiationId));
          ref.invalidate(merchantNegotiationsProvider);
          if (mounted) {
            ShaabyatiToast.show(
              context,
              message: isAr ? 'تم إرسال العرض المضاد' : 'Counteroffer sent',
            );
          }
        } on DioException catch (e) {
          if (mounted) {
            ShaabyatiToast.show(
              context,
              message: (e.response?.data is Map
                      ? e.response?.data['message']?.toString()
                      : null) ??
                  'Failed',
              type: ShaabyatiToastType.error,
            );
          }
        } finally {
          if (mounted) setState(() => _sending = false);
        }
      }
    }
    priceCtrl.dispose();
    noteCtrl.dispose();
  }

  Future<void> _acceptOffer(AppStrings strings) async {
    setState(() => _sending = true);
    try {
      await ref
          .read(negotiationsRepositoryProvider)
          .acceptOffer(widget.negotiationId);
      ref.invalidate(negotiationDetailProvider(widget.negotiationId));
      ref.invalidate(merchantNegotiationsProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: strings.isAr
              ? 'تم قبول العرض واعتماد السعر'
              : 'Offer accepted',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: (e.response?.data is Map
                  ? e.response?.data['message']?.toString()
                  : null) ??
              'Failed',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _rejectOffer(AppStrings strings) async {
    setState(() => _sending = true);
    try {
      await ref
          .read(negotiationsRepositoryProvider)
          .rejectOffer(widget.negotiationId);
      ref.invalidate(negotiationDetailProvider(widget.negotiationId));
      ref.invalidate(merchantNegotiationsProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: strings.isAr ? 'تم رفض التفاوض' : 'Negotiation declined',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: (e.response?.data is Map
                  ? e.response?.data['message']?.toString()
                  : null) ??
              'Failed',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final detailAsync =
        ref.watch(negotiationDetailProvider(widget.negotiationId));
    final neg = detailAsync.valueOrNull ?? widget.seed;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Row(
          children: [
            Expanded(
              child: Text(neg?.customerName ?? strings.negotiationsTitle),
            ),
            if (_wsConnected)
              Container(
                width: 8,
                height: 8,
                decoration: const BoxDecoration(
                  color: AppColors.success,
                  shape: BoxShape.circle,
                ),
              ),
          ],
        ),
      ),
      body: neg == null
          ? detailAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(
                child: Text(
                  isAr ? 'تعذر تحميل المحادثة' : 'Failed to load chat',
                  style: TextStyle(color: tokens.textMuted),
                ),
              ),
              data: (_) => const SizedBox.shrink(),
            )
          : Column(
              children: [
                // Offer Summary Banner
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: tokens.surfaceElevated,
                    border:
                        Border(bottom: BorderSide(color: tokens.borderSubtle)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (neg.productName(isAr).isNotEmpty)
                        Text(
                          neg.productName(isAr),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                      const SizedBox(height: 4),
                      Row(
                        children: [
                          if (neg.originalUnitPrice != null)
                            Text(
                              '${isAr ? 'الأصلي' : 'Original'}: ${neg.originalUnitPrice!.toStringAsFixed(0)} EGP',
                              style: TextStyle(
                                  color: tokens.textMuted, fontSize: 12),
                            ),
                          if (neg.acceptedUnitPrice != null) ...[
                            const SizedBox(width: 10),
                            Text(
                              '${isAr ? 'المتفق عليه' : 'Agreed'}: ${neg.acceptedUnitPrice!.toStringAsFixed(0)} EGP',
                              style: const TextStyle(
                                color: AppColors.success,
                                fontWeight: FontWeight.w700,
                                fontSize: 12,
                              ),
                            ),
                          ] else if (neg.proposedUnitPrice != null) ...[
                            const SizedBox(width: 10),
                            Text(
                              '${isAr ? 'العرض الحالي' : 'Current Offer'}: ${neg.proposedUnitPrice!.toStringAsFixed(0)} EGP',
                              style: const TextStyle(
                                color: AppColors.accent,
                                fontWeight: FontWeight.w700,
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ],
                      ),
                      if (neg.isInteractable) ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            if (neg.lastOfferBy == 'customer')
                              Expanded(
                                child: ElevatedButton(
                                  onPressed: _sending
                                      ? null
                                      : () => _acceptOffer(strings),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: AppColors.success,
                                    foregroundColor: Colors.white,
                                    padding:
                                        const EdgeInsets.symmetric(vertical: 8),
                                  ),
                                  child: Text(strings.acceptOfferBtn,
                                      style: const TextStyle(fontSize: 12)),
                                ),
                              ),
                            if (neg.lastOfferBy == 'customer')
                              const SizedBox(width: 8),
                            Expanded(
                              child: OutlinedButton(
                                onPressed: _sending
                                    ? null
                                    : () => _openCounterOfferSheet(strings, neg),
                                style: OutlinedButton.styleFrom(
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 8),
                                ),
                                child: Text(strings.counterOfferBtn,
                                    style: const TextStyle(fontSize: 12)),
                              ),
                            ),
                            const SizedBox(width: 8),
                            OutlinedButton(
                              onPressed: _sending
                                  ? null
                                  : () => _rejectOffer(strings),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: AppColors.error,
                                side: const BorderSide(color: AppColors.error),
                                padding: const EdgeInsets.symmetric(
                                    vertical: 8, horizontal: 12),
                              ),
                              child: Text(strings.rejectOfferBtn,
                                  style: const TextStyle(fontSize: 12)),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),

                // Messages List
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: neg.messages.length,
                    itemBuilder: (_, idx) {
                      final m = neg.messages[idx];
                      final isMe = m.isMerchant;
                      return Align(
                        alignment: isMe
                            ? AlignmentDirectional.centerEnd
                            : AlignmentDirectional.centerStart,
                        child: Container(
                          constraints: BoxConstraints(
                            minWidth: 64,
                            maxWidth: MediaQuery.of(context).size.width * 0.78,
                          ),
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.symmetric(
                              horizontal: 14, vertical: 10),
                          decoration: BoxDecoration(
                            color: isMe
                                ? AppColors.accent.withValues(alpha: 0.18)
                                : tokens.surfaceElevated,
                            borderRadius: BorderRadiusDirectional.only(
                              topStart: const Radius.circular(16),
                              topEnd: const Radius.circular(16),
                              bottomStart: Radius.circular(isMe ? 16 : 4),
                              bottomEnd: Radius.circular(isMe ? 4 : 16),
                            ),
                            border: Border.all(
                              color: isMe
                                  ? AppColors.accent.withValues(alpha: 0.4)
                                  : tokens.borderSubtle,
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              if (m.attachedOrderNumber != null ||
                                  m.attachedSuborderNumber != null)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 4),
                                  child: Text(
                                    '#${m.attachedSuborderNumber ?? m.attachedOrderNumber}',
                                    style: const TextStyle(
                                      color: AppColors.info,
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              Text(m.body),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),

                // Message Input
                if (neg.isInteractable)
                  SafeArea(
                    top: false,
                    child: Container(
                      padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
                      decoration: BoxDecoration(
                        color: tokens.surfaceElevated,
                        border:
                            Border(top: BorderSide(color: tokens.borderSubtle)),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _msgController,
                              decoration: InputDecoration(
                                hintText: strings.typeMessageHint,
                                isDense: true,
                                border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(20),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          IconButton.filled(
                            onPressed:
                                _sending ? null : () => _sendMessage(strings),
                            style: IconButton.styleFrom(
                              backgroundColor: AppColors.accent,
                              foregroundColor: AppColors.primary,
                            ),
                            icon: const Icon(Icons.send_rounded),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
    );
  }
}
