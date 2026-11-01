@extends('merchant.layout.onboarding')

@section('title', __('Register Physical Store'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="space-y-1">
        <div class="flex items-center gap-2 text-xs text-amber-500 font-bold uppercase tracking-wider">
            <span>{{ __('Stage 3 of 6') }}</span>
            <span>·</span>
            <span>{{ __('Physical Storefront') }}</span>
        </div>
        <h1 class="text-2xl font-extrabold text-white">{{ __('Register Your Physical Store') }}</h1>
        <p class="text-xs text-slate-400">
            {{ __('Connect your store to a verified shopping street. Only stores in active, supported markets can be published.') }}
        </p>
    </div>

    <!-- Form Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
        <form action="{{ route($lp.'merchant.onboarding.store.save') }}" method="POST" class="space-y-5">
            @csrf

            <!-- Market Selector -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="market_id" class="block text-xs font-bold text-slate-300">
                        {{ __('Shopping District / Commercial Market') }} <span class="text-rose-500">*</span>
                    </label>
                    <button type="button" onclick="document.getElementById('market-request-modal').classList.remove('hidden')" class="text-xs text-amber-400 hover:underline">
                        {{ __('Cannot find your market?') }}
                    </button>
                </div>
                <select name="market_id"
                        id="market_id"
                        required
                        class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
                    <option value="">{{ __('Select shopping street or commercial market') }}</option>
                    @foreach($markets as $market)
                        <option value="{{ $market->id }}" {{ old('market_id', $store->market_id ?? '') == $market->id ? 'selected' : '' }}>
                            {{ $market->name_ar }} — {{ $market->name_en }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400">
                    {{ __('Pilot district: Abdel Aziz Street (شارع عبد العزيز - العتبة، القاهرة).') }}
                </p>
            </div>

            <!-- Store Names -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="name_ar" class="block text-xs font-bold text-slate-300">
                        {{ __('Storefront Name (Arabic)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="name_ar"
                           id="name_ar"
                           value="{{ old('name_ar', $store->name_ar ?? $merchant->display_name ?? '') }}"
                           required
                           placeholder="{{ __('e.g., فرع شارع عبد العزيز الرئيسي') }}"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
                </div>

                <div class="space-y-1.5">
                    <label for="name_en" class="block text-xs font-bold text-slate-300">
                        {{ __('Storefront Name (English)') }}
                    </label>
                    <input type="text"
                           name="name_en"
                           id="name_en"
                           value="{{ old('name_en', $store->name_en ?? '') }}"
                           placeholder="{{ __('e.g., Abdel Aziz Main Branch') }}"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
                </div>
            </div>

            <!-- Detailed Address -->
            <div class="space-y-1.5">
                <label for="address_text" class="block text-xs font-bold text-slate-300">
                    {{ __('Physical Street Address & Building Landmark') }} <span class="text-rose-500">*</span>
                </label>
                <textarea name="address_text"
                          id="address_text"
                          rows="2"
                          required
                          placeholder="{{ __('e.g., 42 Abdel Aziz Street, next to Omar Effendi, Downtown Cairo') }}"
                          class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">{{ old('address_text', $store->location->address_text ?? '') }}</textarea>
            </div>

            <!-- Geographical Coordinates -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-slate-300">
                        {{ __('Geographical Coordinates (Latitude & Longitude)') }}
                    </label>
                    <button type="button" onclick="detectLocation()" class="text-xs text-amber-400 hover:text-amber-300 flex items-center gap-1 font-semibold">
                        <span class="material-symbols-outlined text-sm">my_location</span>
                        <span>{{ __('Use current location') }}</span>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number"
                           step="0.0000001"
                           name="latitude"
                           id="latitude"
                           value="{{ old('latitude', $store->location->latitude ?? '30.049444') }}"
                           placeholder="30.049444"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                    <input type="number"
                           step="0.0000001"
                           name="longitude"
                           id="longitude"
                           value="{{ old('longitude', $store->location->longitude ?? '31.248611') }}"
                           placeholder="31.248611"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>
                <p class="text-[11px] text-slate-400">{{ __('Default set to Abdel Aziz Street district center. Edit or detect your exact shop pin.') }}</p>
            </div>

            <!-- Contact Numbers -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="contact_phone" class="block text-xs font-bold text-slate-300">
                        {{ __('Store Direct Phone / Landline') }}
                    </label>
                    <input type="text"
                           name="contact_phone"
                           id="contact_phone"
                           value="{{ old('contact_phone', $store->contact_phone ?? '') }}"
                           placeholder="+20223910000 / 010xxxxxxxx"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>

                <div class="space-y-1.5">
                    <label for="whatsapp_phone" class="block text-xs font-bold text-slate-300">
                        {{ __('WhatsApp Business Number') }}
                    </label>
                    <input type="text"
                           name="whatsapp_phone"
                           id="whatsapp_phone"
                           value="{{ old('whatsapp_phone', $store->whatsapp_phone ?? '') }}"
                           placeholder="+2010xxxxxxxx"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <!-- Submit Action -->
            <div class="pt-4 flex items-center justify-between border-t border-slate-800">
                <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors">
                    {{ __('Back to Overview') }}
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition-all shadow-md flex items-center gap-2">
                    <span>{{ __('Save & Proceed to Products') }}</span>
                    <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Request New Market Addition -->
<div id="market-request-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-base text-white">{{ __('Request Market Addition') }}</h3>
            <button type="button" onclick="document.getElementById('market-request-modal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <p class="text-xs text-slate-400">
            {{ __('If your shopping district is not yet in our active list, tell us about it. Our team will verify and add the district boundaries.') }}
        </p>

        <form id="market-request-form" onsubmit="submitMarketRequest(event)" class="space-y-3">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('Market / Street Name') }}</label>
                <input type="text" id="req_market_name" required placeholder="e.g., سوق العتبة / شارع روكسي" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('City / Governorate') }}</label>
                <input type="text" id="req_city_name" placeholder="e.g., Cairo, Heliopolis" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('Notes (Optional)') }}</label>
                <textarea id="req_notes" rows="2" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('market-request-modal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg border border-slate-700 text-xs text-slate-300">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs">
                    {{ __('Submit Request') }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function detectLocation() {
        if (!navigator.geolocation) {
            alert('{{ __("Geolocation is not supported by your browser.") }}');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
            },
            (err) => alert('{{ __("Could not retrieve location:") }} ' + err.message)
        );
    }

    async function submitMarketRequest(e) {
        e.preventDefault();
        const name = document.getElementById('req_market_name').value;
        const city = document.getElementById('req_city_name').value;
        const notes = document.getElementById('req_notes').value;

        try {
            const res = await fetch('/api/v1/merchant/market-requests', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    requested_market_name: name,
                    city_name: city,
                    notes: notes
                })
            });
            if (res.ok) {
                alert('{{ __("Thank you! Your market request has been recorded. You can complete your store draft.") }}');
                document.getElementById('market-request-modal').classList.add('hidden');
            } else {
                alert('{{ __("Unable to submit request. Please try again.") }}');
            }
        } catch(err) {
            alert(err.message);
        }
    }
</script>
@endsection

