import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/reverb_socket_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/order_models.dart';
import '../providers/orders_provider.dart';

class OrderDetailScreen extends ConsumerStatefulWidget {
  final String suborderId;
  final MerchantSuborder? seedOrder;

  const OrderDetailScreen({
    super.key,
    required this.suborderId,
    this.seedOrder,
  });

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  bool _acting = false;
  ReverbSocketSubscription? _orderSocket;
  String? _subscribedMerchantId;

  @override
  void dispose() {
    _orderSocket?.dispose();
    super.dispose();
  }

  void _ensureLiveSync(String? merchantId) {
    if (merchantId == null ||
        merchantId.isEmpty ||
        merchantId == _subscribedMerchantId) {
      return;
    }
    _subscribedMerchantId = merchantId;
    _orderSocket?.dispose();
    final factory = ref.read(reverbSocketFactoryProvider);
    _orderSocket = factory(
      channelName: 'private-merchant.$merchantId.negotiations',
      onEvent: (_) {
        if (!mounted) return;
        ref.invalidate(orderDetailProvider(widget.suborderId));
        ref.invalidate(merchantOrdersProvider);
      },
    )..connect();
  }

  Future<void> _performTransition({
    required AppStrings strings,
    required String targetStatus,
    String? weightRange,
    String? notes,
  }) async {
    setState(() => _acting = true);
    try {
      await ref.read(ordersRepositoryProvider).transitionStatus(
            suborderId: widget.suborderId,
            status: targetStatus,
            weightRange: weightRange,
            notes: notes,
          );
      ref.invalidate(orderDetailProvider(widget.suborderId));
      ref.invalidate(merchantOrdersProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: strings.isAr
              ? 'تم تحديث حالة الطلب بنجاح'
              : 'Order status updated',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        final msg = (e.response?.data is Map
                ? e.response?.data['message']?.toString()
                : null) ??
            e.message ??
            'Failed';
        ShaabyatiToast.show(
          context,
          message: msg,
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _acting = false);
    }
  }

  Future<void> _confirmWithWeightSheet(
    AppStrings strings,
    List<WeightRangeOption> weightRanges,
  ) async {
    final isAr = strings.isAr;
    final tokens = context.tokens;
    String? selectedWeight =
        weightRanges.isNotEmpty ? weightRanges.first.value : null;

    final chosen = await showModalBottomSheet<String>(
      context: context,
      backgroundColor: tokens.surfaceElevated,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetCtx) => StatefulBuilder(
        builder: (ctx, setModalState) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  strings.selectWeightTitle,
                  style: Theme.of(context)
                      .textTheme
                      .titleMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 10),
                for (final w in weightRanges)
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    leading: Icon(
                      selectedWeight == w.value
                          ? Icons.radio_button_checked
                          : Icons.radio_button_off,
                      color: selectedWeight == w.value
                          ? AppColors.accent
                          : tokens.textMuted,
                    ),
                    title: Text(w.label(isAr)),
                    onTap: () => setModalState(() => selectedWeight = w.value),
                  ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: selectedWeight == null
                      ? null
                      : () => Navigator.pop(sheetCtx, selectedWeight),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.accent,
                    foregroundColor: AppColors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  child: Text(
                    strings.confirmOrderBtn,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (chosen != null) {
      await _performTransition(
        strings: strings,
        targetStatus: 'confirmed',
        weightRange: chosen,
      );
    }
  }

  Future<void> _confirmCancel(AppStrings strings) async {
    final isAr = strings.isAr;
    final notesController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        title: Text(strings.cancelOrderBtn),
        content: TextField(
          controller: notesController,
          decoration: InputDecoration(
            hintText: isAr ? 'سبب الإلغاء (اختياري)' : 'Reason (optional)',
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogCtx, false),
            child: Text(isAr ? 'تراجع' : 'Back'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogCtx, true),
            child: Text(
              strings.cancelOrderBtn,
              style: const TextStyle(color: AppColors.error),
            ),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await _performTransition(
        strings: strings,
        targetStatus: 'cancelled',
        notes: notesController.text,
      );
    }
    notesController.dispose();
  }

  Future<void> _verifyPickupOtpSheet(AppStrings strings) async {
    final isAr = strings.isAr;
    final otpController = TextEditingController();
    final tokens = context.tokens;

    final otp = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: tokens.surfaceElevated,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetCtx) {
        String? otpError;
        return StatefulBuilder(
          builder: (ctx, setSheetState) => Padding(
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
                  strings.verifyPickupOtpBtn,
                  style: Theme.of(context)
                      .textTheme
                      .titleMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: otpController,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  onChanged: (_) {
                    if (otpError != null) setSheetState(() => otpError = null);
                  },
                  decoration: InputDecoration(
                    labelText:
                        isAr ? 'رمز الاستلام (6 أرقام)' : '6-Digit Pickup OTP',
                    errorText: otpError,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () {
                    final code = otpController.text.trim();
                    if (code.length != 6) {
                      setSheetState(() {
                        otpError = isAr
                            ? 'أدخل جميع الأرقام الستة'
                            : 'Enter all 6 digits';
                      });
                      return;
                    }
                    Navigator.pop(sheetCtx, code);
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.accent,
                    foregroundColor: AppColors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  child: Text(
                    isAr ? 'تأكيد التسليم' : 'Confirm Pickup',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
    otpController.dispose();

    if (otp == null) return;

    setState(() => _acting = true);
    try {
      await ref.read(ordersRepositoryProvider).verifyPickupOtp(
            suborderId: widget.suborderId,
            otp: otp,
          );
      ref.invalidate(orderDetailProvider(widget.suborderId));
      ref.invalidate(merchantOrdersProvider);
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: isAr ? 'تم تسليم الطلب بنجاح' : 'Order completed',
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message: (e.response?.data is Map
                  ? e.response?.data['message']?.toString()
                  : null) ??
              'Invalid OTP',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _acting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;
    final detailAsync = ref.watch(orderDetailProvider(widget.suborderId));
    final merchantId = ref.watch(merchantContextProvider).activeBusiness?.id;
    Future.microtask(() => _ensureLiveSync(merchantId));

    final order = detailAsync.valueOrNull?.order ?? widget.seedOrder;
    final weightRanges =
        detailAsync.valueOrNull?.weightRanges ?? const <WeightRangeOption>[];

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(order != null
            ? '#${order.suborderNumber}'
            : strings.orderDetailsTitle),
        actions: [
          IconButton(
            tooltip: strings.refresh,
            icon: const Icon(Icons.refresh_rounded),
            onPressed: () =>
                ref.invalidate(orderDetailProvider(widget.suborderId)),
          ),
        ],
      ),
      body: order == null
          ? detailAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(
                child: Text(
                  isAr ? 'تعذر تحميل تفاصيل الطلب' : 'Failed to load order',
                  style: TextStyle(color: tokens.textMuted),
                ),
              ),
              data: (_) => const SizedBox.shrink(),
            )
          : RefreshIndicator(
              onRefresh: () =>
                  ref.refresh(orderDetailProvider(widget.suborderId).future),
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
                children: [
                // Header Card
                if (_acting)
                  const Padding(
                    padding: EdgeInsets.only(bottom: 10),
                    child: LinearProgressIndicator(minHeight: 3),
                  ),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: tokens.surfaceElevated,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              order.statusLabel(isAr),
                              style: const TextStyle(
                                color: AppColors.accent,
                                fontWeight: FontWeight.w800,
                                fontSize: 16,
                              ),
                            ),
                          ),
                          Text(
                            order.isCourierDelivery
                                ? strings.courierDeliveryLabel
                                : strings.storePickupLabel,
                            style: TextStyle(
                                color: tokens.textMuted, fontSize: 12),
                          ),
                        ],
                      ),
                      if (order.orderNumber != null) ...[
                        const SizedBox(height: 4),
                        Text(
                          '${isAr ? 'رقم الطلب الرئيسي' : 'Order'}: ${order.orderNumber}',
                          style:
                              TextStyle(color: tokens.textMuted, fontSize: 12),
                        ),
                      ],
                      if (order.weightRangeLabel != null) ...[
                        const SizedBox(height: 4),
                        Text(
                          '${isAr ? 'الوزن التقديري' : 'Parcel Weight'}: ${order.weightRangeLabel}',
                          style: TextStyle(
                              color: tokens.textSecondary, fontSize: 12),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 12),

                // Customer & Address
                if (order.customerName != null ||
                    order.deliveryAddress != null) ...[
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          strings.customerInfoTitle,
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(height: 6),
                        if (order.customerName != null)
                          Text(order.customerName!),
                        if (order.customerPhone != null) ...[
                          const SizedBox(height: 4),
                          InkWell(
                            onTap: () {
                              Clipboard.setData(
                                  ClipboardData(text: order.customerPhone!));
                              ShaabyatiToast.show(
                                context,
                                message:
                                    isAr ? 'تم نسخ الرقم' : 'Phone copied',
                              );
                            },
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  order.customerPhone!,
                                  style: const TextStyle(color: AppColors.info),
                                ),
                                const SizedBox(width: 6),
                                const Icon(Icons.copy,
                                    size: 14, color: AppColors.info),
                              ],
                            ),
                          ),
                        ],
                        if (order.deliveryAddress != null &&
                            order.deliveryAddress!.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Text(
                            order.deliveryAddress!,
                            style: TextStyle(
                                color: tokens.textSecondary, fontSize: 13),
                          ),
                        ],
                        if (order.customerNotes != null &&
                            order.customerNotes!.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Text(
                            '${isAr ? 'ملاحظات' : 'Notes'}: ${order.customerNotes}',
                            style: TextStyle(
                                color: tokens.textMuted, fontSize: 12),
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                ],

                // Items & Totals
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: tokens.surfaceElevated,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: tokens.borderSubtle),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        strings.orderItemsTitle,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 8),
                      for (final item in order.items) ...[
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    '${item.quantity}x ${item.displayName(isAr)}',
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w600),
                                  ),
                                  if (item.sellerSku != null)
                                    Text(
                                      'SKU: ${item.sellerSku}',
                                      style: TextStyle(
                                          color: tokens.textMuted,
                                          fontSize: 11),
                                    ),
                                ],
                              ),
                            ),
                            Text(
                              '${item.totalPrice.toStringAsFixed(2)} EGP',
                              style:
                                  const TextStyle(fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                        const Divider(height: 14),
                      ],
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(isAr ? 'الإجمالي' : 'Total',
                              style:
                                  const TextStyle(fontWeight: FontWeight.w800)),
                          Text(
                            '${order.totalAmount.toStringAsFixed(2)} EGP',
                            style: const TextStyle(
                              color: AppColors.accent,
                              fontWeight: FontWeight.w800,
                              fontSize: 16,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),

                if (order.activeNegotiation != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppColors.accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: AppColors.accent.withValues(alpha: 0.4),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.price_change_outlined,
                                color: AppColors.accent, size: 20),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                isAr
                                    ? 'طلب تعديل السعر من العميل'
                                    : 'Customer Price Adjustment Request',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          [
                            if (order.activeNegotiation!.originalUnitPrice !=
                                null)
                              '${isAr ? 'الأصلي' : 'Original'}: ${order.activeNegotiation!.originalUnitPrice!.toStringAsFixed(0)} EGP',
                            if (order.activeNegotiation!.proposedUnitPrice !=
                                null)
                              '${isAr ? 'المقترح' : 'Proposed'}: ${order.activeNegotiation!.proposedUnitPrice!.toStringAsFixed(0)} EGP',
                          ].join(' → '),
                          style: const TextStyle(
                            color: AppColors.accent,
                            fontWeight: FontWeight.w700,
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(height: 10),
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: () => context.push(
                                '/negotiations/${order.activeNegotiation!.id}'),
                            icon: const Icon(Icons.chat_outlined, size: 18),
                            label: Text(isAr
                                ? 'فتح المحادثة والرد على العرض'
                                : 'Open Chat & Respond'),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                if (order.isCourierDelivery &&
                    (order.driver != null ||
                        order.status == 'handed_to_courier' ||
                        order.status == 'out_for_delivery')) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: (order.driver != null
                              ? AppColors.success
                              : AppColors.info)
                          .withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: (order.driver != null
                                ? AppColors.success
                                : AppColors.info)
                            .withValues(alpha: 0.35),
                      ),
                    ),
                    child: order.driver != null
                        ? Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                isAr
                                    ? 'تم تعيين المندوب: ${order.driver!.localizedName(isAr)}'
                                    : 'Driver Assigned: ${order.driver!.localizedName(isAr)}',
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                [
                                  if (order.driver!.phone != null)
                                    order.driver!.phone!,
                                  if (order.driver!.vehiclePlate != null)
                                    order.driver!.vehiclePlate!,
                                  if (order.driver!.assignmentStatus != null)
                                    order.driver!.assignmentStatus!
                                        .replaceAll('_', ' '),
                                ].join(' • '),
                                style: const TextStyle(fontSize: 12),
                              ),
                              if (order.driver!.pickupHandoffCode != null) ...[
                                const SizedBox(height: 10),
                                Container(
                                  width: double.infinity,
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 10,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.accent.withValues(alpha: 0.16),
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(
                                      color: AppColors.accent.withValues(alpha: 0.5),
                                    ),
                                  ),
                                  child: Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    children: [
                                      Text(
                                        isAr
                                            ? 'رمز تسليم الطلب للمندوب'
                                            : 'Driver Pickup Handoff Code',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      Text(
                                        order.driver!.pickupHandoffCode!,
                                        style: const TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.w900,
                                          letterSpacing: 3,
                                          color: AppColors.accent,
                                          fontFeatures: [
                                            FontFeature.tabularFigures(),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ],
                          )
                        : Text(
                            strings.awaitingDriverDeliveryNote,
                            style: const TextStyle(fontSize: 12),
                          ),
                  ),
                ],

                // Server-driven Action Buttons
                const SizedBox(height: 16),
                if (order.allowedTransitions.contains('confirmed'))
                  ElevatedButton(
                    onPressed: _acting
                        ? null
                        : () {
                            if (order.isCourierDelivery) {
                              _confirmWithWeightSheet(strings, weightRanges);
                            } else {
                              _performTransition(
                                strings: strings,
                                targetStatus: 'confirmed',
                              );
                            }
                          },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.accent,
                      foregroundColor: AppColors.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(
                      strings.confirmOrderBtn,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (order.allowedTransitions.contains('in_preparation'))
                  ElevatedButton(
                    onPressed: _acting
                        ? null
                        : () => _performTransition(
                              strings: strings,
                              targetStatus: 'in_preparation',
                            ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.accent,
                      foregroundColor: AppColors.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(
                      strings.startPrepBtn,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (order.allowedTransitions.contains('ready_for_pickup'))
                  ElevatedButton(
                    onPressed: _acting
                        ? null
                        : () => _performTransition(
                              strings: strings,
                              targetStatus: 'ready_for_pickup',
                            ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.accent,
                      foregroundColor: AppColors.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(
                      strings.markReadyPickupBtn,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (order.allowedTransitions.contains('handed_to_courier'))
                  ElevatedButton(
                    onPressed: _acting
                        ? null
                        : () => _performTransition(
                              strings: strings,
                              targetStatus: 'handed_to_courier',
                            ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.accent,
                      foregroundColor: AppColors.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(
                      strings.handOverDriverBtn,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (order.canVerifyPickupOtp)
                  ElevatedButton(
                    onPressed:
                        _acting ? null : () => _verifyPickupOtpSheet(strings),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.success,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(
                      strings.verifyPickupOtpBtn,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (order.allowedTransitions.contains('cancelled')) ...[
                  const SizedBox(height: 8),
                  OutlinedButton(
                    onPressed: _acting ? null : () => _confirmCancel(strings),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.error,
                      side: const BorderSide(color: AppColors.error),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(strings.cancelOrderBtn),
                  ),
                ],

                // Status History
                if (order.statusHistory.isNotEmpty) ...[
                  const SizedBox(height: 20),
                  Text(
                    strings.orderHistoryTitle,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 8),
                  for (final h in order.statusHistory)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Row(
                        children: [
                          const Icon(Icons.circle,
                              size: 8, color: AppColors.accent),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              '${h.toStatus.replaceAll('_', ' ')}${h.notes != null && h.notes!.isNotEmpty ? ' — ${h.notes}' : ''}',
                              style: TextStyle(
                                  color: tokens.textSecondary, fontSize: 12),
                            ),
                          ),
                        ],
                      ),
                    ),
                ],
              ],
            ),
          ),
    );
  }
}
