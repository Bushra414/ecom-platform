import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/reverb_socket_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/negotiation_models.dart';
import '../providers/negotiations_provider.dart';

class NegotiationsListScreen extends ConsumerStatefulWidget {
  const NegotiationsListScreen({super.key});

  @override
  ConsumerState<NegotiationsListScreen> createState() =>
      _NegotiationsListScreenState();
}

class _NegotiationsListScreenState extends ConsumerState<NegotiationsListScreen> {
  ReverbSocketSubscription? _inboxSocket;
  String? _subscribedMerchantId;

  @override
  void dispose() {
    _inboxSocket?.dispose();
    super.dispose();
  }

  void _ensureInboxSubscribed(String? merchantId) {
    if (merchantId == null ||
        merchantId.isEmpty ||
        merchantId == _subscribedMerchantId) {
      return;
    }
    _subscribedMerchantId = merchantId;
    _inboxSocket?.dispose();
    final factory = ref.read(reverbSocketFactoryProvider);
    _inboxSocket = factory(
      channelName: 'private-merchant.$merchantId.negotiations',
      onEvent: (_) {
        if (mounted) ref.invalidate(merchantNegotiationsProvider);
      },
    )..connect();
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final statusFilter = ref.watch(negotiationsStatusFilterProvider);
    final asyncList = ref.watch(merchantNegotiationsProvider);
    final merchantId = ref.watch(merchantContextProvider).activeBusiness?.id;
    Future.microtask(() => _ensureInboxSubscribed(merchantId));

    final filters = [
      (key: 'all', label: isAr ? 'الكل' : 'All'),
      (key: 'pending', label: isAr ? 'قيد الانتظار' : 'Pending'),
      (key: 'countered', label: isAr ? 'عرض مضاد' : 'Countered'),
      (key: 'accepted', label: isAr ? 'مقبول' : 'Accepted'),
      (key: 'rejected', label: isAr ? 'مرفوض' : 'Declined'),
      (key: 'expired', label: isAr ? 'منتهي' : 'Expired'),
    ];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(title: Text(strings.negotiationsTitle)),
      body: Column(
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
            child: Row(
              children: [
                for (final f in filters) ...[
                  ChoiceChip(
                    label: Text(
                      f.label,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: statusFilter == f.key
                            ? FontWeight.w700
                            : FontWeight.w500,
                        color: statusFilter == f.key
                            ? AppColors.primary
                            : tokens.textPrimary,
                      ),
                    ),
                    selected: statusFilter == f.key,
                    showCheckmark: false,
                    selectedColor: AppColors.accent,
                    backgroundColor: tokens.surfaceElevated,
                    side: BorderSide(
                      color: statusFilter == f.key
                          ? AppColors.accent
                          : tokens.borderSubtle,
                    ),
                    onSelected: (_) => ref
                        .read(negotiationsStatusFilterProvider.notifier)
                        .state = f.key,
                  ),
                  const SizedBox(width: 6),
                ],
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(merchantNegotiationsProvider.future),
              child: asyncList.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (_, _) => ListView(
                  children: [
                    const SizedBox(height: 60),
                    Center(
                      child: Text(
                        isAr
                            ? 'تعذر تحميل المفاوضات'
                            : 'Failed to load negotiations',
                        style: TextStyle(color: tokens.textMuted),
                      ),
                    ),
                  ],
                ),
                data: (items) {
                  if (items.isEmpty) {
                    return ListView(
                      children: [
                        const SizedBox(height: 60),
                        Icon(Icons.chat_bubble_outline,
                            size: 48, color: tokens.textMuted),
                        const SizedBox(height: 12),
                        Center(
                          child: Text(
                            strings.noNegotiationsFound,
                            style: TextStyle(color: tokens.textMuted),
                          ),
                        ),
                      ],
                    );
                  }
                  return ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) => _NegotiationCard(
                      item: items[idx],
                      isAr: isAr,
                    ),
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _NegotiationCard extends StatelessWidget {
  final MerchantNegotiation item;
  final bool isAr;

  const _NegotiationCard({required this.item, required this.isAr});

  Color _statusColor(String status) => switch (status) {
        'accepted' => AppColors.success,
        'rejected' || 'expired' || 'cancelled' => AppColors.error,
        'countered' => AppColors.info,
        _ => AppColors.accent,
      };

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final priceText = item.acceptedUnitPrice != null
        ? '${item.acceptedUnitPrice!.toStringAsFixed(0)} EGP (${isAr ? 'معتمد' : 'Agreed'})'
        : item.proposedUnitPrice != null
            ? '${item.proposedUnitPrice!.toStringAsFixed(0)} EGP (${isAr ? 'مقترح' : 'Proposed'})'
            : null;

    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () => context.push('/negotiations/${item.id}', extra: item),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: item.hasUnreadMessages
                ? AppColors.accent
                : tokens.borderSubtle,
          ),
        ),
        child: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: item.productImageUrl != null &&
                      item.productImageUrl!.isNotEmpty
                  ? CachedNetworkImage(
                      imageUrl: item.productImageUrl!,
                      width: 52,
                      height: 52,
                      fit: BoxFit.cover,
                      errorWidget: (_, _, _) => _thumb(tokens),
                    )
                  : _thumb(tokens),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          item.customerName ??
                              (isAr ? 'عميل' : 'Customer'),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      if (item.hasUnreadMessages)
                        Container(
                          width: 8,
                          height: 8,
                          margin: const EdgeInsetsDirectional.only(end: 6),
                          decoration: const BoxDecoration(
                            color: AppColors.accent,
                            shape: BoxShape.circle,
                          ),
                        ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: _statusColor(item.status)
                              .withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          item.statusLabel.isNotEmpty
                              ? item.statusLabel
                              : item.status,
                          style: TextStyle(
                            color: _statusColor(item.status),
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (item.productName(isAr).isNotEmpty) ...[
                    const SizedBox(height: 3),
                    Text(
                      item.productName(isAr),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                          color: tokens.textSecondary, fontSize: 12.5),
                    ),
                  ],
                  if (priceText != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      priceText,
                      style: const TextStyle(
                        color: AppColors.accent,
                        fontWeight: FontWeight.w700,
                        fontSize: 12.5,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _thumb(ShaabyatiTokens tokens) {
    return Container(
      width: 52,
      height: 52,
      color: tokens.surfaceSubtle,
      child: Icon(Icons.chat_outlined, color: tokens.textMuted),
    );
  }
}
