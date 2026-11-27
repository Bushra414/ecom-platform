@php
    $isAr = app()->getLocale() === 'ar';
    $latVal = old('latitude', $market?->latitude ?? '');
    $lngVal = old('longitude', $market?->longitude ?? '');
    $hasCoords = is_numeric($latVal) && is_numeric($lngVal);
    $mapEmbedUrl = $hasCoords ? "https://maps.google.com/maps?q={$latVal},{$lngVal}&z=15&output=embed" : '';
    $mapExternalUrl = $hasCoords ? "https://www.google.com/maps/search/?api=1&query={$latVal},{$lngVal}" : 'https://www.google.com/maps/@30.0444,31.2357,13z';
@endphp

<!-- Google Maps General Location Card -->
<div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#1e3557] pb-3">
        <h2 class="text-sm font-bold text-white flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            {{ $isAr ? 'الموقع العام على خرائط Google' : 'Google Maps General Location' }}
        </h2>
        <a id="gmap-open-link"
           href="{{ $mapExternalUrl }}"
           target="_blank"
           rel="noopener noreferrer"
           class="text-[11px] font-semibold text-[#E89725] hover:underline inline-flex items-center gap-1">
            <span>{{ $isAr ? 'فتح في خرائط Google' : 'Open in Google Maps' }}</span>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>
            </svg>
        </a>
    </div>

    <div>
        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
            {{ $isAr ? 'لصق رابط خرائط Google أو الإحداثيات' : 'Paste Google Maps Link or Coordinates' }}
        </label>
        <input type="text"
               id="gmap-paste-input"
               placeholder="https://www.google.com/maps/@30.0515,31.2550,16z  or  30.0515, 31.2550"
               class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none font-mono">
        <p class="text-[11px] text-[#5D7290] mt-1">
            {{ $isAr ? 'الصق رابط الموقع من خرائط Google لاستخراج خط العرض والطول تلقائياً.' : 'Paste any Google Maps share link or "lat, lng" pair to auto-fill coordinates.' }}
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                {{ $isAr ? 'خط العرض (Latitude)' : 'Latitude' }}
            </label>
            <input type="text"
                   id="market-lat-input"
                   name="latitude"
                   value="{{ $latVal }}"
                   placeholder="30.051500"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none font-mono">
        </div>
        <div>
            <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                {{ $isAr ? 'خط الطول (Longitude)' : 'Longitude' }}
            </label>
            <input type="text"
                   id="market-lng-input"
                   name="longitude"
                   value="{{ $lngVal }}"
                   placeholder="31.255000"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none font-mono">
        </div>
    </div>

    <div id="gmap-preview-container" class="{{ $hasCoords ? '' : 'hidden' }} rounded-xl overflow-hidden border border-[#1e3557] bg-[#0a1424]">
        <iframe id="gmap-preview-frame"
                src="{{ $mapEmbedUrl }}"
                class="w-full h-56 border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</div>

<script>
    (function () {
        const pasteInput = document.getElementById('gmap-paste-input');
        const latInput = document.getElementById('market-lat-input');
        const lngInput = document.getElementById('market-lng-input');
        const previewContainer = document.getElementById('gmap-preview-container');
        const previewFrame = document.getElementById('gmap-preview-frame');
        const openLink = document.getElementById('gmap-open-link');

        function updateMapPreview() {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                previewFrame.src = 'https://maps.google.com/maps?q=' + lat + ',' + lng + '&z=15&output=embed';
                openLink.href = 'https://www.google.com/maps/search/?api=1&query=' + lat + ',' + lng;
                previewContainer.classList.remove('hidden');
            } else {
                previewContainer.classList.add('hidden');
            }
        }

        if (pasteInput) {
            pasteInput.addEventListener('input', function () {
                const raw = pasteInput.value.trim();
                if (!raw) return;

                // Matches @lat,lng or q=lat,lng or plain "lat, lng"
                const match = raw.match(/(?:@|q=|ll=|\s|^)(-?\d{1,2}\.\d+)[,\s]+(-?\d{1,3}\.\d+)/);
                if (match) {
                    latInput.value = match[1];
                    lngInput.value = match[2];
                    updateMapPreview();
                }
            });
        }

        if (latInput && lngInput) {
            latInput.addEventListener('change', updateMapPreview);
            lngInput.addEventListener('change', updateMapPreview);
        }
    })();
</script>
