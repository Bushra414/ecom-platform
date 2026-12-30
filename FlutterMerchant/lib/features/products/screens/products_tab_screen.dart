import 'package:cached_network_image/cached_network_image.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import '../models/product_models.dart';
import '../providers/products_provider.dart';
import 'barcode_scanner_sheet.dart';
import 'bulk_import_screen.dart';
import 'inventory_sheets.dart';

enum _ProductsSubTab { listings, inventory, proposals, promos }

class ProductsTabScreen extends ConsumerStatefulWidget {
  final AppStrings strings;

  const ProductsTabScreen({super.key, required this.strings});

  @override
  ConsumerState<ProductsTabScreen> createState() => _ProductsTabScreenState();
}

class _ProductsTabScreenState extends ConsumerState<ProductsTabScreen> {
  _ProductsSubTab _subTab = _ProductsSubTab.listings;
  final _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _openAddProductMenu(BuildContext context) {
    final isAr = widget.strings.isAr;
    final tokens = context.tokens;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: tokens.surfaceElevated,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                widget.strings.addProductBtn,
                style: Theme.of(context)
                    .textTheme
                    .titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 12),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: AppColors.accent.withValues(alpha: 0.16),
                  child: const Icon(Icons.qr_code_scanner,
                      color: AppColors.accent),
                ),
                title: Text(
                  isAr ? 'مسح أو إدخال الباركود' : 'Scan or Enter Barcode',
                ),
                subtitle: Text(
                  isAr
                      ? 'ابحث عن المنتج فوراً باستخدام الكاميرا أو رقم الباركود.'
                      : 'Find existing products instantly using camera or barcode.',
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  showModalBottomSheet<void>(
                    context: context,
                    isScrollControlled: true,
                    backgroundColor: tokens.surfaceElevated,
                    shape: const RoundedRectangleBorder(
                      borderRadius:
                          BorderRadius.vertical(top: Radius.circular(24)),
                    ),
                    builder: (_) => BarcodeScannerSheet(isAr: isAr),
                  );
                },
              ),
              const Divider(height: 16),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: AppColors.accent.withValues(alpha: 0.16),
                  child: const Icon(Icons.search, color: AppColors.accent),
                ),
                title: Text(widget.strings.claimExistingTitle),
                subtitle: Text(
                  widget.strings.claimExistingSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  context.push('/products/claim');
                },
              ),
              const Divider(height: 16),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: AppColors.info.withValues(alpha: 0.16),
                  child: const Icon(Icons.add_box_outlined,
                      color: AppColors.info),
                ),
                title: Text(widget.strings.createNewProductTitle),
                subtitle: Text(
                  widget.strings.createNewProductSubtitle,
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  context.push('/products/create');
                },
              ),
              const Divider(height: 16),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: AppColors.info.withValues(alpha: 0.16),
                  child: const Icon(Icons.upload_file, color: AppColors.info),
                ),
                title: Text(
                  isAr ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk',
                ),
                subtitle: Text(
                  isAr
                      ? 'ارفع ملف Excel أو CSV وأضف منتجاتك دفعة واحدة.'
                      : 'Upload an Excel or CSV file to add multiple products at once.',
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => BulkImportScreen(isAr: isAr),
                    ),
                  );
                },
              ),
              const SizedBox(height: 4),
              Text(
                isAr
                    ? 'الكتالوج المشترك يمنع تكرار المنتجات ويعرض عروضك مقارنة بالمتاجر الأخرى.'
                    : 'Shared catalog avoids duplicate products and groups store offers.',
                style: TextStyle(color: tokens.textMuted, fontSize: 11),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final strings = widget.strings;
    final tokens = context.tokens;
    final ctx = ref.watch(merchantContextProvider);
    final activeStore =
        ctx.activeStore ?? (ctx.stores.isNotEmpty ? ctx.stores.first : null);

    if (activeStore == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.storefront_outlined,
                  size: 48, color: tokens.textMuted),
              const SizedBox(height: 12),
              Text(
                strings.isAr
                    ? 'أنشئ متجراً أولاً لإدارة المنتجات والمخزون'
                    : 'Create a store first to manage products and inventory',
                textAlign: TextAlign.center,
                style: TextStyle(color: tokens.textSecondary),
              ),
              const SizedBox(height: 14),
              ElevatedButton(
                onPressed: () => context.push('/stores/create'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.accent,
                  foregroundColor: AppColors.primary,
                ),
                child: Text(strings.isAr ? 'إنشاء متجر' : 'Create Store'),
              ),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      floatingActionButton: _subTab == _ProductsSubTab.listings
          ? FloatingActionButton.extended(
              onPressed: () => _openAddProductMenu(context),
              backgroundColor: AppColors.accent,
              foregroundColor: AppColors.primary,
              icon: const Icon(Icons.add),
              label: Text(
                strings.addProductBtn,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            )
          : _subTab == _ProductsSubTab.promos
              ? FloatingActionButton.extended(
                  onPressed: () async {
                    final listings =
                        ref.read(storeListingsProvider).valueOrNull ?? const [];
                    await showPromoFormSheet(
                      context: context,
                      ref: ref,
                      strings: strings,
                      storeId: activeStore.id,
                      storeListings: listings,
                    );
                  },
                  backgroundColor: AppColors.accent,
                  foregroundColor: AppColors.primary,
                  icon: const Icon(Icons.local_offer_outlined),
                  label: Text(
                    strings.createPromoBtn,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                )
              : null,
      body: Column(
        children: [
          // Compact Segmented Sub-navigation Bar
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
            child: Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: tokens.surfaceElevated,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: Row(
                children: [
                  _SubTabSegment(
                    label: strings.listingsTab,
                    selected: _subTab == _ProductsSubTab.listings,
                    onTap: () =>
                        setState(() => _subTab = _ProductsSubTab.listings),
                  ),
                  _SubTabSegment(
                    label: strings.inventoryTab,
                    selected: _subTab == _ProductsSubTab.inventory,
                    onTap: () =>
                        setState(() => _subTab = _ProductsSubTab.inventory),
                  ),
                  _SubTabSegment(
                    label: strings.proposalsTab,
                    selected: _subTab == _ProductsSubTab.proposals,
                    onTap: () =>
                        setState(() => _subTab = _ProductsSubTab.proposals),
                  ),
                  _SubTabSegment(
                    label: strings.promosTab,
                    selected: _subTab == _ProductsSubTab.promos,
                    onTap: () =>
                        setState(() => _subTab = _ProductsSubTab.promos),
                  ),
                ],
              ),
            ),
          ),
          Expanded(
            child: switch (_subTab) {
              _ProductsSubTab.listings => _ListingsView(
                  strings: strings,
                  searchController: _searchController,
                ),
              _ProductsSubTab.inventory => _InventoryView(strings: strings),
              _ProductsSubTab.proposals => _ProposalsView(strings: strings),
              _ProductsSubTab.promos => _PromosView(
                  strings: strings,
                  storeId: activeStore.id,
                ),
            },
          ),
        ],
      ),
    );
  }
}

class _SubTabSegment extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _SubTabSegment({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(9),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
          decoration: BoxDecoration(
            color: selected ? AppColors.accent : Colors.transparent,
            borderRadius: BorderRadius.circular(9),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 12,
              fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
              color: selected ? AppColors.primary : tokens.textSecondary,
            ),
          ),
        ),
      ),
    );
  }
}

class _ListingsView extends ConsumerWidget {
  final AppStrings strings;
  final TextEditingController searchController;

  const _ListingsView({
    required this.strings,
    required this.searchController,
  });

  void _openFilterSheet(
    BuildContext context,
    WidgetRef ref,
    ListingsFilter current,
  ) {
    final isAr = strings.isAr;
    final tokens = context.tokens;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: tokens.surfaceElevated,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetCtx) => Consumer(
        builder: (ctx, modalRef, _) {
          final f = modalRef.watch(listingsFilterProvider);
          return SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          isAr ? 'تصفية وترتيب المنتجات' : 'Filter & Sort Listings',
                          style: Theme.of(context)
                              .textTheme
                              .titleMedium
                              ?.copyWith(fontWeight: FontWeight.w700),
                        ),
                      ),
                      TextButton(
                        onPressed: () {
                          modalRef.read(listingsFilterProvider.notifier).state =
                              ListingsFilter(query: f.query);
                          Navigator.pop(sheetCtx);
                        },
                        child: Text(isAr ? 'إعادة ضبط' : 'Reset'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    isAr ? 'الحالة' : 'Status',
                    style: TextStyle(color: tokens.textMuted, fontSize: 12),
                  ),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _FilterPill(
                        label: isAr ? 'الكل' : 'All',
                        active: f.status == null,
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(clearStatus: true),
                      ),
                      _FilterPill(
                        label: isAr ? 'نشط' : 'Active',
                        active: f.status == 'active',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(status: 'active'),
                      ),
                      _FilterPill(
                        label: isAr ? 'قيد المراجعة' : 'Pending',
                        active: f.status == 'pending_review',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(status: 'pending_review'),
                      ),
                      _FilterPill(
                        label: isAr ? 'مسودة' : 'Draft',
                        active: f.status == 'draft',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(status: 'draft'),
                      ),
                      _FilterPill(
                        label: isAr ? 'متوقف' : 'Paused',
                        active: f.status == 'paused',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(status: 'paused'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    isAr ? 'المخزون' : 'Stock',
                    style: TextStyle(color: tokens.textMuted, fontSize: 12),
                  ),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _FilterPill(
                        label: isAr ? 'الكل' : 'All',
                        active: f.stockFilter == null,
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(clearStockFilter: true),
                      ),
                      _FilterPill(
                        label: isAr ? 'مخزون منخفض' : 'Low Stock',
                        active: f.stockFilter == 'low_stock',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(stockFilter: 'low_stock'),
                      ),
                      _FilterPill(
                        label: isAr ? 'نفد المخزون' : 'Out of Stock',
                        active: f.stockFilter == 'out_of_stock',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(stockFilter: 'out_of_stock'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    isAr ? 'الترتيب' : 'Sort',
                    style: TextStyle(color: tokens.textMuted, fontSize: 12),
                  ),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _FilterPill(
                        label: isAr ? 'الأحدث' : 'Newest',
                        active: f.sort == 'newest',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(sort: 'newest'),
                      ),
                      _FilterPill(
                        label: isAr ? 'الأقل سعراً' : 'Price ↑',
                        active: f.sort == 'price_asc',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(sort: 'price_asc'),
                      ),
                      _FilterPill(
                        label: isAr ? 'الأعلى سعراً' : 'Price ↓',
                        active: f.sort == 'price_desc',
                        onTap: () => modalRef
                            .read(listingsFilterProvider.notifier)
                            .state = f.copyWith(sort: 'price_desc'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final filter = ref.watch(listingsFilterProvider);
    final listingsAsync = ref.watch(storeListingsProvider);
    final tokens = context.tokens;
    final isAr = strings.isAr;
    final hasActiveFilters = filter.status != null ||
        filter.stockFilter != null ||
        filter.sort != 'newest';

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 6),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  controller: searchController,
                  onSubmitted: (q) =>
                      ref.read(listingsFilterProvider.notifier).state =
                          filter.copyWith(query: q),
                  decoration: InputDecoration(
                    hintText: strings.searchProductsHint,
                    prefixIcon: const Icon(Icons.search, size: 19),
                    suffixIcon: searchController.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear, size: 18),
                            onPressed: () {
                              searchController.clear();
                              ref.read(listingsFilterProvider.notifier).state =
                                  filter.copyWith(query: '');
                            },
                          )
                        : null,
                    isDense: true,
                    contentPadding: const EdgeInsets.symmetric(
                        horizontal: 12, vertical: 10),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              InkWell(
                borderRadius: BorderRadius.circular(12),
                onTap: () => _openFilterSheet(context, ref, filter),
                child: Container(
                  height: 42,
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    color: hasActiveFilters
                        ? AppColors.accent.withValues(alpha: 0.16)
                        : tokens.surfaceElevated,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: hasActiveFilters
                          ? AppColors.accent
                          : tokens.borderSubtle,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.tune_rounded,
                        size: 18,
                        color: hasActiveFilters
                            ? AppColors.accent
                            : tokens.textPrimary,
                      ),
                      if (hasActiveFilters) ...[
                        const SizedBox(width: 5),
                        Container(
                          width: 6,
                          height: 6,
                          decoration: const BoxDecoration(
                            color: AppColors.accent,
                            shape: BoxShape.circle,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => ref.refresh(storeListingsProvider.future),
            child: listingsAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(
                child: Text(
                  isAr ? 'تعذر تحميل المنتجات' : 'Failed to load listings',
                  style: TextStyle(color: tokens.textMuted),
                ),
              ),
              data: (listings) {
                if (listings.isEmpty) {
                  return ListView(
                    children: [
                      const SizedBox(height: 60),
                      Icon(Icons.inventory_2_outlined,
                          size: 48, color: tokens.textMuted),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          strings.noListingsFound,
                          style: TextStyle(color: tokens.textMuted),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 92),
                  itemCount: listings.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (_, idx) {
                    final item = listings[idx];
                    return _ListingCard(item: item, strings: strings);
                  },
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}

class _FilterPill extends StatelessWidget {
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _FilterPill({
    required this.label,
    required this.active,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return FilterChip(
      label: Text(label, style: const TextStyle(fontSize: 12)),
      selected: active,
      selectedColor: AppColors.accent.withValues(alpha: 0.2),
      checkmarkColor: AppColors.accent,
      backgroundColor: tokens.surfaceElevated,
      side: BorderSide(color: active ? AppColors.accent : tokens.borderSubtle),
      onSelected: (_) => onTap(),
    );
  }
}

class _ListingCard extends ConsumerWidget {
  final MerchantListing item;
  final AppStrings strings;

  const _ListingCard({required this.item, required this.strings});

  Color _statusColor(String status) => switch (status) {
        'active' => AppColors.success,
        'pending_review' => AppColors.warning,
        'rejected' => AppColors.error,
        'paused' => AppColors.info,
        _ => Colors.grey,
      };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tokens = context.tokens;
    final isAr = strings.isAr;
    final canToggle = item.status == 'active' || item.status == 'paused';

    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () => context.push('/products/listing', extra: item),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: item.primaryImageUrl != null &&
                      item.primaryImageUrl!.isNotEmpty
                  ? CachedNetworkImage(
                      imageUrl: item.primaryImageUrl!,
                      width: 64,
                      height: 64,
                      fit: BoxFit.cover,
                      errorWidget: (_, _, _) => _thumbPlaceholder(tokens),
                    )
                  : _thumbPlaceholder(tokens),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.displayName(isAr),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '${item.price.toStringAsFixed(2)} EGP · ${isAr ? 'المتاح' : 'Stock'}: ${item.stockQuantity}',
                    style: const TextStyle(
                      color: AppColors.accent,
                      fontWeight: FontWeight.w700,
                      fontSize: 13,
                    ),
                  ),
                  const Divider(height: 16),
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: AppColors.info.withValues(alpha: 0.16),
                  child: const Icon(Icons.upload_file, color: AppColors.info),
                ),
                title: Text(
                  isAr ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk',
                ),
                subtitle: Text(
                  isAr
                      ? 'ارفع ملف Excel أو CSV وأضف منتجاتك دفعة واحدة.'
                      : 'Upload an Excel or CSV file to add multiple products at once.',
                  style: TextStyle(color: tokens.textMuted, fontSize: 12),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => BulkImportScreen(isAr: isAr),
                    ),
                  );
                },
              ),
              const SizedBox(height: 4),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: _statusColor(item.status).withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          item.status.replaceAll('_', ' ').toUpperCase(),
                          style: TextStyle(
                            color: _statusColor(item.status),
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                      if (item.sellerSku != null &&
                          item.sellerSku!.isNotEmpty) ...[
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'SKU: ${item.sellerSku}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: tokens.textMuted, fontSize: 11),
                          ),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
            if (canToggle)
              Switch(
                value: item.status == 'active',
                activeThumbColor: AppColors.accent,
                onChanged: (_) async {
                  try {
                    await ref
                        .read(productsRepositoryProvider)
                        .toggleListingStatus(item.id);
                    ref.invalidate(storeListingsProvider);
                  } on DioException catch (e) {
                    if (context.mounted) {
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
                  }
                },
              ),
            PopupMenuButton<String>(
              onSelected: (action) async {
                final repo = ref.read(productsRepositoryProvider);
                if (action == 'edit') {
                  context.push('/products/listing', extra: item);
                } else if (action == 'stock') {
                  await showStockAdjustmentSheet(
                    context: context,
                    ref: ref,
                    strings: strings,
                    listingId: item.id,
                    productTitle: item.displayName(isAr),
                    currentStock: item.stockQuantity,
                  );
                } else if (action == 'duplicate') {
                  try {
                    await repo.duplicateListing(item.id);
                    ref.invalidate(storeListingsProvider);
                    if (context.mounted) {
                      ShaabyatiToast.show(
                        context,
                        message: isAr
                            ? 'تم نسخ المنتج كمسودة'
                            : 'Duplicated as draft',
                      );
                    }
                  } on DioException catch (e) {
                    if (context.mounted) {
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
                  }
                } else if (action == 'delete') {
                  final confirmed = await showDialog<bool>(
                    context: context,
                    builder: (dialogCtx) => AlertDialog(
                      title: Text(isAr ? 'حذف المنتج' : 'Delete Product'),
                      content: Text(
                        isAr
                            ? 'هل أنت متأكد من حذف هذا المنتج من المتجر؟'
                            : 'Are you sure you want to delete this product listing?',
                      ),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.pop(dialogCtx, false),
                          child: Text(isAr ? 'إلغاء' : 'Cancel'),
                        ),
                        TextButton(
                          onPressed: () => Navigator.pop(dialogCtx, true),
                          child: Text(
                            isAr ? 'حذف' : 'Delete',
                            style: const TextStyle(color: AppColors.error),
                          ),
                        ),
                      ],
                    ),
                  );
                  if (confirmed == true) {
                    try {
                      await repo.deleteListing(item.id);
                      ref.invalidate(storeListingsProvider);
                      ref.invalidate(storeInventoryProvider);
                      if (context.mounted) {
                        ShaabyatiToast.show(
                          context,
                          message: isAr ? 'تم حذف المنتج' : 'Product deleted',
                        );
                      }
                    } on DioException catch (e) {
                      if (context.mounted) {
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
                    }
                  }
                }
              },
              itemBuilder: (_) => [
                PopupMenuItem(
                  value: 'edit',
                  child: Text(isAr ? 'تعديل والصور' : 'Edit & Photos'),
                ),
                PopupMenuItem(
                  value: 'stock',
                  child: Text(strings.adjustStockTitle),
                ),
                PopupMenuItem(
                  value: 'duplicate',
                  child: Text(isAr ? 'نسخ المنتج' : 'Duplicate'),
                ),
                PopupMenuItem(
                  value: 'delete',
                  child: Text(
                    isAr ? 'حذف المنتج' : 'Delete',
                    style: const TextStyle(color: AppColors.error),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _thumbPlaceholder(ShaabyatiTokens tokens) {
    return Container(
      width: 64,
      height: 64,
      color: tokens.surfaceElevated,
      child: Icon(Icons.inventory_2_outlined, color: tokens.textMuted),
    );
  }
}

class _InventoryView extends ConsumerWidget {
  final AppStrings strings;

  const _InventoryView({required this.strings});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final invAsync = ref.watch(storeInventoryProvider);
    final filter = ref.watch(inventoryFilterProvider);
    final tokens = context.tokens;
    final isAr = strings.isAr;

    return RefreshIndicator(
      onRefresh: () => ref.refresh(storeInventoryProvider.future),
      child: invAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: Text(
            isAr ? 'تعذر تحميل المخزون' : 'Failed to load inventory',
            style: TextStyle(color: tokens.textMuted),
          ),
        ),
        data: (data) {
          final summary = data.summary;
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
            children: [
              Row(
                children: [
                  _KpiMini(
                    label: isAr ? 'المنتجات' : 'SKUs',
                    value: '${summary.totalSkus}',
                    color: AppColors.info,
                  ),
                  const SizedBox(width: 8),
                  _KpiMini(
                    label: isAr ? 'منخفض' : 'Low',
                    value: '${summary.lowStock}',
                    color: AppColors.warning,
                  ),
                  const SizedBox(width: 8),
                  _KpiMini(
                    label: isAr ? 'نفد' : 'Out',
                    value: '${summary.outOfStock}',
                    color: AppColors.error,
                  ),
                  const SizedBox(width: 8),
                  _KpiMini(
                    label: isAr ? 'محجوز' : 'Reserved',
                    value: '${summary.reservedUnits}',
                    color: AppColors.accent,
                  ),
                ],
              ),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _FilterPill(
                      label: isAr ? 'الكل' : 'All',
                      active: filter.stockFilter == null,
                      onTap: () => ref
                          .read(inventoryFilterProvider.notifier)
                          .state = (query: filter.query, stockFilter: null),
                    ),
                    const SizedBox(width: 6),
                    _FilterPill(
                      label: isAr ? 'مخزون منخفض (<=5)' : 'Low Stock (<=5)',
                      active: filter.stockFilter == 'low_stock',
                      onTap: () =>
                          ref.read(inventoryFilterProvider.notifier).state = (
                        query: filter.query,
                        stockFilter: 'low_stock',
                      ),
                    ),
                    const SizedBox(width: 6),
                    _FilterPill(
                      label: isAr ? 'نفد المخزون' : 'Out of Stock',
                      active: filter.stockFilter == 'out_of_stock',
                      onTap: () =>
                          ref.read(inventoryFilterProvider.notifier).state = (
                        query: filter.query,
                        stockFilter: 'out_of_stock',
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              if (data.items.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 40),
                  child: Center(
                    child: Text(
                      isAr ? 'لا توجد عناصر مخزون' : 'No inventory items',
                      style: TextStyle(color: tokens.textMuted),
                    ),
                  ),
                )
              else
                for (final row in data.items) ...[
                  Container(
                    padding: const EdgeInsets.all(14),
                    margin: const EdgeInsets.only(bottom: 10),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                row.displayName(isAr),
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: (row.isOutOfStock
                                        ? AppColors.error
                                        : row.isLowStock
                                            ? AppColors.warning
                                            : AppColors.success)
                                    .withValues(alpha: 0.14),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                '${isAr ? 'متاح' : 'Avail'}: ${row.availableStock}',
                                style: TextStyle(
                                  color: row.isOutOfStock
                                      ? AppColors.error
                                      : row.isLowStock
                                          ? AppColors.warning
                                          : AppColors.success,
                                  fontWeight: FontWeight.w700,
                                  fontSize: 12,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${isAr ? 'محجوز' : 'Reserved'}: ${row.reservedStock} · ${isAr ? 'مباع' : 'Sold'}: ${row.soldQuantity}',
                          style:
                              TextStyle(color: tokens.textMuted, fontSize: 12),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            OutlinedButton.icon(
                              onPressed: () => showStockAdjustmentSheet(
                                context: context,
                                ref: ref,
                                strings: strings,
                                listingId: row.listingId,
                                productTitle: row.displayName(isAr),
                                currentStock: row.availableStock,
                              ),
                              icon: const Icon(Icons.tune, size: 16),
                              label: Text(strings.adjustStockTitle),
                            ),
                            const SizedBox(width: 8),
                            TextButton.icon(
                              onPressed: () => Navigator.of(context).push(
                                MaterialPageRoute(
                                  builder: (_) => InventoryHistoryScreen(
                                    listingId: row.listingId,
                                    productTitle: row.displayName(isAr),
                                    strings: strings,
                                  ),
                                ),
                              ),
                              icon: const Icon(Icons.history, size: 16),
                              label: Text(isAr ? 'السجل' : 'History'),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
            ],
          );
        },
      ),
    );
  }
}

class _KpiMini extends StatelessWidget {
  final String label;
  final String value;
  final Color color;

  const _KpiMini({
    required this.label,
    required this.value,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
        decoration: BoxDecoration(
          color: tokens.surfaceElevated,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: tokens.borderSubtle),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.w800,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(color: tokens.textMuted, fontSize: 11),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}

class _ProposalsView extends ConsumerWidget {
  final AppStrings strings;

  const _ProposalsView({required this.strings});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final proposalsAsync = ref.watch(storeProposalsProvider);
    final tokens = context.tokens;
    final isAr = strings.isAr;

    return RefreshIndicator(
      onRefresh: () => ref.refresh(storeProposalsProvider.future),
      child: proposalsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: Text(
            isAr ? 'تعذر تحميل المقترحات' : 'Failed to load proposals',
            style: TextStyle(color: tokens.textMuted),
          ),
        ),
        data: (items) {
          if (items.isEmpty) {
            return ListView(
              children: [
                const SizedBox(height: 60),
                Center(
                  child: Text(
                    isAr
                        ? 'لا توجد مقترحات منتجات جديدة بعد'
                        : 'No product proposals yet',
                    style: TextStyle(color: tokens.textMuted),
                  ),
                ),
              ],
            );
          }
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (_, idx) {
              final p = items[idx];
              final statusColor = p.status == 'approved'
                  ? AppColors.success
                  : p.status == 'rejected'
                      ? AppColors.error
                      : AppColors.warning;
              return Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: tokens.surfaceElevated,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            p.displayName(isAr),
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: statusColor.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            p.status.toUpperCase(),
                            style: TextStyle(
                              color: statusColor,
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ],
                    ),
                    if (p.reviewNotes != null && p.reviewNotes!.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        p.reviewNotes!,
                        style: TextStyle(color: tokens.textSecondary, fontSize: 12),
                      ),
                    ],
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class _PromosView extends ConsumerWidget {
  final AppStrings strings;
  final String storeId;

  const _PromosView({required this.strings, required this.storeId});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final promosAsync = ref.watch(storeDiscountsProvider);
    final tokens = context.tokens;
    final isAr = strings.isAr;

    return RefreshIndicator(
      onRefresh: () => ref.refresh(storeDiscountsProvider.future),
      child: promosAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: Text(
            isAr ? 'تعذر تحميل العروض' : 'Failed to load promos',
            style: TextStyle(color: tokens.textMuted),
          ),
        ),
        data: (promos) {
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 92),
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.accent.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                      color: AppColors.accent.withValues(alpha: 0.35)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.campaign_outlined,
                        color: AppColors.accent),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        strings.promoPlacementNote,
                        style: const TextStyle(fontSize: 12),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              if (promos.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 40),
                  child: Center(
                    child: Text(
                      isAr
                          ? 'لا توجد عروض ترويجية حالياً. أنشئ عرضاً لجذب العملاء.'
                          : 'No active promos yet. Create one to feature your products.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: tokens.textMuted),
                    ),
                  ),
                )
              else
                for (final promo in promos)
                  Container(
                    padding: const EdgeInsets.all(14),
                    margin: const EdgeInsets.only(bottom: 10),
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                promo.title,
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700, fontSize: 15),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: AppColors.accent,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                '-${promo.discountPercentage.toStringAsFixed(0)}%',
                                style: const TextStyle(
                                  color: AppColors.primary,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12,
                                ),
                              ),
                            ),
                            Switch(
                              value: promo.isActive,
                              activeThumbColor: AppColors.accent,
                              onChanged: (_) async {
                                try {
                                  await ref
                                      .read(productsRepositoryProvider)
                                      .toggleDiscount(promo.id);
                                  ref.invalidate(storeDiscountsProvider);
                                } on DioException catch (e) {
                                  if (context.mounted) {
                                    ShaabyatiToast.show(
                                      context,
                                      message: e.message ?? 'Failed',
                                      type: ShaabyatiToastType.error,
                                    );
                                  }
                                }
                              },
                            ),
                          ],
                        ),
                        Text(
                          '${promo.listingsCount} ${isAr ? 'منتجات مشمولة' : 'products included'}',
                          style:
                              TextStyle(color: tokens.textMuted, fontSize: 12),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            TextButton.icon(
                              onPressed: () async {
                                final listings = ref
                                        .read(storeListingsProvider)
                                        .valueOrNull ??
                                    const [];
                                await showPromoFormSheet(
                                  context: context,
                                  ref: ref,
                                  strings: strings,
                                  storeId: storeId,
                                  storeListings: listings,
                                  existingPromo: promo,
                                );
                              },
                              icon: const Icon(Icons.edit_outlined, size: 16),
                              label: Text(isAr ? 'تعديل' : 'Edit'),
                            ),
                            TextButton.icon(
                              onPressed: () async {
                                await ref
                                    .read(productsRepositoryProvider)
                                    .deleteDiscount(promo.id);
                                ref.invalidate(storeDiscountsProvider);
                              },
                              icon: const Icon(Icons.delete_outline,
                                  size: 16, color: AppColors.error),
                              label: Text(
                                isAr ? 'حذف' : 'Delete',
                                style: const TextStyle(color: AppColors.error),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
            ],
          );
        },
      ),
    );
  }
}
