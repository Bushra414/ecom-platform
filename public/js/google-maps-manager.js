// Source: Google Maps Platform Code Assist
/**
 * Google Maps Platform Integration Manager for Shaabyati
 * Scoped for Egypt (region: 'EG'), Arabic/English localization,
 * AdvancedMarkerElement with dark Stitch UI styling, Places API (New) Autocomplete,
 * Reverse Geocoding, and resilient fallback handling.
 * 
 * Tracking Attribution: gmp_git_agentskills_v1
 */

(function (window) {
    'use strict';

    let mapsBootstrapPromise = null;

    /**
     * Load Google Maps JavaScript API dynamically with proper localization and region
     */
    function loadGoogleMaps(apiKey, locale) {
        if (mapsBootstrapPromise) {
            return mapsBootstrapPromise;
        }

        if (!apiKey) {
            return Promise.reject(new Error('Google Maps API key is missing.'));
        }

        mapsBootstrapPromise = new Promise((resolve, reject) => {
            // Official Google Maps dynamic library import bootstrap
            (g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
                key: apiKey,
                v: "weekly",
                region: "EG",
                language: locale || "ar",
            });

            // Verify importLibrary is ready
            if (window.google && window.google.maps && window.google.maps.importLibrary) {
                resolve(window.google.maps);
            } else {
                // Wait briefly for library loader binding
                let attempts = 0;
                const checkInterval = setInterval(() => {
                    attempts++;
                    if (window.google && window.google.maps && window.google.maps.importLibrary) {
                        clearInterval(checkInterval);
                        resolve(window.google.maps);
                    } else if (attempts > 50) {
                        clearInterval(checkInterval);
                        reject(new Error('Timeout loading Google Maps JavaScript API'));
                    }
                }, 100);
            }
        });

        return mapsBootstrapPromise;
    }

    /**
     * Standard Open Location Code (Plus Code) encoder
     * Generates a 10-character code (~13.7m x 13.7m precision)
     * e.g. 8G4P2QC9+XX
     */
    function encodeOpenLocationCode(latitude, longitude) {
        const CODE_ALPHABET = '23456789CFGHJMPQRVWX';
        const ENCODING_BASE = CODE_ALPHABET.length; // 20
        const FIRST_LATITUDE_BLOCK_DEGREE = 20.0;
        const FIRST_LONGITUDE_BLOCK_DEGREE = 20.0;

        let lat = Math.min(90, Math.max(-90, Number(latitude) || 0));
        let lng = Number(longitude) || 0;
        while (lng < -180) lng += 360;
        while (lng >= 180) lng -= 360;

        if (lat === 90) lat = lat - 0.0000001;
        lat += 90;
        lng += 180;

        let code = '';
        let latVal = lat;
        let lngVal = lng;
        let latResolution = FIRST_LATITUDE_BLOCK_DEGREE;
        let lngResolution = FIRST_LONGITUDE_BLOCK_DEGREE;

        for (let i = 0; i < 4; i++) {
            const latDigit = Math.floor(latVal / latResolution);
            const lngDigit = Math.floor(lngVal / lngResolution);
            code += CODE_ALPHABET.charAt(latDigit) + CODE_ALPHABET.charAt(lngDigit);
            latVal -= latDigit * latResolution;
            lngVal -= lngDigit * lngResolution;
            latResolution /= ENCODING_BASE;
            lngResolution /= ENCODING_BASE;
        }
        code += '+';
        const latDigit = Math.floor(latVal / latResolution);
        const lngDigit = Math.floor(lngVal / lngResolution);
        code += CODE_ALPHABET.charAt(latDigit) + CODE_ALPHABET.charAt(lngDigit);

        return code;
    }

    /**
     * Parses standard Google Geocoder / Places address components
     */
    function parseAddressComponents(components) {
        const result = {
            streetNumber: '',
            route: '',
            sublocality: '',
            locality: '',
            governorate: '',
            country: '',
            postalCode: '',
        };

        if (!Array.isArray(components)) {
            return result;
        }

        components.forEach((c) => {
            const types = c.types || [];
            if (types.includes('street_number')) {
                result.streetNumber = c.long_name || c.short_name || '';
            } else if (types.includes('route')) {
                result.route = c.long_name || c.short_name || '';
            } else if (types.includes('sublocality') || types.includes('sublocality_level_1') || types.includes('neighborhood')) {
                result.sublocality = c.long_name || c.short_name || '';
            } else if (types.includes('locality') || types.includes('administrative_area_level_2')) {
                result.locality = c.long_name || c.short_name || '';
            } else if (types.includes('administrative_area_level_1')) {
                result.governorate = c.long_name || c.short_name || '';
            } else if (types.includes('country')) {
                result.country = c.long_name || c.short_name || '';
            } else if (types.includes('postal_code')) {
                result.postalCode = c.long_name || c.short_name || '';
            }
        });

        return result;
    }

    /**
     * Creates custom DOM element for AdvancedMarkerElement matching Stitch dark gold style
     */
    function createCustomPinElement(label) {
        const container = document.createElement('div');
        container.className = 'google-maps-stitch-pin';
        container.style.display = 'flex';
        container.style.flexDirection = 'column';
        container.style.alignItems = 'center';
        container.style.cursor = 'grab';
        container.style.transform = 'translateY(-14px)';
        container.style.userSelect = 'none';

        // Tooltip bubble
        const bubble = document.createElement('div');
        bubble.className = 'stitch-pin-bubble';
        bubble.style.backgroundColor = '#051424';
        bubble.style.color = '#ffffff';
        bubble.style.fontSize = '11px';
        bubble.style.fontWeight = '700';
        bubble.style.padding = '4px 10px';
        bubble.style.borderRadius = '8px';
        bubble.style.border = '1px solid #fea619';
        bubble.style.boxShadow = '0 10px 25px -5px rgba(0, 0, 0, 0.7)';
        bubble.style.whiteSpace = 'nowrap';
        bubble.style.display = 'flex';
        bubble.style.alignItems = 'center';
        bubble.style.gap = '6px';
        const dot = document.createElement('span');
        dot.style.width = '7px';
        dot.style.height = '7px';
        dot.style.borderRadius = '50%';
        dot.style.backgroundColor = '#fea619';
        dot.style.display = 'inline-block';
        const text = document.createElement('span');
        text.textContent = label || 'Selected Location';
        bubble.appendChild(dot);
        bubble.appendChild(text);
        container.appendChild(bubble);

        // Arrow
        const arrow = document.createElement('div');
        arrow.style.width = '10px';
        arrow.style.height = '10px';
        arrow.style.backgroundColor = '#051424';
        arrow.style.borderRight = '1px solid #fea619';
        arrow.style.borderBottom = '1px solid #fea619';
        arrow.style.transform = 'rotate(45deg)';
        arrow.style.marginTop = '-5px';
        container.appendChild(arrow);

        // Circular beacon
        const beacon = document.createElement('div');
        beacon.style.width = '24px';
        beacon.style.height = '24px';
        beacon.style.borderRadius = '50%';
        beacon.style.backgroundColor = '#fea619';
        beacon.style.border = '2px solid #ffffff';
        beacon.style.boxShadow = '0 0 16px rgba(254, 166, 25, 0.9)';
        beacon.style.display = 'flex';
        beacon.style.alignItems = 'center';
        beacon.style.justifyContent = 'center';
        beacon.style.marginTop = '2px';

        const innerDot = document.createElement('div');
        innerDot.style.width = '8px';
        innerDot.style.height = '8px';
        innerDot.style.borderRadius = '50%';
        innerDot.style.backgroundColor = '#091426';
        beacon.appendChild(innerDot);
        container.appendChild(beacon);

        return container;
    }

    /**
     * GoogleMapPicker Controller Class
     */
    class GoogleMapPicker {
        constructor(options) {
            this.options = Object.assign({
                apiKey: '',
                mapId: 'DEMO_MAP_ID',
                locale: 'ar',
                containerId: '',
                fallbackContainerId: '',
                initialLat: 30.0444,
                initialLng: 31.2357,
                zoom: 15,
                pinLabel: 'Selected Location',
                latInputId: '',
                lngInputId: '',
                plusCodeInputId: '',
                plusCodeDisplayId: '',
                searchInputId: '',
                autocompleteSlotId: '',
                streetInputId: '',
                addressInputId: '',
                districtInputId: '',
                cityInputId: '',
                govInputId: '',
                summaryDistrictId: '',
                summaryLocationId: '',
                bubbleId: '',
                onLocationChanged: null,
            }, options);

            this.map = null;
            this.marker = null;
            this.geocoder = null;
            this.placeAutocomplete = null;
            this.isInitialized = false;
            this.currentLat = parseFloat(this.options.initialLat) || 30.0444;
            this.currentLng = parseFloat(this.options.initialLng) || 31.2357;
        }

        async init() {
            if (this.isInitialized) {
                this.refresh();
                return this;
            }

            const container = document.getElementById(this.options.containerId);
            if (!container) {
                console.warn(`[GoogleMapPicker] Container #${this.options.containerId} not found.`);
                return this;
            }

            if (!this.options.apiKey) {
                console.info('[GoogleMapPicker] No API key provided; falling back to vector map.');
                return this;
            }

            try {
                await loadGoogleMaps(this.options.apiKey, this.options.locale);

                const [{ Map }, { AdvancedMarkerElement }, { Geocoder }] = await Promise.all([
                    google.maps.importLibrary('maps'),
                    google.maps.importLibrary('marker'),
                    google.maps.importLibrary('geocoding'),
                ]);

                this.geocoder = new Geocoder();

                // Build Map instance with attribution and map ID
                this.map = new Map(container, {
                    center: { lat: this.currentLat, lng: this.currentLng },
                    zoom: this.options.zoom,
                    mapId: this.options.mapId || 'DEMO_MAP_ID',
                    internalUsageAttributionIds: ['gmp_git_agentskills_v1'],
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: false,
                    zoomControl: true,
                });

                // Build modern AdvancedMarkerElement
                const customPin = createCustomPinElement(this.options.pinLabel);
                this.marker = new AdvancedMarkerElement({
                    map: this.map,
                    position: { lat: this.currentLat, lng: this.currentLng },
                    content: customPin,
                    gmpDraggable: true,
                    title: this.options.pinLabel,
                });

                // Listen for pin drag events
                this.marker.addListener('dragend', () => {
                    const pos = this.marker.position;
                    const lat = typeof pos.lat === 'function' ? pos.lat() : pos.lat;
                    const lng = typeof pos.lng === 'function' ? pos.lng() : pos.lng;
                    this.onPositionSelected(lat, lng, true);
                });

                // Listen for map clicks
                this.map.addListener('click', (e) => {
                    if (e.latLng) {
                        const lat = e.latLng.lat();
                        const lng = e.latLng.lng();
                        this.marker.position = { lat, lng };
                        this.onPositionSelected(lat, lng, true);
                    }
                });

                // Hide vector fallback if present
                if (this.options.fallbackContainerId) {
                    const fallbackEl = document.getElementById(this.options.fallbackContainerId);
                    if (fallbackEl) {
                        fallbackEl.classList.add('hidden');
                    }
                }

                // Initialize Places API (New) Autocomplete
                await this.initAutocomplete();

                // Setup external custom zoom buttons if available
                this.bindZoomControls();

                // Initial reverse geocode if no address text exists yet
                this.onPositionSelected(this.currentLat, this.currentLng, false);

                this.isInitialized = true;
                return this;
            } catch (err) {
                console.warn('[GoogleMapPicker] Google Maps initialization failed, using fallback:', err);
                // Keep fallback visible
                if (this.options.fallbackContainerId) {
                    const fallbackEl = document.getElementById(this.options.fallbackContainerId);
                    if (fallbackEl) {
                        fallbackEl.classList.remove('hidden');
                    }
                }
                return this;
            }
        }

        async initAutocomplete() {
            const slotEl = document.getElementById(this.options.autocompleteSlotId);
            const searchInputEl = document.getElementById(this.options.searchInputId);

            try {
                const { PlaceAutocompleteElement } = await google.maps.importLibrary('places');

                if (slotEl && PlaceAutocompleteElement) {
                    const autocomplete = new PlaceAutocompleteElement({
                        componentRestrictions: { country: ['eg'] },
                    });
                    autocomplete.setAttribute('internal-usage-attribution-ids', 'gmp_git_agentskills_v1');
                    autocomplete.setAttribute('placeholder', searchInputEl ? searchInputEl.placeholder : 'Search district, street in Egypt...');

                    // Apply dark styling to shadow root / host
                    autocomplete.style.width = '100%';
                    autocomplete.style.borderRadius = '0.75rem';

                    // Replace or mount inside slot
                    slotEl.innerHTML = '';
                    slotEl.appendChild(autocomplete);
                    this.placeAutocomplete = autocomplete;

                    // Listen to place selection
                    autocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
                        if (!placePrediction) return;
                        try {
                            const place = placePrediction.toPlace();
                            await place.fetchFields({
                                fields: ['displayName', 'formattedAddress', 'location', 'addressComponents', 'viewport', 'plusCode'],
                            });

                            if (place.location) {
                                const lat = place.location.lat();
                                const lng = place.location.lng();
                                this.marker.position = { lat, lng };

                                if (place.viewport) {
                                    this.map.fitBounds(place.viewport);
                                } else {
                                    this.map.panTo({ lat, lng });
                                    this.map.setZoom(17);
                                }

                                const parsed = parseAddressComponents(place.addressComponents);
                                const displayName = place.displayName || '';
                                const formattedAddress = place.formattedAddress || displayName;

                                let plusCode = null;
                                if (place.plusCode) {
                                    plusCode = place.plusCode.globalCode || place.plusCode.compoundCode || null;
                                }
                                if (!plusCode) {
                                    plusCode = encodeOpenLocationCode(lat, lng);
                                }

                                this.updateFormFields(lat, lng, formattedAddress, parsed, displayName, plusCode);
                            }
                        } catch (pErr) {
                            console.error('[GoogleMapPicker] Place fetch error:', pErr);
                        }
                    });

                    return;
                }
            } catch (e) {
                console.info('[GoogleMapPicker] Places (New) autocomplete unavailable, using standard search input geocoder.');
            }

            // Fallback: standard input query geocode
            if (searchInputEl) {
                searchInputEl.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.geocodeQuery(searchInputEl.value);
                    }
                });

                searchInputEl.addEventListener('change', () => {
                    this.geocodeQuery(searchInputEl.value);
                });
            }
        }

        geocodeQuery(query) {
            if (!query || !this.geocoder) return;
            const fullQuery = query.toLowerCase().includes('egypt') || query.includes('مصر') 
                ? query 
                : `${query}, Egypt`;

            this.geocoder.geocode({ address: fullQuery, region: 'EG' }, (results, status) => {
                if (status === 'OK' && results && results[0]) {
                    const loc = results[0].geometry.location;
                    const lat = loc.lat();
                    const lng = loc.lng();
                    this.marker.position = { lat, lng };
                    this.map.panTo({ lat, lng });
                    this.map.setZoom(16);
                    this.onPositionSelected(lat, lng, true);
                }
            });
        }

        bindZoomControls() {
            const zoomInBtn = document.getElementById('btn-zoom-in') || document.getElementById('btn-store-zoom-in');
            const zoomOutBtn = document.getElementById('btn-zoom-out') || document.getElementById('btn-store-zoom-out');

            if (zoomInBtn && this.map) {
                zoomInBtn.addEventListener('click', () => {
                    const currentZoom = this.map.getZoom() || 15;
                    this.map.setZoom(currentZoom + 1);
                });
            }

            if (zoomOutBtn && this.map) {
                zoomOutBtn.addEventListener('click', () => {
                    const currentZoom = this.map.getZoom() || 15;
                    this.map.setZoom(currentZoom - 1);
                });
            }
        }

        /**
         * Triggered on user pin drag or map click
         */
        onPositionSelected(lat, lng, triggerReverseGeocode = true) {
            this.currentLat = parseFloat(lat);
            this.currentLng = parseFloat(lng);

            // Update hidden coordinate inputs
            const latInput = document.getElementById(this.options.latInputId);
            const lngInput = document.getElementById(this.options.lngInputId);
            if (latInput) latInput.value = this.currentLat.toFixed(6);
            if (lngInput) lngInput.value = this.currentLng.toFixed(6);

            // Update coords display
            const summaryCoords = document.getElementById(this.options.summaryLocationId);
            if (summaryCoords && !triggerReverseGeocode) {
                summaryCoords.textContent = `${this.currentLat.toFixed(6)}, ${this.currentLng.toFixed(6)}`;
            }

            if (!triggerReverseGeocode || !this.geocoder) {
                const fallbackPlusCode = encodeOpenLocationCode(this.currentLat, this.currentLng);
                this.updateFormFields(this.currentLat, this.currentLng, '', {}, '', fallbackPlusCode);
                return;
            }

            // Reverse Geocode coordinates to address (Google first, Nominatim fallback if Google fails)
            this.geocoder.geocode({ location: { lat: this.currentLat, lng: this.currentLng } }, (results, status) => {
                if (status === 'OK' && results && results[0] && results[0].formatted_address) {
                    const best = results[0];
                    const components = parseAddressComponents(best.address_components);
                    const formatted = best.formatted_address;
                    const district = components.sublocality || components.locality || components.route || 'Cairo';

                    let plusCode = null;
                    if (best.plus_code) {
                        plusCode = best.plus_code.global_code || best.plus_code.compound_code || null;
                    }
                    if (!plusCode) {
                        plusCode = encodeOpenLocationCode(this.currentLat, this.currentLng);
                    }

                    this.updateFormFields(this.currentLat, this.currentLng, formatted, components, district, plusCode);
                    return;
                }

                console.warn('[GoogleMapPicker] Google reverse geocoding status:', status, '— trying fallback.');
                const fallbackPlusCode = encodeOpenLocationCode(this.currentLat, this.currentLng);
                this.reverseGeocodeFallback(this.currentLat, this.currentLng, fallbackPlusCode);
            });
        }

        async reverseGeocodeFallback(lat, lng, plusCode) {
            try {
                const lang = this.options.locale === 'ar' ? 'ar' : 'en';
                const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=${lang}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                const addr = data.address || {};
                const components = {
                    streetNumber: addr.house_number || '',
                    route: addr.road || addr.pedestrian || '',
                    sublocality: addr.neighbourhood || addr.suburb || addr.quarter || addr.city_district || '',
                    locality: addr.city || addr.town || addr.village || addr.municipality || '',
                    governorate: addr.state || addr.region || '',
                    country: addr.country || '',
                    postalCode: addr.postcode || '',
                };
                const formatted = data.display_name || '';
                const district = components.sublocality || components.locality || components.route || '';
                this.updateFormFields(lat, lng, formatted, components, district, plusCode);
            } catch (err) {
                console.warn('[GoogleMapPicker] Fallback reverse geocoding failed:', err);
                this.updateFormFields(lat, lng, '', {}, '', plusCode);
            }
        }

        updateFormFields(lat, lng, formattedAddress, components, districtName, plusCode) {
            // Compute plusCode if not passed
            if (!plusCode) {
                plusCode = encodeOpenLocationCode(lat, lng);
            }

            // Summary labels in modal
            const summaryDistrict = document.getElementById(this.options.summaryDistrictId);
            const summaryLocation = document.getElementById(this.options.summaryLocationId);
            const bubble = document.getElementById(this.options.bubbleId);
            const searchInput = document.getElementById(this.options.searchInputId);

            const displayDistrict = districtName || components.sublocality || components.locality || 'Cairo';
            if (summaryDistrict) summaryDistrict.textContent = displayDistrict;
            if (summaryLocation) summaryLocation.textContent = formattedAddress || `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
            if (bubble) bubble.textContent = displayDistrict;
            if (searchInput && formattedAddress) searchInput.value = formattedAddress;

            // Plus Code input & visual badges
            const plusCodeInput = (this.options.plusCodeInputId && document.getElementById(this.options.plusCodeInputId)) ||
                                  document.getElementById('plus_code') ||
                                  document.getElementById('store-plus-code-input') ||
                                  document.getElementById('input-plus-code') ||
                                  document.querySelector('input[name="plus_code"]');
            if (plusCodeInput && plusCode) {
                plusCodeInput.value = plusCode;
            }

            const plusCodeDisplay = (this.options.plusCodeDisplayId && document.getElementById(this.options.plusCodeDisplayId)) ||
                                    document.getElementById('display-plus-code') ||
                                    document.getElementById('store-display-plus-code');
            if (plusCodeDisplay && plusCode) {
                plusCodeDisplay.textContent = plusCode;
            }

            const previewPlusCode = document.getElementById('preview-plus-code');
            if (previewPlusCode && plusCode) {
                previewPlusCode.textContent = plusCode;
            }

            const pinnedPlusBadge = document.getElementById('pinned-plus-code-badge');
            if (pinnedPlusBadge && plusCode) {
                pinnedPlusBadge.textContent = plusCode;
                pinnedPlusBadge.classList.remove('hidden');
            }

            // Street address input (if empty or updated)
            const streetInput = (this.options.streetInputId && document.getElementById(this.options.streetInputId)) ||
                                (this.options.addressInputId && document.getElementById(this.options.addressInputId)) ||
                                document.getElementById('address_text') ||
                                document.querySelector('textarea[name="address_text"]') ||
                                document.querySelector('input[name="address_text"]');
            if (streetInput) {
                // Construct clean street string: "123 El Galaa St, Daher"
                let streetText = components.route || '';
                if (components.streetNumber) {
                    streetText = `${components.streetNumber} ${streetText}`.trim();
                }
                if (components.sublocality && streetText && !streetText.includes(components.sublocality)) {
                    streetText = `${streetText}, ${components.sublocality}`;
                }
                const resolvedAddress = formattedAddress || streetText;
                if (resolvedAddress) {
                    streetInput.value = resolvedAddress;
                    streetInput.dispatchEvent(new Event('input', { bubbles: true }));
                    streetInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            // District input (for store form)
            const districtInput = document.getElementById(this.options.districtInputId);
            if (districtInput) {
                districtInput.value = components.sublocality || components.locality || '';
            }

            // Governorate select matching
            const govSelect = document.getElementById(this.options.govInputId);
            if (govSelect && components.governorate) {
                const govName = components.governorate.toLowerCase();
                for (let i = 0; i < govSelect.options.length; i++) {
                    const optText = govSelect.options[i].text.toLowerCase();
                    if (optText.includes(govName) || govName.includes(optText)) {
                        govSelect.selectedIndex = i;
                        govSelect.dispatchEvent(new Event('change'));
                        break;
                    }
                }
            }

            if (typeof this.options.onLocationChanged === 'function') {
                this.options.onLocationChanged({
                    lat,
                    lng,
                    formattedAddress,
                    components,
                    district: displayDistrict,
                    plusCode,
                });
            }
        }

        /**
         * Sets new coordinates programmatically (e.g. from GPS or edit mode)
         */
        setPosition(lat, lng, reverseGeocode = true) {
            this.currentLat = parseFloat(lat);
            this.currentLng = parseFloat(lng);

            if (this.marker) {
                this.marker.position = { lat: this.currentLat, lng: this.currentLng };
            }

            if (this.map) {
                this.map.panTo({ lat: this.currentLat, lng: this.currentLng });
            }

            this.onPositionSelected(this.currentLat, this.currentLng, reverseGeocode);
        }

        /**
         * Must be called when modal becomes visible to avoid gray/unrendered tiles
         */
        refresh() {
            if (this.map && window.google && window.google.maps) {
                setTimeout(() => {
                    google.maps.event.trigger(this.map, 'resize');
                    this.map.setCenter({ lat: this.currentLat, lng: this.currentLng });
                }, 150);
            }
        }
    }

    // Expose globally
    window.GoogleMapPicker = GoogleMapPicker;
    window.loadGoogleMaps = loadGoogleMaps;
    window.encodeOpenLocationCode = encodeOpenLocationCode;

    // ShaabyatiMaps facade for backward-compatibility with store onboarding view
    window.ShaabyatiMaps = {
        activePinPicker: null,
        initPinPicker: function (options) {
            const opts = Object.assign({}, options);
            if (opts.addressInputId && !opts.streetInputId) {
                opts.streetInputId = opts.addressInputId;
            }
            if (!opts.plusCodeInputId) {
                opts.plusCodeInputId = 'plus_code';
            }
            const picker = new GoogleMapPicker(opts);
            picker.init();
            window.ShaabyatiMaps.activePinPicker = picker;
            return picker;
        }
    };

})(window);
