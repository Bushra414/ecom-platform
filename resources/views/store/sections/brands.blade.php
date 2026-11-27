@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $brands = isset($featuredBrands) && $featuredBrands->isNotEmpty() ? $featuredBrands : collect();
@endphp

<!-- Official Brand Stores Strip -->
<section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex items-center justify-between mb-5 pb-2.5 border-b border-slate-200">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[#FEA619] text-lg">verified</span>
            <h2 class="text-base sm:text-lg font-bold text-[#091426] tracking-tight">
                {{ __('Official Brand Stores') }}
            </h2>
        </div>
        <a href="{{ route($lp.'shops.index') }}" class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors">
            <span>{{ __('View All Brands') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    @if($brands->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4 py-1">
            @foreach($brands as $brand)
                @php
                    $slug = \Illuminate\Support\Str::slug($brand->name);
                    $localLogoPath = 'images/brands/' . $slug . '.svg';
                    $hasLocalLogo = file_exists(public_path($localLogoPath));
                    $initials = strtoupper(substr($brand->name, 0, 2));
                    $pCount = $brand->products_count ?? $brand->products()->count();
                    $brandLink = route($lp.'brands.show', ['slug' => $brand->slug ?: $slug]);
                @endphp
                <a class="group flex flex-col items-center text-center gap-1.5 py-2 transition-all duration-300"
                   href="{{ $brandLink }}">
                    <div class="w-24 h-14 flex items-center justify-center transition-all duration-300 group-hover:-translate-y-1.5 group-hover:scale-110 group-hover:drop-shadow-md">
                        @if($hasLocalLogo)
                            <img src="{{ asset($localLogoPath) }}"
                                 alt="{{ $brand->name }}"
                                 loading="lazy"
                                 class="max-w-full max-h-full object-contain">
                        @else
                            <span class="text-lg font-black tracking-wider text-[#091426] group-hover:text-[#FEA619] transition-colors">
                                {{ $initials }}
                            </span>
                        @endif
                    </div>
                    <span class="text-xs font-bold text-[#091426] group-hover:text-[#D77A0A] truncate max-w-full transition-colors">
                        {{ $brand->name }}
                    </span>
                    @if($pCount > 0)
                        <span class="text-[10px] text-slate-500 font-medium tabular-nums">
                            {{ $pCount }} {{ $isAr ? 'منتج' : 'Products' }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>
    @else
        <div class="py-6 text-center text-slate-500 text-sm">
            {{ __('No official brand stores listed currently.') }}
        </div>
    @endif
</section>
