@extends('store.layout.app')

@section('title', (app()->getLocale() === 'ar' ? $store->name_ar : ($store->name_en ?? $store->name_ar)) . ' — شعبياتي')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-[#8B9EB7]">
        <a href="{{ url('/') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home' }}</a>
        <span>/</span>
        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'markets') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الأسواق' : 'Markets' }}</a>
        <span>/</span>
        <span class="text-gray-900 dark:text-white font-bold">{{ $store->name_ar }}</span>
    </div>

    <!-- Store Profile Card -->
    <div class="p-8 sm:p-10 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="flex items-start gap-5">
            <div class="w-20 h-20 rounded-2xl bg-[#0a1424] text-[#E89725] text-2xl font-black flex items-center justify-center border border-[#1e3557] shrink-0">
                {{ strtoupper(substr($store->name_ar, 0, 2)) }}
            </div>
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        {{ app()->getLocale() === 'ar' ? 'محل معتمد وموثق' : 'Verified Merchant' }}
                    </span>
                    <span class="text-xs font-semibold text-[#E89725] bg-[#E89725]/10 px-2.5 py-0.5 rounded-lg">
                        {{ $store->market?->name_ar ?? 'شارع عبد العزيز' }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">{{ $store->name_ar }}</h1>
                <p class="text-xs text-gray-500 dark:text-[#8B9EB7] flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#5D7290]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span>{{ $store->location?->address_text ?? 'شارع عبد العزيز، العتبة، القاهرة' }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3 self-end md:self-center shrink-0">
            @if($store->whatsapp_phone)
                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $store->whatsapp_phone) }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-2 shadow-sm">
                    <span>{{ app()->getLocale() === 'ar' ? 'تواصل عبر واتساب' : 'WhatsApp Store' }}</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Store Catalog Listings -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                {{ app()->getLocale() === 'ar' ? 'عروض ومخزون المحل المتاحة للشراء' : 'Available Offers in this Store' }}
            </h2>
            <span class="text-xs text-gray-500 dark:text-[#8B9EB7]">{{ $listings->total() }} {{ app()->getLocale() === 'ar' ? 'عرض متاح' : 'Offers' }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse($listings as $listing)
                <div class="p-5 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] hover:border-[#E89725] transition flex flex-col justify-between group shadow-sm">
                    <div class="space-y-3">
                        <div class="text-xs text-[#E89725] font-semibold">{{ $listing->variant?->product?->brand?->name ?? 'Generic' }}</div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-2 group-hover:text-[#E89725] transition">
                            {{ $listing->variant?->product?->name_ar }}
                        </h3>
                        <div class="text-xs text-emerald-500 font-semibold">{{ $listing->stock_quantity }} {{ app()->getLocale() === 'ar' ? 'قطعة بالفرع' : 'in stock' }}</div>
                    </div>

                    <div class="mt-5 pt-3 border-t border-gray-100 dark:border-[#1e3557] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-lg font-black text-[#E89725]">{{ number_format($listing->price, 2) }} {{ $listing->currency }}</div>
                            @if($listing->variant?->product)
                                @php
                                    $lpRoute = app()->getLocale() === 'ar' ? 'ar.' : '';
                                    $isWished = in_array($listing->variant->product->id, $wishlistedProductIds ?? [], true);
                                @endphp
                                <form method="POST" action="{{ route($lpRoute.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lpRoute.'login') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $listing->variant->product->public_id }}">
                                    <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                    <button type="submit" aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                                            class="p-1.5 rounded-lg border border-gray-200 dark:border-[#1e3557] {{ $isWished ? 'text-rose-500' : 'text-gray-400 hover:text-rose-500' }} transition cursor-pointer"
                                            title="{{ app()->getLocale() === 'ar' ? 'حفظ في المفضلة' : 'Save to Wishlist' }}">
                                        <span class="material-symbols-outlined text-lg" style="{{ $isWished ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @php $lpRoute = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
                            <form method="POST" action="{{ route($lpRoute.'cart.items.store') }}" data-ajax-cart-form class="flex-1">
                                @csrf
                                <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit"
                                        class="w-full px-3 py-2 rounded-xl text-xs font-bold bg-[#E89725] text-[#0E1B2E] hover:bg-[#f5a438] transition flex items-center justify-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'أضف للسلة' : 'Add to Cart' }}</span>
                                </button>
                            </form>
                            @if($listing->variant?->product)
                                <a href="{{ route($lpRoute.'products.show', $listing->variant->product->public_id) }}"
                                   class="px-3 py-2 rounded-xl text-xs font-bold border border-gray-200 dark:border-[#1e3557] text-gray-700 dark:text-gray-200 hover:border-[#E89725] transition">
                                    {{ app()->getLocale() === 'ar' ? 'تفاصيل' : 'View' }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-12 text-center rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557]">
                    <p class="text-sm text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد عروض متاحة حالياً في هذا المحل.' : 'No items currently in stock.' }}</p>
                </div>
            @endforelse
        </div>

        @if($listings->hasPages())
            <div class="mt-4">
                {{ $listings->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

