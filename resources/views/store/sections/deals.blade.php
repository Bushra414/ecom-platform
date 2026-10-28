@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 5: Mega Deals (Featured Deals Area) -->
<section id="deals" class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    <!-- Header Row -->
    <div class="flex flex-wrap items-center justify-between gap-space-sm mb-space-sm bg-surface-container-lowest p-space-sm rounded-2xl border border-outline-variant/30 shadow-sm">
        <div class="flex items-center gap-space-sm flex-wrap">
            <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-urgency text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">local_fire_department</span>
            </div>
            <div>
                <h2 class="font-headline-lg text-headline-lg text-on-surface leading-none font-bold">
                    {{ __('Mega Deals of the Day') }}
                </h2>
                <span class="font-body-sm text-body-sm text-on-surface-variant">
                    {{ __('Top-selling products with Egypt-exclusive markdowns') }}
                </span>
            </div>
            <div class="hidden sm:flex items-center gap-1.5 ml-space-md rtl:ml-0 rtl:mr-space-md px-space-sm py-1 bg-surface-container rounded-lg font-body-sm text-body-sm text-on-surface">
                <span class="material-symbols-outlined text-sm text-urgency">alarm</span>
                <span>{{ __('Time Remaining:') }}</span>
                <span class="font-headline-sm text-headline-sm text-urgency font-bold tabular-numbers">08:42:19</span>
            </div>
        </div>
        <a class="font-label-button text-label-button text-secondary hover:text-on-secondary-container flex items-center gap-1 font-bold group"
            href="{{ route($lp.'categories.index') }}">
            <span>{{ __('View All Deals') }}</span>
            <span class="material-symbols-outlined text-sm rtl-flip group-hover:translate-x-1 rtl:group-hover:-translate-x-1 transition-transform">arrow_forward</span>
        </a>
    </div>

    <!-- Merchandising Grid: 1 Spotlight + 4 Compact Deal Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-space-md">
        <!-- Spotlight Deal (Samsung 65" 4K TV) -->
        <div class="lg:col-span-2 bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm border border-outline-variant/30 flex flex-col justify-between relative group hover:shadow-md transition-all product-card-hover">
            <div class="relative w-full aspect-square bg-surface-container-low rounded-xl overflow-hidden flex items-center justify-center mb-space-md p-space-md">
                <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 mix-blend-multiply"
                    alt="Samsung 65 Crystal UHD 4K Smart TV"
                    src="https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80">
                <span class="absolute top-space-sm left-space-sm rtl:left-auto rtl:right-space-sm bg-urgency text-white font-label-badge text-label-badge px-space-sm py-1 rounded-md uppercase font-extrabold shadow-sm">
                    -28% OFF
                </span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-space-sm right-space-sm rtl:right-auto rtl:left-space-sm w-9 h-9 rounded-full bg-surface-container-lowest/80 backdrop-blur hover:bg-surface-container-lowest flex items-center justify-center text-outline hover:text-urgency transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-lg">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1.5 flex-1 justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="font-body-sm text-body-sm text-primary font-bold uppercase text-[11px] tracking-wider">Samsung</span>
                        <span class="inline-flex items-center gap-0.5 text-secondary font-bold text-[10px]">
                            <span class="material-symbols-outlined text-xs">bolt</span>NileExpress
                        </span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 leading-snug font-bold mt-1">
                        Samsung 65" Crystal UHD 4K Smart TV with Built-in Receiver &amp; HDR10+
                    </h3>
                    <div class="flex items-center gap-space-xs text-secondary-container my-1">
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="font-body-sm text-body-sm font-bold text-on-surface">4.8</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant">(2,410 reviews)</span>
                    </div>
                    <div class="flex items-baseline gap-space-sm mt-space-xs">
                        <span class="font-price-xl text-price-xl text-primary font-bold">EGP 18,999</span>
                        <span class="font-body-sm text-body-sm text-outline line-through">EGP 26,499</span>
                    </div>
                    <p class="text-[11px] text-on-tertiary-container font-medium mt-0.5 flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-xs">credit_card</span>
                        {{ __('From') }} 790 {{ __('EGP/mo (0% Interest)') }}
                    </p>
                    <div class="mt-space-sm">
                        <div class="flex justify-between font-body-sm text-body-sm text-on-surface-variant mb-1">
                            <span>{{ __('Deal Claimed:') }}</span>
                            <span class="font-bold text-urgency">84%</span>
                        </div>
                        <div class="w-full h-2 bg-surface-container rounded-full overflow-hidden">
                            <div class="h-full bg-urgency rounded-full" style="width: 84%"></div>
                        </div>
                    </div>
                </div>
                <button type="button"
                    class="mt-space-lg w-full bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container font-label-button text-label-button py-2.5 rounded-xl transition-all active:scale-[0.98] flex items-center justify-center gap-space-xs shadow-sm font-bold">
                    <span class="material-symbols-outlined text-base">shopping_bag</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 2: iPhone 15 Pro Max -->
        <div class="lg:col-span-1 bg-surface-container-lowest rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col justify-between group hover:shadow-md transition-all product-card-hover">
            <div class="relative w-full aspect-square bg-surface-container-low rounded-xl overflow-hidden flex items-center justify-center mb-space-sm p-space-xs">
                <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 mix-blend-multiply"
                    alt="iPhone 15 Pro Max"
                    src="https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-urgency text-white font-label-badge text-label-badge px-1.5 py-0.5 rounded-md font-bold shadow-sm">-9%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-1.5 right-1.5 rtl:right-auto rtl:left-1.5 w-7 h-7 rounded-full bg-surface-container-lowest/80 flex items-center justify-center text-outline hover:text-urgency transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-sm">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="font-body-sm text-body-sm text-primary font-bold uppercase text-[10px]">Apple</span>
                    <h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 leading-snug font-bold">
                        iPhone 15 Pro Max 256GB Natural Titanium
                    </h4>
                    <div class="flex items-center gap-1 text-secondary-container my-0.5">
                        <span class="material-symbols-outlined text-xs font-fill">star</span>
                        <span class="font-body-sm text-body-sm font-bold text-on-surface">4.8</span>
                        <span class="font-body-sm text-body-sm text-outline">(1.2k)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="font-price-lg text-price-lg text-primary font-bold">EGP 62,499</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-space-sm w-full bg-surface-container hover:bg-primary hover:text-on-primary text-on-surface font-label-button text-label-button py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.98]">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 3: Philips Airfryer -->
        <div class="lg:col-span-1 bg-surface-container-lowest rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col justify-between group hover:shadow-md transition-all product-card-hover">
            <div class="relative w-full aspect-square bg-surface-container-low rounded-xl overflow-hidden flex items-center justify-center mb-space-sm p-space-xs">
                <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 mix-blend-multiply"
                    alt="Philips Airfryer"
                    src="https://images.unsplash.com/photo-1585515320310-259814833e62?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-urgency text-white font-label-badge text-label-badge px-1.5 py-0.5 rounded-md font-bold shadow-sm">-32%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-1.5 right-1.5 rtl:right-auto rtl:left-1.5 w-7 h-7 rounded-full bg-surface-container-lowest/80 flex items-center justify-center text-outline hover:text-urgency transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-sm">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="font-body-sm text-body-sm text-primary font-bold uppercase text-[10px]">Philips</span>
                    <h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 leading-snug font-bold">
                        Essential Airfryer XL 6.2L 2000W Touch
                    </h4>
                    <div class="flex items-center gap-1 text-secondary-container my-0.5">
                        <span class="material-symbols-outlined text-xs font-fill">star</span>
                        <span class="font-body-sm text-body-sm font-bold text-on-surface">4.7</span>
                        <span class="font-body-sm text-body-sm text-outline">(890)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="font-price-lg text-price-lg text-primary font-bold">EGP 4,899</span>
                        <span class="font-body-sm text-body-sm text-outline line-through text-xs">7,200</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-space-sm w-full bg-surface-container hover:bg-primary hover:text-on-primary text-on-surface font-label-button text-label-button py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.98]">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 4: Sony Headphones -->
        <div class="lg:col-span-1 bg-surface-container-lowest rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col justify-between group hover:shadow-md transition-all product-card-hover">
            <div class="relative w-full aspect-square bg-surface-container-low rounded-xl overflow-hidden flex items-center justify-center mb-space-sm p-space-xs">
                <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 mix-blend-multiply"
                    alt="Sony WH-1000XM5"
                    src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-urgency text-white font-label-badge text-label-badge px-1.5 py-0.5 rounded-md font-bold shadow-sm">-21%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-1.5 right-1.5 rtl:right-auto rtl:left-1.5 w-7 h-7 rounded-full bg-surface-container-lowest/80 flex items-center justify-center text-outline hover:text-urgency transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-sm">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="font-body-sm text-body-sm text-primary font-bold uppercase text-[10px]">Sony</span>
                    <h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 leading-snug font-bold">
                        WH-1000XM5 Wireless ANC Headphones
                    </h4>
                    <div class="flex items-center gap-1 text-secondary-container my-0.5">
                        <span class="material-symbols-outlined text-xs font-fill">star</span>
                        <span class="font-body-sm text-body-sm font-bold text-on-surface">4.9</span>
                        <span class="font-body-sm text-body-sm text-outline">(640)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="font-price-lg text-price-lg text-primary font-bold">EGP 14,200</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-space-sm w-full bg-surface-container hover:bg-primary hover:text-on-primary text-on-surface font-label-button text-label-button py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.98]">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>

        <!-- Deal Card 5: L'Oreal Hyaluronic Acid -->
        <div class="lg:col-span-1 bg-surface-container-lowest rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col justify-between group hover:shadow-md transition-all product-card-hover">
            <div class="relative w-full aspect-square bg-surface-container-low rounded-xl overflow-hidden flex items-center justify-center mb-space-sm p-space-xs">
                <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 mix-blend-multiply"
                    alt="L'Oreal Revitalift"
                    src="https://images.unsplash.com/photo-1556228720-195a672e8a03?w=600&auto=format&fit=crop&q=80">
                <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-urgency text-white font-label-badge text-label-badge px-1.5 py-0.5 rounded-md font-bold shadow-sm">-30%</span>
                <button type="button" aria-label="Add to Wishlist"
                    class="absolute top-1.5 right-1.5 rtl:right-auto rtl:left-1.5 w-7 h-7 rounded-full bg-surface-container-lowest/80 flex items-center justify-center text-outline hover:text-urgency transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-sm">favorite</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 flex-1 justify-between">
                <div>
                    <span class="font-body-sm text-body-sm text-primary font-bold uppercase text-[10px]">L'Oreal</span>
                    <h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 leading-snug font-bold">
                        Revitalift Hyaluronic Acid Serum 30ml
                    </h4>
                    <div class="flex items-center gap-1 text-secondary-container my-0.5">
                        <span class="material-symbols-outlined text-xs font-fill">star</span>
                        <span class="font-body-sm text-body-sm font-bold text-on-surface">4.6</span>
                        <span class="font-body-sm text-body-sm text-outline">(3,105)</span>
                    </div>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="font-price-lg text-price-lg text-primary font-bold">EGP 415</span>
                        <span class="font-body-sm text-body-sm text-outline line-through text-xs">599</span>
                    </div>
                </div>
                <button type="button"
                    class="mt-space-sm w-full bg-surface-container hover:bg-primary hover:text-on-primary text-on-surface font-label-button text-label-button py-2 rounded-lg transition-colors flex items-center justify-center gap-1 active:scale-[0.98]">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    <span>{{ __('Add to Cart') }}</span>
                </button>
            </div>
        </div>
    </div>
</section>