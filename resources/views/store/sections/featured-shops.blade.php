@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $shopsList = isset($featuredShops) && $featuredShops->isNotEmpty()
        ? $featuredShops->take(4)
        : collect();
    $platformLogo = asset('images/shaabyati-logo-white.svg');
@endphp

<!-- Verified Marketplace Merchants -->
<section id="featured-stores" class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-5 pb-2.5 border-b border-slate-200">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                {{ $isAr ? 'متاجر ومعارض موثقة' : 'Marketplace Merchants' }}
            </span>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426] leading-snug">
                {{ $isAr ? 'تصفح متاجرنا المعتمدة' : 'Discover Verified Stores' }}
            </h2>
        </div>
        <a class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors"
           href="{{ route($lp.'shops.index') }}">
            <span>{{ $isAr ? 'عرض جميع المتاجر' : 'View All Stores' }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @if($shopsList->isNotEmpty())
            @foreach($shopsList as $store)
                @php
                    $sName = $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar);
                    $distName = $isAr ? ($store->market?->name_ar ?? 'سوق تجاري') : ($store->market?->name_en ?? $store->market?->name_ar ?? 'Commercial District');
                    $address = $store->location?->address_text ?? $distName;

                    $merchantMediaKey = $store->storefront_photo_key
                        ?: ($store->interior_photo_key ?: $store->logo_key);

                    $photoUrl = null;
                    if (!empty($merchantMediaKey)) {
                        $trimmedKey = ltrim($merchantMediaKey, '/');
                        if (str_starts_with($merchantMediaKey, 'http://') || str_starts_with($merchantMediaKey, 'https://')) {
                            $photoUrl = $merchantMediaKey;
                        } elseif (file_exists(public_path('storage/' . $trimmedKey))) {
                            $photoUrl = asset('storage/' . $trimmedKey);
                        } elseif (file_exists(public_path($trimmedKey))) {
                            $photoUrl = asset($trimmedKey);
                        }
                    }
                @endphp
                <a href="{{ route($lp.'shops.show', ['slug' => $store->slug]) }}"
                   class="group flex flex-col gap-2.5">
                    <div class="relative aspect-[16/10] w-full rounded-2xl overflow-hidden bg-[#091426] transition-all duration-300 group-hover:-translate-y-1 group-hover:shadow-xl">
                        @if($photoUrl)
                            <img src="{{ $photoUrl }}"
                                 alt="{{ $sName }}"
                                 loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ $platformLogo }}';this.className='w-full h-full object-contain p-8 transition-transform duration-500 group-hover:scale-105';"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#091426]/45 via-transparent to-transparent opacity-80 group-hover:opacity-60 transition-opacity"></div>
                        @else
                            <img src="{{ $platformLogo }}"
                                 alt="{{ $sName }}"
                                 loading="lazy"
                                 class="w-full h-full object-contain p-8 transition-transform duration-500 group-hover:scale-105">
                        @endif

                        <div class="absolute top-2.5 inset-x-2.5 flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-emerald-700 inline-flex items-center gap-1 shadow-sm">
                                <span class="material-symbols-outlined text-xs">verified</span>
                                <span>{{ $isAr ? 'متجر موثق' : 'Verified' }}</span>
                            </span>
                            @if($store->market)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/15 backdrop-blur-sm text-white border border-white/15 inline-flex items-center gap-0.5 truncate max-w-[55%]">
                                    <span class="material-symbols-outlined text-xs text-[#FEA619]">location_on</span>
                                    <span class="truncate">{{ $distName }}</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="px-0.5 min-w-0">
                        <h3 class="text-sm font-bold text-[#091426] group-hover:text-[#D77A0A] truncate transition-colors">
                            {{ $sName }}
                        </h3>
                        <p class="text-xs text-slate-500 truncate mt-0.5">
                            {{ $address }}
                        </p>
                    </div>
                </a>
            @endforeach
        @else
            <div class="col-span-full py-8 text-center text-slate-500">
                <p class="text-sm font-medium">{{ $isAr ? 'لا توجد متاجر متاحة حالياً.' : 'No verified stores listed currently.' }}</p>
            </div>
        @endif
    </div>
</section>
