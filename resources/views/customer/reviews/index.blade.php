@extends('customer.layouts.app')

@section('customer_title', __('customer.reviews.title'))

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
                <span class="text-[#E89725] font-medium">{{ __('customer.nav.reviews') }}</span>
            </div>
            <h1 class="text-xl font-semibold text-white">
                {{ __('customer.reviews.title') }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">{{ __('customer.reviews.subtitle') }}</p>
        </div>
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

    @if($errors->any())
        <div class="pl-4 pr-3 py-3 rounded-xl bg-red-950/40 border border-red-500/20 border-l-2 border-l-red-500 text-red-200 text-xs space-y-1">
            <div class="flex items-center gap-2 font-semibold">
                <span class="material-symbols-outlined text-base text-red-400">error</span>
                <span>{{ __('Please check the form for errors:') }}</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pt-1 text-[11px] text-red-300">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Awaiting Your Review -->
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-white">{{ __('customer.reviews.awaiting_title') }}</h2>
            <p class="text-[11px] text-[#5D7290] mt-0.5">{{ $isAr ? 'منتجات تم تسليمها بنجاح وفي انتظار تقييمك' : 'Items successfully delivered awaiting your feedback' }}</p>
        </div>

        @if($eligibleItems->isEmpty())
            <div class="p-6 rounded-xl bg-[#132238] border border-[#1e3557] text-xs text-[#8B9EB7]">
                {{ __('customer.reviews.empty_awaiting') }}
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($eligibleItems as $item)
                    @php
                        $product = $item->listing?->variant?->product ?? $item->variant?->product;
                        $productName = $product
                            ? ($isAr ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar))
                            : ($isAr ? $item->product_name_ar : ($item->product_name_en ?? $item->product_name_ar));
                        $store = $item->suborder?->store;
                    @endphp
                    <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557] space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-white">{{ $productName }}</p>
                                @if($store)
                                    <p class="text-xs text-[#5D7290] mt-0.5">
                                        {{ $isAr ? ($store->name_ar ?? $store->name_en) : ($store->name_en ?? $store->name_ar) }}
                                    </p>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                {{ $isAr ? 'تم التسليم' : 'Delivered' }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route($lp.'customer.reviews.store') }}" class="space-y-3 text-xs">
                            @csrf
                            <input type="hidden" name="order_item_id" value="{{ $item->id }}">
                            <div>
                                <label class="block text-[#8B9EB7] font-medium mb-1.5">{{ $isAr ? 'التقييم *' : 'Rating *' }}</label>
                                <select name="rating" required class="w-full rounded-xl bg-[#0a1424] border border-[#1e3557] px-3.5 py-2.5 text-white outline-none focus:border-[#E89725] transition-colors">
                                    <option value="5">5 ★ — {{ $isAr ? 'ممتاز' : 'Excellent' }}</option>
                                    <option value="4">4 ★ — {{ $isAr ? 'جيد جداً' : 'Very Good' }}</option>
                                    <option value="3">3 ★ — {{ $isAr ? 'جيد' : 'Good' }}</option>
                                    <option value="2">2 ★ — {{ $isAr ? 'مقبول' : 'Fair' }}</option>
                                    <option value="1">1 ★ — {{ $isAr ? 'سيء' : 'Poor' }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[#8B9EB7] font-medium mb-1.5">{{ $isAr ? 'عنوان التقييم (اختياري)' : 'Review headline (optional)' }}</label>
                                <input type="text" name="title" placeholder="{{ $isAr ? 'عنوان التقييم' : 'Review headline' }}"
                                       class="w-full rounded-xl bg-[#0a1424] border border-[#1e3557] px-3.5 py-2.5 text-white outline-none focus:border-[#E89725] transition-colors">
                            </div>
                            <div>
                                <label class="block text-[#8B9EB7] font-medium mb-1.5">{{ $isAr ? 'رأيك بالتفصيل' : 'Your review' }}</label>
                                <textarea name="comment" rows="2" placeholder="{{ $isAr ? 'شاركنا جودة المنتج وسرعة المتجر...' : 'Share your thoughts on product quality and store service...' }}"
                                          class="w-full rounded-xl bg-[#0a1424] border border-[#1e3557] px-3.5 py-2.5 text-white outline-none focus:border-[#E89725] transition-colors"></textarea>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-[#0E1B2E] font-semibold cursor-pointer transition-colors">
                                {{ __('customer.reviews.submit_btn') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Published Reviews -->
    <div class="space-y-4 pt-6 border-t border-[#1e3557]">
        <div>
            <h2 class="text-sm font-semibold text-white">{{ __('customer.reviews.submitted_title') }}</h2>
            <p class="text-[11px] text-[#5D7290] mt-0.5">{{ $isAr ? 'تقييماتك المنشورة على المنتجات' : 'Your reviews visible to other shoppers' }}</p>
        </div>

        @if($reviews->isEmpty())
            <div class="p-6 rounded-xl bg-[#132238] border border-[#1e3557] text-xs text-[#8B9EB7]">
                {{ __('customer.reviews.empty_submitted') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach($reviews as $review)
                    @php
                        $productName = $review->product
                            ? ($isAr ? ($review->product->name_ar ?: $review->product->name_en) : ($review->product->name_en ?: $review->product->name_ar))
                            : 'Product';
                    @endphp
                    <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557] hover:bg-[#182a45]/30 flex flex-col sm:flex-row sm:items-start justify-between gap-4 transition-colors">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="flex items-center text-[#E89725]">
                                    @for($s = 1; $s <= 5; $s++)
                                        <span class="material-symbols-outlined text-sm" style="{{ $s <= $review->rating ? "font-variation-settings: 'FILL' 1;" : '' }}">star</span>
                                    @endfor
                                </div>
                                @if($review->product)
                                    <a href="{{ route($lp.'products.show', $review->product->public_id) }}" class="text-sm font-semibold text-white hover:text-[#E89725] transition-colors">
                                        {{ $productName }}
                                    </a>
                                @endif
                            </div>
                            @if($review->title)
                                <p class="text-xs font-semibold text-slate-200">{{ $review->title }}</p>
                            @endif
                            @if($review->comment)
                                <p class="text-xs text-[#8B9EB7] leading-relaxed">{{ $review->comment }}</p>
                            @endif
                            <p class="text-[11px] text-[#5D7290]">
                                {{ $review->created_at?->format('M d, Y') }}
                                @if($review->store)
                                    · {{ $isAr ? ($review->store->name_ar ?? $review->store->name_en) : ($review->store->name_en ?? $review->store->name_ar) }}
                                @endif
                            </p>
                        </div>

                        <form method="POST" action="{{ route($lp.'customer.reviews.destroy', $review->public_id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 text-xs font-medium cursor-pointer transition-colors">
                                {{ __('customer.reviews.delete_btn') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            @if($reviews->hasPages())
                <div class="pt-2">{{ $reviews->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
