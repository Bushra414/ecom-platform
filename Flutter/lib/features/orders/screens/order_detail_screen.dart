import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/smart_network_image.dart';
import 'orders_screen.dart';

const List<Map<String, String>> _refundReasonOptions = [
  {
    'value': 'defective',
    'en': 'Defective / not working',
    'ar': 'معيب / لا يعمل',
  },
  {
    'value': 'wrong_item',
    'en': 'Wrong item received',
    'ar': 'تم استلام منتج خاطئ',
  },
  {
    'value': 'not_as_described',
    'en': 'Not as described',
    'ar': 'غير مطابق للوصف',
  },
  {
    'value': 'damaged_in_transit',
    'en': 'Damaged in transit',
    'ar': 'تالف أثناء الشحن',
  },
  {
    'value': 'missing_parts',
    'en': 'Missing parts / accessories',
    'ar': 'أجزاء أو ملحقات ناقصة',
  },
  {
    'value': 'other',
    'en': 'Other reason',
    'ar': 'سبب آخر',
  },
];

class OrderDetailScreen extends ConsumerStatefulWidget {
  final String orderId;

  const OrderDetailScreen({super.key, required this.orderId});

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  Map<String, dynamic>? _order;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res =
          await ref.read(dioProvider).get(ApiEndpoints.orderDetail(widget.orderId));
      if (!mounted) return;
      setState(() {
        _order = res.data?['data'] as Map<String, dynamic>?;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = (e.response?.data is Map<String, dynamic>
                ? e.response?.data['message'] as String?
                : null) ??
            'Failed to load order details';
      });
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _cancelSuborder(String suborderId, bool isAr) async {
    final controller = TextEditingController();
    final reason = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(isAr ? 'إلغاء الشحنة' : 'Cancel Suborder'),
        content: TextField(
          controller: controller,
          decoration: InputDecoration(
            labelText: isAr ? 'سبب الإلغاء' : 'Reason for cancellation',
            border: const OutlineInputBorder(),
          ),
          maxLines: 2,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(isAr ? 'تراجع' : 'Back'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, controller.text.trim()),
            child: Text(isAr ? 'تأكيد الإلغاء' : 'Confirm Cancel'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (reason == null || reason.isEmpty) return;

    try {
      await ref.read(dioProvider).post(
        ApiEndpoints.cancelSuborder(widget.orderId, suborderId),
        data: {'reason': reason},
      );
      ref.invalidate(ordersListProvider);
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(isAr ? 'تم إلغاء الشحنة.' : 'Suborder cancelled.'),
        ),
      );
    } on DioException catch (e) {
      if (!mounted) return;
      final msg = e.response?.data is Map<String, dynamic>
          ? (e.response?.data['message'] as String?)
          : null;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg ?? 'Unable to cancel suborder')),
      );
    }
  }

  Future<void> _requestRefund(Map<String, dynamic> suborder, bool isAr) async {
    final suborderId = suborder['id'].toString();
    final remainingRefundable =
        (suborder['remaining_refundable_amount'] as num?)?.toDouble() ??
            (suborder['total_amount'] as num?)?.toDouble() ??
            0.0;

    final payload = await showDialog<
        ({
          String reason,
          String description,
          String amountText,
          List<XFile> images,
        })>(
      context: context,
      builder: (_) => _RefundRequestDialog(
        isAr: isAr,
        remainingRefundable: remainingRefundable,
      ),
    );
    if (payload == null) return;

    try {
      final formData = FormData();
      formData.fields.add(MapEntry('reason', payload.reason));
      if (payload.description.isNotEmpty) {
        formData.fields.add(MapEntry('description', payload.description));
      }
      if (payload.amountText.isNotEmpty) {
        formData.fields.add(MapEntry('amount', payload.amountText));
      }
      for (final file in payload.images.take(3)) {
        formData.files.add(
          MapEntry(
            'evidence[]',
            await MultipartFile.fromFile(file.path, filename: file.name),
          ),
        );
      }

      await ref.read(dioProvider).post(
            ApiEndpoints.refundSuborder(widget.orderId, suborderId),
            data: formData,
          );
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              isAr ? 'تم إرسال طلب الاسترجاع.' : 'Refund request submitted.'),
        ),
      );
    } on DioException catch (e) {
      if (!mounted) return;
      final msg = e.response?.data is Map<String, dynamic>
          ? (e.response?.data['message'] as String?)
          : null;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg ?? 'Unable to submit refund request')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          _order != null
              ? '#${_order!['order_number'] ?? widget.orderId}'
              : (isAr ? 'تفاصيل الطلب' : 'Order Details'),
        ),
      ),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : _error != null || _order == null
              ? Center(child: Text(_error ?? 'Order not found'))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      _SummaryCard(order: _order!, strings: strings, isAr: isAr),
                      const SizedBox(height: 16),
                      ...((_order!['suborders'] as List<dynamic>? ?? [])
                          .whereType<Map<String, dynamic>>()
                          .map(
                            (sub) => _SuborderCard(
                              suborder: sub,
                              strings: strings,
                              isAr: isAr,
                              onCancel: () =>
                                  _cancelSuborder(sub['id'].toString(), isAr),
                              onRefund: () => _requestRefund(sub, isAr),
                            ),
                          )),
                    ],
                  ),
                ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  final Map<String, dynamic> order;
  final AppStrings strings;
  final bool isAr;

  const _SummaryCard({
    required this.order,
    required this.strings,
    required this.isAr,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  order['status_label'] as String? ??
                      order['status'] as String? ??
                      '',
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    color: AppColors.accentHover,
                  ),
                ),
                Text(
                  '${((order['total_amount'] as num?)?.toDouble() ?? 0).round()} ${strings.egpCurrency}',
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ],
            ),
            const Divider(height: 20),
            _row(
              isAr ? 'طريقة الدفع' : 'Payment Method',
              order['payment_method']?.toString() ?? '-',
            ),
            _row(
              isAr ? 'المجموع الفرعي' : 'Subtotal',
              '${((order['subtotal'] as num?)?.toDouble() ?? 0).round()} ${strings.egpCurrency}',
            ),
            _row(
              isAr ? 'رسوم الشحن' : 'Shipping',
              '${((order['shipping_fee'] as num?)?.toDouble() ?? 0).round()} ${strings.egpCurrency}',
            ),
          ],
        ),
      ),
    );
  }

  Widget _row(String k, String v) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(k, style: const TextStyle(color: AppColors.textMutedLight)),
          Text(v, style: const TextStyle(fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}

class _SuborderCard extends StatelessWidget {
  final Map<String, dynamic> suborder;
  final AppStrings strings;
  final bool isAr;
  final VoidCallback onCancel;
  final VoidCallback onRefund;

  const _SuborderCard({
    required this.suborder,
    required this.strings,
    required this.isAr,
    required this.onCancel,
    required this.onRefund,
  });

  @override
  Widget build(BuildContext context) {
    final store = suborder['store'] as Map<String, dynamic>?;
    final storeName = isAr
        ? (store?['name_ar'] as String? ?? 'متجر')
        : (store?['name_en'] as String? ?? 'Store');
    final items = (suborder['items'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final canCancel = suborder['can_cancel'] as bool? ?? false;
    final hasOpenRefund = suborder['has_open_refund'] as bool? ?? false;
    final canRefund =
        (suborder['can_request_return'] as bool? ?? false) && !hasOpenRefund;
    final otp = suborder['delivery_otp'] as String?;
    final otpVerifiedAt = suborder['delivery_otp_verified_at'] as String?;
    final pickupCode = suborder['pickup_code'] as String?;
    final statusHistory = (suborder['status_history'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();
    final refundRequests = (suborder['refund_requests'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        storeName,
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 15,
                        ),
                      ),
                      if (suborder['suborder_number'] != null)
                        Text(
                          '#${suborder['suborder_number']}',
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.textMutedLight,
                          ),
                        ),
                    ],
                  ),
                ),
                Text(
                  suborder['status_label'] as String? ??
                      suborder['status'] as String? ??
                      '',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppColors.accentHover,
                  ),
                ),
              ],
            ),
            if (otp != null && otp.isNotEmpty) ...[
              const SizedBox(height: 6),
              Row(
                children: [
                  Text(
                    '${isAr ? 'رمز تأكيد التسليم (OTP):' : 'Delivery OTP:'} $otp',
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      color: Colors.green,
                    ),
                  ),
                  if (otpVerifiedAt != null && otpVerifiedAt.isNotEmpty) ...[
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.green.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isAr ? 'تم التحقق' : 'Verified',
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Colors.green,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ],
            if (pickupCode != null && pickupCode.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                '${isAr ? 'كود الاستلام من الفرع:' : 'Pickup Code:'} $pickupCode',
                style: const TextStyle(
                  fontWeight: FontWeight.w700,
                  color: Colors.green,
                ),
              ),
            ],
            const Divider(height: 18),
            ...items.map((item) {
              final rawColor = item['selected_color'];
              String? colorLabel;
              if (rawColor is Map<String, dynamic>) {
                colorLabel = isAr
                    ? (rawColor['name_ar'] as String? ??
                        rawColor['name'] as String?)
                    : (rawColor['name_en'] as String? ??
                        rawColor['name'] as String?);
              } else if (rawColor is String && rawColor.trim().isNotEmpty) {
                colorLabel = rawColor.trim();
              }
              final imageUrl = item['image_url'] as String?;

              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 5),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: SizedBox(
                        width: 44,
                        height: 44,
                        child: SmartNetworkImage(
                          imageUrl: imageUrl,
                          fit: BoxFit.cover,
                          fallback: Container(
                            color: Colors.grey.withValues(alpha: 0.12),
                            child: const Icon(
                              Icons.inventory_2_outlined,
                              size: 20,
                              color: AppColors.textMutedLight,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${item['quantity']}x ${isAr ? (item['product_name_ar'] ?? '') : (item['product_name_en'] ?? '')}',
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                          if (colorLabel != null && colorLabel.isNotEmpty)
                            Text(
                              isAr ? 'اللون: $colorLabel' : 'Color: $colorLabel',
                              style: const TextStyle(
                                fontSize: 11,
                                color: AppColors.textMutedLight,
                              ),
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      '${((item['total_price'] as num?)?.toDouble() ?? 0).round()} ${strings.egpCurrency}',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              );
            }),
            if (statusHistory.isNotEmpty) ...[
              const Divider(height: 18),
              Text(
                isAr ? 'تتبع الحالة' : 'Status Timeline',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 6),
              ...statusHistory.map((h) {
                final toStatus = (h['to_status'] as String? ?? '')
                    .replaceAll('_', ' ');
                final notes = h['notes'] as String?;
                final createdAt = h['created_at'] as String?;
                final dateLabel = (createdAt != null && createdAt.length >= 10)
                    ? createdAt.substring(0, 10)
                    : '';
                return Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Padding(
                        padding: EdgeInsets.only(top: 5),
                        child: Icon(
                          Icons.circle,
                          size: 7,
                          color: AppColors.accentHover,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          notes != null && notes.isNotEmpty
                              ? '$toStatus — $notes'
                              : toStatus,
                          style: const TextStyle(fontSize: 12),
                        ),
                      ),
                      if (dateLabel.isNotEmpty)
                        Text(
                          dateLabel,
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.textMutedLight,
                          ),
                        ),
                    ],
                  ),
                );
              }),
            ],
            if (refundRequests.isNotEmpty) ...[
              const Divider(height: 18),
              Text(
                isAr ? 'طلبات الاسترجاع والاسترداد' : 'Refund Requests',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 6),
              ...refundRequests.map((req) {
                final reqStatus = req['status'] as String? ?? '';
                final reason = req['reason'] as String? ?? '';
                final amount = (req['amount'] as num?)?.toDouble() ?? 0;
                final desc = req['description'] as String?;
                final merchantNotes = req['merchant_notes'] as String?;
                final adminNotes = req['admin_notes'] as String?;
                final customerMedia =
                    (req['evidence_media'] as List<dynamic>? ?? [])
                        .whereType<String>()
                        .toList();
                final merchantMedia =
                    (req['merchant_evidence_media'] as List<dynamic>? ?? [])
                        .whereType<String>()
                        .toList();

                return Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.amber.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: Colors.amber.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            reason.replaceAll('_', ' '),
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                          Text(
                            '${reqStatus.replaceAll('_', ' ')} • ${amount.toStringAsFixed(0)} ${strings.egpCurrency}',
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 11,
                              color: AppColors.accentHover,
                            ),
                          ),
                        ],
                      ),
                      if (desc != null && desc.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(desc, style: const TextStyle(fontSize: 12)),
                      ],
                      if (customerMedia.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: customerMedia
                              .map(
                                (url) => ClipRRect(
                                  borderRadius: BorderRadius.circular(6),
                                  child: SizedBox(
                                    width: 48,
                                    height: 48,
                                    child: SmartNetworkImage(
                                      imageUrl: url,
                                      fit: BoxFit.cover,
                                      fallback: const SizedBox.shrink(),
                                    ),
                                  ),
                                ),
                              )
                              .toList(),
                        ),
                      ],
                      if (merchantNotes != null &&
                          merchantNotes.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          '${isAr ? 'رد التاجر:' : 'Merchant:'} $merchantNotes',
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                      if (merchantMedia.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: merchantMedia
                              .map(
                                (url) => ClipRRect(
                                  borderRadius: BorderRadius.circular(6),
                                  child: SizedBox(
                                    width: 48,
                                    height: 48,
                                    child: SmartNetworkImage(
                                      imageUrl: url,
                                      fit: BoxFit.cover,
                                      fallback: const SizedBox.shrink(),
                                    ),
                                  ),
                                ),
                              )
                              .toList(),
                        ),
                      ],
                      if (adminNotes != null && adminNotes.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          '${isAr ? 'قرار الإدارة:' : 'Admin decision:'} $adminNotes',
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: Colors.blueGrey,
                          ),
                        ),
                      ],
                    ],
                  ),
                );
              }),
            ],
            if (hasOpenRefund) ...[
              const SizedBox(height: 6),
              Text(
                isAr
                    ? 'يوجد طلب استرجاع قيد المراجعة لهذه الشحنة.'
                    : 'A refund request is currently open for this shipment.',
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textMutedLight,
                ),
              ),
            ],
            if (canCancel || canRefund) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  if (canCancel)
                    OutlinedButton(
                      onPressed: onCancel,
                      child: Text(isAr ? 'إلغاء الشحنة' : 'Cancel'),
                    ),
                  if (canCancel && canRefund) const SizedBox(width: 8),
                  if (canRefund)
                    OutlinedButton(
                      onPressed: onRefund,
                      child: Text(isAr ? 'طلب إرجاع' : 'Request Refund'),
                    ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _RefundRequestDialog extends StatefulWidget {
  final bool isAr;
  final double remainingRefundable;

  const _RefundRequestDialog({
    required this.isAr,
    required this.remainingRefundable,
  });

  @override
  State<_RefundRequestDialog> createState() => _RefundRequestDialogState();
}

class _RefundRequestDialogState extends State<_RefundRequestDialog> {
  late final TextEditingController _descCtrl;
  late final TextEditingController _amountCtrl;
  final ImagePicker _picker = ImagePicker();
  final List<XFile> _pickedImages = [];
  String _selectedReason = 'defective';
  String? _dialogError;

  @override
  void initState() {
    super.initState();
    _descCtrl = TextEditingController();
    _amountCtrl = TextEditingController(
      text: widget.remainingRefundable > 0
          ? widget.remainingRefundable.toStringAsFixed(2)
          : '',
    );
  }

  @override
  void dispose() {
    _descCtrl.dispose();
    _amountCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isAr = widget.isAr;
    final remainingRefundable = widget.remainingRefundable;

    return AlertDialog(
      title: Text(isAr ? 'طلب إرجاع واسترداد' : 'Request Refund'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DropdownButtonFormField<String>(
              initialValue: _selectedReason,
              isExpanded: true,
              decoration: InputDecoration(
                labelText: isAr ? 'سبب الاسترجاع' : 'Reason',
                border: const OutlineInputBorder(),
              ),
              items: _refundReasonOptions
                  .map(
                    (opt) => DropdownMenuItem<String>(
                      value: opt['value'],
                      child: Text(isAr ? opt['ar']! : opt['en']!),
                    ),
                  )
                  .toList(),
              onChanged: (val) {
                if (val == null) return;
                setState(() {
                  _selectedReason = val;
                });
              },
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _amountCtrl,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: isAr
                    ? 'مبلغ الاسترداد (اختياري)'
                    : 'Refund amount (optional)',
                helperText: remainingRefundable > 0
                    ? (isAr
                        ? 'الحد الأقصى: ${remainingRefundable.toStringAsFixed(2)} ج.م'
                        : 'Max: EGP ${remainingRefundable.toStringAsFixed(2)}')
                    : null,
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _descCtrl,
              decoration: InputDecoration(
                labelText: isAr ? 'تفاصيل إضافية' : 'Description (optional)',
                border: const OutlineInputBorder(),
              ),
              maxLines: 2,
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _pickedImages.length >= 3
                  ? null
                  : () async {
                      final remainingSlots = 3 - _pickedImages.length;
                      final files = await _picker.pickMultiImage(
                        imageQuality: 85,
                        maxWidth: 1600,
                        limit: remainingSlots > 1 ? remainingSlots : null,
                      );
                      if (files.isEmpty || !mounted) return;
                      setState(() {
                        for (final f in files) {
                          if (_pickedImages.length < 3) {
                            _pickedImages.add(f);
                          }
                        }
                      });
                    },
              icon: const Icon(Icons.add_photo_alternate_outlined),
              label: Text(
                isAr
                    ? 'إضافة صور (${_pickedImages.length}/3)'
                    : 'Add photo evidence (${_pickedImages.length}/3)',
              ),
            ),
            if (_pickedImages.isNotEmpty) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (int i = 0; i < _pickedImages.length; i++)
                    Stack(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.file(
                            File(_pickedImages[i].path),
                            width: 56,
                            height: 56,
                            fit: BoxFit.cover,
                          ),
                        ),
                        Positioned(
                          top: -6,
                          right: -6,
                          child: IconButton(
                            iconSize: 18,
                            padding: EdgeInsets.zero,
                            constraints: const BoxConstraints(
                              minWidth: 24,
                              minHeight: 24,
                            ),
                            icon: const Icon(
                              Icons.cancel,
                              color: Colors.red,
                            ),
                            onPressed: () {
                              setState(() {
                                _pickedImages.removeAt(i);
                              });
                            },
                          ),
                        ),
                      ],
                    ),
                ],
              ),
            ],
            if (_dialogError != null) ...[
              const SizedBox(height: 8),
              Text(
                _dialogError!,
                style: const TextStyle(color: Colors.red, fontSize: 12),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(isAr ? 'إلغاء' : 'Cancel'),
        ),
        ElevatedButton(
          onPressed: () {
            final amountRaw = _amountCtrl.text.trim();
            if (amountRaw.isNotEmpty) {
              final parsed = double.tryParse(amountRaw);
              if (parsed == null ||
                  parsed < 1 ||
                  (remainingRefundable > 0 &&
                      parsed > remainingRefundable + 0.001)) {
                setState(() {
                  _dialogError = isAr
                      ? 'يرجى إدخال مبلغ صحيح بين 1 و ${remainingRefundable.toStringAsFixed(2)}'
                      : 'Enter a valid amount between 1 and ${remainingRefundable.toStringAsFixed(2)}';
                });
                return;
              }
            }
            Navigator.pop(context, (
              reason: _selectedReason,
              description: _descCtrl.text.trim(),
              amountText: amountRaw,
              images: List<XFile>.from(_pickedImages),
            ));
          },
          child: Text(isAr ? 'إرسال الطلب' : 'Submit'),
        ),
      ],
    );
  }
}
