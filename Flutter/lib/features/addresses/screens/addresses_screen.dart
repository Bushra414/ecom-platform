import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../auth/providers/auth_provider.dart';
import 'map_location_picker_screen.dart';

class CustomerAddressItem {
  final int id;
  final String label;
  final String recipientName;
  final String phone;
  final String city;
  final String street;
  final double? latitude;
  final double? longitude;
  final bool isDefault;

  const CustomerAddressItem({
    required this.id,
    required this.label,
    required this.recipientName,
    required this.phone,
    required this.city,
    required this.street,
    this.latitude,
    this.longitude,
    required this.isDefault,
  });

  factory CustomerAddressItem.fromJson(Map<String, dynamic> json,
      {bool isAr = false}) {
    String pickLocalized(dynamic raw) {
      if (raw is Map<String, dynamic>) {
        final ar = (raw['name_ar'] as String? ?? '').trim();
        final en = (raw['name_en'] as String? ?? '').trim();
        return isAr ? (ar.isNotEmpty ? ar : en) : (en.isNotEmpty ? en : ar);
      }
      return (raw as String? ?? '').trim();
    }

    final cityName = pickLocalized(json['city']);
    final govName = pickLocalized(json['governorate']);

    final locationParts = [
      if (cityName.isNotEmpty) cityName,
      if (govName.isNotEmpty && govName != cityName) govName,
    ];
    final locationFallback = locationParts.isNotEmpty
        ? locationParts.join(' - ')
        : (isAr ? 'مصر' : 'Egypt');

    return CustomerAddressItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      label: (json['title'] as String?) ??
          (json['label'] as String?) ??
          'Home',
      recipientName: json['recipient_name'] as String? ?? '',
      phone: json['phone'] as String? ?? '',
      city: locationFallback,
      street:
          json['street_address'] as String? ?? json['street'] as String? ?? '',
      latitude: (json['latitude'] as num?)?.toDouble(),
      longitude: (json['longitude'] as num?)?.toDouble(),
      isDefault: json['is_default'] as bool? ?? false,
    );
  }

  String get fullAddressLine {
    if (street.isEmpty) return city;
    if (city.isEmpty || street.toLowerCase().contains(city.toLowerCase())) {
      return street;
    }
    return '$street - $city';
  }
}

final addressesListProvider =
    FutureProvider<List<CustomerAddressItem>>((ref) async {
  final auth = ref.watch(authProvider);
  final isAr = ref.watch(localeProvider).languageCode == 'ar';
  if (!auth.isAuthenticated) return const [];
  final res = await ref.read(dioProvider).get(ApiEndpoints.addresses);
  final raw = (res.data?['data'] as List<dynamic>?) ?? [];
  return raw
      .whereType<Map<String, dynamic>>()
      .map((e) => CustomerAddressItem.fromJson(e, isAr: isAr))
      .toList();
});

class AddressesScreen extends ConsumerStatefulWidget {
  const AddressesScreen({super.key});

  @override
  ConsumerState<AddressesScreen> createState() => _AddressesScreenState();
}

class _AddressesScreenState extends ConsumerState<AddressesScreen> {
  int _selectedTab = 0; // 0 = Address, 1 = Locker / Pickup
  String _searchQuery = '';
  final TextEditingController _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _showSnack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
  }

  Future<void> _openMapPicker() async {
    final created =
        await Navigator.of(context, rootNavigator: true).push<Map<String, dynamic>?>(
      MaterialPageRoute<Map<String, dynamic>?>(
        builder: (_) => const MapLocationPickerScreen(),
      ),
    );
    if (created != null) {
      ref.invalidate(addressesListProvider);
    }
  }

  Future<void> _setDefault(int id, bool isAr) async {
    try {
      await ref.read(dioProvider).patch(ApiEndpoints.addressDefault(id));
      ref.invalidate(addressesListProvider);
    } catch (_) {
      _showSnack(isAr
          ? 'تعذر تعيين العنوان الافتراضي'
          : 'Could not set default address');
    }
  }

  Future<void> _deleteAddress(int id, bool isAr) async {
    try {
      await ref.read(dioProvider).delete(ApiEndpoints.address(id));
      ref.invalidate(addressesListProvider);
    } catch (_) {
      _showSnack(isAr ? 'تعذر حذف العنوان' : 'Could not delete address');
    }
  }

  Future<void> _copyAddress(CustomerAddressItem addr, bool isAr) async {
    final text = [
      '${addr.label}: ${addr.fullAddressLine}',
      if (addr.recipientName.isNotEmpty || addr.phone.isNotEmpty)
        '${addr.recipientName} ${addr.phone}'.trim(),
    ].join('\n');
    await Clipboard.setData(ClipboardData(text: text));
    _showSnack(isAr ? 'تم نسخ العنوان' : 'Address copied to clipboard');
  }

  IconData _resolveLabelIcon(String label) {
    final l = label.toLowerCase();
    if (l.contains('work') || l.contains('office') || l.contains('عمل')) {
      return Icons.work_rounded;
    }
    if (l.contains('home') || l.contains('بيت') || l.contains('منزل')) {
      return Icons.home_rounded;
    }
    return Icons.location_on_rounded;
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final addressesAsync = ref.watch(addressesListProvider);

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor =
        isDark ? AppColors.backgroundDark : AppColors.backgroundLight;
    final cardColor = isDark ? AppColors.cardDark : AppColors.surfaceLight;
    final subtleTrack =
        isDark ? AppColors.surfaceDark : AppColors.neutralSubtle;
    final borderColor = isDark ? AppColors.borderDark : AppColors.borderLight;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        title: Text(strings.addresses),
      ),
      body: Column(
        children: [
          // Top Segmented Pill Toggle (Address | Locker/ Pickup)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
            child: Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: subtleTrack,
                borderRadius: BorderRadius.circular(28),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: _SegmentPill(
                      label: isAr ? 'العنوان' : 'Address',
                      isSelected: _selectedTab == 0,
                      isDark: isDark,
                      onTap: () => setState(() => _selectedTab = 0),
                    ),
                  ),
                  Expanded(
                    child: _SegmentPill(
                      label: isAr ? 'استلام من المحل' : 'Locker/ Pickup',
                      isSelected: _selectedTab == 1,
                      isDark: isDark,
                      onTap: () => setState(() => _selectedTab = 1),
                    ),
                  ),
                ],
              ),
            ),
          ),

          if (_selectedTab == 1)
            Expanded(
              child: Center(
                child: Padding(
                  padding: const EdgeInsets.all(32),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 64,
                        height: 64,
                        decoration: BoxDecoration(
                          color: AppColors.accent.withValues(alpha: 0.14),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.storefront_rounded,
                          size: 32,
                          color: AppColors.accentHover,
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(
                        isAr
                            ? 'الاستلام من المحلات المعتمدة'
                            : 'Store & Locker Pickup',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: titleColor,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        isAr
                            ? 'يمكنك اختيار الاستلام المباشر من فروع التجار الموثقين أثناء إتمام الطلب.'
                            : 'Select direct pickup from verified Shaabyati merchant stores during checkout.',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 13,
                          color: mutedColor,
                          height: 1.4,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            )
          else ...[
            // Search Bar
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: TextField(
                controller: _searchController,
                onChanged: (val) =>
                    setState(() => _searchQuery = val.trim().toLowerCase()),
                decoration: InputDecoration(
                  hintText: isAr
                      ? 'ابحث عن المبنى، الشارع أو المنطقة...'
                      : 'Search for your building, area...',
                  hintStyle: TextStyle(fontSize: 13.5, color: mutedColor),
                  prefixIcon: Icon(
                    Icons.search_rounded,
                    size: 22,
                    color: mutedColor,
                  ),
                  suffixIcon: _searchQuery.isNotEmpty
                      ? IconButton(
                          tooltip: isAr ? 'مسح البحث' : 'Clear search',
                          icon: const Icon(Icons.close_rounded, size: 18),
                          onPressed: () {
                            _searchController.clear();
                            setState(() => _searchQuery = '');
                          },
                        )
                      : null,
                  filled: true,
                  fillColor: cardColor,
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: BorderSide(color: borderColor),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: BorderSide(color: borderColor),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),

            // Body: Quick Actions + Saved Addresses
            Expanded(
              child: addressesAsync.when(
                loading: () => const Center(child: ShaabyatiLoader()),
                error: (_, _) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          isAr
                              ? 'تعذر تحميل العناوين. يرجى المحاولة مرة أخرى.'
                              : 'Could not load addresses. Please try again.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: mutedColor),
                        ),
                        const SizedBox(height: 12),
                        OutlinedButton.icon(
                          onPressed: () =>
                              ref.invalidate(addressesListProvider),
                          icon: const Icon(Icons.refresh_rounded, size: 18),
                          label: Text(isAr ? 'إعادة المحاولة' : 'Retry'),
                        ),
                      ],
                    ),
                  ),
                ),
                data: (list) {
                  final filtered = _searchQuery.isEmpty
                      ? list
                      : list.where((a) {
                          return a.label.toLowerCase().contains(_searchQuery) ||
                              a.fullAddressLine
                                  .toLowerCase()
                                  .contains(_searchQuery) ||
                              a.recipientName
                                  .toLowerCase()
                                  .contains(_searchQuery) ||
                              a.phone.toLowerCase().contains(_searchQuery);
                        }).toList();

                  final defaultOrFirst = list.isEmpty
                      ? null
                      : list.firstWhere(
                          (a) => a.isDefault,
                          orElse: () => list.first,
                        );

                  return RefreshIndicator(
                    onRefresh: () => ref.refresh(addressesListProvider.future),
                    child: ListView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                      children: [
                        // 3-Card Quick Actions Row
                        Row(
                          children: [
                            Expanded(
                              child: _QuickActionTile(
                                icon: Icons.add_rounded,
                                iconBg: AppColors.info,
                                iconFg: Colors.white,
                                label: isAr
                                    ? 'إضافة عنوان جديد'
                                    : 'Add new address',
                                cardColor: cardColor,
                                borderColor: borderColor,
                                titleColor: titleColor,
                                onTap: _openMapPicker,
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _QuickActionTile(
                                icon: Icons.group_outlined,
                                iconBg: subtleTrack,
                                iconFg: titleColor,
                                label: isAr
                                    ? 'مشاركة عنوان'
                                    : 'Share an address',
                                cardColor: cardColor,
                                borderColor: borderColor,
                                titleColor: titleColor,
                                onTap: () {
                                  if (defaultOrFirst != null) {
                                    _copyAddress(defaultOrFirst, isAr);
                                  } else {
                                    _showSnack(
                                      isAr
                                          ? 'لا يوجد عنوان محفوظ للمشاركة'
                                          : 'No saved address to share',
                                    );
                                  }
                                },
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _QuickActionTile(
                                icon: Icons.my_location_rounded,
                                iconBg: subtleTrack,
                                iconFg: titleColor,
                                label: isAr
                                    ? 'تحديد بالخريطة'
                                    : 'Pin on map',
                                badgeText: isAr ? 'جديد' : 'NEW',
                                cardColor: cardColor,
                                borderColor: borderColor,
                                titleColor: titleColor,
                                onTap: _openMapPicker,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),

                        // Section Header
                        Text(
                          isAr
                              ? 'جميع العناوين المحفوظة'
                              : 'All saved addresses',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: mutedColor,
                          ),
                        ),
                        const SizedBox(height: 10),

                        if (filtered.isEmpty)
                          Container(
                            padding: const EdgeInsets.all(28),
                            decoration: BoxDecoration(
                              color: cardColor,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: borderColor),
                            ),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.location_off_outlined,
                                  size: 40,
                                  color: AppColors.accent,
                                ),
                                const SizedBox(height: 10),
                                Text(
                                  list.isEmpty
                                      ? (isAr
                                          ? 'لا توجد عناوين محفوظة بعد'
                                          : 'No saved addresses yet')
                                      : (isAr
                                          ? 'لا توجد عناوين مطابقة لبحثك'
                                          : 'No matching addresses found'),
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: titleColor,
                                  ),
                                ),
                                if (list.isEmpty) ...[
                                  const SizedBox(height: 14),
                                  ElevatedButton.icon(
                                    onPressed: _openMapPicker,
                                    icon: const Icon(Icons.my_location_rounded),
                                    label: Text(
                                      isAr
                                          ? 'تحديد موقعي الآن'
                                          : 'Acquire My Location',
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          )
                        else
                          ...filtered.map(
                            (addr) => Padding(
                              padding: const EdgeInsets.only(bottom: 12),
                              child: _SavedAddressCard(
                                address: addr,
                                icon: _resolveLabelIcon(addr.label),
                                isAr: isAr,
                                isDark: isDark,
                                cardColor: cardColor,
                                borderColor: borderColor,
                                titleColor: titleColor,
                                mutedColor: mutedColor,
                                onTap: () {
                                  if (!addr.isDefault) {
                                    _setDefault(addr.id, isAr);
                                  }
                                },
                                onShareTap: () => _copyAddress(addr, isAr),
                                onSetDefault: () => _setDefault(addr.id, isAr),
                                onDelete: () => _deleteAddress(addr.id, isAr),
                              ),
                            ),
                          ),
                      ],
                    ),
                  );
                },
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _SegmentPill extends StatelessWidget {
  final String label;
  final bool isSelected;
  final bool isDark;
  final VoidCallback onTap;

  const _SegmentPill({
    required this.label,
    required this.isSelected,
    required this.isDark,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 11),
        decoration: BoxDecoration(
          color: isSelected
              ? (isDark ? AppColors.cardDark : Colors.white)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(24),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.05),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: 13.5,
            fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
            color: isSelected
                ? (isDark ? AppColors.textDark : AppColors.primary)
                : (isDark ? AppColors.textMutedDark : AppColors.textMutedLight),
          ),
        ),
      ),
    );
  }
}

class _QuickActionTile extends StatelessWidget {
  final IconData icon;
  final Color iconBg;
  final Color iconFg;
  final String label;
  final String? badgeText;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final VoidCallback onTap;

  const _QuickActionTile({
    required this.icon,
    required this.iconBg,
    required this.iconFg,
    required this.label,
    this.badgeText,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardColor,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: borderColor),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    width: 28,
                    height: 28,
                    decoration: BoxDecoration(
                      color: iconBg,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(icon, size: 17, color: iconFg),
                  ),
                  if (badgeText != null)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.error,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        badgeText!,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                  color: titleColor,
                  height: 1.25,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SavedAddressCard extends StatelessWidget {
  final CustomerAddressItem address;
  final IconData icon;
  final bool isAr;
  final bool isDark;
  final Color cardColor;
  final Color borderColor;
  final Color titleColor;
  final Color mutedColor;
  final VoidCallback onTap;
  final VoidCallback onShareTap;
  final VoidCallback onSetDefault;
  final VoidCallback onDelete;

  const _SavedAddressCard({
    required this.address,
    required this.icon,
    required this.isAr,
    required this.isDark,
    required this.cardColor,
    required this.borderColor,
    required this.titleColor,
    required this.mutedColor,
    required this.onTap,
    required this.onShareTap,
    required this.onSetDefault,
    required this.onDelete,
  });

  @override
  Widget build(BuildContext context) {
    final activeBorder = address.isDefault
        ? AppColors.info.withValues(alpha: 0.75)
        : borderColor;

    return Material(
      color: cardColor,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: activeBorder,
          width: address.isDefault ? 1.5 : 1,
        ),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Row: Icon + Label + Default badge + Share + Menu
              Row(
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    decoration: BoxDecoration(
                      color: AppColors.info.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(
                      icon,
                      size: 19,
                      color: AppColors.info,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Flexible(
                    child: Text(
                      address.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: titleColor,
                      ),
                    ),
                  ),
                  if (address.isDefault) ...[
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.info.withValues(alpha: 0.10),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isAr ? 'الافتراضي' : 'Default',
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: AppColors.info,
                        ),
                      ),
                    ),
                  ],
                  const Spacer(),
                  IconButton(
                    visualDensity: VisualDensity.compact,
                    onPressed: onShareTap,
                    icon: Icon(
                      Icons.ios_share_rounded,
                      size: 19,
                      color: mutedColor,
                    ),
                  ),
                  PopupMenuButton<String>(
                    padding: EdgeInsets.zero,
                    icon: Icon(
                      Icons.more_vert_rounded,
                      size: 20,
                      color: mutedColor,
                    ),
                    onSelected: (value) {
                      if (value == 'default') {
                        onSetDefault();
                      } else if (value == 'delete') {
                        onDelete();
                      }
                    },
                    itemBuilder: (_) => [
                      if (!address.isDefault)
                        PopupMenuItem(
                          value: 'default',
                          child: Text(
                            isAr ? 'تعيين كافتراضي' : 'Set as Default',
                          ),
                        ),
                      PopupMenuItem(
                        value: 'delete',
                        child: Text(
                          isAr ? 'حذف' : 'Delete',
                          style: const TextStyle(color: AppColors.error),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 12),

              // Address Lines
              Text(
                address.fullAddressLine,
                style: TextStyle(
                  fontSize: 13.5,
                  color: titleColor.withValues(alpha: 0.85),
                  height: 1.45,
                ),
              ),
              const SizedBox(height: 12),
              Divider(height: 1, color: borderColor),
              const SizedBox(height: 12),

              // Recipient Name, Phone & Verified Checkmark
              Row(
                children: [
                  Expanded(
                    child: Text(
                      [
                        if (address.recipientName.isNotEmpty)
                          address.recipientName,
                        if (address.phone.isNotEmpty) address.phone,
                      ].join(', '),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        color: mutedColor,
                      ),
                    ),
                  ),
                  if (address.isDefault || address.latitude != null) ...[
                    const SizedBox(width: 6),
                    const Icon(
                      Icons.verified_rounded,
                      size: 17,
                      color: AppColors.success,
                    ),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
