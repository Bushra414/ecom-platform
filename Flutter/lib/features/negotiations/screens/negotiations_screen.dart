import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/reverb_socket_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../auth/providers/auth_provider.dart';

final negotiationsListProvider =
    FutureProvider<List<Map<String, dynamic>>>((ref) async {
  final auth = ref.watch(authProvider);
  if (!auth.isAuthenticated) return const [];
  final res = await ref.read(dioProvider).get(ApiEndpoints.negotiations);
  final raw = (res.data?['data'] as List<dynamic>?) ?? [];
  return raw.whereType<Map<String, dynamic>>().toList();
});

class NegotiationsScreen extends ConsumerWidget {
  const NegotiationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final auth = ref.watch(authProvider);
    final listAsync = ref.watch(negotiationsListProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.negotiationsTitle),
      ),
      body: !auth.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.forum_outlined,
                        size: 52, color: AppColors.accent),
                    const SizedBox(height: 12),
                    Text(strings.signInRequiredTitle,
                        style: const TextStyle(
                            fontSize: 17, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => context.push('/login'),
                      child: Text(strings.signInButton),
                    ),
                  ],
                ),
              ),
            )
          : listAsync.when(
              loading: () => const Center(child: ShaabyatiLoader()),
              error: (_, _) => Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      isAr
                          ? 'تعذر تحميل المفاوضات'
                          : 'Could not load conversations',
                      style: const TextStyle(color: AppColors.textMutedLight),
                    ),
                    const SizedBox(height: 8),
                    TextButton(
                      onPressed: () => ref.invalidate(negotiationsListProvider),
                      child: Text(strings.retry),
                    ),
                  ],
                ),
              ),
              data: (items) {
                if (items.isEmpty) {
                  return RefreshIndicator(
                    onRefresh: () => ref.refresh(negotiationsListProvider.future),
                    child: ListView(
                      padding: const EdgeInsets.all(32),
                      children: [
                        SizedBox(
                          height: MediaQuery.of(context).size.height * 0.5,
                          child: Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.forum_outlined,
                                    size: 52, color: AppColors.accent),
                                const SizedBox(height: 12),
                                Text(
                                  isAr
                                      ? 'لا توجد محادثات أو مفاوضات حالياً. يمكنك بدء محادثة من صفحة أي منتج أو طلب.'
                                      : 'No conversations yet. Start negotiating from any store product offer or order.',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                      color: AppColors.textMutedLight),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                return RefreshIndicator(
                  onRefresh: () => ref.refresh(negotiationsListProvider.future),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final neg = items[idx];
                      final store = neg['store'] as Map<String, dynamic>?;
                      final listing = neg['listing'] as Map<String, dynamic>?;
                      final order = neg['order'] as Map<String, dynamic>?;
                      final storeName = isAr
                          ? (store?['name_ar'] as String? ?? 'متجر')
                          : (store?['name_en'] as String? ?? 'Store');
                      final itemName = listing != null
                          ? (isAr
                              ? (listing['product_name_ar'] as String? ?? '')
                              : (listing['product_name_en'] as String? ?? ''))
                          : null;
                      final status = neg['status']?.toString() ?? 'pending';
                      final statusLabel =
                          neg['status_label']?.toString() ?? status;
                      final acceptedPrice =
                          (neg['accepted_unit_price'] as num?)?.toDouble();
                      final proposedPrice =
                          (neg['proposed_unit_price'] as num?)?.toDouble();

                      return Card(
                        child: ListTile(
                          leading: CircleAvatar(
                            backgroundColor:
                                AppColors.accent.withValues(alpha: 0.16),
                            child: const Icon(Icons.forum_outlined,
                                color: AppColors.accentHover),
                          ),
                          title: Row(
                            children: [
                              Expanded(
                                child: Text(
                                  storeName,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w800),
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: status == 'accepted'
                                      ? AppColors.success.withValues(alpha: 0.14)
                                      : AppColors.accent.withValues(alpha: 0.14),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  statusLabel,
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: status == 'accepted'
                                        ? AppColors.success
                                        : AppColors.accentHover,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          subtitle: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              if (itemName != null && itemName.isNotEmpty)
                                Text(
                                  '$itemName (${neg['quantity'] ?? 1}×)',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              if (order != null)
                                Text(
                                  '${isAr ? 'الطلب:' : 'Order:'} #${order['order_number']}',
                                  style: const TextStyle(fontSize: 11.5),
                                ),
                              if (acceptedPrice != null)
                                Text(
                                  '${isAr ? 'السعر المتفق عليه:' : 'Agreed:'} ${acceptedPrice.round()} ${strings.egpCurrency}',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.success,
                                  ),
                                )
                              else if (proposedPrice != null)
                                Text(
                                  '${isAr ? 'العرض الحالي:' : 'Current Offer:'} ${proposedPrice.round()} ${strings.egpCurrency}',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.accentHover,
                                  ),
                                ),
                            ],
                          ),
                          trailing: const Icon(Icons.chevron_right_rounded),
                          onTap: () =>
                              context.push('/negotiations/${neg['id']}'),
                        ),
                      );
                    },
                  ),
                );
              },
            ),
    );
  }
}

class NegotiationThreadScreen extends ConsumerStatefulWidget {
  final String negotiationId;

  const NegotiationThreadScreen({super.key, required this.negotiationId});

  @override
  ConsumerState<NegotiationThreadScreen> createState() =>
      _NegotiationThreadScreenState();
}

class _NegotiationThreadScreenState
    extends ConsumerState<NegotiationThreadScreen> {
  final TextEditingController _msgCtrl = TextEditingController();
  Map<String, dynamic>? _thread;
  List<Map<String, dynamic>> _attachableOrders = [];
  List<Map<String, dynamic>> _attachableListings = [];
  String? _selectedOrderId;
  String? _selectedOrderLabel;
  String? _selectedListingId;
  String? _selectedListingLabel;
  bool _loading = true;
  bool _sending = false;
  String? _error;
  ReverbSocketSubscription? _socketSub;

  @override
  void initState() {
    super.initState();
    _load();
    Future.microtask(() {
      if (!mounted) return;
      final factory = ref.read(reverbSocketFactoryProvider);
      _socketSub = factory(
        channelName: 'private-negotiations.${widget.negotiationId}',
        onEvent: (_) {
          if (mounted) _load(silent: true);
        },
      )..connect();
    });
  }

  @override
  void dispose() {
    _socketSub?.dispose();
    _msgCtrl.dispose();
    super.dispose();
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final dio = ref.read(dioProvider);
      final results = await Future.wait([
        dio.get(ApiEndpoints.negotiationDetail(widget.negotiationId)),
        dio.get(ApiEndpoints.negotiationAttachables(widget.negotiationId)),
      ]);
      if (!mounted) return;
      final threadData = results[0].data?['data'] as Map<String, dynamic>?;
      final attachData =
          results[1].data?['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _thread = threadData;
        _attachableOrders = (attachData['orders'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        _attachableListings = (attachData['listings'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.response?.data?['message']?.toString() ??
            'Failed to load conversation';
      });
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _sendMessage(bool isAr) async {
    final text = _msgCtrl.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final res = await ref.read(dioProvider).post(
        ApiEndpoints.negotiationMessages(widget.negotiationId),
        data: {
          'body': text,
          if (_selectedOrderId != null) 'attached_order_id': _selectedOrderId,
          if (_selectedListingId != null)
            'attached_listing_id': _selectedListingId,
        },
      );
      if (!mounted) return;
      setState(() {
        _thread = res.data?['data'] as Map<String, dynamic>?;
        _msgCtrl.clear();
        _selectedOrderId = null;
        _selectedOrderLabel = null;
        _selectedListingId = null;
        _selectedListingLabel = null;
      });
      ref.invalidate(negotiationsListProvider);
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              isAr ? 'تعذر إرسال الرسالة.' : 'Could not send message.'),
        ),
      );
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _openOfferDialog(bool isAr, AppStrings strings) async {
    final currentProposed = (_thread?['proposed_total'] as num?)?.toDouble() ??
        (_thread?['proposed_unit_price'] as num?)?.toDouble();
    final originalPrice = (_thread?['original_total'] as num?)?.toDouble() ??
        (_thread?['original_unit_price'] as num?)?.toDouble();
    final priceCtrl = TextEditingController(
        text: (currentProposed ?? originalPrice ?? '').toString());

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(isAr ? 'تقديم عرض إجمالي' : 'Submit Combined Price Offer'),
        content: TextField(
          controller: priceCtrl,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
            labelText: isAr
                ? 'الإجمالي المقترح للمنتجات (${strings.egpCurrency})'
                : 'Proposed Combined Total (${strings.egpCurrency})',
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(isAr ? 'إلغاء' : 'Cancel'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(isAr ? 'إرسال العرض' : 'Send Offer'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) {
      priceCtrl.dispose();
      return;
    }

    try {
      final price = double.tryParse(priceCtrl.text.trim());
      if (price == null || price <= 0) return;

      final res = await ref.read(dioProvider).post(
        ApiEndpoints.negotiationOffers(widget.negotiationId),
        data: {
          'offered_total': price,
        },
      );
      if (!mounted) return;
      setState(() => _thread = res.data?['data'] as Map<String, dynamic>?);
      ref.invalidate(negotiationsListProvider);
    } on DioException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              e.response?.data?['message']?.toString() ?? 'Offer failed'),
        ),
      );
    } finally {
      priceCtrl.dispose();
    }
  }

  Future<void> _performAction(String endpoint, String successMsg) async {
    try {
      final res = await ref.read(dioProvider).post(endpoint);
      if (!mounted) return;
      setState(() => _thread = res.data?['data'] as Map<String, dynamic>?);
      ref.invalidate(negotiationsListProvider);
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(successMsg)));
    } on DioException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              e.response?.data?['message']?.toString() ?? 'Action failed'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final store = _thread?['store'] as Map<String, dynamic>?;
    final suborder = _thread?['suborder'] as Map<String, dynamic>?;
    final order = _thread?['order'] as Map<String, dynamic>?;
    final storeName = store != null
        ? (isAr
            ? (store['name_ar'] as String? ?? 'متجر')
            : (store['name_en'] as String? ?? 'Store'))
        : strings.negotiationsTitle;
    final status = _thread?['status']?.toString() ?? '';
    final statusLabel = _thread?['status_label']?.toString() ?? status;
    final lastOfferBy = _thread?['last_offer_by']?.toString();
    final isSuborderPending = suborder?['status']?.toString() == 'pending';
    final isInteractable = (_thread?['is_interactable'] as bool?) ??
        ((status == 'pending' || status == 'countered') && isSuborderPending);
    final proposedPrice = (_thread?['proposed_total'] as num?)?.toDouble() ??
        (_thread?['proposed_unit_price'] as num?)?.toDouble();
    final acceptedPrice = (_thread?['accepted_total'] as num?)?.toDouble() ??
        (_thread?['accepted_unit_price'] as num?)?.toDouble();
    final messages = (_thread?['messages'] as List<dynamic>? ?? [])
        .whereType<Map<String, dynamic>>()
        .toList();

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(storeName, style: const TextStyle(fontSize: 15)),
            if (statusLabel.isNotEmpty)
              Text(statusLabel, style: const TextStyle(fontSize: 11)),
          ],
        ),
        actions: [
          if ((status == 'pending' || status == 'countered') &&
              isSuborderPending)
            TextButton(
              onPressed: () => _openOfferDialog(isAr, strings),
              child: Text(isAr ? 'تقديم عرض' : 'Offer'),
            ),
        ],
      ),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : _error != null || _thread == null
              ? Center(child: Text(_error ?? 'Conversation not found'))
              : Column(
                  children: [
                    if (status == 'accepted' && acceptedPrice != null)
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(12),
                        color: AppColors.success.withValues(alpha: 0.12),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${isAr ? 'تم تحديث إجمالي الطلب:' : 'Order Total Updated:'} ${acceptedPrice.round()} ${strings.egpCurrency}',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.success,
                                ),
                              ),
                            ),
                            if (order?['id'] != null)
                              ElevatedButton(
                                style: ElevatedButton.styleFrom(
                                    minimumSize: const Size(0, 40)),
                                onPressed: () =>
                                    context.push('/orders/${order!['id']}'),
                                child: Text(
                                    isAr ? 'عرض الطلب' : 'View Order'),
                              ),
                          ],
                        ),
                      )
                    else if ((status == 'pending' || status == 'countered') &&
                        isSuborderPending &&
                        proposedPrice != null &&
                        lastOfferBy == 'merchant')
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(12),
                        color: AppColors.accent.withValues(alpha: 0.12),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${isAr ? 'عرض المتجر المقابل:' : 'Store Counter-Offer:'} ${proposedPrice.round()} ${strings.egpCurrency}',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700),
                              ),
                            ),
                            TextButton(
                              onPressed: () => _performAction(
                                ApiEndpoints.negotiationReject(
                                    widget.negotiationId),
                                isAr ? 'تم رفض العرض' : 'Offer declined',
                              ),
                              child: Text(isAr ? 'رفض' : 'Decline'),
                            ),
                            ElevatedButton(
                              style: ElevatedButton.styleFrom(
                                  minimumSize: const Size(0, 40)),
                              onPressed: () => _performAction(
                                ApiEndpoints.negotiationAccept(
                                    widget.negotiationId),
                                isAr ? 'تم قبول العرض!' : 'Offer accepted!',
                              ),
                              child: Text(isAr ? 'قبول' : 'Accept'),
                            ),
                          ],
                        ),
                      ),
                    if (_attachableOrders.isNotEmpty ||
                        _attachableListings.isNotEmpty)
                      SizedBox(
                        height: 44,
                        child: ListView(
                          scrollDirection: Axis.horizontal,
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 6),
                          children: [
                            ..._attachableOrders.take(5).map((ord) {
                              final label = '#${ord['order_number']}';
                              return Padding(
                                padding: const EdgeInsetsDirectional.only(
                                    end: 6),
                                child: LongPressDraggable<
                                    ({String kind, String id, String label})>(
                                  data: (
                                    kind: 'order',
                                    id: ord['id'].toString(),
                                    label: label,
                                  ),
                                  feedback: Material(
                                    borderRadius: BorderRadius.circular(8),
                                    child: Chip(label: Text(label)),
                                  ),
                                  child: ActionChip(
                                    avatar: const Icon(Icons.receipt_long,
                                        size: 14),
                                    label: Text(label,
                                        style: const TextStyle(fontSize: 11)),
                                    onPressed: () => setState(() {
                                      _selectedOrderId = ord['id'].toString();
                                      _selectedOrderLabel = label;
                                    }),
                                  ),
                                ),
                              );
                            }),
                            ..._attachableListings.take(5).map((lst) {
                              final label = isAr
                                  ? (lst['product_name_ar'] ?? '').toString()
                                  : (lst['product_name_en'] ?? '').toString();
                              return Padding(
                                padding: const EdgeInsetsDirectional.only(
                                    end: 6),
                                child: LongPressDraggable<
                                    ({String kind, String id, String label})>(
                                  data: (
                                    kind: 'listing',
                                    id: lst['id'].toString(),
                                    label: label,
                                  ),
                                  feedback: Material(
                                    borderRadius: BorderRadius.circular(8),
                                    child: Chip(label: Text(label)),
                                  ),
                                  child: ActionChip(
                                    avatar: const Icon(
                                        Icons.inventory_2_outlined,
                                        size: 14),
                                    label: Text(label,
                                        style: const TextStyle(fontSize: 11)),
                                    onPressed: () => setState(() {
                                      _selectedListingId = lst['id'].toString();
                                      _selectedListingLabel = label;
                                    }),
                                  ),
                                ),
                              );
                            }),
                          ],
                        ),
                      ),
                    Expanded(
                      child: ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: messages.length,
                        itemBuilder: (_, idx) {
                          final m = messages[idx];
                          final isMine = m['sender_role'] == 'customer';
                          final attOrd =
                              m['attached_order'] as Map<String, dynamic>?;
                          final attLst =
                              m['attached_listing'] as Map<String, dynamic>?;
                          return Align(
                            alignment: isMine
                                ? AlignmentDirectional.centerEnd
                                : AlignmentDirectional.centerStart,
                            child: Container(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 14, vertical: 10),
                              constraints: BoxConstraints(
                                minWidth: 64,
                                maxWidth:
                                    MediaQuery.of(context).size.width * 0.78,
                              ),
                              decoration: BoxDecoration(
                                color: isMine
                                    ? AppColors.accent.withValues(alpha: 0.16)
                                    : Theme.of(context).cardColor,
                                borderRadius: BorderRadiusDirectional.only(
                                  topStart: const Radius.circular(16),
                                  topEnd: const Radius.circular(16),
                                  bottomStart: Radius.circular(isMine ? 16 : 4),
                                  bottomEnd: Radius.circular(isMine ? 4 : 16),
                                ),
                                border: Border.all(
                                  color: isMine
                                      ? AppColors.accent.withValues(alpha: 0.45)
                                      : AppColors.borderLight,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(m['body']?.toString() ?? ''),
                                  if (attOrd != null)
                                    Padding(
                                      padding: const EdgeInsets.only(top: 6),
                                      child: Chip(
                                        visualDensity: VisualDensity.compact,
                                        label: Text(
                                          '${isAr ? 'الطلب:' : 'Order:'} #${attOrd['order_number']}',
                                          style: const TextStyle(fontSize: 11),
                                        ),
                                      ),
                                    ),
                                  if (attLst != null)
                                    Padding(
                                      padding: const EdgeInsets.only(top: 6),
                                      child: Chip(
                                        visualDensity: VisualDensity.compact,
                                        label: Text(
                                          isAr
                                              ? (attLst['product_name_ar'] ?? '')
                                                  .toString()
                                              : (attLst['product_name_en'] ?? '')
                                                  .toString(),
                                          style: const TextStyle(fontSize: 11),
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                    if (isInteractable)
                      DragTarget<({String kind, String id, String label})>(
                      onAcceptWithDetails: (details) {
                        setState(() {
                          if (details.data.kind == 'order') {
                            _selectedOrderId = details.data.id;
                            _selectedOrderLabel = details.data.label;
                          } else {
                            _selectedListingId = details.data.id;
                            _selectedListingLabel = details.data.label;
                          }
                        });
                      },
                      builder: (context, _, _) => SafeArea(
                        top: false,
                        child: Container(
                          padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
                          decoration: BoxDecoration(
                            color: Theme.of(context).cardColor,
                            border: const Border(
                              top: BorderSide(color: AppColors.borderLight),
                            ),
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              if (_selectedOrderLabel != null ||
                                  _selectedListingLabel != null)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 6),
                                  child: Wrap(
                                    spacing: 6,
                                    children: [
                                      if (_selectedOrderLabel != null)
                                        Chip(
                                          label: Text(_selectedOrderLabel!,
                                              style: const TextStyle(
                                                  fontSize: 11)),
                                          onDeleted: () => setState(() {
                                            _selectedOrderId = null;
                                            _selectedOrderLabel = null;
                                          }),
                                        ),
                                      if (_selectedListingLabel != null)
                                        Chip(
                                          label: Text(_selectedListingLabel!,
                                              style: const TextStyle(
                                                  fontSize: 11)),
                                          onDeleted: () => setState(() {
                                            _selectedListingId = null;
                                            _selectedListingLabel = null;
                                          }),
                                        ),
                                    ],
                                  ),
                                ),
                              Row(
                                children: [
                                  Expanded(
                                    child: TextField(
                                      controller: _msgCtrl,
                                      decoration: InputDecoration(
                                        hintText: isAr
                                            ? 'اكتب رسالتك أو اسحب طلباً هنا...'
                                            : 'Write message or drop order/item here...',
                                        border: OutlineInputBorder(
                                          borderRadius:
                                              BorderRadius.circular(12),
                                        ),
                                        isDense: true,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  IconButton.filled(
                                    onPressed: _sending
                                        ? null
                                        : () => _sendMessage(isAr),
                                    icon: const Icon(Icons.send_rounded),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    )
                    else
                      SafeArea(
                        top: false,
                        child: Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                              horizontal: 14, vertical: 12),
                          decoration: BoxDecoration(
                            color: Theme.of(context).cardColor,
                            border: const Border(
                              top: BorderSide(color: AppColors.borderLight),
                            ),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.lock_outline_rounded,
                                  size: 16, color: AppColors.accentHover),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  isAr
                                      ? 'المحادثة مغلقة (للقراءة فقط) بعد الاتفاق على السعر أو تأكيد الطلب، ومحفوظة للرجوع إليها في النزاعات.'
                                      : 'Chat is locked (read-only) after price agreement or order confirmation, and archived for dispute protection.',
                                  style: const TextStyle(
                                      fontSize: 12,
                                      color: AppColors.textMutedLight),
                                ),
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
