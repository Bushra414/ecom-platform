import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';

import '../../../core/localization/locale_provider.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_loader.dart';
import '../../../core/widgets/shaabyati_toast.dart';

class PickedStoreLocation {
  final String addressText;
  final double latitude;
  final double longitude;

  const PickedStoreLocation({
    required this.addressText,
    required this.latitude,
    required this.longitude,
  });
}

class StoreMapPickerScreen extends ConsumerStatefulWidget {
  const StoreMapPickerScreen({
    super.key,
    this.initialLatitude,
    this.initialLongitude,
    this.initialAddress,
  });

  final double? initialLatitude;
  final double? initialLongitude;
  final String? initialAddress;

  @override
  ConsumerState<StoreMapPickerScreen> createState() =>
      _StoreMapPickerScreenState();
}

class _StoreMapPickerScreenState extends ConsumerState<StoreMapPickerScreen> {
  static const LatLng _cairoDefault = LatLng(30.0444, 31.2357);

  GoogleMapController? _mapController;
  late LatLng _selectedLatLng;
  late final TextEditingController _searchController;
  late final TextEditingController _addressController;
  Timer? _geocodeDebounce;
  bool _locating = false;
  bool _geocoding = false;
  bool _searching = false;
  bool _isMoving = false;

  @override
  void initState() {
    super.initState();
    _selectedLatLng = (widget.initialLatitude != null &&
            widget.initialLongitude != null)
        ? LatLng(widget.initialLatitude!, widget.initialLongitude!)
        : _cairoDefault;
    _searchController = TextEditingController();
    _addressController =
        TextEditingController(text: widget.initialAddress ?? '');

    if (widget.initialLatitude == null || widget.initialLongitude == null) {
      _acquireCurrentLocation();
    } else if ((widget.initialAddress ?? '').trim().isEmpty) {
      _reverseGeocode(_selectedLatLng);
    }
  }

  @override
  void dispose() {
    _geocodeDebounce?.cancel();
    _mapController?.dispose();
    _searchController.dispose();
    _addressController.dispose();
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
        ShaabyatiToast.show(
          context,
          message: isAr ? 'لم يتم العثور على الموقع' : 'Location not found',
          type: ShaabyatiToastType.info,
        );
      }
    } catch (_) {
      if (mounted) {
        ShaabyatiToast.show(
          context,
          message:
              isAr ? 'تعذر البحث عن الموقع' : 'Could not search for location',
          type: ShaabyatiToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _searching = false);
    }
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
        final parts = <String>{
          if ((p.street ?? '').isNotEmpty) p.street!,
          if ((p.subLocality ?? '').isNotEmpty) p.subLocality!,
          if ((p.locality ?? '').isNotEmpty) p.locality!,
          if ((p.administrativeArea ?? '').isNotEmpty) p.administrativeArea!,
        }.toList();
        final full = parts.join(' - ');
        if (full.isNotEmpty) {
          _addressController.text = full;
        }
      }
    } catch (_) {
      // Keep manual input if offline
    } finally {
      if (mounted) setState(() => _geocoding = false);
    }
  }

  void _confirm(bool isAr) {
    final addr = _addressController.text.trim();
    if (addr.length < 5) {
      ShaabyatiToast.show(
        context,
        message: isAr
            ? 'يرجى إدخال عنوان لا يقل عن 5 أحرف'
            : 'Please enter an address of at least 5 characters',
        type: ShaabyatiToastType.error,
      );
      return;
    }
    Navigator.of(context).pop(
      PickedStoreLocation(
        addressText: addr,
        latitude: _selectedLatLng.latitude,
        longitude: _selectedLatLng.longitude,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isAr = ref.watch(localeProvider).languageCode == 'ar';
    final tokens = context.tokens;

    return Scaffold(
      backgroundColor: tokens.surfaceCanvas,
      appBar: AppBar(
        title: Text(isAr ? 'تحديد موقع المتجر' : 'Pick Store Location'),
      ),
      body: Column(
        children: [
          Padding(
            padding: EdgeInsets.fromLTRB(
              tokens.space16,
              tokens.space8,
              tokens.space16,
              tokens.space8,
            ),
            child: TextField(
              controller: _searchController,
              textInputAction: TextInputAction.search,
              onSubmitted: (v) => _searchPlace(v, isAr),
              decoration: InputDecoration(
                hintText: isAr
                    ? 'ابحث عن شارع أو منطقة...'
                    : 'Search street or area...',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: _searching
                    ? const Padding(
                        padding: EdgeInsets.all(12),
                        child: SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        ),
                      )
                    : IconButton(
                        icon: const Icon(Icons.arrow_forward_rounded),
                        onPressed: () =>
                            _searchPlace(_searchController.text, isAr),
                      ),
              ),
            ),
          ),
          Expanded(
            child: Stack(
              alignment: Alignment.center,
              children: [
                GoogleMap(
                  initialCameraPosition: CameraPosition(
                    target: _selectedLatLng,
                    zoom: 16,
                  ),
                  onMapCreated: (ctrl) => _mapController = ctrl,
                  myLocationEnabled: true,
                  myLocationButtonEnabled: false,
                  zoomControlsEnabled: false,
                  onCameraMoveStarted: () {
                    if (!_isMoving) setState(() => _isMoving = true);
                  },
                  onCameraMove: (pos) => _selectedLatLng = pos.target,
                  onCameraIdle: () {
                    if (_isMoving) setState(() => _isMoving = false);
                    _geocodeDebounce?.cancel();
                    _geocodeDebounce = Timer(
                      const Duration(milliseconds: 400),
                      () => _reverseGeocode(_selectedLatLng),
                    );
                  },
                ),
                IgnorePointer(
                  child: AnimatedScale(
                    scale: _isMoving ? 1.15 : 1.0,
                    duration: const Duration(milliseconds: 150),
                    child: Padding(
                      padding: const EdgeInsets.only(bottom: 36),
                      child: Icon(
                        Icons.location_on_rounded,
                        size: 46,
                        color: tokens.brandAccent,
                      ),
                    ),
                  ),
                ),
                PositionedDirectional(
                  end: 16,
                  bottom: 16,
                  child: FloatingActionButton.small(
                    heroTag: 'store-map-my-location',
                    backgroundColor: tokens.surfaceElevated,
                    foregroundColor: tokens.brandAccentText,
                    onPressed: _locating ? null : _acquireCurrentLocation,
                    child: _locating
                        ? const ShaabyatiLoader(size: 0.4)
                        : const Icon(Icons.my_location_rounded),
                  ),
                ),
              ],
            ),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(
              tokens.space16,
              tokens.space12,
              tokens.space16,
              tokens.space16,
            ),
            decoration: BoxDecoration(
              color: tokens.surfaceElevated,
              border: Border(top: BorderSide(color: tokens.borderSubtle)),
            ),
            child: SafeArea(
              top: false,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '${_selectedLatLng.latitude.toStringAsFixed(5)}, ${_selectedLatLng.longitude.toStringAsFixed(5)}',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: tokens.textMuted,
                        ),
                      ),
                      if (_geocoding)
                        Text(
                          isAr ? 'جاري تحديد العنوان...' : 'Resolving address...',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: tokens.brandAccentText,
                          ),
                        ),
                    ],
                  ),
                  SizedBox(height: tokens.space8),
                  TextField(
                    controller: _addressController,
                    maxLines: 2,
                    minLines: 1,
                    decoration: InputDecoration(
                      labelText: isAr ? 'عنوان المتجر' : 'Store Address',
                    ),
                  ),
                  SizedBox(height: tokens.space12),
                  ElevatedButton.icon(
                    key: const ValueKey<String>('store-map-confirm-btn'),
                    onPressed: () => _confirm(isAr),
                    icon: const Icon(Icons.check_rounded),
                    label: Text(
                      isAr ? 'تأكيد الموقع' : 'Confirm Store Location',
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
