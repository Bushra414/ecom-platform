import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/app_strings.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';
import '../../auth/providers/auth_provider.dart';
import '../../merchant/models/merchant_models.dart';
import '../../merchant/providers/merchant_context_provider.dart';
import 'store_map_picker_screen.dart';

class StoreFormScreen extends ConsumerStatefulWidget {
  const StoreFormScreen({super.key, this.existingStore});

  final MerchantStoreSummary? existingStore;

  @override
  ConsumerState<StoreFormScreen> createState() => _StoreFormScreenState();
}

class _StoreFormScreenState extends ConsumerState<StoreFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameArCtrl;
  late final TextEditingController _nameEnCtrl;
  late final TextEditingController _phoneCtrl;
  late final TextEditingController _addressCtrl;
  late final TextEditingController _descCtrl;

  StoreTaxonomyBootstrap? _taxonomy;
  int? _governorateId;
  int? _cityId;
  int? _marketId;
  int? _storeTypeId;
  double? _latitude;
  double? _longitude;
  bool _loading = true;
  bool _saving = false;
  String? _error;

  bool get _isEdit => widget.existingStore != null;

  @override
  void initState() {
    super.initState();
    final s = widget.existingStore;
    final merchantPhone = ref.read(authProvider).user?.phone ?? '';
    _nameArCtrl = TextEditingController(text: s?.nameAr ?? '');
    _nameEnCtrl = TextEditingController(text: s?.nameEn ?? '');
    _phoneCtrl = TextEditingController(
      text: (s?.contactPhone ?? '').isNotEmpty ? s!.contactPhone! : merchantPhone,
    );
    _addressCtrl = TextEditingController(text: s?.addressText ?? '');
    _descCtrl = TextEditingController(text: s?.description ?? '');
    _governorateId = s?.governorateId;
    _cityId = s?.cityId;
    _marketId = s?.marketId;
    _storeTypeId = s?.storeTypeId;
    _latitude = s?.latitude;
    _longitude = s?.longitude;
    Future.microtask(_loadTaxonomy);
  }

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _phoneCtrl.dispose();
    _addressCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadTaxonomy() async {
    final isAr = ref.read(localeProvider).languageCode == 'ar';
    try {
      final res = await ref
          .read(dioProvider)
          .get(ApiEndpoints.merchantTaxonomyBootstrap);
      if (!mounted) return;
      final boot = StoreTaxonomyBootstrap.fromJson(
        res.data['data'] as Map<String, dynamic>,
      );
      setState(() {
        _taxonomy = boot;
        _storeTypeId ??=
            boot.storeTypes.isNotEmpty ? boot.storeTypes.first.id : null;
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

  Future<void> _pickOnMap() async {
    final picked = await Navigator.of(context).push<PickedStoreLocation>(
      MaterialPageRoute(
        builder: (_) => StoreMapPickerScreen(
          initialLatitude: _latitude,
          initialLongitude: _longitude,
          initialAddress: _addressCtrl.text.trim(),
        ),
      ),
    );
    if (picked == null || !mounted) return;
    setState(() {
      _addressCtrl.text = picked.addressText;
      _latitude = picked.latitude;
      _longitude = picked.longitude;
    });
  }

  Future<void> _requestMarketDialog(AppStrings strings) async {
    final marketCtrl = TextEditingController();
    final cityCtrl = TextEditingController();
    final submitted = await showDialog<bool>(
      context: context,
      builder: (dlgCtx) => AlertDialog(
        title: Text(strings.requestMarketTitle),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: marketCtrl,
              decoration: InputDecoration(
                labelText: strings.isAr ? 'اسم السوق' : 'Market Name',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: cityCtrl,
              decoration: InputDecoration(
                labelText: strings.isAr ? 'المدينة / الحي' : 'City / Area',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dlgCtx).pop(false),
            child: Text(strings.cancelButton),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dlgCtx).pop(true),
            style: ElevatedButton.styleFrom(minimumSize: const Size(80, 40)),
            child: Text(strings.saveButton),
          ),
        ],
      ),
    );

    if (submitted == true && marketCtrl.text.trim().isNotEmpty) {
      try {
        await ref.read(dioProvider).post(
          ApiEndpoints.merchantMarketRequests,
          data: {
            'requested_market_name': marketCtrl.text.trim(),
            'city_name': cityCtrl.text.trim().isEmpty
                ? 'Cairo'
                : cityCtrl.text.trim(),
          },
        );
        if (mounted) {
          ShaabyatiToast.show(
            context,
            message: strings.isAr
                ? 'تم إرسال طلب إضافة السوق للمراجعة'
                : 'Market request submitted for review',
          );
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
                ? 'تعذر إرسال طلب إضافة السوق'
                : 'Failed to submit market request',
            type: ShaabyatiToastType.error,
          );
        }
      }
    }

    marketCtrl.dispose();
    cityCtrl.dispose();
  }

  Future<void> _save(AppStrings strings) async {
    if (!_formKey.currentState!.validate()) return;
    final biz = ref.read(merchantContextProvider).activeBusiness;
    if (biz == null) return;

    setState(() {
      _saving = true;
      _error = null;
    });

    final selectedType = _taxonomy?.storeTypes
        .where((t) => t.id == _storeTypeId)
        .firstOrNull;

    final payload = <String, dynamic>{
      if (_marketId != null) 'market_id': _marketId,
      if (_storeTypeId != null) 'store_type_id': _storeTypeId,
      if (_governorateId != null) 'governorate_id': _governorateId,
      if (_cityId != null) 'city_id': _cityId,
      'name_ar': _nameArCtrl.text.trim(),
      if (_nameEnCtrl.text.trim().isNotEmpty)
        'name_en': _nameEnCtrl.text.trim(),
      if (_phoneCtrl.text.trim().isNotEmpty)
        'contact_phone': _phoneCtrl.text.trim(),
      if (_addressCtrl.text.trim().isNotEmpty)
        'address_text': _addressCtrl.text.trim(),
      if (_latitude != null) 'latitude': _latitude,
      if (_longitude != null) 'longitude': _longitude,
      if (_descCtrl.text.trim().isNotEmpty)
        'description': _descCtrl.text.trim(),
      if (selectedType != null && selectedType.presetCategoryIds.isNotEmpty)
        'category_ids': selectedType.presetCategoryIds,
    };

    try {
      final dio = ref.read(dioProvider);
      if (_isEdit) {
        await dio.patch(
          ApiEndpoints.merchantStore(widget.existingStore!.id),
          data: payload,
        );
      } else {
        await dio.post(
          ApiEndpoints.merchantStores(biz.id),
          data: payload,
        );
      }
      await ref.read(merchantContextProvider.notifier).load();
      if (!mounted) return;
      ShaabyatiToast.show(context, message: strings.storeSavedMsg);
      context.pop();
    } on DioException catch (e) {
      if (!mounted) return;
      setState(
        () => _error =
            ApiException.fromDioException(e, isArabic: strings.isAr).message,
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final strings = AppStrings(isAr);
    final tokens = context.tokens;

    final governorates = _taxonomy?.governorates ?? const <GovernorateOption>[];
    final selectedGov = governorates
        .where((g) => g.id == _governorateId)
        .firstOrNull;
    final cities = selectedGov?.cities ?? const <CityOption>[];
    final selectedCityId = cities.any((c) => c.id == _cityId) ? _cityId : null;
    final cityMarkets = selectedCityId == null
        ? const <MarketOption>[]
        : (_taxonomy?.markets ?? const <MarketOption>[])
            .where((m) => m.cityId == selectedCityId)
            .toList();
    final selectedMarketId =
        cityMarkets.any((m) => m.id == _marketId) ? _marketId : null;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(_isEdit ? strings.editStoreTitle : strings.addStoreTitle),
      ),
      body: _loading
          ? const Center(child: ShaabyatiLoader())
          : SingleChildScrollView(
              padding: EdgeInsets.all(tokens.space24),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (_error != null) ...[
                      Container(
                        padding: EdgeInsets.all(tokens.space12),
                        decoration: BoxDecoration(
                          color: tokens.statusError.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(tokens.radiusMd),
                        ),
                        child: Text(
                          _error!,
                          style: TextStyle(color: tokens.statusError),
                        ),
                      ),
                      SizedBox(height: tokens.space16),
                    ],

                    // 1. Governorate -> 2. City -> 3. Commercial Market
                    if (!_isEdit) ...[
                      DropdownButtonFormField<int>(
                        key: const ValueKey<String>('store-governorate-dropdown'),
                        initialValue: governorates.any((g) => g.id == _governorateId)
                            ? _governorateId
                            : null,
                        decoration: InputDecoration(
                          labelText: strings.governorateLabel,
                        ),
                        items: governorates
                            .map(
                              (g) => DropdownMenuItem(
                                value: g.id,
                                child: Text(g.localizedName(isAr)),
                              ),
                            )
                            .toList(),
                        onChanged: (v) => setState(() {
                          _governorateId = v;
                          _cityId = null;
                          _marketId = null;
                        }),
                        validator: (v) =>
                            v == null ? strings.fieldRequired : null,
                      ),
                      SizedBox(height: tokens.space16),
                      if (_governorateId != null) ...[
                        DropdownButtonFormField<int>(
                          key: const ValueKey<String>('store-city-dropdown'),
                          initialValue: selectedCityId,
                          decoration: InputDecoration(
                            labelText: strings.cityLabel,
                          ),
                          items: cities
                              .map(
                                (c) => DropdownMenuItem(
                                  value: c.id,
                                  child: Text(c.localizedName(isAr)),
                                ),
                              )
                              .toList(),
                          onChanged: (v) => setState(() {
                            _cityId = v;
                            _marketId = null;
                          }),
                          validator: (v) =>
                              v == null ? strings.fieldRequired : null,
                        ),
                        SizedBox(height: tokens.space16),
                      ],
                      if (selectedCityId != null) ...[
                        if (cityMarkets.isNotEmpty)
                          DropdownButtonFormField<int>(
                            key: const ValueKey<String>('store-market-dropdown'),
                            initialValue: selectedMarketId,
                            decoration: InputDecoration(
                              labelText: strings.marketLabel,
                            ),
                            items: cityMarkets
                                .map(
                                  (m) => DropdownMenuItem(
                                    value: m.id,
                                    child: Text(m.localizedName(isAr)),
                                  ),
                                )
                                .toList(),
                            onChanged: (v) => setState(() => _marketId = v),
                            validator: (v) =>
                                v == null ? strings.fieldRequired : null,
                          )
                        else
                          Container(
                            padding: EdgeInsets.all(tokens.space12),
                            decoration: BoxDecoration(
                              color: tokens.brandAccentSoft,
                              borderRadius:
                                  BorderRadius.circular(tokens.radiusMd),
                            ),
                            child: Text(
                              isAr
                                  ? 'لا توجد أسواق تجارية مسجلة في هذه المدينة بعد.'
                                  : 'No commercial markets listed in this city yet.',
                              style: TextStyle(
                                fontSize: 12.5,
                                color: tokens.brandAccentText,
                              ),
                            ),
                          ),
                        Align(
                          alignment: AlignmentDirectional.centerEnd,
                          child: TextButton(
                            onPressed: () => _requestMarketDialog(strings),
                            child: Text(strings.requestMarketTitle),
                          ),
                        ),
                      ],
                    ],

                    if (_taxonomy?.storeTypes.isNotEmpty ?? false) ...[
                      DropdownButtonFormField<int>(
                        initialValue: _storeTypeId,
                        decoration: InputDecoration(
                          labelText: strings.storeTypeLabel,
                        ),
                        items: _taxonomy!.storeTypes
                            .map(
                              (t) => DropdownMenuItem(
                                value: t.id,
                                child: Text(t.localizedName(isAr)),
                              ),
                            )
                            .toList(),
                        onChanged: (v) => setState(() => _storeTypeId = v),
                      ),
                      SizedBox(height: tokens.space16),
                    ],
                    TextFormField(
                      key: const ValueKey<String>('store-name-ar-field'),
                      controller: _nameArCtrl,
                      decoration: InputDecoration(
                        labelText: strings.storeNameArLabel,
                      ),
                      validator: (v) => (v == null || v.trim().length < 2)
                          ? strings.fieldRequired
                          : null,
                    ),
                    SizedBox(height: tokens.space16),
                    TextFormField(
                      key: const ValueKey<String>('store-name-en-field'),
                      controller: _nameEnCtrl,
                      decoration: InputDecoration(
                        labelText: strings.storeNameEnLabel,
                      ),
                    ),
                    SizedBox(height: tokens.space16),
                    TextFormField(
                      key: const ValueKey<String>('store-phone-field'),
                      controller: _phoneCtrl,
                      keyboardType: TextInputType.phone,
                      decoration: InputDecoration(labelText: strings.phoneLabel),
                    ),
                    SizedBox(height: tokens.space16),
                    OutlinedButton.icon(
                      key: const ValueKey<String>('store-pick-map-btn'),
                      onPressed: _pickOnMap,
                      icon: const Icon(Icons.map_outlined),
                      label: Text(
                        _latitude != null && _longitude != null
                            ? (isAr
                                ? 'تغيير الموقع على الخريطة'
                                : 'Change Location on Google Maps')
                            : (isAr
                                ? 'تحديد الموقع على خرائط جوجل'
                                : 'Pick Location on Google Maps'),
                      ),
                    ),
                    if (_latitude != null && _longitude != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        'GPS: ${_latitude!.toStringAsFixed(5)}, ${_longitude!.toStringAsFixed(5)}',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: tokens.statusSuccess,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                    SizedBox(height: tokens.space12),
                    TextFormField(
                      key: const ValueKey<String>('store-address-field'),
                      controller: _addressCtrl,
                      decoration: InputDecoration(labelText: strings.addressLabel),
                    ),
                    SizedBox(height: tokens.space16),
                    TextFormField(
                      controller: _descCtrl,
                      maxLines: 3,
                      decoration: InputDecoration(
                        labelText: strings.descriptionLabel,
                      ),
                    ),
                    SizedBox(height: tokens.space24),
                    ElevatedButton(
                      key: const ValueKey<String>('store-save-btn'),
                      onPressed: _saving ? null : () => _save(strings),
                      child: _saving
                          ? const ShaabyatiLoader(size: 0.48, color: Colors.black)
                          : Text(strings.saveButton),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}
