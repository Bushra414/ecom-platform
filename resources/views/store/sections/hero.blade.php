@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $topDistricts = isset($availableDistricts) ? $availableDistricts->take(3) : collect();
    $deals = isset($featuredListings) && $featuredListings->isNotEmpty() ? $featuredListings : collect();

    $dealOne = $deals->get(0);
    $dealTwo = $deals->get(1);

    $dealOneProduct = $dealOne?->variant?->product;
    $dealOneTitle = $dealOneProduct
        ? ($isAr ? ($dealOneProduct->name_ar ?? $dealOneProduct->name_en) : ($dealOneProduct->name_en ?? $dealOneProduct->name_ar))
        : ($isAr ? 'أقوى عروض الإلكترونيات والهواتف الذكية' : 'Flash Deals on Flagship Smartphones & Tech');
    $dealOneStore = $dealOne?->store
        ? ($isAr ? $dealOne->store->name_ar : ($dealOne->store->name_en ?? $dealOne->store->name_ar))
        : ($isAr ? 'متاجر معتمدة' : 'Verified Merchants');
    $dealOnePrice = $dealOne ? number_format((float) $dealOne->price) . ' ' . ($isAr ? 'ج.م' : 'EGP') : null;
    $dealOneIdentifier = $dealOneProduct?->slug ?: $dealOneProduct?->public_id;
    $dealOneUrl = $dealOneIdentifier
        ? route($lp . 'products.show', ['slug' => $dealOneIdentifier])
        : '#deals';

    $dealTwoProduct = $dealTwo?->variant?->product;
    $dealTwoTitle = $dealTwoProduct
        ? ($isAr ? ($dealTwoProduct->name_ar ?? $dealTwoProduct->name_en) : ($dealTwoProduct->name_en ?? $dealTwoProduct->name_ar))
        : ($isAr ? 'عروض الأجهزة المنزلية والشاشات الذكية' : 'Home Appliances & 4K Smart TV Deals');
    $dealTwoStore = $dealTwo?->store
        ? ($isAr ? $dealTwo->store->name_ar : ($dealTwo->store->name_en ?? $dealTwo->store->name_ar))
        : ($isAr ? 'معارض شارع عبد العزيز' : 'Abdel Aziz St. Showrooms');
    $dealTwoPrice = $dealTwo ? number_format((float) $dealTwo->price) . ' ' . ($isAr ? 'ج.م' : 'EGP') : null;
    $dealTwoIdentifier = $dealTwoProduct?->slug ?: $dealTwoProduct?->public_id;
    $dealTwoUrl = $dealTwoIdentifier
        ? route($lp . 'products.show', ['slug' => $dealTwoIdentifier])
        : route($lp . 'categories.show', ['category' => 'home-appliances']);

    $heroSlides = [
        [
            'eyebrow' => __('Egyptian Multi-Vendor Marketplace'),
            'title' => __("Discover More. Shop Your City's Best Stores."),
            'desc' => __('Explore products from trusted merchants, popular shopping streets, and commercial districts across Egypt.'),
            'cta_label' => __('Start Shopping'),
            'cta_url' => '#deals',
            'badge' => $isAr ? 'منصة متعددة التجار' : 'Platform Overview',
            'image' => asset('images/stores/store-flagship.jpg'),
        ],
        [
            'eyebrow' => $isAr ? 'الأسواق والشوارع التجارية' : 'Commercial Districts & Streets',
            'title' => $isAr ? 'تسوق أشهر الشوارع التجارية في مصر أونلاين' : 'Shop Egypt’s Iconic Shopping Streets Online',
            'desc' => $isAr ? 'تصفح معارض شارع عبد العزيز ومول البستان والموسكي والمنشية بأسعار المحلات الحقيقية.' : 'Browse verified physical stores across Abdel Aziz St, El Bustan Mall, El Mosky & El Mansheya.',
            'cta_label' => __('Explore Districts'),
            'cta_url' => route($lp . 'districts.index'),
            'badge' => $isAr ? 'أسواق حقيقية' : 'Real Street Hubs',
            'image' => asset('images/districts/abdel-aziz.jpg'),
        ],
        [
            'eyebrow' => $isAr ? 'مقارنة ذكية للعروض' : 'Smart Multi-Offer Comparison',
            'title' => $isAr ? 'قارن أسعار التجار واختر العرض الأنسب لك' : 'Compare Verified Merchant Offers Side-by-Side',
            'desc' => $isAr ? 'اطلع على تقييمات البائعين، الضمان الرسمي، وخيارات التوصيل لنفس المنتج في مكان واحد.' : 'See seller ratings, official warranties, and delivery speeds for the exact same product in one place.',
            'cta_label' => $isAr ? 'تصفح المتاجر' : 'Browse Verified Stores',
            'cta_url' => route($lp . 'shops.index'),
            'badge' => $isAr ? 'أفضل سعر وضمان' : 'Best Price & Warranty',
            'image' => asset('images/districts/el-bustan.jpg'),
        ],
        [
            'eyebrow' => ($isAr ? 'عرض متجر حالي • ' : 'Live Store Deal • ') . $dealOneStore,
            'title' => $dealOneTitle,
            'desc' => $dealOnePrice
                ? ($isAr ? "متوفر الآن بسعر {$dealOnePrice} من متجر {$dealOneStore} مع ضمان رسمي وتوصيل سريع." : "Available now for {$dealOnePrice} from {$dealOneStore} with verified warranty and fast shipping.")
                : ($isAr ? 'خصومات حصرية على الهواتف الذكية واللابتوب من الوكلاء المعتمدين.' : 'Exclusive savings on flagship smartphones, laptops, and accessories from verified dealers.'),
            'cta_label' => $isAr ? 'تسوق العرض الآن' : 'Shop This Deal',
            'cta_url' => $dealOneUrl,
            'badge' => $dealOnePrice ? $dealOnePrice : ($isAr ? 'عرض حصري' : 'Hot Deal'),
            'image' => asset('images/stores/store-mobile.jpg'),
        ],
        [
            'eyebrow' => ($isAr ? 'صفقة اليوم • ' : 'Store Spotlight • ') . $dealTwoStore,
            'title' => $dealTwoTitle,
            'desc' => $dealTwoPrice
                ? ($isAr ? "احصل عليه الآن بسعر {$dealTwoPrice} من متجر {$dealTwoStore} مع ضمان التاجر والدفع عند الاستلام أو في الفرع." : "Get it now for {$dealTwoPrice} from {$dealTwoStore} with verified warranty and Cash on Delivery or Store Pickup.")
                : ($isAr ? 'عروض محلات الأجهزة المنزلية والشاشات مع مقارنة أسعار التجار وضمان محلي حقيقي.' : 'Compare verified merchant offers on home appliances & TVs with genuine local warranty.'),
            'cta_label' => $isAr ? 'اكتشف العروض' : 'View Store Deals',
            'cta_url' => $dealTwoUrl,
            'badge' => $dealTwoPrice ? $dealTwoPrice : ($isAr ? 'دفع عند الاستلام' : 'COD & Pickup'),
            'image' => asset('images/stores/store-appliances.jpg'),
        ],
        [
            'eyebrow' => $isAr ? 'توصيل مدعوم واستلام من الفرع' : 'Subsidized Delivery & Store Pickup',
            'title' => $isAr ? 'اطلب أونلاين أو استلم من أقرب معرض لك' : 'Deliver to Your Door or Collect In-Store',
            'desc' => $isAr ? 'ادفع نقداً عند الاستلام أو داخل المتجر مع كود تسليم موثق ودعم المنصة لتكلفة الشحن.' : 'Pay Cash on Delivery or Cash at Store Counter with verified handover OTP and Shaabyati delivery support.',
            'cta_label' => $isAr ? 'عرض جميع المتاجر' : 'Explore All Stores',
            'cta_url' => '#featured-stores',
            'badge' => $isAr ? 'توصيل واستلام' : 'Pickup & Delivery',
            'image' => asset('images/stores/store-tech.jpg'),
        ],
    ];
@endphp

<!-- Primary Marketplace Hero (8/4 Asymmetric, 6-Panel Carousel + Utility Panels) -->
<section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 pt-4 pb-3">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Main Promotional Carousel (8 cols) -->
        <div id="hero-carousel"
             class="lg:col-span-8 relative rounded-2xl overflow-hidden bg-[#091426] text-white min-h-[300px] sm:min-h-[360px] border border-slate-200/20 select-none group">

            @foreach ($heroSlides as $idx => $slide)
                <div data-hero-slide="{{ $idx }}"
                     class="hero-slide absolute inset-0 flex items-center transition-opacity duration-500 ease-out {{ $idx === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none' }}"
                     aria-hidden="{{ $idx === 0 ? 'false' : 'true' }}">
                    <img src="{{ $slide['image'] }}"
                         alt="{{ $slide['title'] }}"
                         class="absolute inset-0 w-full h-full object-cover opacity-55">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#091426] via-[#091426]/85 to-[#091426]/25 rtl:bg-gradient-to-l"></div>

                    <div class="relative z-10 p-6 sm:p-10 pb-14 sm:pb-14 max-w-xl">
                        <div class="flex flex-wrap items-center gap-2 mb-2.5">
                            <span class="inline-block text-[11px] font-bold uppercase tracking-[0.14em] text-[#FEA619]">
                                {{ $slide['eyebrow'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/15 text-white border border-white/20 backdrop-blur-sm">
                                {{ $slide['badge'] }}
                            </span>
                        </div>
                        @if ($idx === 0)
                            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight text-white">
                                {{ $slide['title'] }}
                            </h1>
                        @else
                            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight text-white">
                                {{ $slide['title'] }}
                            </h2>
                        @endif
                        <p class="text-sm sm:text-base text-slate-200 mt-3 leading-relaxed line-clamp-2">
                            {{ $slide['desc'] }}
                        </p>
                        <div class="mt-5">
                            <a href="{{ $slide['cta_url'] }}"
                               class="inline-flex items-center gap-2 bg-[#FEA619] hover:bg-[#f59c0c] text-[#091426] text-sm font-bold px-6 py-2.5 rounded-lg transition-colors shadow-xs">
                                <span>{{ $slide['cta_label'] }}</span>
                                <span class="material-symbols-outlined text-base rtl-flip">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- Prev / Next Controls -->
            <button type="button"
                    id="hero-prev-btn"
                    aria-label="{{ __('Previous slide') }}"
                    class="absolute top-1/2 -translate-y-1/2 start-3 z-20 w-9 h-9 rounded-full bg-[#091426]/65 hover:bg-[#FEA619] text-white hover:text-[#091426] border border-white/15 backdrop-blur-sm flex items-center justify-center opacity-80 sm:opacity-0 sm:group-hover:opacity-100 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_left</span>
            </button>
            <button type="button"
                    id="hero-next-btn"
                    aria-label="{{ __('Next slide') }}"
                    class="absolute top-1/2 -translate-y-1/2 end-3 z-20 w-9 h-9 rounded-full bg-[#091426]/65 hover:bg-[#FEA619] text-white hover:text-[#091426] border border-white/15 backdrop-blur-sm flex items-center justify-center opacity-80 sm:opacity-0 sm:group-hover:opacity-100 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
            </button>

            <!-- Slide Indicators + Counter -->
            <div class="absolute bottom-4 inset-x-6 sm:inset-x-10 z-20 flex items-center justify-between gap-4">
                <div class="flex items-center gap-1.5" role="tablist" aria-label="{{ __('Hero slides') }}">
                    @foreach ($heroSlides as $idx => $slide)
                        <button type="button"
                                data-hero-dot="{{ $idx }}"
                                aria-label="{{ __('Slide') }} {{ $idx + 1 }}"
                                aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                                class="h-1.5 rounded-full transition-all duration-300 cursor-pointer {{ $idx === 0 ? 'w-7 bg-[#FEA619]' : 'w-2 bg-white/40 hover:bg-white/70' }}">
                        </button>
                    @endforeach
                </div>
                <span id="hero-slide-counter" class="text-[11px] font-semibold text-white/75 tabular-nums">
                    1 / {{ count($heroSlides) }}
                </span>
            </div>
        </div>

        <!-- Supporting Utility Panels (4 cols) -->
        <div class="lg:col-span-4 flex flex-col gap-3">
            <!-- Panel 1: Commercial Districts & Shopping Streets -->
            <div class="flex-1 bg-white rounded-2xl p-5 border border-slate-200 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#091426] bg-slate-100 px-2.5 py-0.5 rounded">
                            {{ __('Commercial Districts') }}
                        </span>
                        <span class="material-symbols-outlined text-[#FEA619] text-xl">location_city</span>
                    </div>
                    <h2 class="text-base font-bold text-[#091426] leading-snug">
                        {{ __('Shop Real Egyptian Commercial Streets') }}
                    </h2>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        {{ __('Browse verified physical stores across Abdel Aziz St, El Bustan Mall, and El Mosky.') }}
                    </p>
                    @if ($topDistricts->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 mt-3">
                            @foreach ($topDistricts as $dist)
                                <a href="{{ route($lp.'districts.show', ['slug' => $dist->slug]) }}"
                                   class="text-[11px] font-semibold text-[#091426] bg-slate-50 hover:bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-md transition-colors">
                                    {{ $isAr ? $dist->name_ar : ($dist->name_en ?? $dist->name_ar) }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route($lp.'districts.index') }}"
                       class="text-xs font-bold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors">
                        <span>{{ __('Explore Districts') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                    <a href="{{ route($lp.'shops.index') }}"
                       class="text-xs font-semibold text-slate-500 hover:text-[#091426] transition-colors">
                        {{ __('All Stores') }}
                    </a>
                </div>
            </div>

            <!-- Panel 2: Today's Deals & Bank Perks -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 bg-amber-50 border border-amber-200/70 px-2 py-0.5 rounded">
                            {{ __("Today's Deals") }}
                        </span>
                        <h2 class="text-sm font-bold text-[#091426] mt-2">
                            {{ __('Bank Misr & CIB Cardholders') }}
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            {{ __('Extra 20% instant discount plus 0% interest for up to 12 months.') }}
                        </p>
                    </div>
                    <span class="material-symbols-outlined text-[#091426] text-xl shrink-0">credit_card</span>
                </div>
                <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-100">
                    <button type="button" data-copy-coupon="BANK20"
                        class="copy-coupon-btn inline-flex items-center gap-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 px-2.5 py-1 rounded transition-colors cursor-pointer"
                        title="{{ __('Click to copy coupon code') }}">
                        <span class="material-symbols-outlined text-xs">content_copy</span>
                        <span class="coupon-code-text">Code: <strong class="font-bold text-[#091426]">BANK20</strong></span>
                    </button>
                    <a href="#deals" class="text-xs font-bold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors">
                        <span>{{ __('View Deals') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const carousel = document.getElementById('hero-carousel');
        if (!carousel) return;

        const slides = Array.from(carousel.querySelectorAll('[data-hero-slide]'));
        const dots = Array.from(carousel.querySelectorAll('[data-hero-dot]'));
        const prevBtn = document.getElementById('hero-prev-btn');
        const nextBtn = document.getElementById('hero-next-btn');
        const counter = document.getElementById('hero-slide-counter');
        const total = slides.length;
        if (total <= 1) return;

        let current = 0;
        let timer = null;

        function goTo(index) {
            current = (index + total) % total;

            slides.forEach(function (slide, idx) {
                const active = idx === current;
                slide.classList.toggle('opacity-100', active);
                slide.classList.toggle('z-10', active);
                slide.classList.toggle('opacity-0', !active);
                slide.classList.toggle('z-0', !active);
                slide.classList.toggle('pointer-events-none', !active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            });

            dots.forEach(function (dot, idx) {
                const active = idx === current;
                dot.className = 'h-1.5 rounded-full transition-all duration-300 cursor-pointer ' +
                    (active ? 'w-7 bg-[#FEA619]' : 'w-2 bg-white/40 hover:bg-white/70');
                dot.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (counter) {
                counter.textContent = (current + 1) + ' / ' + total;
            }
        }

        function startAutoplay() {
            stopAutoplay();
            timer = setInterval(function () {
                goTo(current + 1);
            }, 5500);
        }

        function stopAutoplay() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
                startAutoplay();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
                startAutoplay();
            });
        }

        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                goTo(idx);
                startAutoplay();
            });
        });

        carousel.addEventListener('mouseenter', stopAutoplay);
        carousel.addEventListener('mouseleave', startAutoplay);
        carousel.addEventListener('focusin', stopAutoplay);
        carousel.addEventListener('focusout', startAutoplay);

        startAutoplay();
    });
</script>
@endpush
