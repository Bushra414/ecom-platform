@extends('customer.layouts.app')

@section('customer_title', __('customer.addresses.title'))

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $govCitiesMap = $governorates->mapWithKeys(fn ($gov) => [
        $gov->id => $gov->cities->map(fn ($city) => [
            'id' => $city->id,
            'name' => $isAr ? $city->name_ar : ($city->name_en ?? $city->name_ar),
        ])->values()->all(),
    ])->all();
@endphp

<style>
    /* Vector Map Simulation & Styling */
    .map-container {
        background-color: #1a293c;
        position: relative;
        overflow: hidden;
    }
    .map-grid-bg {
        background-color: #122131;
        background-image: 
            radial-gradient(circle at 50% 50%, rgba(254, 166, 25, 0.05) 0%, transparent 60%),
            linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 48px 48px, 48px 48px;
    }
    .street-artery {
        stroke: #2e4460;
        stroke-width: 9;
        stroke-linecap: round;
        stroke-linejoin: round;
        fill: none;
    }
    .street-main {
        stroke: #3c5475;
        stroke-width: 5;
        stroke-linecap: round;
        stroke-linejoin: round;
        fill: none;
    }
    .street-sub {
        stroke: #253952;
        stroke-width: 2.5;
        stroke-linecap: round;
        fill: none;
    }
    .zone-block {
        fill: #152233;
        stroke: #1e334d;
        stroke-width: 1;
    }
    .zone-park {
        fill: #143336;
        stroke: #1b4b4e;
        stroke-width: 1;
    }
    @keyframes pin-pulse {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(254, 166, 25, 0.7);
        }
        70% {
            transform: scale(1.05);
            box-shadow: 0 0 0 16px rgba(254, 166, 25, 0);
        }
        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(254, 166, 25, 0);
        }
    }
    .pulse-pin {
        animation: pin-pulse 2s infinite;
    }
</style>

<div class="space-y-6">
    <!-- Breadcrumb & Top Action Header (Stitch Style) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-[#1c2d42]">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a class="hover:text-[#fea619] transition-colors" href="{{ route($lp.'customer.dashboard') }}">{{ __('customer.portal_title') }}</a>
                <span>/</span>
                <span class="text-[#fea619] font-medium">{{ __('customer.addresses.title') }}</span>
            </div>
            <h1 class="text-xl font-bold text-white">
                {{ __('customer.addresses.title') }}
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('customer.addresses.subtitle') }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <span class="hidden sm:inline-flex items-center text-xs font-medium text-slate-300 bg-[#0d1c2d] px-3.5 py-2 rounded-lg border border-[#1c2d42]">
                <span class="w-2 h-2 rounded-full bg-emerald-400 me-2 animate-pulse"></span>
                <span>{{ $addresses->count() }} {{ __('customer.nav.addresses') }}</span>
            </span>

            <a href="{{ route($lp.'store.index') }}"
               class="flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold transition-all shadow-md active:scale-95">
                <span class="material-symbols-outlined text-base">storefront</span>
                <span>{{ __('customer.nav.browse_store') }}</span>
            </a>
        </div>
    </div>

    <!-- Addresses Main Outer Card (Stitch Tabbed Layout) -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-2xl shadow-xl overflow-hidden">
        <!-- Segmented Address Tabs -->
        <div class="border-b border-[#1c2d42] flex items-center bg-[#091426]/70 px-4 pt-3">
            <button type="button" class="relative pb-3.5 px-6 font-bold text-sm text-[#fea619] border-b-2 border-[#fea619] flex items-center gap-2">
                <span>{{ __('customer.addresses.tab_address') }}</span>
                <span class="w-2 h-2 rounded-full bg-[#fea619]"></span>
            </button>
            <button type="button" class="pb-3.5 px-6 font-medium text-sm text-slate-400 hover:text-slate-200 border-b-2 border-transparent transition-all flex items-center gap-2">
                <span>{{ __('customer.addresses.tab_locker') }}</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#162638] text-slate-400 font-mono">{{ __('customer.addresses.coming_soon') }}</span>
            </button>
        </div>

        <!-- Cards Layout Grid -->
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Add New Address Trigger Card -->
                <div id="btn-open-add-modal"
                     role="button"
                     tabindex="0"
                     class="group border-2 border-dashed border-sky-600/60 hover:border-[#fea619] bg-[#051424]/60 hover:bg-[#122131]/60 rounded-2xl p-8 min-h-[220px] flex flex-col items-center justify-center cursor-pointer transition-all duration-200 text-center select-none shadow-sm">
                    <div class="w-12 h-12 rounded-full bg-sky-500/10 group-hover:bg-[#fea619]/15 flex items-center justify-center text-sky-400 group-hover:text-[#fea619] mb-3 transition-colors">
                        <span class="material-symbols-outlined text-2xl font-bold">add_location_alt</span>
                    </div>
                    <span class="text-base font-bold text-sky-400 group-hover:text-[#fea619] transition-colors">
                        {{ __('customer.addresses.add_new') }}
                    </span>
                    <span class="text-xs text-slate-400 mt-1 max-w-xs">
                        {{ __('customer.addresses.add_card_hint') }}
                    </span>
                </div>

                <!-- Saved Address Cards List -->
                @forelse($addresses as $address)
                    @php
                        $isHome = Str::contains(mb_strtolower($address->title), ['home', 'منزل', 'بيت']);
                        $isWork = Str::contains(mb_strtolower($address->title), ['work', 'office', 'عمل', 'مكتب']);
                    @endphp
                    <article class="bg-[#051424] {{ $address->is_default ? 'border-2 border-[#2563EB]/80' : 'border border-[#1c2d42]' }} rounded-2xl flex flex-col justify-between overflow-hidden shadow-lg hover:border-slate-500 transition-all">
                        <!-- Card Content -->
                        <div class="p-5 space-y-4">
                            <!-- Header: Icon & Type -->
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-[#142336] border border-[#1c2d42] flex items-center justify-center {{ $address->is_default ? 'text-sky-400' : 'text-[#fea619]' }} shrink-0">
                                    <span class="material-symbols-outlined text-xl">
                                        @if($isWork)
                                            business
                                        @elseif($isHome)
                                            home
                                        @else
                                            pin_drop
                                        @endif
                                    </span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="font-bold text-base text-white truncate">{{ $address->title }}</h4>
                                        @if($address->is_default)
                                            <span class="bg-[#2563EB]/15 text-[#38bdf8] text-[10px] font-bold px-2 py-0.5 rounded border border-[#2563EB]/30 uppercase">
                                                {{ __('customer.addresses.default_badge') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                                        {{ $address->street_address }} — {{ $address->formattedLocation() }}
                                    </p>
                                    @if($address->building_no || $address->floor_no || $address->apartment_no)
                                        <p class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                            @if($address->building_no) {{ $isAr ? 'مبنى' : 'Bldg' }}: {{ $address->building_no }} · @endif
                                            @if($address->floor_no) {{ $isAr ? 'دور' : 'Floor' }}: {{ $address->floor_no }} · @endif
                                            @if($address->apartment_no) {{ $isAr ? 'شقة' : 'Apt' }}: {{ $address->apartment_no }} @endif
                                        </p>
                                    @endif
                                    @if($address->plus_code)
                                        <div class="mt-1.5 flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#10243E] text-[#FEA619] border border-[#FEA619]/30" dir="ltr">
                                                <span class="material-symbols-outlined text-xs">explore</span>
                                                <span>{{ $address->plus_code }}</span>
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Contact recipient row with verified badge -->
                            <div class="pt-3 border-t border-[#1c2d42]/60 flex items-center text-xs text-slate-300">
                                <span class="font-medium text-slate-200">{{ $address->recipient_name }}</span>
                                <span class="mx-2 text-slate-500">•</span>
                                <span class="font-mono" dir="ltr">{{ $address->phone }}</span>
                                <span class="inline-flex ms-2 text-emerald-400" title="Verified phone">
                                    <span class="material-symbols-outlined text-sm">verified</span>
                                </span>
                            </div>
                        </div>

                        <!-- Footer Action Bar -->
                        <div class="bg-[#091426]/80 border-t border-[#1c2d42] px-5 py-2.5 flex items-center justify-between">
                            <button type="button"
                                    class="btn-edit-address text-xs font-bold text-[#38bdf8] hover:text-sky-300 transition-colors cursor-pointer"
                                    data-address='@json($address)'>
                                {{ __('customer.addresses.edit') }}
                            </button>

                            <div class="flex items-center gap-3">
                                @if(!$address->is_default)
                                    <form method="POST" action="{{ route($lp.'customer.addresses.default', $address->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-slate-400 hover:text-[#fea619] transition-colors cursor-pointer">
                                            {{ __('customer.addresses.set_default') }}
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route($lp.'customer.addresses.destroy', $address->id) }}" onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من رغبتك في حذف هذا العنوان؟' : 'Are you sure you want to delete this address?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-slate-400 hover:text-rose-400 transition-colors cursor-pointer">
                                        {{ __('customer.addresses.delete') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <!-- Empty State -->
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- STITCH INTERACTIVE MODAL: Location Picker Map & Address Form -->
<!-- ========================================================================= -->
<div id="address-modal"
     aria-labelledby="modal-headline"
     aria-modal="true"
     role="dialog"
     class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-sm hidden">
    
    <div class="relative w-full max-w-4xl bg-[#091426] border border-[#1c2d42] rounded-2xl shadow-2xl flex flex-col overflow-hidden max-h-[92vh] animate-in fade-in zoom-in-95 duration-200">
        <!-- Modal Header Bar -->
        <div class="flex items-center justify-between px-6 py-4 bg-[#0d1c2d] border-b border-[#1c2d42] shrink-0">
            <h3 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center gap-2" id="modal-headline">
                <span id="modal-title">{{ __('customer.addresses.add_new') }}</span>
                <span id="modal-step-indicator" class="text-xs font-normal text-slate-400">| {{ __('customer.addresses.step_1_pin') }}</span>
            </h3>
            <button type="button"
                    id="btn-close-modal"
                    aria-label="Close modal"
                    class="w-8 h-8 rounded-lg bg-[#142336] hover:bg-[#1e314b] text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <!-- ============================================================= -->
        <!-- STEP 1: Map Location Viewport & Pin Selector (Stitch Engine) -->
        <!-- ============================================================= -->
        <div id="modal-step-1" class="flex flex-col flex-1 min-h-0">
            <div class="relative flex-1 min-h-[380px] sm:min-h-[420px] map-container">
                <!-- Search & GPS Floating Overlay -->
                <div class="absolute top-4 start-4 end-4 z-20 flex flex-col sm:flex-row items-center gap-2.5">
                    <div id="autocomplete-slot-customer" class="relative flex-1 w-full shadow-xl">
                        <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-slate-400">
                            <span class="material-symbols-outlined text-lg">search</span>
                        </span>
                        <input id="map-search-input"
                               type="text"
                               placeholder="{{ __('customer.addresses.search_placeholder') }}"
                               value="Al Ganzouri, Daher - Cairo Governorate"
                               class="w-full ps-10 pe-4 py-2.5 text-xs sm:text-sm bg-[#0d1c2d]/95 hover:bg-[#0d1c2d] focus:bg-[#0d1c2d] text-white placeholder-slate-400 rounded-xl border border-[#1c2d42] focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619] outline-none shadow-lg transition-all">
                    </div>

                    <button type="button"
                            id="btn-use-gps"
                            class="w-full sm:w-auto shrink-0 px-4 py-2.5 bg-[#142336]/95 hover:bg-[#1e314b] border border-[#2563EB]/40 hover:border-[#2563EB] text-[#38bdf8] hover:text-sky-300 text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-lg backdrop-blur-md transition-all active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-base">my_location</span>
                        <span>{{ __('customer.addresses.use_current_location') }}</span>
                    </button>
                </div>

                <!-- Floating Zoom Controls -->
                <div class="absolute end-4 top-20 z-20 flex flex-col rounded-xl overflow-hidden shadow-xl border border-[#1c2d42] bg-[#0d1c2d]/90 backdrop-blur-md">
                    <button type="button" id="btn-zoom-in" aria-label="Zoom in" class="p-2.5 text-slate-300 hover:text-white hover:bg-[#142336] transition-colors border-b border-[#1c2d42]/80">
                        <span class="material-symbols-outlined text-base">add</span>
                    </button>
                    <button type="button" id="btn-zoom-out" aria-label="Zoom out" class="p-2.5 text-slate-300 hover:text-white hover:bg-[#142336] transition-colors">
                        <span class="material-symbols-outlined text-base">remove</span>
                    </button>
                </div>

                <!-- Live Dynamic Google Map Surface -->
                <div id="gmap-viewport-customer" class="absolute inset-0 z-10 w-full h-full"></div>

                <!-- Vector Map Viewport (Fallback Container) -->
                <div id="google-map-container" class="absolute inset-0 map-grid-bg" data-lat="30.0552" data-lng="31.2618">
                    <svg class="w-full h-full" preserveAspectRatio="xMidYMid slice" viewBox="0 0 900 500" xmlns="http://www.w3.org/2000/svg">
                        <rect class="zone-block" height="90" rx="8" width="180" x="50" y="40"></rect>
                        <rect class="zone-block" height="120" rx="8" width="220" x="260" y="30"></rect>
                        <rect class="zone-block" height="90" rx="8" width="310" x="520" y="50"></rect>
                        <rect class="zone-block" height="150" rx="8" width="170" x="70" y="160"></rect>
                        <rect class="zone-park" height="110" rx="8" width="150" x="270" y="180"></rect>
                        <rect class="zone-block" height="140" rx="8" width="210" x="470" y="170"></rect>
                        <rect class="zone-block" height="130" rx="8" width="200" x="60" y="340"></rect>
                        <rect class="zone-block" height="140" rx="8" width="230" x="290" y="320"></rect>
                        <rect class="zone-block" height="130" rx="8" width="290" x="550" y="330"></rect>

                        <path class="street-sub" d="M 50 140 L 850 135"></path>
                        <path class="street-sub" d="M 60 320 L 850 310"></path>
                        <path class="street-sub" d="M 250 30 L 260 480"></path>
                        <path class="street-sub" d="M 500 40 L 520 480"></path>

                        <path class="street-artery" d="M 120 490 L 460 250 L 780 40"></path>
                        <path class="street-main" d="M 120 490 L 460 250 L 780 40"></path>
                        <path class="street-artery" d="M 750 490 L 460 250 L 150 40"></path>
                        <path class="street-main" d="M 750 490 L 460 250 L 150 40"></path>
                        <path class="street-artery" d="M 320 490 L 460 250 L 450 20"></path>
                        <path class="street-main" d="M 320 490 L 460 250 L 450 20"></path>

                        <!-- Landmarks & Street Labels -->
                        <g transform="translate(560, 100)">
                            <rect fill="#dc2626" height="20" rx="5" width="20" x="0" y="0"></rect>
                            <text fill="#ffffff" font-size="11" font-weight="900" text-anchor="middle" x="10" y="14">H</text>
                            <text fill="#fca5a5" font-size="10" font-weight="700" x="26" y="10">Air Force</text>
                            <text fill="#f87171" font-size="8.5" x="26" y="20">Hospital</text>
                        </g>
                        <g transform="translate(390, 155)">
                            <circle cx="7" cy="7" fill="#fea619" r="8"></circle>
                            <text fill="#091426" font-size="9" font-weight="900" text-anchor="middle" x="7" y="10">Ψ</text>
                            <text fill="#fea619" font-size="10" font-weight="700" x="18" y="11">Ramses / Daher</text>
                        </g>
                    </svg>
                </div>

                <!-- Central Delivery Marker Pin (Fallback Mode) -->
                <div id="fallback-marker-pin" class="absolute inset-0 flex items-center justify-center pointer-events-none z-30">
                    <div class="relative flex flex-col items-center -translate-y-6">
                        <div class="bg-[#051424] text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-2xl border border-[#fea619] flex items-center gap-1.5 whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full bg-[#fea619]"></span>
                            <span>{{ __('customer.addresses.order_delivered_here') }}</span>
                        </div>
                        <div class="w-3 h-3 bg-[#051424] border-e border-b border-[#fea619] transform rotate-45 -mt-1.5 shadow-md"></div>
                        <div class="mt-1 relative flex items-center justify-center">
                            <div class="w-7 h-7 rounded-full bg-[#fea619] pulse-pin flex items-center justify-center shadow-2xl border-2 border-white">
                                <div class="w-2.5 h-2.5 rounded-full bg-[#091426]"></div>
                            </div>
                            <div id="pin-location-bubble" class="absolute top-7 text-[11px] font-black text-white bg-[#0d1c2d]/90 px-2 py-0.5 rounded border border-[#1c2d42] shadow whitespace-nowrap">
                                Midan Al Gaish (Al Ganzouri)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attribution Bar -->
                <div class="absolute bottom-2 start-3 z-20 text-[10px] text-slate-400 font-semibold bg-[#091426]/90 px-2.5 py-0.5 rounded backdrop-blur-sm border border-[#1c2d42]/60">
                    Google Maps Platform • Cairo & Giza • gmp_git_agentskills_v1
                </div>
            </div>

            <!-- Step 1 Bottom Confirmation Bar -->
            <div class="p-4 sm:p-5 bg-[#0d1c2d] border-t border-[#1c2d42] flex flex-col sm:flex-row sm:items-center justify-between gap-4 shrink-0">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-[#142336] border border-[#1c2d42] flex items-center justify-center text-[#fea619] shrink-0 shadow-inner">
                        <span class="material-symbols-outlined text-2xl">location_on</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-widest text-[#38bdf8]">
                            {{ __('customer.addresses.current_location_label') }}
                        </p>
                        <h4 id="summary-district-title" class="text-sm font-bold text-white mt-0.5">
                            Al Ganzouri
                        </h4>
                        <p id="summary-location-text" class="text-xs text-slate-400">
                            Daher - Cairo Governorate - Egypt
                        </p>
                    </div>
                </div>

                <button type="button"
                        id="btn-confirm-location"
                        class="w-full sm:w-auto px-7 py-3 text-xs sm:text-sm font-extrabold text-[#091426] bg-[#fea619] hover:bg-[#e69512] active:scale-95 rounded-xl shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span>{{ __('customer.addresses.confirm_location') }}</span>
                    <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                </button>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- STEP 2: Compact Full-Address Form -->
        <!-- ============================================================= -->
        <div id="modal-step-2" class="hidden flex-1 overflow-y-auto px-6 py-5 bg-[#091426]">
            <form id="address-details-form" method="POST" action="{{ route($lp.'customer.addresses.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" id="form-method-input" value="POST">
                <input type="hidden" name="latitude" id="input-latitude" value="30.0552">
                <input type="hidden" name="longitude" id="input-longitude" value="31.2618">
                <input type="hidden" name="plus_code" id="input-plus-code" value="">

                <!-- Pinned Location Confirmation Strip -->
                <div class="px-3.5 py-2.5 rounded-xl bg-[#0d1c2d] border border-[#1e3557] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 text-xs min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-emerald-400 text-[15px]">pin_drop</span>
                        </span>
                        <span class="text-slate-200 font-medium truncate" id="pinned-summary-text">{{ $isAr ? 'تم تحديد الموقع على الخريطة' : 'Location pinned on map' }}</span>
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-[#10243E] text-[#fea619] border border-[#fea619]/30 shrink-0" dir="ltr" id="pinned-plus-code-badge">8G4P2QC9+XX</span>
                        <span class="hidden" id="pinned-coords-text">(30.0552, 31.2618)</span>
                    </div>
                    <button type="button" id="btn-back-to-map" class="text-xs text-[#fea619] hover:text-[#f5b041] hover:underline underline-offset-2 font-semibold shrink-0 cursor-pointer transition-colors">
                        {{ $isAr ? 'تعديل النقطة' : 'Re-pin' }}
                    </button>
                </div>

                <!-- Row 1: Title, Recipient, Phone (aligned h-5 labels + h-10 inputs) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <div class="h-5 flex items-center justify-between gap-2">
                            <label for="input-title" class="text-[#cbd5e1] font-medium whitespace-nowrap">
                                {{ $isAr ? 'التسمية' : 'Title' }} <span class="text-rose-400">*</span>
                            </label>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="document.getElementById('input-title').value='{{ __('customer.addresses.home') }}'"
                                        class="px-1.5 py-0.5 rounded bg-[#142336] hover:bg-[#1e3557] border border-[#1e3557] text-[10px] leading-none text-slate-300 hover:text-white transition-colors cursor-pointer">
                                    {{ __('customer.addresses.home') }}
                                </button>
                                <button type="button" onclick="document.getElementById('input-title').value='{{ __('customer.addresses.work') }}'"
                                        class="px-1.5 py-0.5 rounded bg-[#142336] hover:bg-[#1e3557] border border-[#1e3557] text-[10px] leading-none text-slate-300 hover:text-white transition-colors cursor-pointer">
                                    {{ $isAr ? 'العمل' : 'Work' }}
                                </button>
                            </div>
                        </div>
                        <input type="text" name="title" id="input-title" required placeholder="{{ $isAr ? 'المنزل، العمل...' : 'Home, Work...' }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <div class="h-5 flex items-center">
                            <label for="input-recipient" class="text-[#cbd5e1] font-medium">
                                {{ __('customer.addresses.recipient') }} <span class="text-rose-400">*</span>
                            </label>
                        </div>
                        <input type="text" name="recipient_name" id="input-recipient" required value="{{ auth()->user()->name }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <div class="h-5 flex items-center">
                            <label for="input-phone" class="text-[#cbd5e1] font-medium">
                                {{ __('customer.addresses.phone') }} <span class="text-rose-400">*</span>
                            </label>
                        </div>
                        <div class="h-10 flex items-center bg-[#0d1c2d] border border-[#1e3557] rounded-lg overflow-hidden focus-within:border-[#fea619] focus-within:ring-1 focus-within:ring-[#fea619]/30 transition-colors">
                            <span class="h-full flex items-center px-2.5 text-[11px] font-mono text-[#8B9EB7] bg-[#0a1626] border-e border-[#1e3557] shrink-0" dir="ltr">
                                +20
                            </span>
                            @php
                                $defaultLocalPhone = preg_replace('/^(?:\+?20|0020)?0?/', '', preg_replace('/\D+/', '', (string) (auth()->user()->phone ?? '')));
                            @endphp
                            <input type="tel" inputmode="numeric" name="phone" id="input-phone" required dir="ltr"
                                   maxlength="14"
                                   value="{{ $defaultLocalPhone }}"
                                   placeholder="10 1234 5678"
                                   class="flex-1 min-w-0 h-full px-3 bg-transparent border-0 outline-none focus:outline-none focus:ring-0 shadow-none text-xs text-white placeholder-slate-500 font-mono">
                        </div>
                    </div>
                </div>

                <!-- Row 2: Full Address (auto-filled from map, editable) -->
                <div class="space-y-1.5 text-xs">
                    <div class="h-5 flex items-center justify-between gap-2">
                        <label for="input-street" class="text-[#cbd5e1] font-medium">
                            {{ $isAr ? 'العنوان الكامل' : 'Full Address' }} <span class="text-rose-400">*</span>
                        </label>
                        <button type="button" id="btn-toggle-area-fields" class="text-[11px] text-[#8B9EB7] hover:text-[#fea619] transition-colors cursor-pointer">
                            {{ $isAr ? 'تحديد المحافظة/الحي يدوياً' : 'Set area manually' }}
                        </button>
                    </div>
                    <textarea name="street_address" id="input-street" rows="2" required
                              placeholder="{{ $isAr ? 'الشارع، المنطقة، المدينة، المحافظة...' : 'Street, district, city, governorate...' }}"
                              class="w-full rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 py-2.5 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors resize-none leading-relaxed"></textarea>
                </div>

                <!-- Auto-filled Governorate & City / Area (hidden unless toggled or unmatched) -->
                <div id="area-selects-wrapper" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-0.5">
                    <div class="space-y-1.5">
                        <label for="input-gov" class="block text-[#cbd5e1] font-medium">
                            {{ __('customer.addresses.governorate') }}
                        </label>
                        <select name="governorate_id" id="input-gov"
                                class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                            <option value="">{{ $isAr ? 'اختر المحافظة...' : 'Select governorate...' }}</option>
                            @foreach($governorates as $gov)
                                <option value="{{ $gov->id }}">
                                    {{ $isAr ? $gov->name_ar : ($gov->name_en ?? $gov->name_ar) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="input-city" class="block text-[#cbd5e1] font-medium">
                            {{ __('customer.addresses.city') }}
                        </label>
                        <select name="city_id" id="input-city"
                                class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                            <option value="">{{ $isAr ? 'اختر المدينة / الحي...' : 'Select city / area...' }}</option>
                        </select>
                    </div>
                </div>

                <!-- Row 3: Building, Floor, Apartment, Landmark -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="space-y-1.5">
                        <label for="input-building" class="block text-[#cbd5e1] font-medium">
                            {{ __('customer.addresses.building') }}
                        </label>
                        <input type="text" name="building_no" id="input-building" placeholder="{{ $isAr ? 'مثال: 12' : 'e.g. 12' }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label for="input-floor" class="block text-[#cbd5e1] font-medium">
                            {{ __('customer.addresses.floor') }}
                        </label>
                        <input type="text" name="floor_no" id="input-floor" placeholder="{{ $isAr ? 'مثال: 3' : 'e.g. 3' }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label for="input-apartment" class="block text-[#cbd5e1] font-medium">
                            {{ __('customer.addresses.apartment') }}
                        </label>
                        <input type="text" name="apartment_no" id="input-apartment" placeholder="{{ $isAr ? 'مثال: 5' : 'e.g. 5' }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label for="input-landmark" class="block text-[#cbd5e1] font-medium">
                            {{ $isAr ? 'علامة مميزة' : 'Landmark' }}
                        </label>
                        <input type="text" name="landmark" id="input-landmark" placeholder="{{ $isAr ? 'بجوار...' : 'Near...' }}"
                               class="w-full h-10 rounded-lg bg-[#0d1c2d] border border-[#1e3557] px-3 text-xs text-white placeholder-slate-500 outline-none focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619]/30 transition-colors">
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="pt-4 mt-1 border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-[#cbd5e1] hover:text-white font-medium cursor-pointer text-xs select-none transition-colors">
                        <input type="checkbox" name="is_default" id="input-default" value="1"
                               class="w-4 h-4 rounded text-[#fea619] focus:ring-0 bg-[#0d1c2d] border-[#1e3557] cursor-pointer">
                        <span>{{ __('customer.addresses.set_default') }}</span>
                    </label>

                    <div class="flex items-center gap-2.5 ms-auto">
                        <button type="button" id="btn-cancel-form"
                                class="h-9 px-4 rounded-lg border border-[#1e3557] hover:border-[#2e4b75] bg-transparent hover:bg-[#132238] text-xs font-medium text-slate-300 hover:text-white transition-colors cursor-pointer">
                            {{ $isAr ? 'إلغاء' : 'Cancel' }}
                        </button>

                        <button type="submit" id="btn-submit-form"
                                class="h-9 px-5 rounded-lg bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold transition-all shadow-sm active:scale-[0.98] cursor-pointer">
                            {{ __('customer.addresses.save_address') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/google-maps-manager.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const govCitiesMap = @json($govCitiesMap);
    const placeholder = @json($isAr ? 'اختر المدينة / الحي...' : 'Select city / area...');
    const storeUrl = @json(route($lp.'customer.addresses.store'));
    const updateBaseUrl = @json(url(($isAr ? 'ar/' : '').'customer/addresses'));

    const mapsApiKey = @json(config('services.google.maps_api_key'));
    const mapsMapId = @json(config('services.google.maps_map_id', 'DEMO_MAP_ID'));
    const currentLocale = @json(app()->getLocale());

    const modal = document.getElementById('address-modal');
    const btnOpenAdd = document.getElementById('btn-open-add-modal');
    const btnClose = document.getElementById('btn-close-modal');
    const btnCancel = document.getElementById('btn-cancel-form');
    const btnConfirmLoc = document.getElementById('btn-confirm-location');
    const btnBackToMap = document.getElementById('btn-back-to-map');
    const btnUseGps = document.getElementById('btn-use-gps');

    const step1 = document.getElementById('modal-step-1');
    const step2 = document.getElementById('modal-step-2');
    const modalTitle = document.getElementById('modal-title');
    const stepIndicator = document.getElementById('modal-step-indicator');

    const form = document.getElementById('address-details-form');
    const formMethod = document.getElementById('form-method-input');
    const inputLat = document.getElementById('input-latitude');
    const inputLng = document.getElementById('input-longitude');
    const inputPlusCode = document.getElementById('input-plus-code');
    const inputTitle = document.getElementById('input-title');
    const inputRecipient = document.getElementById('input-recipient');
    const inputPhone = document.getElementById('input-phone');
    const inputGov = document.getElementById('input-gov');
    const inputCity = document.getElementById('input-city');
    const inputStreet = document.getElementById('input-street');
    const inputBuilding = document.getElementById('input-building');
    const inputFloor = document.getElementById('input-floor');
    const inputApartment = document.getElementById('input-apartment');
    const inputLandmark = document.getElementById('input-landmark');
    const inputDefault = document.getElementById('input-default');
    const btnSubmit = document.getElementById('btn-submit-form');

    const pinnedSummaryText = document.getElementById('pinned-summary-text');
    const pinnedCoordsText = document.getElementById('pinned-coords-text');
    const pinnedPlusCodeBadge = document.getElementById('pinned-plus-code-badge');
    const summaryDistrictTitle = document.getElementById('summary-district-title');
    const summaryLocationText = document.getElementById('summary-location-text');
    const pinLocationBubble = document.getElementById('pin-location-bubble');
    const mapSearchInput = document.getElementById('map-search-input');

    const areaSelectsWrapper = document.getElementById('area-selects-wrapper');
    const btnToggleArea = document.getElementById('btn-toggle-area-fields');
    if (btnToggleArea && areaSelectsWrapper) {
        btnToggleArea.addEventListener('click', function () {
            areaSelectsWrapper.classList.toggle('hidden');
        });
    }

    function isRawCoordinates(str) {
        return /^-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?(\s*\(.*\))?$/.test((str || '').trim());
    }

    // Initialize Google Maps Platform Manager
    let customerMapPicker = null;
    if (mapsApiKey && window.GoogleMapPicker) {
        customerMapPicker = new window.GoogleMapPicker({
            apiKey: mapsApiKey,
            mapId: mapsMapId,
            locale: currentLocale,
            containerId: 'gmap-viewport-customer',
            fallbackContainerId: 'fallback-marker-pin',
            initialLat: 30.0552,
            initialLng: 31.2618,
            zoom: 15,
            pinLabel: @json(__('customer.addresses.order_delivered_here')),
            latInputId: 'input-latitude',
            lngInputId: 'input-longitude',
            plusCodeInputId: 'input-plus-code',
            plusCodeDisplayId: 'pinned-plus-code-badge',
            searchInputId: 'map-search-input',
            autocompleteSlotId: 'autocomplete-slot-customer',
            streetInputId: 'input-street',
            govInputId: 'input-gov',
            summaryDistrictId: 'summary-district-title',
            summaryLocationId: 'summary-location-text',
            bubbleId: 'pin-location-bubble',
            onLocationChanged: function(data) {
                const addr = (data.formattedAddress || '').trim();
                const hasRealAddress = addr.length > 0 && !isRawCoordinates(addr);
                if (pinnedSummaryText && hasRealAddress) {
                    const shortArea = [data.district, data.components?.governorate].filter(Boolean).filter((v, i, a) => a.indexOf(v) === i).join(', ');
                    pinnedSummaryText.textContent = shortArea
                        ? (@json($isAr ? 'تم تحديد الموقع · ' : 'Pinned · ') + shortArea)
                        : @json($isAr ? 'تم تحديد الموقع على الخريطة' : 'Location pinned on map');
                }
                if (pinnedPlusCodeBadge && data.plusCode) {
                    pinnedPlusCodeBadge.textContent = data.plusCode;
                }
                if (inputStreet && hasRealAddress) {
                    inputStreet.value = addr;
                }
                const areaCandidates = [data.components?.sublocality, data.components?.locality, data.district]
                    .filter(Boolean)
                    .map(v => v.toLowerCase());
                if (areaCandidates.length && inputCity) {
                    for (let i = 1; i < inputCity.options.length; i++) {
                        const optText = inputCity.options[i].text.toLowerCase();
                        if (areaCandidates.some(c => optText.includes(c) || c.includes(optText))) {
                            inputCity.selectedIndex = i;
                            break;
                        }
                    }
                }
            }
        });
        customerMapPicker.init();
    }

    // Populate City dropdown based on governorate
    function populateCities(govId, selectedCityId) {
        const list = govCitiesMap[String(govId)] || [];
        inputCity.innerHTML = '';
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        inputCity.appendChild(emptyOpt);

        list.forEach(function (item) {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.name;
            if (String(item.id) === String(selectedCityId)) {
                opt.selected = true;
            }
            inputCity.appendChild(opt);
        });
    }

    inputGov.addEventListener('change', function () {
        populateCities(this.value, '');
    });

    function openModalForCreate() {
        form.action = storeUrl;
        formMethod.value = 'POST';
        modalTitle.textContent = @json(__('customer.addresses.add_new'));
        stepIndicator.textContent = '| ' + @json(__('customer.addresses.step_1_pin'));
        btnSubmit.textContent = @json(__('customer.addresses.save_address'));

        inputLat.value = '30.0552';
        inputLng.value = '31.2618';
        if (inputPlusCode) inputPlusCode.value = '8G4P2QC9+XX';
        if (pinnedPlusCodeBadge) pinnedPlusCodeBadge.textContent = '8G4P2QC9+XX';
        inputTitle.value = '';
        inputStreet.value = '';
        if (areaSelectsWrapper) areaSelectsWrapper.classList.add('hidden');
        inputBuilding.value = '';
        inputFloor.value = '';
        inputApartment.value = '';
        inputLandmark.value = '';
        inputDefault.checked = false;

        // Auto-select Cairo if available
        if (inputGov.options.length > 1) {
            inputGov.selectedIndex = 1;
            populateCities(inputGov.value, '');
        }

        step1.classList.remove('hidden');
        step2.classList.add('hidden');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (customerMapPicker) {
            customerMapPicker.setPosition(30.0552, 31.2618, true);
            customerMapPicker.refresh();
        }
    }

    function openModalForEdit(data) {
        form.action = updateBaseUrl + '/' + data.id;
        formMethod.value = 'PATCH';
        modalTitle.textContent = @json(__('customer.addresses.edit')) + ': ' + data.title;
        stepIndicator.textContent = '| ' + @json(__('customer.addresses.step_2_details'));
        btnSubmit.textContent = @json(__('customer.addresses.save_changes'));

        inputLat.value = data.latitude || '30.0552';
        inputLng.value = data.longitude || '31.2618';
        if (inputPlusCode) inputPlusCode.value = data.plus_code || '';
        if (pinnedPlusCodeBadge) pinnedPlusCodeBadge.textContent = data.plus_code || '8G4P2QC9+XX';
        inputTitle.value = data.title || '';
        inputRecipient.value = data.recipient_name || '';
        inputPhone.value = (data.phone || '').replace(/\D+/g, '').replace(/^(?:0020|20)?0?/, '');
        inputStreet.value = data.street_address || '';
        inputBuilding.value = data.building_no || '';
        inputFloor.value = data.floor_no || '';
        inputApartment.value = data.apartment_no || '';
        inputLandmark.value = data.landmark || '';
        inputDefault.checked = !!data.is_default;

        inputGov.value = data.governorate_id || '';
        populateCities(data.governorate_id, data.city_id);

        pinnedSummaryText.textContent = data.title + ' — ' + (data.street_address || '');
        pinnedCoordsText.textContent = '(' + inputLat.value + ', ' + inputLng.value + ')';

        if (customerMapPicker && data.latitude && data.longitude) {
            customerMapPicker.setPosition(data.latitude, data.longitude, false);
        }

        // Go directly to Step 2 for editing, allowing re-pinning if desired
        step1.classList.add('hidden');
        step2.classList.remove('hidden');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (btnOpenAdd) {
        btnOpenAdd.addEventListener('click', openModalForCreate);
        btnOpenAdd.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openModalForCreate();
            }
        });
    }

    document.querySelectorAll('.btn-edit-address').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                const data = JSON.parse(this.dataset.address);
                openModalForEdit(data);
            } catch (err) {
                console.error(err);
            }
        });
    });

    if (btnClose) btnClose.addEventListener('click', closeModal);
    if (btnCancel) btnCancel.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Step 1 -> Step 2 transition
    btnConfirmLoc.addEventListener('click', function () {
        stepIndicator.textContent = '| ' + @json(__('customer.addresses.step_2_details'));
        const resolvedSummary = summaryLocationText.textContent.trim();
        const resolvedDistrict = summaryDistrictTitle.textContent.trim();
        const hasRealSummary = resolvedSummary.length > 0 && !isRawCoordinates(resolvedSummary);
        pinnedSummaryText.textContent = resolvedDistrict
            ? (@json($isAr ? 'تم تحديد الموقع · ' : 'Pinned · ') + resolvedDistrict)
            : @json($isAr ? 'تم تحديد الموقع على الخريطة' : 'Location pinned on map');
        if (hasRealSummary && (!inputStreet.value.trim() || isRawCoordinates(inputStreet.value))) {
            inputStreet.value = resolvedSummary;
        } else if (isRawCoordinates(inputStreet.value)) {
            inputStreet.value = '';
        }
        if (areaSelectsWrapper) {
            areaSelectsWrapper.classList.toggle('hidden', !!inputGov.value);
        }
        pinnedCoordsText.textContent = '(' + inputLat.value + ', ' + inputLng.value + ')';

        step1.classList.add('hidden');
        step2.classList.remove('hidden');
    });

    // Step 2 -> Step 1 (Re-pin)
    btnBackToMap.addEventListener('click', function () {
        stepIndicator.textContent = '| ' + @json(__('customer.addresses.step_1_pin'));
        step2.classList.add('hidden');
        step1.classList.remove('hidden');
        if (customerMapPicker) {
            customerMapPicker.refresh();
        }
    });

    // GPS Location detection
    if (btnUseGps) {
        btnUseGps.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert(@json($isAr ? 'خدمة تحديد الموقع غير مدعومة في متصفحك.' : 'Geolocation is not supported by your browser.'));
                return;
            }

            btnUseGps.classList.add('opacity-70');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnUseGps.classList.remove('opacity-70');
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    inputLat.value = lat;
                    inputLng.value = lng;

                    summaryDistrictTitle.textContent = @json($isAr ? 'موقعي الحالي' : 'My Current GPS Location');
                    summaryLocationText.textContent = lat + ', ' + lng + ' (Cairo/Giza)';
                    pinLocationBubble.textContent = @json($isAr ? 'تم تحديد إحداثيات موقعك بدقة' : 'GPS coordinates detected');

                    if (customerMapPicker) {
                        customerMapPicker.setPosition(lat, lng, true);
                    }
                },
                function (err) {
                    btnUseGps.classList.remove('opacity-70');
                    alert(@json($isAr ? 'تعذر الوصول للموقع. يرجى التأكد من السماح بالوصول.' : 'Could not access GPS location. Please check browser permissions.'));
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }

    // Interactive zoom simulation (fallback)
    const btnZoomIn = document.getElementById('btn-zoom-in');
    const btnZoomOut = document.getElementById('btn-zoom-out');
    const mapGrid = document.getElementById('google-map-container');
    let currentScale = 1;

    if (btnZoomIn && mapGrid) {
        btnZoomIn.addEventListener('click', function () {
            if (currentScale < 1.4) {
                currentScale += 0.15;
                mapGrid.style.transform = `scale(${currentScale})`;
                mapGrid.style.transition = 'transform 0.2s ease';
            }
        });
    }
    if (btnZoomOut && mapGrid) {
        btnZoomOut.addEventListener('click', function () {
            if (currentScale > 0.8) {
                currentScale -= 0.15;
                mapGrid.style.transform = `scale(${currentScale})`;
                mapGrid.style.transition = 'transform 0.2s ease';
            }
        });
    }

    // Search simulation (fallback when Google places not active)
    if (mapSearchInput) {
        mapSearchInput.addEventListener('change', function () {
            const val = this.value.trim();
            if (val && !customerMapPicker) {
                summaryDistrictTitle.textContent = val.split(',')[0] || val;
                summaryLocationText.textContent = val;
                pinLocationBubble.textContent = val;
                inputStreet.value = val;
            }
        });
    }
});
</script>
@endpush
@endsection
