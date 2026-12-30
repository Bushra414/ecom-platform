@extends('customer.layouts.app')

@section('customer_title', ($order->order_number ?? 'Order') . ' — ' . __('customer.nav.orders'))

@push('styles')
<style>
    @keyframes od-fade-up {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes od-bar-fill {
        from { transform: scaleX(0); opacity: 0.4; }
        to { transform: scaleX(1); opacity: 1; }
    }
    @keyframes od-pulse-line {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    @keyframes od-panel-in {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .od-reveal {
        animation: od-fade-up 0.45s cubic-bezier(0.22, 1, 0.36, 1) var(--od-delay, 0ms) both;
    }
    .od-bar-fill {
        transform-origin: left center;
        animation: od-bar-fill 0.5s cubic-bezier(0.22, 1, 0.36, 1) var(--od-bar-delay, 0ms) both;
    }
    [dir="rtl"] .od-bar-fill {
        transform-origin: right center;
    }
    .od-bar-active {
        animation: od-fade-up 0.4s ease var(--od-bar-delay, 0ms) both,
                   od-pulse-line 2.2s ease-in-out 0.6s infinite;
    }
    .od-card-hover {
        transition: border-color 220ms ease, background-color 220ms ease, transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    .od-card-hover:hover {
        border-color: #2b4a75;
    }
    .od-chevron {
        transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    details[open] > summary .od-chevron {
        transform: rotate(180deg);
    }
    details.is-closing > summary .od-chevron {
        transform: rotate(0deg);
    }
    .od-accordion-panel {
        overflow: hidden;
    }
    details[open] > .od-nested-panel {
        animation: od-panel-in 240ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    .od-cta {
        transition: background-color 180ms ease, transform 180ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 200ms ease;
    }
    .od-cta:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px -8px rgba(232, 151, 37, 0.45);
    }
    .od-cta:active {
        transform: translateY(0) scale(0.99);
    }
    summary::-webkit-details-marker {
        display: none;
    }

    @media (prefers-reduced-motion: reduce) {
        .od-reveal,
        .od-bar-fill,
        .od-bar-active,
        details[open] > .od-nested-panel {
            animation: none !important;
        }
        .od-chevron,
        .od-card-hover,
        .od-cta {
            transition: none !important;
        }
    }
</style>
@endpush

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $order->currency ?? 'EGP';
    $shippingSnapshot = is_array($order->shipping_address) ? $order->shipping_address : [];
    $pricingSnapshot = $order->delivery_pricing_snapshot_json ?? [];
    $allOrderRefunds = $order->suborders->flatMap->refundRequests;
    $refundSummary = $order->refundSummaryBadge();
    $approvedRefundTotal = round((float) $allOrderRefunds->where('status', 'approved')->sum('amount'), 2);
    $pendingRefundTotal = round((float) $allOrderRefunds->whereIn('status', ['pending', 'under_review'])->sum('amount'), 2);
    $netAfterRefund = max(0.0, round((float) $order->total_amount - $approvedRefundTotal, 2));
    $subsidyAmount = (float) ($order->platform_delivery_subsidy ?? 0);

    $paymentMethodVal = $order->payment_method instanceof \BackedEnum ? $order->payment_method->value : (string) $order->payment_method;
    $paymentStatusVal = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
    $isCodDue = $paymentMethodVal === 'cash_on_delivery' && $paymentStatusVal !== 'paid';

    $parentStatusVal = $order->status instanceof \App\Modules\Orders\Enums\OrderStatus ? $order->status->value : (string) $order->status;
    $parentTerminated = $parentStatusVal === 'cancelled';
    $isCompleted = in_array($parentStatusVal, ['delivered', 'completed'], true);

    $parentStepIndex = match ($parentStatusVal) {
        'pending' => 0,
        'confirmed' => 1,
        'processing' => 2,
        'ready_for_pickup' => 3,
        'out_for_delivery' => 4,
        'delivered', 'completed' => 5,
        default => 0,
    };

    $parentSteps = [
        $isAr ? 'تم الطلب' : 'Placed',
        $isAr ? 'مؤكد' : 'Confirmed',
        $isAr ? 'قيد التجهيز' : 'Preparing',
        $isAr ? 'جاهز للمندوب' : 'Ready for pickup',
        $isAr ? 'في الطريق' : 'Out for delivery',
        $isAr ? 'تم التسليم' : 'Delivered',
    ];

    $storeNameFor = fn ($sub): string => $isAr
        ? ($sub->store?->name_ar ?? $sub->store?->name_en ?? 'متجر')
        : ($sub->store?->name_en ?? $sub->store?->name_ar ?? 'Store');

    $activeSuborders = $order->suborders->reject(fn ($s): bool => in_array($s->status, ['cancelled', 'rejected', 'refunded', 'delivery_failed'], true));
    $activeStoreCount = $activeSuborders->count();
    $readySuborders = $activeSuborders->filter(fn ($s): bool => in_array($s->status, ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery', 'delivered', 'completed'], true));
    $waitingSuborders = $activeSuborders->reject(fn ($s): bool => in_array($s->status, ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery', 'delivered', 'completed'], true));
    $readyCount = $readySuborders->count();

    $heroHeadline = match ($parentStatusVal) {
        'pending' => $isAr ? 'تم استلام طلبك' : 'We’ve received your order',
        'confirmed' => $isAr ? 'تم تأكيد طلبك' : 'Your order is confirmed',
        'processing' => $isAr ? 'نجهّز طلبك الآن' : 'We’re preparing your order',
        'ready_for_pickup' => $isAr ? 'طلبك جاهز للاستلام من المتاجر' : 'Ready for driver pickup',
        'out_for_delivery' => $isAr ? 'طلبك في الطريق إليك' : 'Your order is on the way',
        'delivered', 'completed' => $isAr ? 'تم تسليم طلبك بنجاح' : 'Your order has been delivered',
        'cancelled' => $isAr ? 'تم إلغاء هذا الطلب' : 'This order was cancelled',
        default => $order->statusLabel(),
    };

    $waitingNames = $waitingSuborders->map($storeNameFor)->values();
    $waitingNamesList = match ($waitingNames->count()) {
        0 => '',
        1 => $waitingNames[0],
        2 => $isAr ? ($waitingNames[0] . ' و' . $waitingNames[1]) : ($waitingNames[0] . ' and ' . $waitingNames[1]),
        default => $waitingNames->slice(0, -1)->implode($isAr ? '، ' : ', ') . ($isAr ? ' و' : ', and ') . $waitingNames->last(),
    };

    $parentOtp = $order->revealCustomerHandoverOtp();
    $storeCount = $order->suborders->count();
@endphp

<div class="space-y-6">
    <!-- Top Header -->
    <div class="space-y-2 od-reveal" style="--od-delay: 0ms">
        <a href="{{ route($lp.'customer.orders.index') }}"
           class="inline-flex items-center gap-1 text-xs font-medium text-[#E89725] hover:text-[#f5b041] hover:underline underline-offset-4 transition-colors">
            <span class="material-symbols-outlined text-sm rtl-flip">arrow_back</span>
            <span>{{ $isAr ? 'العودة للطلبات' : 'Back to orders' }}</span>
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-white tracking-tight flex flex-wrap items-center gap-2.5">
                <span>{{ $isAr ? 'تفاصيل الطلب' : 'Order' }}</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#132238] border border-[#1e3557] font-mono text-sm font-semibold tracking-wider text-[#e2e8f0] select-all">{{ $order->order_number }}</span>
            </h1>
            @if($refundSummary)
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $refundSummary['badge_classes'] }}">
                    <span class="material-symbols-outlined text-sm">{{ $refundSummary['icon'] }}</span>
                    <span>{{ $refundSummary['label'] }}</span>
                </span>
            @endif
        </div>

        <p class="text-xs text-[#8B9EB7]">
            {{ $isAr ? 'تم الطلب' : 'Placed' }}
            {{ $order->created_at?->format('M d, Y') }}
            {{ $isAr ? 'الساعة' : 'at' }}
            {{ $order->created_at?->format('g:i A') }}
        </p>
    </div>

    @if($refundSummary)
        @php
            $bannerClasses = match ($refundSummary['status']) {
                'approved' => 'bg-emerald-500/10 border-emerald-500/35 text-emerald-200',
                'under_review' => 'bg-sky-500/10 border-sky-500/35 text-sky-200',
                'rejected' => 'bg-rose-500/10 border-rose-500/35 text-rose-200',
                default => 'bg-amber-500/10 border-amber-500/35 text-amber-200',
            };
            $bannerTitle = match ($refundSummary['status']) {
                'approved' => $isAr
                    ? 'تمت الموافقة على استرجاع مبلغ ' . number_format($refundSummary['amount'], 2) . ' ' . $currency
                    : 'Refund Approved — ' . number_format($refundSummary['amount'], 2) . ' ' . $currency,
                'under_review' => $isAr ? 'طلب الاسترجاع قيد المراجعة الإدارية' : 'Return Claim Under Admin Review',
                'rejected' => $isAr ? 'تم رفض طلب الاسترجاع' : 'Return Claim Rejected',
                default => $isAr
                    ? 'طلب استرجاع قيد الانتظار بمبلغ ' . number_format($refundSummary['amount'], 2) . ' ' . $currency
                    : 'Return Requested — ' . number_format($refundSummary['amount'], 2) . ' ' . $currency,
            };
        @endphp
        <div class="px-4 py-3 rounded-xl border flex items-center gap-2.5 text-xs {{ $bannerClasses }}">
            <span class="material-symbols-outlined text-lg shrink-0">{{ $refundSummary['icon'] }}</span>
            <p class="font-semibold text-white">{{ $bannerTitle }}</p>
        </div>
    @endif

    <!-- Hero Status & Unified Tracking Card -->
    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden od-reveal od-card-hover" style="--od-delay: 60ms">
        <div class="h-1 w-full {{ $parentTerminated ? 'bg-rose-500' : 'bg-[#E89725]' }}"></div>
        <div class="p-6 sm:p-7 space-y-6">
            <span class="sr-only">{{ $isAr ? 'تتبع الطلب الموحد' : 'Unified Order Tracking' }}</span>

            <div class="space-y-2 max-w-3xl">
                <h2 class="text-2xl sm:text-[28px] font-bold text-white leading-tight tracking-tight">
                    {{ $heroHeadline }}
                </h2>

                <p class="text-sm text-[#cbd5e1] leading-relaxed">
                    @if($parentTerminated)
                        {{ $isAr ? 'تم إلغاء هذا الطلب ولن يتم توصيله.' : 'This order has been cancelled and will not be delivered.' }}
                    @elseif($isCompleted)
                        {{ $isAr ? 'تم تسليم جميع منتجاتك. يمكنك تقييم المنتجات أو طلب الاسترجاع من داخل كل متجر بالأسفل.' : 'All items have been delivered. You can review items or request a return inside each store below.' }}
                    @elseif($parentStatusVal === 'out_for_delivery')
                        {{ $isAr ? 'المندوب استلم كل منتجاتك وهو في طريقه إلى عنوانك الآن.' : 'Your driver has collected all your items and is on the way to your address.' }}
                    @elseif($parentStatusVal === 'ready_for_pickup')
                        {{ $isAr ? 'جميع المتاجر جاهزة! سيبدأ المندوب استلام الطلبات لتوصيلها معاً.' : 'All stores are ready. A driver will pick up your items and deliver them together.' }}
                    @elseif($activeStoreCount > 1 && $waitingSuborders->isNotEmpty())
                        @if($readyCount > 0)
                            @if($isAr)
                                {{ $readyCount }} من {{ $activeStoreCount }} متاجر جاهزة. سيتم توصيل منتجاتك معاً، لذلك يبدأ الاستلام بمجرد جاهزية <strong class="text-white font-semibold">{{ $waitingNamesList }}</strong> أيضاً.
                            @else
                                {{ $readyCount }} of {{ $activeStoreCount }} stores are ready. Your items will be delivered together, so pickup starts once <strong class="text-white font-semibold">{{ $waitingNamesList }}</strong> {{ $waitingSuborders->count() === 1 ? 'is' : 'are' }} ready too.
                            @endif
                        @else
                            @if($isAr)
                                سيتم توصيل منتجاتك معاً بمجرد تأكيد وتجهيز جميع المتاجر ({{ $activeStoreCount }}).
                            @else
                                Your items will be delivered together once all {{ $activeStoreCount }} stores confirm and finish preparing.
                            @endif
                        @endif
                    @elseif($parentStatusVal === 'pending')
                        {{ $isAr ? 'ننتظر تأكيد المتجر لتجهيز طلبك.' : 'Waiting for the store to confirm and start preparing your order.' }}
                    @else
                        {{ $isAr ? 'المتجر يقوم بتجهيز طلبك الآن.' : 'The store is preparing your items for delivery.' }}
                    @endif
                </p>
            </div>

            @if(!$parentTerminated)
                <!-- 6-Step Progress Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-x-3 gap-y-4">
                    @foreach($parentSteps as $idx => $stepLabel)
                        @php
                            $isDone = $isCompleted || $idx < $parentStepIndex;
                            $isCurrent = !$isCompleted && $idx === $parentStepIndex;
                            $isNext = !$isCompleted && $idx === $parentStepIndex + 1;
                            $subLabel = $isDone
                                ? ($isAr ? 'تم' : 'Done')
                                : ($isCurrent
                                    ? ($isAr ? 'جارٍ الآن' : 'In progress')
                                    : ($isNext
                                        ? ($isAr ? 'التالي' : 'Next')
                                        : ($isAr ? 'لاحقاً' : 'Later')));
                        @endphp
                        <div class="space-y-2">
                            @if($isDone)
                                <div class="h-[3px] w-full rounded-full bg-[#E89725] od-bar-fill" style="--od-bar-delay: {{ 160 + ($idx * 65) }}ms"></div>
                            @elseif($isCurrent)
                                <div class="h-[3px] w-full border-t-[3px] border-dashed border-[#E89725] od-bar-active" style="--od-bar-delay: {{ 160 + ($idx * 65) }}ms"></div>
                            @else
                                <div class="h-[3px] w-full rounded-full bg-[#2a3f5f]"></div>
                            @endif
                            <div class="leading-tight">
                                <p class="text-xs font-semibold {{ ($isDone || $isCurrent) ? 'text-white' : 'text-[#8B9EB7]' }}">
                                    {{ $stepLabel }}
                                </p>
                                <p class="text-[11px] mt-0.5 {{ $isCurrent ? 'text-[#E89725]' : 'text-[#647a99]' }}">
                                    {{ $subLabel }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!empty($parentOtp) && !$parentTerminated)
                <div class="pt-4 border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-semibold text-[#E89725] block">{{ __('customer.orders.delivery_otp') }}</span>
                        <p class="text-xs text-[#8B9EB7] mt-0.5">
                            {{ $isAr ? 'أعط هذا الرمز للمندوب عند استلام الطلب كاملاً فقط' : 'Share this 6-digit code with the driver only when receiving your full order' }}
                        </p>
                    </div>
                    <div class="px-4 py-2 rounded-xl bg-[#0a1424] border border-[#E89725] font-mono text-xl font-extrabold tracking-widest text-[#E89725]">
                        {{ $parentOtp }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Left: Stores List -->
        <div id="order-stores" class="lg:col-span-8 bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden od-reveal od-card-hover" style="--od-delay: 130ms">
            <div class="px-6 pt-5 pb-3 border-b border-[#1e3557]/80 flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-white">
                    @if($storeCount === 1)
                        {{ $isAr ? 'متجرك' : 'Your store' }}
                    @else
                        {{ $isAr ? "متاجرك ({$storeCount})" : "Your {$storeCount} stores" }}
                    @endif
                </h2>
            </div>

            <div class="divide-y divide-[#1e3557]">
                @foreach($order->suborders as $suborder)
                    @php
                        $storeName = $storeNameFor($suborder);
                        $marketName = $isAr ? ($suborder->store?->market?->name_ar ?? $suborder->store?->market?->name_en) : ($suborder->store?->market?->name_en ?? $suborder->store?->market?->name_ar);
                        $isTerminated = in_array($suborder->status, ['cancelled', 'rejected', 'refunded', 'delivery_failed'], true);
                        $itemCount = (int) $suborder->items->sum('quantity');
                        $hasOpenRefund = $suborder->refundRequests->whereIn('status', ['pending', 'under_review'])->isNotEmpty();
                        $primarySuborderRefund = $suborder->refundRequests
                            ->sortBy(fn ($r): int => ['under_review' => 1, 'pending' => 2, 'approved' => 3, 'rejected' => 4][$r->status] ?? 99)
                            ->first();
                        $hasStorePickupCode = $suborder->fulfillment_type === 'store_pickup' && !empty($suborder->pickup_code) && !$isTerminated;
                        $shouldAutoOpen = $storeCount === 1 || $suborder->refundRequests->isNotEmpty() || $hasStorePickupCode;

                        [$pillText, $pillClasses] = match ($suborder->status) {
                            'pending' => [
                                $isAr ? 'بانتظار تأكيد المتجر' : 'Waiting for store to confirm',
                                'bg-[#463116] text-[#f5b041] border border-[#6e4c1d]',
                            ],
                            'confirmed' => [
                                $isAr ? 'مؤكد' : 'Confirmed',
                                'bg-[#17334d] text-[#7dd3fc] border border-[#234d73]',
                            ],
                            'in_preparation', 'preparing' => [
                                $isAr ? 'قيد التجهيز' : 'Preparing',
                                'bg-[#463116] text-[#f5b041] border border-[#6e4c1d]',
                            ],
                            'ready_for_pickup' => [
                                $isAr ? 'جاهز' : 'Ready',
                                'bg-[#123c2d] text-[#4ade80] border border-[#1d5e46]',
                            ],
                            'handed_to_courier', 'out_for_delivery' => [
                                $isAr ? 'في الطريق' : 'Out for delivery',
                                'bg-[#17334d] text-[#7dd3fc] border border-[#234d73]',
                            ],
                            'delivered', 'completed' => [
                                $isAr ? 'تم التسليم' : 'Delivered',
                                'bg-[#123c2d] text-[#4ade80] border border-[#1d5e46]',
                            ],
                            default => [
                                $isAr ? $suborder->statusLabelAr() : $suborder->statusLabelEn(),
                                'bg-[#3f1c24] text-[#fda4af] border border-[#6e2a37]',
                            ],
                        };

                        $metaParts = array_filter([
                            $marketName,
                            $itemCount . ' ' . ($isAr ? ($itemCount === 1 ? 'قطعة' : 'قطع') : ($itemCount === 1 ? 'item' : 'items')),
                            number_format((float) $suborder->total_amount, 2) . ' ' . $currency,
                        ]);
                    @endphp

                    <details @if($shouldAutoOpen) open @endif data-od-accordion class="group/store">
                        <summary class="px-6 py-4 flex items-center justify-between gap-4 cursor-pointer list-none hover:bg-[#182a45]/50 transition-colors duration-200">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-white truncate">{{ $storeName }}</p>
                                <p class="text-xs text-[#8B9EB7] mt-0.5 tabular-nums">
                                    {{ implode(', ', $metaParts) }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap transition-colors {{ $pillClasses }}">
                                    {{ $pillText }}
                                </span>
                                @if($primarySuborderRefund)
                                    <span class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $primarySuborderRefund->statusBadgeClasses() }}">
                                        <span class="material-symbols-outlined text-xs">{{ $primarySuborderRefund->statusIcon() }}</span>
                                        <span>{{ $primarySuborderRefund->statusLabel() }}</span>
                                    </span>
                                @endif
                                <span class="material-symbols-outlined text-lg text-[#8B9EB7] od-chevron">expand_more</span>
                            </div>
                        </summary>

                        <div class="od-accordion-panel">
                        <div class="px-6 pb-5 pt-3 bg-[#0e1a2d] border-t border-[#1e3557]/70 space-y-3">
                            <!-- Reference -->
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#647a99]">
                                <span class="font-mono">
                                    {{ $suborder->suborder_number }} ·
                                    {{ $suborder->fulfillment_type === 'store_pickup' ? ($isAr ? 'استلام من المتجر' : 'Store Pickup') : ($isAr ? 'توصيل بالمندوب' : 'Courier Delivery') }}
                                </span>
                                @if($primarySuborderRefund)
                                    <span class="sm:hidden inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $primarySuborderRefund->statusBadgeClasses() }}">
                                        <span>{{ $primarySuborderRefund->statusLabel() }}</span>
                                    </span>
                                @endif
                            </div>

                            <!-- Return & Refund Claims -->
                            @if($suborder->refundRequests->isNotEmpty())
                                <div class="space-y-2">
                                    @foreach($suborder->refundRequests as $refund)
                                        @php
                                            $refundCardBorder = match ($refund->status) {
                                                'approved' => 'border-emerald-500/40 bg-emerald-500/5',
                                                'under_review' => 'border-sky-500/40 bg-sky-500/5',
                                                'rejected' => 'border-rose-500/40 bg-rose-500/5',
                                                default => 'border-amber-500/40 bg-amber-500/5',
                                            };
                                        @endphp
                                        <div class="p-3 rounded-xl border {{ $refundCardBorder }} space-y-1.5 text-xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="material-symbols-outlined text-base {{ $refund->status === 'approved' ? 'text-emerald-400' : ($refund->status === 'rejected' ? 'text-rose-400' : ($refund->status === 'under_review' ? 'text-sky-400' : 'text-amber-400')) }}">
                                                        {{ $refund->statusIcon() }}
                                                    </span>
                                                    <span class="font-semibold text-white">{{ $refund->reasonLabel() }}</span>
                                                    @if($refund->created_at)
                                                        <span class="text-[11px] text-[#8B9EB7] font-mono">· {{ $refund->created_at->format('M d, Y') }}</span>
                                                    @endif
                                                </div>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $refund->statusBadgeClasses() }}">
                                                    <span>{{ $refund->statusLabel() }}</span>
                                                    <span class="font-mono">· {{ number_format((float) $refund->amount, 2) }} {{ $currency }}</span>
                                                </span>
                                            </div>
                                            @if($refund->description)
                                                <p class="text-[#8B9EB7]">{{ $refund->description }}</p>
                                            @endif
                                            @if($refund->merchant_notes)
                                                <p class="text-slate-300"><strong class="text-[#E89725]">{{ $isAr ? 'رد المتجر:' : 'Merchant Note:' }}</strong> {{ $refund->merchant_notes }}</p>
                                            @endif
                                            @if($refund->admin_notes)
                                                <p class="text-slate-300"><strong class="text-emerald-400">{{ $isAr ? 'قرار الإدارة:' : 'Admin Decision:' }}</strong> {{ $refund->admin_notes }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Store Pickup Counter Code -->
                            @if($hasStorePickupCode)
                                <div class="px-3.5 py-2.5 rounded-xl bg-sky-500/10 border border-sky-500/30 flex items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[11px] font-medium text-sky-400 block">{{ __('customer.orders.pickup_code') }}</span>
                                        <p class="text-[11px] text-slate-300">{{ $isAr ? 'قدّم هذا الكود لصاحب المتجر عند الاستلام' : 'Show this code at the store counter' }}</p>
                                    </div>
                                    <div class="px-3 py-1 rounded-lg bg-[#0a1424] border border-sky-400/50 font-mono text-sm font-extrabold text-sky-300">
                                        {{ $suborder->pickup_code }}
                                    </div>
                                </div>
                            @endif

                            @if($isTerminated)
                                <div class="px-3 py-2 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-base text-rose-400">cancel</span>
                                    <span>
                                        {{ $isAr ? 'الحالة:' : 'Status:' }}
                                        <strong class="text-white ms-1">{{ $isAr ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}</strong>
                                        @if($suborder->cancellation_reason)
                                            — {{ $suborder->cancellation_reason }}
                                        @endif
                                    </span>
                                </div>
                            @endif

                            <!-- Compact Items List -->
                            <div class="divide-y divide-[#1e3557]/70 rounded-xl border border-[#1e3557] bg-[#132238]/60">
                                @foreach($suborder->items as $item)
                                    @php
                                        $itemName = $isAr ? ($item->product_name_ar ?: $item->product_name_en) : ($item->product_name_en ?: $item->product_name_ar);
                                        $alreadyReviewed = in_array($item->id, $reviewedItemIds ?? [], true);
                                    @endphp
                                    <div class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs">
                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="px-1.5 py-0.5 rounded bg-[#0a1424] border border-[#1e3557] font-mono text-[11px] text-[#E89725] font-semibold">×{{ $item->quantity }}</span>
                                                <span class="text-white font-medium">{{ $itemName }}</span>
                                                @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-[#0a1424] border border-[#1e3557] text-[10px] text-slate-300">
                                                        @if(!empty($item->selected_color['hex']))
                                                            <span class="w-2 h-2 rounded-full border border-black/20" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                                        @endif
                                                        <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                            @if($item->listing?->variant?->variant_name)
                                                <span class="block text-[11px] text-[#8B9EB7]">{{ $item->listing->variant->variant_name }}</span>
                                            @endif
                                            @if($suborder->isDelivered())
                                                <div class="pt-1">
                                                    @if($alreadyReviewed)
                                                        <a href="{{ route($lp.'customer.reviews.index') }}" class="text-emerald-400 font-semibold hover:underline text-[11px]">
                                                            {{ $isAr ? 'تم التقييم ✓' : 'Reviewed ✓' }}
                                                        </a>
                                                    @else
                                                        <details class="inline-block text-start">
                                                            <summary class="px-2.5 py-0.5 rounded-lg bg-[#E89725]/15 text-[#E89725] border border-[#E89725]/30 font-semibold cursor-pointer list-none text-[11px]">
                                                                {{ __('customer.orders.write_review') }}
                                                            </summary>
                                                            <form method="POST" action="{{ route($lp.'customer.reviews.store') }}" class="od-nested-panel mt-2 p-3 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 w-64">
                                                                @csrf
                                                                <input type="hidden" name="order_item_id" value="{{ $item->id }}">
                                                                <select name="rating" required class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white">
                                                                    <option value="5">5 ★ — {{ $isAr ? 'ممتاز' : 'Excellent' }}</option>
                                                                    <option value="4">4 ★ — {{ $isAr ? 'جيد جداً' : 'Very Good' }}</option>
                                                                    <option value="3">3 ★ — {{ $isAr ? 'جيد' : 'Good' }}</option>
                                                                    <option value="2">2 ★ — {{ $isAr ? 'مقبول' : 'Fair' }}</option>
                                                                    <option value="1">1 ★ — {{ $isAr ? 'سيء' : 'Poor' }}</option>
                                                                </select>
                                                                <input type="text" name="title" placeholder="{{ $isAr ? 'عنوان مختصر (اختياري)' : 'Short headline' }}" class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white">
                                                                <textarea name="comment" rows="2" placeholder="{{ $isAr ? 'رأيك في المنتج...' : 'Share your experience...' }}" class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white"></textarea>
                                                                <button type="submit" class="w-full py-1.5 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold text-xs cursor-pointer">
                                                                    {{ __('customer.reviews.submit_btn') }}
                                                                </button>
                                                            </form>
                                                        </details>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <div class="text-end shrink-0">
                                            <span class="font-mono font-semibold text-white tabular-nums">{{ number_format((float) $item->total_price, 2) }} {{ $currency }}</span>
                                            @if((int) $item->quantity > 1)
                                                <span class="block text-[10px] font-mono text-[#647a99] tabular-nums">{{ number_format((float) $item->unit_price, 2) }} {{ $isAr ? 'للوحدة' : 'ea' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Actions & Collapsed History -->
                            <div class="flex flex-wrap items-start justify-between gap-2 pt-1">
                                <div class="flex flex-wrap items-start gap-2">
                                    @if($suborder->status === 'pending')
                                        <details>
                                            <summary class="px-3 py-1.5 rounded-lg bg-[#E89725]/15 hover:bg-[#E89725]/25 text-[#E89725] border border-[#E89725]/40 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                                <span class="material-symbols-outlined text-sm">forum</span>
                                                <span>{{ $isAr ? 'تفاوض على السعر / راسل المتجر' : 'Negotiate Price / Ask Store' }}</span>
                                            </summary>
                                            <form method="POST" action="{{ route($lp.'customer.negotiations.store') }}"
                                                  class="od-nested-panel mt-2 p-3.5 rounded-xl bg-[#132238] border border-[#E89725]/35 space-y-2.5 w-full sm:w-80">
                                                @csrf
                                                <input type="hidden" name="order_id" value="{{ $order->public_id }}">
                                                <input type="hidden" name="suborder_id" value="{{ $suborder->public_id }}">
                                                <div>
                                                    <label class="block text-[11px] font-medium text-white mb-1">
                                                        {{ $isAr ? 'الإجمالي المقترح (' . number_format((float) $suborder->subtotal, 2) . ' ج.م حالياً)' : 'Proposed Total (Currently ' . number_format((float) $suborder->subtotal, 2) . ' EGP)' }}
                                                    </label>
                                                    <input type="number" step="0.01" min="1" name="proposed_total" required
                                                           placeholder="{{ number_format((float) $suborder->subtotal, 2, '.', '') }}"
                                                           class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white focus:border-[#E89725] focus:ring-[#E89725]">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-slate-300 mb-1">
                                                        {{ $isAr ? 'رسالة اختيارية' : 'Optional note' }}
                                                    </label>
                                                    <input type="text" name="message" placeholder="{{ $isAr ? 'مثال: هل يمكن خصم على إجمالي القطع؟' : 'e.g. Any discount on this order?' }}"
                                                           class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white focus:border-[#E89725] focus:ring-[#E89725]">
                                                </div>
                                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E89725] hover:bg-[#d88919] text-[#091426] text-xs font-bold cursor-pointer transition-colors">
                                                    {{ $isAr ? 'إرسال طلب التعديل' : 'Send Price Request' }}
                                                </button>
                                            </form>
                                        </details>
                                    @endif

                                    @if($suborder->canBeCancelledByCustomer())
                                        <details>
                                            <summary class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                                <span class="material-symbols-outlined text-sm">cancel</span>
                                                <span>{{ __('customer.orders.cancel_shipment') }}</span>
                                            </summary>
                                            <form method="POST" action="{{ route($lp.'customer.orders.suborders.cancel', [$order->public_id, $suborder->public_id]) }}"
                                                  class="od-nested-panel mt-2 p-3.5 rounded-xl bg-[#132238] border border-rose-500/30 space-y-2.5 w-full sm:w-80">
                                                @csrf
                                                <label class="block text-[11px] font-medium text-white">
                                                    {{ $isAr ? 'سبب الإلغاء *' : 'Reason for cancellation *' }}
                                                </label>
                                                <input type="text" name="reason" required minlength="3" placeholder="{{ $isAr ? 'مثال: تغيير العنوان أو الخطأ في الطلب' : 'e.g. Ordered wrong variant' }}"
                                                       class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white focus:border-rose-400 focus:ring-rose-400">
                                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer transition-colors">
                                                    {{ $isAr ? 'تأكيد الإلغاء' : 'Confirm cancellation' }}
                                                </button>
                                            </form>
                                        </details>
                                    @endif

                                    @if($suborder->canRequestReturn() && !$hasOpenRefund)
                                        <details>
                                            <summary class="px-3 py-1.5 rounded-lg bg-[#E89725]/15 hover:bg-[#E89725]/25 text-[#E89725] border border-[#E89725]/40 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                                <span class="material-symbols-outlined text-sm">assignment_return</span>
                                                <span>{{ __('customer.orders.request_return') }}</span>
                                            </summary>
                                            <form method="POST"
                                                  action="{{ route($lp.'customer.orders.suborders.refunds.store', [$order->public_id, $suborder->public_id]) }}"
                                                  enctype="multipart/form-data"
                                                  class="od-nested-panel mt-2 p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2.5 w-full sm:w-[400px]">
                                                @csrf
                                                <h5 class="text-xs font-semibold text-white">{{ $isAr ? 'نموذج طلب الاسترجاع القانوني (١٤ يوماً)' : '14-Day Return / Refund claim' }}</h5>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'سبب الاسترجاع *' : 'Return reason *' }}</label>
                                                    <select name="reason" required class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white">
                                                        <option value="defective">{{ $isAr ? 'عيب صناعة / المنتج لا يعمل' : 'Defective product' }}</option>
                                                        <option value="wrong_item">{{ $isAr ? 'وصل منتج مختلف' : 'Wrong item received' }}</option>
                                                        <option value="not_as_described">{{ $isAr ? 'غير مطابق للمواصفات' : 'Not as described' }}</option>
                                                        <option value="damaged_in_transit">{{ $isAr ? 'تلف أثناء الشحن' : 'Damaged in transit' }}</option>
                                                        <option value="missing_parts">{{ $isAr ? 'نقص في الملحقات' : 'Missing parts' }}</option>
                                                        <option value="other">{{ $isAr ? 'أخرى' : 'Other' }}</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'المبلغ المطلوب (الحد الأقصى ' . number_format((float) $suborder->total_amount, 2) . ')' : 'Requested amount (Max ' . number_format((float) $suborder->total_amount, 2) . ')' }}</label>
                                                    <input type="number" step="0.01" min="1" max="{{ (float) $suborder->total_amount }}" name="amount" value="{{ round((float) $suborder->total_amount, 2) }}"
                                                           class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white tabular-nums">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'شرح المشكلة' : 'Issue details' }}</label>
                                                    <textarea name="description" rows="2" class="w-full rounded-lg bg-[#0a1424] border-[#1e3557] text-xs text-white"></textarea>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'صور إثبات (بحد أقصى ٣ صور)' : 'Photo evidence (up to 3)' }}</label>
                                                    <input type="file" name="evidence[]" multiple accept="image/*" class="text-xs text-[#8B9EB7]">
                                                </div>
                                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E89725] hover:bg-[#d88919] text-[#091426] text-xs font-semibold cursor-pointer transition-colors">
                                                    {{ $isAr ? 'إرسال طلب الاسترجاع' : 'Submit return request' }}
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                </div>

                                @if($suborder->statusHistory->isNotEmpty())
                                    <details class="w-full sm:w-auto">
                                        <summary class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] text-[#8B9EB7] hover:text-white cursor-pointer list-none transition-colors">
                                            <span class="material-symbols-outlined text-sm">history</span>
                                            <span>{{ $isAr ? "السجل ({$suborder->statusHistory->count()})" : "History ({$suborder->statusHistory->count()})" }}</span>
                                        </summary>
                                        <div class="od-nested-panel mt-2 space-y-1.5 w-full sm:w-80">
                                            @foreach($suborder->statusHistory as $event)
                                                <div class="flex items-start justify-between gap-2 text-[11px] bg-[#132238] border border-[#1e3557] rounded-lg px-3 py-1.5">
                                                    <div class="min-w-0">
                                                        <span class="font-semibold text-white">{{ ucfirst(str_replace('_', ' ', $event->to_status)) }}</span>
                                                        @if($event->notes)
                                                            <span class="text-[#8B9EB7] ms-1">— {{ $event->notes }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="font-mono text-[#647a99] shrink-0">{{ $event->created_at?->format('M d, H:i') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </div>
                        </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>

        <!-- Right: Payment Total, Address & Help CTA -->
        <div class="lg:col-span-4 space-y-4">
            <!-- Payment Total Card -->
            <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-5 space-y-4 od-reveal od-card-hover" style="--od-delay: 170ms">
                <div>
                    <p class="text-xs font-medium text-[#cbd5e1]">
                        @if($isCodDue)
                            {{ $isAr ? 'المبلغ عند الاستلام' : 'Cash to pay on delivery' }}
                        @elseif($paymentStatusVal === 'paid')
                            {{ $isAr ? 'تم الدفع' : 'Total paid' }}
                        @else
                            {{ $isAr ? 'إجمالي الطلب' : 'Order total' }}
                        @endif
                    </p>
                    <p class="text-3xl font-extrabold text-[#E89725] font-mono tabular-nums tracking-tight mt-1">
                        {{ number_format((float) $order->total_amount, 2) }} <span class="text-2xl">{{ $currency }}</span>
                    </p>
                </div>

                <div class="space-y-2 pt-3 border-t border-[#1e3557]/80 text-xs">
                    <div class="flex justify-between gap-2 text-[#8B9EB7]">
                        <span>{{ $isAr ? 'المنتجات' : 'Subtotal' }}</span>
                        <span class="font-mono text-[#e2e8f0] tabular-nums">{{ number_format((float) $order->subtotal, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex justify-between gap-2 text-[#8B9EB7]">
                        <span>{{ $isAr ? 'رسوم التوصيل' : 'Delivery fee' }}</span>
                        <span class="font-mono text-[#e2e8f0] tabular-nums">{{ number_format((float) $order->shipping_fee, 2) }} {{ $currency }}</span>
                    </div>
                    @if((float) ($pricingSnapshot['cod_fee'] ?? 0) > 0)
                        <div class="flex justify-between gap-2 text-[#8B9EB7]">
                            <span>{{ $isAr ? 'رسوم الدفع عند الاستلام' : 'COD fee' }}</span>
                            <span class="font-mono text-[#e2e8f0] tabular-nums">{{ number_format((float) $pricingSnapshot['cod_fee'], 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                    @if($subsidyAmount > 0)
                        <div class="flex justify-between gap-2 text-emerald-400">
                            <span>
                                {{ $isAr ? 'دعم شعبياتي' : 'Delivery subsidy' }}
                                @if(!empty($pricingSnapshot['subsidy_percentage']))
                                    ({{ number_format((float) $pricingSnapshot['subsidy_percentage'], 0) }}%)
                                @endif
                            </span>
                            <span class="font-mono tabular-nums">-{{ number_format($subsidyAmount, 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                    @if((float) $order->discount_amount > 0)
                        <div class="flex justify-between gap-2 text-emerald-400">
                            <span>{{ $isAr ? 'الخصم' : 'Discount' }}</span>
                            <span class="font-mono tabular-nums">-{{ number_format((float) $order->discount_amount, 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                    @if($approvedRefundTotal > 0)
                        <div class="flex justify-between gap-2 text-emerald-400 font-medium pt-1 border-t border-[#1e3557]/80">
                            <span>{{ $isAr ? 'المبلغ المسترد المعتمد' : 'Approved Refund' }}</span>
                            <span class="font-mono tabular-nums">-{{ number_format($approvedRefundTotal, 2) }} {{ $currency }}</span>
                        </div>
                        <div class="flex justify-between gap-2 font-bold text-white">
                            <span>{{ $isAr ? 'الصافي بعد الاسترجاع' : 'Net Paid After Refund' }}</span>
                            <span class="font-mono text-emerald-300 tabular-nums">{{ number_format($netAfterRefund, 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                    @if($pendingRefundTotal > 0)
                        <div class="flex justify-between gap-2 text-amber-300 font-medium">
                            <span>{{ $isAr ? 'مطالبة استرجاع قيد المراجعة' : 'Pending Return Claim' }}</span>
                            <span class="font-mono tabular-nums">{{ number_format($pendingRefundTotal, 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Delivering To Card -->
            <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-5 space-y-2 text-xs od-reveal od-card-hover" style="--od-delay: 210ms">
                <h3 class="text-xs font-semibold text-white">{{ $isAr ? 'التوصيل إلى' : 'Delivering to' }}</h3>
                @if(!empty($shippingSnapshot))
                    <div class="space-y-0.5 leading-relaxed">
                        <p class="font-semibold text-white">
                            {{ $shippingSnapshot['recipient_name'] ?? $order->customer?->name }}
                        </p>
                        @if(!empty($shippingSnapshot['phone']))
                            <p class="font-mono text-[#8B9EB7]">{{ $shippingSnapshot['phone'] }}</p>
                        @endif
                        <p class="text-[#8B9EB7]">
                            {{ collect([
                                $shippingSnapshot['location_label'] ?? null,
                                $shippingSnapshot['street_address'] ?? null,
                                $shippingSnapshot['city'] ?? null,
                                $shippingSnapshot['governorate'] ?? null,
                            ])->filter()->unique()->implode(', ') }}
                        </p>
                    </div>
                @else
                    <p class="text-[#8B9EB7]">{{ $isAr ? 'استلام مباشر من فروع المتاجر المحددة.' : 'Direct store counter pickup.' }}</p>
                @endif
                @if($order->customer_notes)
                    <p class="text-slate-300 pt-2 border-t border-[#1e3557]/80">
                        <strong class="text-[#E89725]">{{ $isAr ? 'ملاحظة:' : 'Note:' }}</strong> {{ $order->customer_notes }}
                    </p>
                @endif
            </div>

            <!-- Help CTA -->
            <a href="{{ route($lp.'customer.negotiations.index') }}"
               class="od-reveal od-cta block w-full py-3.5 px-4 rounded-xl bg-[#E89725] hover:bg-[#d88919] text-[#091426] font-bold text-sm text-center shadow-sm"
               style="--od-delay: 250ms">
                {{ $isAr ? 'تحتاج مساعدة في هذا الطلب؟' : 'Get help with this order' }}
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const easing = 'cubic-bezier(0.22, 1, 0.36, 1)';
        document.querySelectorAll('details[data-od-accordion]').forEach(function (details) {
            const summary = details.querySelector(':scope > summary');
            const panel = details.querySelector(':scope > .od-accordion-panel');
            if (!summary || !panel || !panel.animate) return;

            let animation = null;

            summary.addEventListener('click', function (e) {
                e.preventDefault();
                if (animation) animation.cancel();

                const isOpen = details.open;

                if (isOpen && !details.classList.contains('is-closing')) {
                    const startHeight = panel.getBoundingClientRect().height;
                    details.classList.add('is-closing');
                    animation = panel.animate(
                        [
                            { height: startHeight + 'px', opacity: 1 },
                            { height: '0px', opacity: 0 },
                        ],
                        { duration: 240, easing: easing }
                    );
                    animation.onfinish = function () {
                        details.open = false;
                        details.classList.remove('is-closing');
                        animation = null;
                    };
                } else {
                    const startHeight = details.open ? panel.getBoundingClientRect().height : 0;
                    details.classList.remove('is-closing');
                    details.open = true;
                    const endHeight = panel.scrollHeight;
                    animation = panel.animate(
                        [
                            { height: startHeight + 'px', opacity: startHeight > 0 ? 1 : 0 },
                            { height: endHeight + 'px', opacity: 1 },
                        ],
                        { duration: 280, easing: easing }
                    );
                    animation.onfinish = function () {
                        animation = null;
                    };
                }
            });
        });
    });
</script>
@endpush
