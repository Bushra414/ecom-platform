@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $districtsList = isset($availableDistricts) && $availableDistricts->isNotEmpty()
        ? $availableDistricts->take(4)
        : collect();
    $derivedSlug = isset($derivedDistrict) && $derivedDistrict ? $derivedDistrict->slug : null;

    $districtImageMap = [
        'abdel-aziz-street' => 'images/districts/abdel-aziz.jpg',
        'abdel-aziz' => 'images/districts/abdel-aziz.jpg',
        'el-bustan-computer-mall' => 'images/districts/el-bustan.jpg',
        'el-bustan' => 'images/districts/el-bustan.jpg',
        'el-mansheya-commercial-district' => 'images/districts/el-mansheya.jpg',
        'el-mansheya' => 'images/districts/el-mansheya.jpg',
        'el-mosky-commercial-district' => 'images/districts/el-mosky.jpg',
        'el-mosky' => 'images/districts/el-mosky.jpg',
    ];
    $fallbackDistrictImages = [
        'images/districts/abdel-aziz.jpg',
        'images/districts/el-bustan.jpg',
        'images/districts/el-mansheya.jpg',
        'images/districts/el-mosky.jpg',
    ];
@endphp

<!-- Commercial Districts & Shopping Streets Discovery -->
<section id="commercial-districts" class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-5 pb-2.5 border-b border-slate-200">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                {{ $isAr ? 'الأسواق والشوارع التجارية' : 'Commercial Districts & Shopping Streets' }}
            </span>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426] leading-snug">
                {{ $isAr ? 'استكشف أشهر الشوارع التجارية في مصر' : "Explore Egypt's Commercial Districts" }}
            </h2>
        </div>
        <a class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors"
           href="{{ route($lp.'districts.index') }}">
            <span>{{ $isAr ? 'عرض كل الأسواق التجارية' : 'View All Districts' }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @if($districtsList->isNotEmpty())
            @foreach($districtsList as $index => $district)
                @php
                    $dName = $isAr ? $district->name_ar : ($district->name_en ?? $district->name_ar);
                    $dDesc = $isAr ? ($district->description_ar ?? 'سوق تجاري متخصص يضم محلات ومعارض معتمدة.') : ($district->description_en ?? 'Specialized physical shopping district with verified stores.');
                    $cityName = $isAr ? ($district->city?->name_ar ?? 'القاهرة') : ($district->city?->name_en ?? 'Cairo');
                    $isRecommended = ($derivedSlug === $district->slug);
                    $storesCount = $district->stores_count ?? $district->stores()->count();

                    $matchedImg = $districtImageMap[$district->slug] ?? null;
                    if (!$matchedImg) {
                        foreach ($districtImageMap as $key => $path) {
                            if (str_contains($district->slug, $key)) {
                                $matchedImg = $path;
                                break;
                            }
                        }
                    }
                    $bannerUrl = !empty($district->banner_image_key)
                        ? asset('storage/' . ltrim($district->banner_image_key, '/'))
                        : asset($matchedImg ?? $fallbackDistrictImages[$index % count($fallbackDistrictImages)]);
                @endphp
                <a href="{{ route($lp.'districts.show', ['slug' => $district->slug]) }}"
                   class="group flex flex-col gap-2.5">
                    <div class="relative aspect-[16/10] w-full rounded-2xl overflow-hidden bg-slate-100 transition-all duration-300 group-hover:-translate-y-1 group-hover:shadow-xl {{ $isRecommended ? 'ring-2 ring-[#FEA619]' : '' }}">
                        <img src="{{ $bannerUrl }}"
                             alt="{{ $dName }}"
                             loading="lazy"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#091426]/45 via-transparent to-transparent opacity-80 group-hover:opacity-60 transition-opacity"></div>

                        <div class="absolute top-2.5 inset-x-2.5 flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-[#091426] inline-flex items-center gap-1 shadow-sm">
                                <span class="material-symbols-outlined text-xs text-[#FEA619]">pin_drop</span>
                                <span>{{ $cityName }}</span>
                            </span>
                            @if($isRecommended)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FEA619] text-[#091426] shadow-sm">
                                    {{ $isAr ? 'الأقرب لموقعك' : 'Near You' }}
                                </span>
                            @elseif($storesCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#091426]/80 backdrop-blur-sm text-white tabular-nums">
                                    {{ $storesCount }} {{ $isAr ? 'متجر' : 'Stores' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="px-0.5 min-w-0">
                        <h3 class="text-sm sm:text-base font-bold text-[#091426] group-hover:text-[#D77A0A] truncate transition-colors">
                            {{ $dName }}
                        </h3>
                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">
                            {{ $dDesc }}
                        </p>
                    </div>
                </a>
            @endforeach
        @else
            <div class="col-span-full py-8 text-center text-slate-500">
                <p class="text-sm font-medium">{{ $isAr ? 'لا توجد أسواق تجارية مسجلة حالياً.' : 'No commercial districts listed currently.' }}</p>
            </div>
        @endif
    </div>
</section>
