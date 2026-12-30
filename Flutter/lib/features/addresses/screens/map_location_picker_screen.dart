import 'dart:async';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import '../../../core/constants/api_endpoints.dart';
import '../../../core/localization/locale_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../auth/providers/auth_provider.dart';

class MapLocationPickerScreen extends ConsumerStatefulWidget {
  const MapLocationPickerScreen({super.key});

  @override
  ConsumerState<MapLocationPickerScreen> createState() =>
      _MapLocationPickerScreenState();
}

class _MapLocationPickerScreenState
    extends ConsumerState<MapLocationPickerScreen> {
  static const LatLng _cairoDefault = LatLng(30.0444, 31.2357);

  GoogleMapController? _mapController;
  LatLng _selectedLatLng = _cairoDefault;
  String _primaryPlace = '';
  String _secondaryPlace = '';
  bool _locating = true;
  bool _geocoding = false;
  bool _searching = false;
  bool _isMoving = false;
  bool _saving = false;
  Timer? _geocodeDebounce;

  late final TextEditingController _searchController;
  late final TextEditingController _titleController;
  late final TextEditingController _recipientController;
  late final TextEditingController _phoneController;
  late final TextEditingController _streetController;
  late final TextEditingController _landmarkController;
  bool _isDefault = true;

  @override
  void initState() {
    super.initState();
    final user = ref.read(authProvider).user;
    _searchController = TextEditingController();
    _titleController = TextEditingController(text: 'Home');
    _recipientController = TextEditingController(text: user?.name ?? '');
    _phoneController = TextEditingController(text: user?.phone ?? '');
    _streetController = TextEditingController();
    _landmarkController = TextEditingController();
    _acquireCurrentLocation();
  }

  @override
  void dispose() {
    _geocodeDebounce?.cancel();
    _mapController?.dispose();
    _searchController.dispose();
    _titleController.dispose();
    _recipientController.dispose();
    _phoneController.dispose();
    _streetController.dispose();
    _landmarkController.dispose();
    super.dispose();
  }

  Future<void> _moveToLatLng(LatLng target, {double zoom = 16}) async {
    if (!mounted) return;
    setState(() => _selectedLatLng = target);
    await _mapController?.animateCamera(
      CameraUpdate.newLatLngZoom(target, zoom),
    );
    await _reverseGeocode(target);
  }

  Future<void> _acquireCurrentLocation() async {
    setState(() => _locating = true);
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        await _reverseGeocode(_selectedLatLng);
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        await _reverseGeocode(_selectedLatLng);
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );
      await _moveToLatLng(LatLng(pos.latitude, pos.longitude));
    } catch (_) {
      await _reverseGeocode(_selectedLatLng);
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _searchPlace(String query, bool isAr) async {
    final trimmed = query.trim();
    if (trimmed.isEmpty) return;
    FocusScope.of(context).unfocus();
    setState(() => _searching = true);
    try {
      final results = await Geocoding().locationFromAddress(trimmed);
      if (!mounted) return;
      if (results.isNotEmpty) {
        await _moveToLatLng(
          LatLng(results.first.latitude, results.first.longitude),
        );
      } else {
        _showSnack(isAr ? 'لم يتم العثور على الموقع' : 'Location not found');
      }
    } catch (_) {
      if (mounted) {
        _showSnack(
          isAr ? 'تعذر البحث عن الموقع' : 'Could not search for location',
        );
      }
    } finally {
      if (mounted) setState(() => _searching = false);
    }
  }

  void _onCameraMoveStarted() {
    if (!_isMoving) {
      setState(() => _isMoving = true);
    }
  }

  void _onCameraMove(CameraPosition position) {
    _selectedLatLng = position.target;
  }

  void _onCameraIdle() {
    if (_isMoving) {
      setState(() => _isMoving = false);
    }
    _geocodeDebounce?.cancel();
    _geocodeDebounce = Timer(const Duration(milliseconds: 400), () {
      _reverseGeocode(_selectedLatLng);
    });
  }

  Future<void> _reverseGeocode(LatLng latLng) async {
    if (!mounted) return;
    setState(() => _geocoding = true);
    try {
      final placemarks = await Geocoding().placemarkFromCoordinates(
        latLng.latitude,
        latLng.longitude,
      );
      if (!mounted) return;
      if (placemarks.isNotEmpty) {
        final p = placemarks.first;
        final primary = (p.street ?? '').isNotEmpty
            ? p.street!
            : ((p.subLocality ?? '').isNotEmpty
                ? p.subLocality!
                : (p.locality ?? 'Cairo'));
        final secondaryParts = <String>{
          if ((p.subLocality ?? '').isNotEmpty && p.subLocality != primary)
            p.subLocality!,
          if ((p.locality ?? '').isNotEmpty && p.locality != primary)
            p.locality!,
          if ((p.administrativeArea ?? '').isNotEmpty) p.administrativeArea!,
          if ((p.country ?? '').isNotEmpty) p.country!,
        }.toList();
        final full = [primary, ...secondaryParts].join(' - ');
        setState(() {
          _primaryPlace = primary;
          _secondaryPlace = secondaryParts.join(' - ');
          if (full.isNotEmpty) {
            _streetController.text = full;
          }
        });
      }
    } catch (_) {
      // Keep manual street input if geocoding fails offline
    } finally {
      if (mounted) setState(() => _geocoding = false);
    }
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

  Future<void> _saveAddress(
    bool isAr,
    StateSetter setSheetState,
    BuildContext sheetContext,
  ) async {
    final title = _titleController.text.trim();
    final recipient = _recipientController.text.trim();
    final phone = _phoneController.text.trim();
    final street = _streetController.text.trim();

    if (title.isEmpty || recipient.isEmpty || phone.isEmpty || street.isEmpty) {
      _showSnack(
        isAr
            ? 'يرجى ملء جميع الحقول المطلوبة.'
            : 'Please fill in all required fields.',
      );
      return;
    }

    setSheetState(() => _saving = true);
    setState(() => _saving = true);
    try {
      final dio = ref.read(dioProvider);
      final res = await dio.post(
        ApiEndpoints.addresses,
        data: {
          'title': title,
          'recipient_name': recipient,
          'phone': phone,
          'street_address': street,
          if (_landmarkController.text.trim().isNotEmpty)
            'landmark': _landmarkController.text.trim(),
          'latitude': _selectedLatLng.latitude,
          'longitude': _selectedLatLng.longitude,
          'is_default': _isDefault,
        },
      );
      if (!mounted) return;
      final created = res.data?['data'] as Map<String, dynamic>?;
      if (sheetContext.mounted) {
        Navigator.pop(sheetContext);
      }
      Navigator.pop(context, created);
    } on DioException catch (e) {
      if (!mounted) return;
      final msg = e.response?.data is Map<String, dynamic>
          ? (e.response?.data['message'] as String?)
          : null;
      _showSnack(
        msg?.isNotEmpty == true
            ? msg!
            : (isAr
                ? 'تعذر حفظ العنوان. تأكد من رقم الهاتف.'
                : 'Could not save address. Please check phone format.'),
      );
    } finally {
      if (mounted) {
        setState(() => _saving = false);
        setSheetState(() => _saving = false);
      }
    }
  }

  void _openDetailsSheet(bool isAr) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final sheetBg = isDark ? AppColors.surfaceDark : Colors.white;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final ctaBg = isDark ? AppColors.accent : AppColors.primary;
    final ctaFg = isDark ? AppColors.primary : Colors.white;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: sheetBg,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            return Padding(
              padding: EdgeInsets.fromLTRB(
                16,
                12,
                16,
                MediaQuery.of(ctx).viewInsets.bottom + 20,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: Colors.grey.withValues(alpha: 0.35),
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      isAr ? 'تفاصيل العنوان' : 'Address details',
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        color: titleColor,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _titleController,
                            decoration: InputDecoration(
                              labelText: isAr
                                  ? 'التسمية (المنزل، العمل)'
                                  : 'Label (Home, Work)',
                              border: const OutlineInputBorder(),
                              isDense: true,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: _phoneController,
                            keyboardType: TextInputType.phone,
                            textDirection: TextDirection.ltr,
                            maxLength: 14,
                            decoration: InputDecoration(
                              counterText: '',
                              labelText: isAr
                                  ? 'رقم الهاتف'
                                  : 'Phone Number',
                              hintText: '01012345678',
                              prefixIcon: const Icon(Icons.phone_outlined, size: 18),
                              border: const OutlineInputBorder(),
                              isDense: true,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _recipientController,
                      decoration: InputDecoration(
                        labelText: isAr ? 'اسم المستلم' : 'Recipient Name',
                        border: const OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _streetController,
                      maxLines: 2,
                      decoration: InputDecoration(
                        labelText: isAr
                            ? 'تفاصيل العنوان / الشارع'
                            : 'Street Address',
                        border: const OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _landmarkController,
                      decoration: InputDecoration(
                        labelText: isAr
                            ? 'علامة مميزة (اختياري)'
                            : 'Landmark (optional)',
                        border: const OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    CheckboxListTile(
                      contentPadding: EdgeInsets.zero,
                      value: _isDefault,
                      onChanged: (v) {
                        setSheetState(() => _isDefault = v ?? true);
                        setState(() => _isDefault = v ?? true);
                      },
                      title: Text(
                        isAr
                            ? 'تعيين كعنوان افتراضي'
                            : 'Set as default address',
                        style: const TextStyle(fontSize: 14),
                      ),
                    ),
                    const SizedBox(height: 8),
                    ElevatedButton(
                      onPressed: _saving
                          ? null
                          : () => _saveAddress(isAr, setSheetState, sheetCtx),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: ctaBg,
                        foregroundColor: ctaFg,
                        minimumSize: const Size.fromHeight(50),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                      child: _saving
                          ? SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: ctaFg,
                              ),
                            )
                          : Text(
                              isAr ? 'حفظ العنوان' : 'Save Address',
                              style: const TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDark ? AppColors.cardDark : Colors.white;
    final titleColor = isDark ? AppColors.textDark : AppColors.primary;
    final mutedColor =
        isDark ? AppColors.textMutedDark : AppColors.textMutedLight;
    final ctaBg = isDark ? AppColors.accent : AppColors.primary;
    final ctaFg = isDark ? AppColors.primary : Colors.white;

    final displayPrimary = _primaryPlace.isNotEmpty
        ? _primaryPlace
        : (_geocoding
            ? (isAr ? 'جاري تحديد الموقع...' : 'Locating...')
            : (isAr ? 'الموقع المحدد' : 'Selected Location'));
    final displaySecondary = _secondaryPlace.isNotEmpty
        ? _secondaryPlace
        : '${_selectedLatLng.latitude.toStringAsFixed(4)}, ${_selectedLatLng.longitude.toStringAsFixed(4)}';

    return Scaffold(
      body: Stack(
        alignment: Alignment.center,
        children: [
          // Full-Screen Interactive Map
          GoogleMap(
            initialCameraPosition: CameraPosition(
              target: _selectedLatLng,
              zoom: 16,
            ),
            mapType: MapType.normal,
            buildingsEnabled: true,
            scrollGesturesEnabled: true,
            zoomGesturesEnabled: true,
            rotateGesturesEnabled: true,
            tiltGesturesEnabled: true,
            onMapCreated: (c) {
              _mapController = c;
              if (_selectedLatLng != _cairoDefault) {
                c.moveCamera(CameraUpdate.newLatLngZoom(_selectedLatLng, 16));
              }
            },
            onCameraMoveStarted: _onCameraMoveStarted,
            onCameraMove: _onCameraMove,
            onCameraIdle: _onCameraIdle,
            onTap: (latLng) => _moveToLatLng(latLng),
            myLocationEnabled: true,
            myLocationButtonEnabled: false,
            zoomControlsEnabled: false,
          ),

          // Center Pin + Halo + Floating Tooltip
          IgnorePointer(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 9,
                  ),
                  decoration: BoxDecoration(
                    color: cardColor,
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.16),
                        blurRadius: 12,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Text(
                    _isMoving
                        ? (isAr ? 'اسحب لتحديد الموقع' : 'Move map to adjust')
                        : (isAr
                            ? 'سيتم توصيل طلبك إلى هنا'
                            : 'Your order will be delivered here'),
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: titleColor,
                    ),
                  ),
                ),
                const SizedBox(height: 6),
                Stack(
                  alignment: Alignment.center,
                  children: [
                    Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        color: AppColors.info.withValues(alpha: 0.18),
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: AppColors.info.withValues(alpha: 0.45),
                          width: 1.5,
                        ),
                      ),
                    ),
                    AnimatedPadding(
                      duration: const Duration(milliseconds: 140),
                      padding: EdgeInsets.only(bottom: _isMoving ? 34 : 24),
                      child: Icon(
                        Icons.location_on_rounded,
                        size: 46,
                        color: isDark ? AppColors.accent : AppColors.primary,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 90),
              ],
            ),
          ),

          // Floating Top Search Pill
          Positioned(
            top: 0,
            left: 16,
            right: 16,
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Container(
                  decoration: BoxDecoration(
                    color: cardColor,
                    borderRadius: BorderRadius.circular(16),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.14),
                        blurRadius: 14,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      IconButton(
                        onPressed: () => Navigator.pop(context),
                        icon: Icon(
                          Icons.arrow_back_ios_new_rounded,
                          size: 18,
                          color: titleColor,
                        ),
                      ),
                      Expanded(
                        child: TextField(
                          controller: _searchController,
                          textInputAction: TextInputAction.search,
                          onSubmitted: (val) => _searchPlace(val, isAr),
                          style: TextStyle(fontSize: 14, color: titleColor),
                          decoration: InputDecoration(
                            hintText: isAr
                                ? 'ابحث عن المبنى، الشارع أو المنطقة...'
                                : 'Search for your building, area...',
                            hintStyle: TextStyle(
                              fontSize: 13.5,
                              color: mutedColor,
                            ),
                            filled: false,
                            border: InputBorder.none,
                            enabledBorder: InputBorder.none,
                            focusedBorder: InputBorder.none,
                            isDense: true,
                            contentPadding: const EdgeInsets.symmetric(
                              vertical: 12,
                            ),
                          ),
                        ),
                      ),
                      IconButton(
                        onPressed: _searching
                            ? null
                            : () => _searchPlace(_searchController.text, isAr),
                        icon: _searching
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child:
                                    CircularProgressIndicator(strokeWidth: 2),
                              )
                            : Icon(
                                Icons.search_rounded,
                                size: 22,
                                color: mutedColor,
                              ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),

          // Zoom +/- Controls on the right
          PositionedDirectional(
            end: 16,
            bottom: 215,
            child: Column(
              children: [
                _MapCircleBtn(
                  icon: Icons.add_rounded,
                  cardColor: cardColor,
                  iconColor: titleColor,
                  onTap: () => _mapController?.animateCamera(
                    CameraUpdate.zoomIn(),
                  ),
                ),
                const SizedBox(height: 8),
                _MapCircleBtn(
                  icon: Icons.remove_rounded,
                  cardColor: cardColor,
                  iconColor: titleColor,
                  onTap: () => _mapController?.animateCamera(
                    CameraUpdate.zoomOut(),
                  ),
                ),
              ],
            ),
          ),

          // Bottom Floating "Current location" Pill + Address Summary Card
          Positioned(
            left: 16,
            right: 16,
            bottom: 0,
            child: SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Current location pill
                    Material(
                      color: cardColor,
                      borderRadius: BorderRadius.circular(24),
                      elevation: 4,
                      shadowColor: Colors.black.withValues(alpha: 0.16),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(24),
                        onTap: _locating ? null : _acquireCurrentLocation,
                        child: Padding(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 10,
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              if (_locating)
                                const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              else
                                Icon(
                                  Icons.near_me_rounded,
                                  size: 17,
                                  color: titleColor,
                                ),
                              const SizedBox(width: 8),
                              Text(
                                isAr ? 'موقعي الحالي' : 'Current location',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                  color: titleColor,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),

                    // Bottom Address Summary Card
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: cardColor,
                        borderRadius: BorderRadius.circular(20),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.16),
                            blurRadius: 16,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Padding(
                                padding: const EdgeInsets.only(top: 2),
                                child: Icon(
                                  Icons.location_on_rounded,
                                  size: 22,
                                  color: isDark
                                      ? AppColors.accent
                                      : AppColors.primary,
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      displayPrimary,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 15.5,
                                        fontWeight: FontWeight.w800,
                                        color: titleColor,
                                      ),
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      displaySecondary,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        color: mutedColor,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),
                          ElevatedButton(
                            onPressed: () => _openDetailsSheet(isAr),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: ctaBg,
                              foregroundColor: ctaFg,
                              minimumSize: const Size.fromHeight(50),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(14),
                              ),
                            ),
                            child: Text(
                              isAr
                                  ? 'إضافة تفاصيل العنوان'
                                  : 'Add address details',
                              style: const TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _MapCircleBtn extends StatelessWidget {
  final IconData icon;
  final Color cardColor;
  final Color iconColor;
  final VoidCallback onTap;

  const _MapCircleBtn({
    required this.icon,
    required this.cardColor,
    required this.iconColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardColor,
      shape: const CircleBorder(),
      elevation: 4,
      shadowColor: Colors.black.withValues(alpha: 0.16),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onTap,
        child: SizedBox(
          width: 42,
          height: 42,
          child: Icon(icon, size: 22, color: iconColor),
        ),
      ),
    );
  }
}
