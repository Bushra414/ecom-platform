@php
    $recent = $recentlyViewedListings ?? collect();
    $storeCounts = $storeCountsByProduct ?? [];
@endphp

@if ($recent->isNotEmpty())
    <!-- Conditional Recently Viewed Strip (only shown when session history exists) -->
    <section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
        <div class="flex items-center justify-between mb-4 pb-2.5 border-b border-slate-200">
            <h2 class="text-base sm:text-lg font-bold text-[#091426]">
                {{ __('Recently Viewed') }}
            </h2>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($recent->take(6) as $listing)
                @php
                    $pid = $listing->variant?->product_id;
                    $sCount = $pid ? ($storeCounts[$pid] ?? 1) : 1;
                @endphp
                @include('store.components.noon-product-card', [
                    'listing' => $listing,
                    'storeCount' => $sCount,
                ])
            @endforeach
        </div>
    </section>
@endif
