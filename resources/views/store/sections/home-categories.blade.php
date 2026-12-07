@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $homeCategories = isset($homeCategoryStrip) && $homeCategoryStrip->isNotEmpty()
        ? $homeCategoryStrip
        : collect();
@endphp

<!-- Immediate Category Discovery Bar -->
<section aria-label="{{ __('Shop by Category') }}" class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-4" data-carousel-wrapper>
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base sm:text-lg font-bold text-[#091426] tracking-tight">
            {{ __('Shop by Category') }}
        </h2>
        <a href="{{ route($lp.'categories.index') }}"
           class="text-xs font-semibold text-slate-600 hover:text-[#091426] inline-flex items-center gap-1 transition-colors">
            <span>{{ __('Explore Categories') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    @if($homeCategories->isNotEmpty())
        <div class="relative group/carousel">
            <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-10 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-white/95 hover:bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center transition-opacity cursor-pointer">
                <span class="material-symbols-outlined text-base rtl-flip">chevron_left</span>
            </button>

            <div data-carousel-track
                 class="grid grid-flow-col auto-cols-[100px] sm:auto-cols-[112px] lg:auto-cols-[calc((100%-126px)/10)] gap-3.5 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory py-2">
                @foreach ($homeCategories as $cat)
                    @php
                        $label = $isAr ? $cat['ar'] : $cat['en'];
                        $catUrl = ! empty($cat['parent_slug'])
                            ? route($lp.'categories.subcategory', ['category' => $cat['parent_slug'], 'subcategory' => $cat['slug']])
                            : route($lp.'categories.show', ['category' => $cat['slug']]);
                    @endphp
                    <a href="{{ $catUrl }}"
                       class="snap-start group flex flex-col items-center text-center gap-2.5 transition-all duration-300">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden bg-[#F4F6FA] transition-all duration-300 group-hover:-translate-y-1.5 group-hover:shadow-lg group-hover:ring-2 group-hover:ring-[#FEA619]/70">
                            <img src="{{ $cat['image'] }}"
                                 alt="{{ $label }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                        </div>
                        <span class="text-xs font-semibold text-[#091426] group-hover:text-[#D77A0A] leading-tight line-clamp-2 transition-colors">
                            {{ $label }}
                        </span>
                    </a>
                @endforeach
            </div>

            <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-10 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-white/95 hover:bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center transition-opacity cursor-pointer">
                <span class="material-symbols-outlined text-base rtl-flip">chevron_right</span>
            </button>
        </div>
    @else
        <p class="text-xs text-slate-500 py-2">
            {{ $isAr ? 'جاري تحميل الأقسام من الكتالوج...' : 'Browse verified street store departments from search or markets directory.' }}
        </p>
    @endif
</section>
