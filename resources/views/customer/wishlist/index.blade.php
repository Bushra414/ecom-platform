@extends('customer.layouts.app')

@section('customer_title', __('customer.wishlist.title'))

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
@endphp

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-[#1e3557]">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1.5">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">{{ __('customer.nav.dashboard') }}</a>
                <span>/</span>
                <span class="text-[#E89725] font-medium">{{ __('customer.nav.wishlist') }}</span>
            </div>
            <h1 class="text-xl font-semibold text-white">
                {{ __('customer.wishlist.title') }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">{{ __('customer.wishlist.subtitle') }}</p>
        </div>

        <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-[#0E1B2E] text-xs font-semibold self-start sm:self-auto transition-colors">
            <span>{{ __('customer.nav.browse_store') }}</span>
        </a>
    </div>

    @if(session('success'))
        <div class="pl-4 pr-3 py-3 rounded-xl bg-emerald-950/40 border border-emerald-500/20 border-l-2 border-l-emerald-500 text-emerald-200 text-xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-base text-emerald-400">check_circle</span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white transition-colors">✕</button>
        </div>
    @endif

    @if($wishlistItems->isEmpty())
        <div class="p-12 rounded-xl bg-[#132238] border border-[#1e3557] text-center space-y-4">
            <div class="w-10 h-10 mx-auto rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-rose-400">
                <span class="material-symbols-outlined text-xl">favorite</span>
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-semibold text-white">{{ __('customer.wishlist.empty_title') }}</h3>
                <p class="text-xs text-[#8B9EB7] max-w-sm mx-auto">{{ __('customer.wishlist.empty_desc') }}</p>
            </div>
            <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-[#0E1B2E] text-xs font-semibold transition-colors">
                <span>{{ __('customer.nav.browse_store') }}</span>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($wishlistItems as $wishlistItem)
                @php
                    $product = $wishlistItem->product;
                    $bestListing = $wishlistItem->getAttribute('best_active_listing');
                    $offersCount = (int) ($wishlistItem->getAttribute('active_offers_count') ?? 0);
                    $productName = $product
                        ? ($isAr ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar))
                        : ($isAr ? 'منتج غير متوفر' : 'Unavailable Product');
                @endphp
                <div class="bg-[#132238] border border-[#1e3557] hover:bg-[#182a45]/30 rounded-xl p-5 flex flex-col justify-between gap-4 transition-colors">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-medium text-[#8B9EB7]">
                                {{ $product?->brand?->name ?? 'Shaabyati' }}
                            </span>
                            @if($offersCount > 0)
                                <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
                                    {{ $offersCount }} {{ $isAr ? 'عرض متاح' : Str::plural('offer', $offersCount) }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-slate-800/60 text-[#5D7290] font-medium border border-slate-700/40">
                                    {{ __('customer.wishlist.out_of_stock') }}
                                </span>
                            @endif
                        </div>

                        @if($product)
                            <a href="{{ route($lp.'products.show', $product->public_id) }}" class="block text-sm font-semibold text-white hover:text-[#E89725] transition-colors line-clamp-2">
                                {{ $productName }}
                            </a>
                        @else
                            <p class="text-sm font-semibold text-white">{{ $productName }}</p>
                        @endif

                        @if($bestListing)
                            <div class="pt-1">
                                <span class="text-base font-bold font-mono text-[#E89725] tabular-nums">
                                    {{ number_format((float) $bestListing->price, 2) }} {{ $bestListing->currency ?? 'EGP' }}
                                </span>
                                @if($bestListing->store)
                                    <p class="text-[11px] text-[#5D7290] mt-0.5">
                                        {{ $isAr ? ($bestListing->store->name_ar ?? $bestListing->store->name_en) : ($bestListing->store->name_en ?? $bestListing->store->name_ar) }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 pt-3 border-t border-[#1e3557]">
                        @if($bestListing)
                            <form method="POST" action="{{ route($lp.'cart.items.store') }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="listing_id" value="{{ $bestListing->public_id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-[#0E1B2E] text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                                    <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                                    <span>{{ __('customer.wishlist.add_to_cart') }}</span>
                                </button>
                            </form>
                        @elseif($product)
                            <a href="{{ route($lp.'products.show', $product->public_id) }}" class="flex-1 py-2 px-3 rounded-xl bg-[#0a1424] hover:bg-[#182a45] border border-[#1e3557] text-white text-xs font-medium text-center transition-colors">
                                {{ $isAr ? 'عرض المنتج' : 'View Product' }}
                            </a>
                        @endif

                        <form method="POST" action="{{ route($lp.'customer.wishlist.destroy', $wishlistItem->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 cursor-pointer transition-colors" title="{{ __('customer.wishlist.remove') }}">
                                <span class="material-symbols-outlined text-base">delete</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        @if($wishlistItems->hasPages())
            <div class="pt-2">{{ $wishlistItems->links() }}</div>
        @endif
    @endif
</div>
@endsection
