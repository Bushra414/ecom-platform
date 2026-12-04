@extends('customer.layouts.app')

@section('customer_title', __('customer.nav.dashboard'))

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
@endphp

<div class="space-y-6">
    <!-- Breadcrumb & Top Action Buttons (Stitch Header Style) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-[#1c2d42]">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a class="hover:text-[#fea619] transition-colors" href="{{ route($lp.'customer.dashboard') }}">{{ __('customer.portal_title') }}</a>
                <span>/</span>
                <span class="text-[#fea619] font-medium">{{ __('customer.nav.dashboard') }}</span>
            </div>
            <h1 class="text-xl font-bold text-white">
                {{ $user->name ?? __('customer.nav.dashboard') }}
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('customer.dashboard.subtitle') }}
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-3">
            <a href="{{ route($lp.'customer.addresses.index') }}"
               class="flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0d1c2d] border border-[#1c2d42] hover:border-[#fea619]/40 text-xs font-semibold text-slate-200 hover:text-white transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[#fea619] text-base">location_on</span>
                <span>{{ __('customer.nav.addresses') }}</span>
            </a>

            <a href="{{ route($lp.'store.index') }}"
               class="flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold transition-all shadow-md active:scale-95">
                <span class="material-symbols-outlined text-base">storefront</span>
                <span>{{ __('customer.nav.browse_store') }}</span>
            </a>
        </div>
    </div>

    <!-- 4 Top Metric Cards (Exact Stitch Layout & High-Craft Colors) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Total Orders -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-4 flex flex-col justify-between shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                <span>{{ __('customer.dashboard.total_orders') }}</span>
                <span class="material-symbols-outlined text-base text-[#fea619]">inventory_2</span>
            </div>
            <div class="text-2xl font-bold font-mono text-white mb-2 tabular-nums">
                {{ $ordersCount }}
            </div>
            <a href="{{ route($lp.'customer.orders.index') }}" class="text-xs text-[#fea619] hover:underline font-medium flex items-center gap-0.5">
                {{ $activeOrdersCount }} {{ __('customer.dashboard.active_orders') }}
            </a>
        </div>

        <!-- Total Spent -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-4 flex flex-col justify-between shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                <span>{{ __('customer.dashboard.total_spent') }}</span>
                <span class="material-symbols-outlined text-base text-[#22c55e]">payments</span>
            </div>
            <div class="text-2xl font-bold font-mono text-[#fea619] mb-2 tabular-nums">
                {{ number_format((float) $totalSpent, 2) }}
                <span class="text-xs font-normal text-slate-400">{{ $isAr ? 'ج.م' : 'EGP' }}</span>
            </div>
            <span class="text-[11px] text-slate-400">
                {{ $isAr ? 'باستثناء الطلبات الملغاة' : 'Excluding cancelled orders' }}
            </span>
        </div>

        <!-- Wishlist Items -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-4 flex flex-col justify-between shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                <span>{{ __('customer.dashboard.wishlist_items') }}</span>
                <span class="material-symbols-outlined text-base text-red-400">favorite</span>
            </div>
            <div class="text-2xl font-bold font-mono text-white mb-2 tabular-nums">
                {{ $wishlistCount }}
            </div>
            <a href="{{ route($lp.'customer.wishlist.index') }}" class="text-xs text-[#fea619] hover:underline font-medium flex items-center gap-0.5">
                {{ $wishlistCount }} {{ $isAr ? 'في المفضلة' : 'items in wishlist' }} · {{ $reviewsCount }} {{ __('customer.nav.reviews') }}
            </a>
        </div>

        <!-- Saved Addresses -->
        <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-4 flex flex-col justify-between shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                <span>{{ __('customer.dashboard.saved_addresses') }}</span>
                <span class="material-symbols-outlined text-base text-sky-400">location_on</span>
            </div>
            <div class="text-2xl font-bold font-mono text-white mb-2 tabular-nums">
                {{ $addresses->count() }}
            </div>
            <a href="{{ route($lp.'customer.addresses.index') }}" class="text-xs text-[#fea619] hover:underline font-medium flex items-center gap-0.5 truncate">
                {{ $defaultAddress ? $defaultAddress->formattedLocation() : ('+ '.__('customer.dashboard.add_address')) }}
            </a>
        </div>
    </div>

    <!-- Bottom Section: Recent Orders & Default Delivery Address (Stitch Slate Surfaces) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Recent Orders Table (Span 8) -->
        <div class="lg:col-span-8 bg-[#0d1c2d] border border-[#1c2d42] rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-[#1c2d42] flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-white">{{ __('customer.dashboard.recent_orders') }}</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $isAr ? 'آخر ٥ طلبات مسجلة على حسابك' : 'Your latest 5 placed orders' }}</p>
                </div>
                <a href="{{ route($lp.'customer.orders.index') }}" class="text-xs font-semibold text-[#fea619] hover:underline shrink-0">
                    {{ __('customer.dashboard.view_all_orders') }}
                </a>
            </div>

            @if($orders->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-xl bg-[#051424] border border-[#1c2d42] flex items-center justify-center text-[#fea619]">
                        <span class="material-symbols-outlined text-2xl">shopping_bag</span>
                    </div>
                    <h3 class="text-sm font-bold text-white">{{ __('customer.dashboard.no_orders_title') }}</h3>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto">{{ __('customer.dashboard.no_orders_desc') }}</p>
                    <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#fea619] text-[#091426] text-xs font-bold hover:bg-[#e69512] transition-colors shadow-sm">
                        <span>{{ __('customer.nav.browse_store') }}</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-[#051424] text-slate-400 border-b border-[#1c2d42]">
                            <tr>
                                <th class="px-5 py-3 text-start font-medium">{{ $isAr ? 'رقم الطلب' : 'Order' }}</th>
                                <th class="px-5 py-3 text-start font-medium">{{ $isAr ? 'المتاجر' : 'Stores' }}</th>
                                <th class="px-5 py-3 text-start font-medium">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                                <th class="px-5 py-3 text-end font-medium">{{ $isAr ? 'الإجمالي' : 'Total' }}</th>
                                <th class="px-5 py-3 text-end font-medium">{{ $isAr ? 'متابعة' : 'Action' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1c2d42]">
                            @foreach($orders as $order)
                                @php
                                    $storeNames = $order->suborders
                                        ->map(fn ($sub) => $isAr ? ($sub->store?->name_ar ?? $sub->store?->name_en) : ($sub->store?->name_en ?? $sub->store?->name_ar))
                                        ->filter()
                                        ->unique()
                                        ->implode(' · ');
                                @endphp
                                <tr class="hover:bg-[#162638]/50 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-mono font-bold text-white">{{ $order->order_number }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ $order->created_at?->format('M d, Y') }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-300">
                                        <span class="text-white font-medium">{{ $storeNames ?: ($isAr ? 'متاجر شعبياتي' : 'Shaabyati Stores') }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ $order->paymentMethodLabel() }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold border {{ $order->statusBadgeClasses() }}">
                                                {{ $order->statusLabel() }}
                                            </span>
                                            @if($refundBadge = $order->refundSummaryBadge())
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border {{ $refundBadge['badge_classes'] }}">
                                                    <span class="material-symbols-outlined text-[13px]">{{ $refundBadge['icon'] }}</span>
                                                    <span>{{ $refundBadge['label'] }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-end font-mono font-bold text-[#fea619] tabular-nums">
                                        {{ number_format((float) $order->total_amount, 2) }} {{ $order->currency ?? 'EGP' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-end">
                                        <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}"
                                           class="px-3 py-1.5 rounded-lg bg-[#051424] hover:bg-[#fea619] text-slate-200 hover:text-[#091426] border border-[#1c2d42] font-semibold transition-colors inline-block">
                                            {{ $isAr ? 'التفاصيل' : 'Track' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Default Delivery Address Widget (Span 4) -->
        <div id="addresses" class="lg:col-span-4 bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-5 space-y-4 shadow-sm">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#1c2d42]">
                <h2 class="text-sm font-bold text-white">{{ __('customer.dashboard.default_address') }}</h2>
                <a href="{{ route($lp.'customer.addresses.index') }}" class="text-xs font-semibold text-[#fea619] hover:underline">
                    {{ __('customer.dashboard.manage_addresses') }}
                </a>
            </div>

            @if($addresses->isEmpty())
                <div class="p-5 rounded-xl bg-[#051424] border border-dashed border-[#1c2d42] text-center space-y-3">
                    <span class="material-symbols-outlined text-3xl text-[#fea619]">add_location_alt</span>
                    <p class="text-xs text-slate-400">{{ __('customer.dashboard.no_address_desc') }}</p>
                    <a href="{{ route($lp.'customer.addresses.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#fea619] text-[#091426] text-xs font-bold hover:bg-[#e69512] transition-colors shadow-sm">
                        {{ __('customer.dashboard.add_address') }}
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($addresses->take(2) as $address)
                        <div class="p-4 rounded-xl bg-[#051424] border {{ $address->is_default ? 'border-l-2 border-l-[#fea619] border-[#1c2d42]' : 'border-[#1c2d42]' }} space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-white">{{ $address->title }}</span>
                                @if($address->is_default)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        {{ __('customer.addresses.default_badge') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-300 font-medium">{{ $address->recipient_name }} · <span class="font-mono">{{ $address->phone }}</span></p>
                            <p class="text-xs text-[#fea619] font-medium">{{ $address->formattedLocation() }}</p>
                            <p class="text-xs text-slate-400 line-clamp-2">{{ $address->street_address }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
