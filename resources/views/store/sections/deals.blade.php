@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 5: Featured Deals -->
<section id="deals" class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <!-- Header Row -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-3 flex-wrap">
            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/60">
                <span class="material-symbols-outlined text-lg">local_offer</span>
            </div>
            <div>
                <h2 class="text-base font-semibold text-slate-900 leading-none">
                    {{ __('Mega Deals & Featured Offers') }}
                </h2>
                <span class="text-xs text-slate-500 mt-0.5 block">
                    {{ __('Verified markdowns on genuine electronics, home tech, and personal care') }}
                </span>
            </div>
        </div>
        <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
            href="{{ route($lp.'categories.index') }}">
            <span>{{ __('View All Deals') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <!-- Merchandising Grid: 1 Spotlight + 4 Compact Deal Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
        <!-- Spotlight Deal (Samsung 65" 4K TV) -->
        <div class="lg:col-span-2 bg-white rounded-xl p-5 shadow-sm border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="relative w-full aspect-[4/3] sm:aspect-square bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-4 p-4">
                <img class="w-full h-full object-contain mix-blend-multiply"
                    alt="Samsung 65 Crystal UHD 4K Smart TV"
                    src="https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80">
                <span class="absolute top-3 left-3 rtl:left-auto rtl:right-3 bg-red-50 text-red-700 border border-red-200/60 text-xs font-semibold px-2 py-0.5 rounded">
                    -28%
                </span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-3 right-3 rtl:right-auto rtl:left-3 w-8 h-8 rounded-full bg-white/90 hover:bg-white flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-xs">
                    <span class="material-symbols-outlined text-base">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-2 flex-1 justify-between">
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700">Samsung</span>
                        <span class="inline-flex items-center gap-1 text-slate-500 font-medium">
                            <span class="material-symbols-outlined text-xs text-secondary-container">local_shipping</span>
                            <span>{{ __('Shaabyati Express') }}</span>
                        </span>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-900 line-clamp-2 leading-snug">
                        Samsung 65" Crystal UHD 4K Smart TV with Built-in Receiver &amp; HDR10+
                    </h3>
                    <div class="flex items-center gap-1 text-xs text-slate-600 my-1.5">
                        <span class="material-symbols-outlined text-xs text-amber-500 font-fill">star</span>
                        <span class="font-semibold text-slate-800">4.8</span>
                        <span class="text-slate-500">(2,410 {{ __('reviews') }})</span>
                    </div>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-lg font-bold text-slate-900 tabular-nums">EGP 18,999</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">EGP 26,499</span>
                    </div>
                    <p class="text-xs text-emerald-700 font-medium mt-1 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">credit_card</span>
                        <span>{{ __('From EGP 790/mo with 0% bank installments') }}</span>
                    </p>
                </div>
                <button type="button"
                    class="mt-4 w-full bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container text-xs font-semibold py-2.5 rounded-lg transition-colors active:scale-[0.99] flex items-center justify-center gap-1.5 shadow-xs">
                    <span class="material-symbols-outlined text-base">shopping_bag</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 2: iPhone 15 Pro Max -->
        <div class="lg:col-span-1 bg-white rounded-xl p-4 shadow-sm border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="relative w-full aspect-square bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-3 p-2">
                <img class="w-full h-full object-contain mix-blend-multiply"
                    alt="iPhone 15 Pro Max"
                    src="https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 bg-red-50 text-red-700 border border-red-200/60 text-[11px] font-semibold px-1.5 py-0.5 rounded">-9%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-2 right-2 rtl:right-auto rtl:left-2 w-7 h-7 rounded-full bg-white/90 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-xs">
                    <span class="material-symbols-outlined text-xs">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="text-[11px] font-medium text-slate-500">Apple</span>
                    <h4 class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug">
                        iPhone 15 Pro Max 256GB Natural Titanium
                    </h4>
                    <div class="flex items-center gap-1 text-[11px] text-slate-600 my-1">
                        <span class="material-symbols-outlined text-xs text-amber-500 font-fill">star</span>
                        <span class="font-semibold text-slate-800">4.8</span>
                        <span class="text-slate-400">(1.2k)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 62,499</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-3 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.99]">
                    <span class="material-symbols-outlined text-xs">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 3: Philips Airfryer -->
        <div class="lg:col-span-1 bg-white rounded-xl p-4 shadow-sm border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="relative w-full aspect-square bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-3 p-2">
                <img class="w-full h-full object-contain mix-blend-multiply"
                    alt="Philips Airfryer"
                    src="https://images.unsplash.com/photo-1585515320310-259814833e62?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 bg-red-50 text-red-700 border border-red-200/60 text-[11px] font-semibold px-1.5 py-0.5 rounded">-32%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-2 right-2 rtl:right-auto rtl:left-2 w-7 h-7 rounded-full bg-white/90 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-xs">
                    <span class="material-symbols-outlined text-xs">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="text-[11px] font-medium text-slate-500">Philips</span>
                    <h4 class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug">
                        Essential Airfryer XL 6.2L 2000W Touch
                    </h4>
                    <div class="flex items-center gap-1 text-[11px] text-slate-600 my-1">
                        <span class="material-symbols-outlined text-xs text-amber-500 font-fill">star</span>
                        <span class="font-semibold text-slate-800">4.7</span>
                        <span class="text-slate-400">(890)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 4,899</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">7,200</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-3 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.99]">
                    <span class="material-symbols-outlined text-xs">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 4: Sony Headphones -->
        <div class="lg:col-span-1 bg-white rounded-xl p-4 shadow-sm border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="relative w-full aspect-square bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-3 p-2">
                <img class="w-full h-full object-contain mix-blend-multiply"
                    alt="Sony WH-1000XM5"
                    src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 bg-red-50 text-red-700 border border-red-200/60 text-[11px] font-semibold px-1.5 py-0.5 rounded">-21%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-2 right-2 rtl:right-auto rtl:left-2 w-7 h-7 rounded-full bg-white/90 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-xs">
                    <span class="material-symbols-outlined text-xs">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="text-[11px] font-medium text-slate-500">Sony</span>
                    <h4 class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug">
                        WH-1000XM5 Wireless ANC Headphones
                    </h4>
                    <div class="flex items-center gap-1 text-[11px] text-slate-600 my-1">
                        <span class="material-symbols-outlined text-xs text-amber-500 font-fill">star</span>
                        <span class="font-semibold text-slate-800">4.9</span>
                        <span class="text-slate-400">(640)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 14,200</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-3 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.99]">
                    <span class="material-symbols-outlined text-xs">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 5: L'Oreal Hyaluronic Acid -->
        <div class="lg:col-span-1 bg-white rounded-xl p-4 shadow-sm border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="relative w-full aspect-square bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-3 p-2">
                <img class="w-full h-full object-contain mix-blend-multiply"
                    alt="L'Oreal Revitalift"
                    src="https://images.unsplash.com/photo-1556228720-195a672e8a03?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 bg-red-50 text-red-700 border border-red-200/60 text-[11px] font-semibold px-1.5 py-0.5 rounded">-30%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-2 right-2 rtl:right-auto rtl:left-2 w-7 h-7 rounded-full bg-white/90 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-xs">
                    <span class="material-symbols-outlined text-xs">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="text-[11px] font-medium text-slate-500">L'Oréal</span>
                    <h4 class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug">
                        Revitalift Hyaluronic Acid Serum 30ml
                    </h4>
                    <div class="flex items-center gap-1 text-[11px] text-slate-600 my-1">
                        <span class="material-symbols-outlined text-xs text-amber-500 font-fill">star</span>
                        <span class="font-semibold text-slate-800">4.6</span>
                        <span class="text-slate-400">(3,105)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 415</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">599</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-3 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.99]">
                    <span class="material-symbols-outlined text-xs">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>
    </div>
</section>
