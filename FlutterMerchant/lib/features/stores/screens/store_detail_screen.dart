import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../merchant/models/merchant_models.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import 'store_map_picker_screen.dart';

class StoreDetailScreen extends ConsumerStatefulWidget {
  const StoreDetailScreen({
    super.key,
    required this.storeId,
    this.seedStore,
  });

  final String storeId;
  final MerchantStoreSummary? seedStore;

  @override
  ConsumerState<StoreDetailScreen> createState() => _StoreDetailScreenState();
}

class _StoreDetailScreenState extends ConsumerState<StoreDetailScreen> {
  final ImagePicker _picker = ImagePicker();
  MerchantStoreSummary? _store;
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _store = widget.seedStore;
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final isAr = ref.read(localeProvider).languageCode == 'ar';
    setState(() {
      _loading = _store == null;
      _error = null;
    });

    try {
      final res = await ref
          .read(dioProvider)
          .get(ApiEndpoints.merchantStore(widget.storeId));
      if (!mounted) return;
      setState(() {
        _store = MerchantStoreSummary.fromJson(
          res.data['data'] as Map<String, dynamic>,
        );
        _loading = false;
      });
    } on DioException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = ApiException.fromDioException(e, isArabic: isAr).message;
      });
    }
  }

  Future<void> _editLocation(AppStrings strings) async {
    final s = _store;
    if (s == null) return;
    final picked = await Navigator.of(context).push<PickedStoreLocation>(
      MaterialPageRoute(
        builder: (_) => StoreMapPickerScreen(
          initialLatitude: s.latitude,
          initialLongitude: s.longitude,
          initialAddress: s.addressText,
        ),
      ),
    );
    if (picked == null || !mounted) return;

    setState(() => _busy = true);
    try {
      await ref.read(dioProvider).post(
        ApiEndpoints.merchantStoreLocation(s.id),
        data: {
          'address_text': picked.addressText,
          'latitude': picked.latitude,
          'longitude': picked.longitude,
        },
      );
      await _load();
      await ref.read(merchantContextProvider.notifier).load();
      if (mounted) {
        ShaabyatiToast.show(context, message: strings.storeSavedMsg);
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message:
              ApiException.fromDioException(e, isArabic: strings.isAr).message,
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _editHours(AppStrings strings) async {
    final s = _store;
    if (s == null) return;

    final daysEn = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    final daysAr = [
      'الأحد',
      'الإثنين',
      'الثلاثاء',
      'الأربعاء',
      'الخميس',
      'الجمعة',
      'السبت',
    ];

    final existingMap = {for (final h in s.hours) h.weekday: h};
    final draft = List.generate(7, (i) {
      final ex = existingMap[i];
      return StoreHoursEntry(
        weekday: i,
        opensAt: ex?.opensAt ?? '09:00',
        closesAt: ex?.closesAt ?? '22:00',
        isClosed: ex?.isClosed ?? false,
      );
    });

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (sheetCtx) => StatefulBuilder(
        builder: (ctx, setSheetState) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  strings.operatingHoursTitle,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 12),
                for (int i = 0; i < 7; i++)
                  SwitchListTile(
                    dense: true,
                    title: Text(strings.isAr ? daysAr[i] : daysEn[i]),
                    subtitle: InkWell(
                      onTap: draft[i].isClosed
                          ? null
                          : () async {
                              final openParts =
                                  (draft[i].opensAt ?? '09:00').split(':');
                              final closeParts =
                                  (draft[i].closesAt ?? '22:00').split(':');
                              final openPicked = await showTimePicker(
                                context: ctx,
                                initialTime: TimeOfDay(
                                  hour: int.tryParse(openParts[0]) ?? 9,
                                  minute: int.tryParse(openParts.length > 1
                                          ? openParts[1]
                                          : '0') ??
                                      0,
                                ),
                              );
                              if (openPicked == null || !ctx.mounted) return;
                              final closePicked = await showTimePicker(
                                context: ctx,
                                initialTime: TimeOfDay(
                                  hour: int.tryParse(closeParts[0]) ?? 22,
                                  minute: int.tryParse(closeParts.length > 1
                                          ? closeParts[1]
                                          : '0') ??
                                      0,
                                ),
                              );
                              if (closePicked == null) return;
                              String fmt(TimeOfDay t) =>
                                  '${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}';
                              setSheetState(() {
                                draft[i] = StoreHoursEntry(
                                  weekday: i,
                                  opensAt: fmt(openPicked),
                                  closesAt: fmt(closePicked),
                                  isClosed: false,
                                );
                              });
                            },
                      child: Text(
                        draft[i].isClosed
                            ? (strings.isAr ? 'مغلق' : 'Closed')
                            : '${draft[i].opensAt ?? '09:00'} - ${draft[i].closesAt ?? '22:00'}',
                      ),
                    ),
                    value: !draft[i].isClosed,
                    onChanged: (open) => setSheetState(() {
                      draft[i] = StoreHoursEntry(
                        weekday: i,
                        opensAt: draft[i].opensAt ?? '09:00',
                        closesAt: draft[i].closesAt ?? '22:00',
                        isClosed: !open,
                      );
                    }),
                  ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => Navigator.of(sheetCtx).pop(true),
                  child: Text(strings.saveButton),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (saved == true) {
      setState(() => _busy = true);
      try {
        await ref.read(dioProvider).post(
          ApiEndpoints.merchantStoreHours(s.id),
          data: {'hours': draft.map((e) => e.toJson()).toList()},
        );
        await _load();
        if (mounted) {
          ShaabyatiToast.show(context, message: strings.storeSavedMsg);
        }
      } on DioException catch (e) {
        if (mounted) {
          ShaabyatiToast.show(
            context,
            message:
                ApiException.fromDioException(e, isArabic: strings.isAr).message,
            type: ShaabyatiToastType.error,
          );
        }
      } catch (_) {
        if (mounted) {
          ShaabyatiToast.show(
            context,
            message: strings.isAr
                ? 'تعذر حفظ ساعات العمل'
                : 'Failed to save operating hours',
            type: ShaabyatiToastType.error,
          );
        }
      } finally {
        if (mounted) setState(() => _busy = false);
      }
    }
  }

  Future<void> _uploadPhoto(String fieldName, AppStrings strings) async {
    final s = _store;
    if (s == null) return;
    final picked = await _picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 82,
      maxWidth: 1600,
    );
    if (picked == null || !mounted) return;

    setState(() => _busy = true);
    try {
      final formData = FormData.fromMap({
        fieldName: await MultipartFile.fromFile(
          picked.path,
          filename: picked.name,
        ),
      });
      await ref
          .read(dioProvider)
          .post(ApiEndpoints.merchantStorePhotos(s.id), data: formData);
      await _load();
      if (mounted) {
        ShaabyatiToast.show(context, message: strings.storeSavedMsg);
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message:
              ApiException.fromDioException(e, isArabic: strings.isAr).message,
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _toggleActive(AppStrings strings) async {
    final s = _store;
    if (s == null) return;

    if (s.isActive) {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (dlgCtx) => AlertDialog(
          title: Text(strings.deactivateWarningTitle),
          content: Text(strings.deactivateWarningBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dlgCtx).pop(false),
              child: Text(strings.cancelButton),
            ),
            TextButton(
              onPressed: () => Navigator.of(dlgCtx).pop(true),
              style: TextButton.styleFrom(
                foregroundColor: context.tokens.statusError,
              ),
              child: Text(strings.deactivateStoreBtn),
            ),
          ],
        ),
      );
      if (confirmed != true) return;
    }

    setState(() => _busy = true);
    try {
      final endpoint = s.isActive
          ? ApiEndpoints.merchantStoreDeactivate(s.id)
          : ApiEndpoints.merchantStoreActivate(s.id);
      await ref.read(dioProvider).post(endpoint);
      await _load();
      await ref.read(merchantContextProvider.notifier).load();
      if (mounted) {
        ShaabyatiToast.show(context, message: strings.storeSavedMsg);
      }
    } on DioException catch (e) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message:
              ApiException.fromDioException(e, isArabic: strings.isAr).message,
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(_store?.localizedName(isAr) ?? strings.manageStoresTitle),
        actions: [
          if (_store != null)
            IconButton(
              tooltip: strings.editStoreTitle,
              onPressed: () async {
                await context.push('/stores/${_store!.id}/edit', extra: _store);
                if (mounted) _load();
              },
              icon: const Icon(Icons.edit_outlined),
            ),
        ],
      ),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : _store == null
              ? Center(child: Text(_error ?? 'Store not found'))
              : Stack(
                  children: [
                    ListView(
                      padding: EdgeInsets.all(tokens.space16),
                      children: [
                        Container(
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
                                _store!.localizedName(isAr),
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w800,
                                  color: tokens.textPrimary,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${_store!.status} · ${strings.verificationLabel(_store!.verificationStatus)}',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: _store!.isVerified
                                      ? tokens.statusSuccess
                                      : tokens.brandAccentText,
                                ),
                              ),
                              if (_store!.addressText != null) ...[
                                const SizedBox(height: 8),
                                Text(
                                  _store!.addressText!,
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: tokens.textMuted,
                                  ),
                                ),
                              ],
                              SizedBox(height: tokens.space12),
                              OutlinedButton.icon(
                                onPressed: () {
                                  ref
                                      .read(merchantContextProvider.notifier)
                                      .selectStore(_store!.id);
                                  ShaabyatiToast.show(
                                    context,
                                    message: '${strings.activeStoreLabel}: ${_store!.localizedName(isAr)}',
                                  );
                                },
                                icon: const Icon(Icons.check_circle_outline),
                                label: Text(
                                  isAr
                                      ? 'تعيين كمتجر نشط'
                                      : 'Set as Active Store',
                                ),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: tokens.space12),
                        Material(
                          color: tokens.surfaceElevated,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(tokens.radiusLg),
                            side: BorderSide(color: tokens.borderSubtle),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: Column(
                            children: [
                              ListTile(
                                leading: const Icon(Icons.location_on_outlined),
                                title: Text(strings.storeLocationTitle),
                                subtitle: Text(
                                  _store!.addressText ??
                                      (isAr ? 'تحديد الموقع' : 'Set address & GPS'),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                trailing: const Icon(Icons.chevron_right_rounded),
                                onTap: () => _editLocation(strings),
                              ),
                              Divider(height: 1, color: tokens.borderSubtle),
                              ListTile(
                                leading: const Icon(Icons.schedule_outlined),
                                title: Text(strings.operatingHoursTitle),
                                trailing: const Icon(Icons.chevron_right_rounded),
                                onTap: () => _editHours(strings),
                              ),
                              Divider(height: 1, color: tokens.borderSubtle),
                              ListTile(
                                leading: const Icon(Icons.photo_camera_outlined),
                                title: Text(strings.storePhotosTitle),
                                subtitle: Text(
                                  isAr
                                      ? 'صورة الواجهة / الشعار'
                                      : 'Upload storefront photo',
                                ),
                                trailing: const Icon(Icons.upload_outlined),
                                onTap: () =>
                                    _uploadPhoto('storefront_file', strings),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: tokens.space16),
                        ElevatedButton.icon(
                          key: const ValueKey<String>('store-toggle-active-btn'),
                          onPressed: _busy ? null : () => _toggleActive(strings),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: _store!.isActive
                                ? tokens.statusError
                                : tokens.statusSuccess,
                            foregroundColor: Colors.white,
                          ),
                          icon: Icon(
                            _store!.isActive
                                ? Icons.pause_circle_outline
                                : Icons.play_circle_outline,
                          ),
                          label: Text(
                            _store!.isActive
                                ? strings.deactivateStoreBtn
                                : strings.activateStoreBtn,
                          ),
                        ),
                      ],
                    ),
                    if (_busy)
                      Container(
                        color: Colors.black26,
                        child: const Center(child: ShaabyatiLoader()),
                      ),
                  ],
                ),
    );
  }
}
