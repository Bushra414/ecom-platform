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
<section class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-md mb-space-md">
    <div class="bg-surface-container-lowest rounded-2xl p-space-md sm:p-space-lg border border-outline-variant/30 shadow-sm">
        <div class="flex items-center gap-space-xs mb-space-sm pb-space-xs border-b border-surface-container">
            <span class="material-symbols-outlined text-secondary text-lg">trending_up</span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface uppercase tracking-wider font-bold">
                {{ __('Popular Searches Across Egypt') }}
            </h2>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($tags as $tag)
                <a class="px-3 py-1.5 bg-surface-container-low hover:bg-primary hover:text-on-primary rounded-xl font-body-sm text-body-sm text-on-surface-variant transition-all hover:-translate-y-0.5 active:scale-95 shadow-sm font-medium"
                    href="{{ route($lp.'categories.index') }}?q={{ urlencode($tag) }}">
                    {{ $tag }}
                </a>
            @endforeach
        </div>
    </div>
</section>