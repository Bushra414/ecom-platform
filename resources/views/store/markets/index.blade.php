@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $selectedGov = request('governorate_id');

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

@section('title', $isAr ? 'دليل الشوارع والأسواق التجارية — شعبياتي' : 'Commercial Districts & Street Hubs — Shaabyati')

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 space-y-8">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'الأسواق والشوارع التجارية' : 'Commercial Districts', 'url' => '']
        ]
    ])

    <!-- Split Scene Hero -->
    <div class="rounded-2xl bg-[#091426] text-white overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch">
        <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center space-y-4">
            <div class="flex items-center gap-3 text-xs text-slate-300 tabular-nums">
                <span class="inline-flex items-center gap-1.5 text-[#FEA619] font-semibold">
                    <span class="material-symbols-outlined text-base">location_city</span>
                    <span>{{ $isAr ? 'التسوق حسب الشارع التجاري' : 'District Shopping' }}</span>
                </span>
                <span class="text-slate-600">·</span>
                <span>{{ $markets->count() }} {{ $isAr ? 'أسواق نشطة' : 'active districts' }}</span>
            </div>

            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight leading-tight text-white">
                {{ $isAr ? 'دليل الأسواق والشوارع التجارية في مصر' : 'Commercial Districts & Shopping Streets' }}
            </h1>

            <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-xl">
                {{ $isAr
                    ? 'تسوق مباشرة من أشهر الشوارع والمولات المتخصصة في مصر، وقارن أسعار المعارض الحقيقية مع الاستلام الفوري أو التوصيل.'
                    : 'Shop directly from Egypt’s specialized shopping streets and electronics malls, with counter pickup or fast delivery.' }}
            </p>

            <!-- Search Districts Form -->
            <form method="GET" action="{{ route($lp.'districts.index') }}" class="flex items-stretch rounded-xl overflow-hidden bg-white border border-white/10 max-w-lg mt-2 shadow-sm">
                <div class="flex items-center ps-3.5 text-slate-400">
                    <span class="material-symbols-outlined text-lg">search</span>
                </div>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="{{ $isAr ? 'ابحث باسم الشارع أو المدينة' : 'Search street, mall, or city' }}"
                       class="w-full px-3 py-2.5 text-sm text-[#091426] placeholder-slate-400 bg-transparent focus:outline-none">
                @if(request('governorate_id'))
                    <input type="hidden" name="governorate_id" value="{{ request('governorate_id') }}">
                @endif
                <button type="submit" class="bg-[#FEA619] hover:bg-[#f59c0c] text-[#091426] px-5 text-xs font-bold transition-colors cursor-pointer shrink-0">
                    {{ $isAr ? 'بحث' : 'Search' }}
                </button>
            </form>
        </div>

        <div class="hidden lg:block lg:col-span-5 relative min-h-[260px]">
            <img src="{{ asset('images/districts/abdel-aziz.jpg') }}"
                 alt="{{ $isAr ? 'الأسواق التجارية في مصر' : 'Egyptian Commercial Districts' }}"
                 class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-[#091426] via-[#091426]/35 to-transparent rtl:bg-gradient-to-l"></div>
        </div>
    </div>

    <!-- Derived from Customer Delivery Address -->
    @if($derivedDistrict)
        <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200 border-s-4 border-s-[#FEA619] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <span class="material-symbols-outlined text-xl text-[#D77A0A] shrink-0">pin_drop</span>
                <div>
                    <div class="text-xs text-slate-500 font-medium">
                        {{ $isAr ? 'الأقرب لمنطقة التوصيل الخاصة بك' : 'Nearest to your delivery address' }}
                    </div>
                    <h2 class="text-base font-bold text-[#091426] mt-0.5">
                        {{ $isAr ? $derivedDistrict->name_ar : ($derivedDistrict->name_en ?? $derivedDistrict->name_ar) }}
                    </h2>
                </div>
            </div>
            <a href="{{ route($lp.'districts.show', ['slug' => $derivedDistrict->slug]) }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#091426] hover:text-[#D77A0A] transition-colors shrink-0">
                <span>{{ $isAr ? 'تصفح السوق' : 'Shop this district' }}</span>
                <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
            </a>
        </div>
    @endif

    <!-- Governorate Filter Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 border-b border-slate-200">
        <span class="text-xs text-slate-500 font-medium pe-2 shrink-0">{{ $isAr ? 'المحافظة:' : 'Governorate:' }}</span>
        <a href="{{ route($lp.'districts.index', request()->except('governorate_id')) }}"
           class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ empty($selectedGov) ? 'bg-[#091426] text-white' : 'text-slate-600 hover:text-[#091426] hover:bg-slate-100' }}">
            {{ $isAr ? 'كل المحافظات' : 'All Governorates' }}
        </a>
        @foreach($governorates as $gov)
            <a href="{{ route($lp.'districts.index', array_merge(request()->except('governorate_id'), ['governorate_id' => $gov->id])) }}"
               class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ (int)$selectedGov === $gov->id ? 'bg-[#091426] text-white' : 'text-slate-600 hover:text-[#091426] hover:bg-slate-100' }}">
                {{ $isAr ? $gov->name_ar : ($gov->name_en ?? $gov->name_ar) }}
            </a>
        @endforeach
    </div>

    <!-- Districts Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-8">
        @forelse($markets as $index => $market)
            @php
                $dName = $isAr ? $market->name_ar : ($market->name_en ?? $market->name_ar);
                $dDesc = $isAr
                    ? ($market->description_ar ?? 'سوق تجاري متخصص يضم محلات ومعارض معتمدة.')
                    : ($market->description_en ?? 'Specialized physical shopping district with verified store counters.');
                $cityName = $isAr ? ($market->city?->name_ar ?? 'القاهرة') : ($market->city?->name_en ?? 'Cairo');
                $storesCount = (int) ($market->stores_count ?? 0);

                $matchedImg = $districtImageMap[$market->slug] ?? null;
                if (!$matchedImg) {
                    foreach ($districtImageMap as $key => $path) {
                        if (str_contains($market->slug, $key)) {
                            $matchedImg = $path;
                            break;
                        }
                    }
                }
                $marketImgUrl = !empty($market->banner_image_key)
                    ? ((str_starts_with($market->banner_image_key, 'http://') || str_starts_with($market->banner_image_key, 'https://'))
                        ? $market->banner_image_key
                        : asset('storage/' . ltrim($market->banner_image_key, '/')))
                    : asset($matchedImg ?? $fallbackDistrictImages[$index % count($fallbackDistrictImages)]);
            @endphp

            <article class="group flex flex-col">
                <a href="{{ route($lp.'districts.show', ['slug' => $market->slug]) }}"
                   class="relative aspect-[16/10] w-full rounded-2xl overflow-hidden bg-slate-100 transition-all duration-300 group-hover:-translate-y-1 group-hover:shadow-lg">
                    <img src="{{ $marketImgUrl }}"
                         alt="{{ $dName }}"
                         loading="lazy"
                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#091426]/40 via-transparent to-transparent"></div>
                </a>

                <div class="pt-3.5 flex-1 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs text-slate-500 tabular-nums">
                            <span>{{ $cityName }}</span>
                            <span>{{ $storesCount }} {{ $isAr ? 'متجر' : ($storesCount === 1 ? 'store' : 'stores') }}</span>
                        </div>

                        <h2 class="text-base sm:text-lg font-bold text-[#091426] group-hover:text-[#D77A0A] transition-colors leading-snug">
                            <a href="{{ route($lp.'districts.show', ['slug' => $market->slug]) }}">
                                {{ $dName }}
                            </a>
                        </h2>

                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                            {{ $dDesc }}
                        </p>
                    </div>

                    <div class="pt-2 flex items-center justify-between gap-2 border-t border-slate-200/70">
                        @if($market->categories && $market->categories->isNotEmpty())
                            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                @foreach($market->categories->take(2) as $c)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] font-medium text-slate-600 truncate">
                                        {{ $isAr ? $c->name_ar : ($c->name_en ?? $c->name) }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <span></span>
                        @endif

                        <a href="{{ route($lp.'districts.show', ['slug' => $market->slug]) }}"
                           class="inline-flex items-center gap-1 text-xs font-semibold text-[#091426] hover:text-[#D77A0A] transition-colors shrink-0">
                            <span>{{ $isAr ? 'دخول السوق' : 'Explore' }}</span>
                            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-12 text-center rounded-2xl bg-white border border-slate-200 space-y-3">
                <span class="material-symbols-outlined text-3xl text-slate-400">location_off</span>
                <h3 class="text-base font-bold text-[#091426]">{{ $isAr ? 'لم يتم العثور على أسواق تجارية مطابقة' : 'No matching commercial districts found' }}</h3>
                <p class="text-xs text-slate-500">{{ $isAr ? 'جرب البحث بكلمات أخرى أو اختر كل المحافظات.' : 'Try adjusting your search query or reset the governorate filter.' }}</p>
                <div class="pt-1">
                    <a href="{{ route($lp.'districts.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#D77A0A] hover:underline">
                        <span>{{ $isAr ? 'إعادة ضبط الفلاتر' : 'Reset filters' }}</span>
                    </a>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
