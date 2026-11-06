@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $tags = [
        'iPhone 16 Pro Max',
        'Air Fryer Black & Decker',
        'Men Running Shoes',
        'Tornado TV 55 Inch',
        'Perfume for Men',
        'Whey Protein Egypt',
        'Baby Diapers Size 4',
        'Ergonomic Office Chairs',
        'Samsung Galaxy A55',
        "L'Oreal Hyaluronic Serum",
        'Electric Glass Kettle',
        'Smart Watch Ultra',
        'Wireless Earbuds ANC',
        'Gaming Laptop RTX 4060'
    ];
@endphp

<!-- SECTION 10: Popular Searches & Quick Navigation -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2 mb-4">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
            <span class="material-symbols-outlined text-slate-500 text-base">trending_up</span>
            <h2 class="text-sm font-semibold text-slate-900">
                {{ __('Popular Searches in Egypt') }}
            </h2>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($tags as $tag)
                <a class="px-2.5 py-1 bg-slate-50 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/60 rounded-md text-xs text-slate-700 transition-colors font-medium"
                    href="{{ route($lp.'categories.index') }}?q={{ urlencode($tag) }}">
                    {{ $tag }}
                </a>
            @endforeach
        </div>
    </div>
</section>
