@extends('customer.layouts.app')

@section('customer_title', ($order->order_number ?? 'Order') . ' — ' . __('customer.nav.orders'))

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $shippingSnapshot = is_array($order->shipping_address) ? $order->shipping_address : [];
    $allOrderRefunds = $order->suborders->flatMap->refundRequests;
    $refundSummary = $order->refundSummaryBadge();
    $approvedRefundTotal = round((float) $allOrderRefunds->where('status', 'approved')->sum('amount'), 2);
    $pendingRefundTotal = round((float) $allOrderRefunds->whereIn('status', ['pending', 'under_review'])->sum('amount'), 2);
    $netAfterRefund = max(0.0, round((float) $order->total_amount - $approvedRefundTotal, 2));
@endphp

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-[#1e3557]">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1.5">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">{{ __('customer.nav.dashboard') }}</a>
                <span>/</span>
                <a href="{{ route($lp.'customer.orders.index') }}" class="hover:text-white transition-colors">{{ __('customer.nav.orders') }}</a>
                <span>/</span>
                <span class="text-[#E89725] font-mono font-medium">{{ $order->order_number }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl font-semibold text-white font-mono">{{ $order->order_number }}</h1>
                <span class="px-2 py-0.5 rounded text-xs font-medium border {{ $order->statusBadgeClasses() }}">
                    {{ $order->statusLabel() }}
                </span>
                @if($refundSummary)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-semibold border {{ $refundSummary['badge_classes'] }}">
                        <span class="material-symbols-outlined text-sm">{{ $refundSummary['icon'] }}</span>
                        <span>{{ $refundSummary['label'] }}</span>
                        @if(in_array($refundSummary['status'], ['approved', 'pending', 'under_review'], true))
                            <span class="font-mono">· {{ number_format($refundSummary['amount'], 2) }} {{ $order->currency ?? 'EGP' }}</span>
                        @endif
                    </span>
                @endif
            </div>
            <p class="text-xs text-[#5D7290] mt-1">
                {{ $order->created_at?->format('M d, Y · h:i A') }} · {{ $order->paymentMethodLabel() }}
            </p>
        </div>

        <a href="{{ route($lp.'customer.orders.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#0a1424] hover:bg-[#182a45] text-xs font-medium text-white border border-[#1e3557] transition-colors self-start sm:self-auto">
            <span class="material-symbols-outlined text-base rtl-flip">arrow_back</span>
            <span>{{ $isAr ? 'العودة للطلبات' : 'Back to Orders' }}</span>
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-medium flex items-center gap-2">
            <span class="material-symbols-outlined text-emerald-400">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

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
                    ? 'تمت الموافقة على استرجاع مبلغ ' . number_format($refundSummary['amount'], 2) . ' ' . ($order->currency ?? 'EGP')
                    : 'Refund Approved — ' . number_format($refundSummary['amount'], 2) . ' ' . ($order->currency ?? 'EGP'),
                'under_review' => $isAr
                    ? 'طلب الاسترجاع قيد المراجعة الإدارية'
                    : 'Return Claim Under Admin Review',
                'rejected' => $isAr
                    ? 'تم رفض طلب الاسترجاع'
                    : 'Return Claim Rejected',
                default => $isAr
                    ? 'طلب استرجاع قيد الانتظار بمبلغ ' . number_format($refundSummary['amount'], 2) . ' ' . ($order->currency ?? 'EGP')
                    : 'Return Requested — ' . number_format($refundSummary['amount'], 2) . ' ' . ($order->currency ?? 'EGP'),
            };
            $bannerSub = match ($refundSummary['status']) {
                'approved' => $isAr
                    ? 'تم اعتماد الاسترجاع لهذا الطلب. راجع تفاصيل الشحنة أدناه للاطلاع على ملاحظات المتجر أو الإدارة.'
                    : 'A return/refund has been approved on this order. See the shipment details below for merchant or admin notes.',
                'under_review' => $isAr
                    ? 'يقوم فريق الإدارة بمراجعة النزاع وسنوافيك بالقرار النهائي قريباً.'
                    : 'Platform support is reviewing this return claim and will issue a final decision shortly.',
                'rejected' => $isAr
                    ? 'لم تتم الموافقة على طلب الاسترجاع. يمكنك مراجعة سبب الرفض في تفاصيل الشحنة أدناه.'
                    : 'The return claim on this order was not approved. Review the notes in the shipment section below.',
                default => $isAr
                    ? 'تم إرسال طلب الاسترجاع للمتجر وبانتظار مراجعته.'
                    : 'Your return request has been submitted and is awaiting merchant review.',
            };
        @endphp
        <div class="p-4 rounded-xl border flex items-start gap-3 {{ $bannerClasses }}">
            <span class="material-symbols-outlined text-xl shrink-0 mt-0.5">{{ $refundSummary['icon'] }}</span>
            <div class="space-y-0.5 text-xs">
                <p class="font-semibold text-sm text-white">{{ $bannerTitle }}</p>
                <p class="opacity-90">{{ $bannerSub }}</p>
            </div>
        </div>
    @endif

    <!-- Order Financial & Address Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-5 bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-3">
            <h2 class="text-sm font-semibold text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-lg text-[#E89725]">receipt_long</span>
                <span>{{ $isAr ? 'ملخص الفاتورة' : 'Order totals' }}</span>
            </h2>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between text-[#8B9EB7]">
                    <span>{{ $isAr ? 'إجمالي المنتجات' : 'Subtotal' }}</span>
                    <span class="font-mono text-white">{{ number_format((float) $order->subtotal, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                </div>
                @if($order->delivery_distance_km !== null)
                    <div class="flex justify-between text-[#8B9EB7]">
                        <span>{{ $isAr ? 'المسافة التقديرية (خط مستقيم)' : 'Est. Straight-Line Distance' }}</span>
                        <span class="font-mono text-white">{{ number_format((float) $order->delivery_distance_km, 2) }} km</span>
                    </div>
                @endif
                @php
                    $pricingSnapshot = $order->delivery_pricing_snapshot_json ?? [];
                @endphp
                @if($order->delivery_distance_km !== null)
                    <div class="flex justify-between text-[#8B9EB7]">
                        <span>{{ $isAr ? 'مسافة التوصيل' : 'Delivery Distance' }} ({{ number_format((float) ($pricingSnapshot['rate_per_km'] ?? 11), 2) }} EGP/km)</span>
                        <span class="font-mono text-slate-300">{{ number_format((float) $order->delivery_distance_km, 2) }} km</span>
                    </div>
                @endif
                @if((float) ($order->gross_delivery_cost ?? 0) > 0)
                    <div class="flex justify-between text-[#8B9EB7]">
                        <span>{{ $isAr ? 'التكلفة الإجمالية للتوصيل' : 'Gross Delivery Cost' }}</span>
                        <span class="font-mono text-slate-300">{{ number_format((float) $order->gross_delivery_cost, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                @endif
                @if((float) ($order->platform_delivery_subsidy ?? 0) > 0)
                    <div class="flex justify-between text-emerald-400">
                        <span>
                            {{ $isAr ? 'دعم شعبياتي للتوصيل' : 'Shaabyati Delivery Subsidy' }}
                            @if(!empty($pricingSnapshot['subsidy_tier_name_en']) || !empty($pricingSnapshot['subsidy_percentage']))
                                ({{ $isAr ? ($pricingSnapshot['subsidy_tier_name_ar'] ?? $pricingSnapshot['subsidy_tier_name_en'] ?? '') : ($pricingSnapshot['subsidy_tier_name_en'] ?? '') }} · {{ number_format((float) ($pricingSnapshot['subsidy_percentage'] ?? 0), 0) }}%)
                            @endif
                        </span>
                        <span class="font-mono">-{{ number_format((float) $order->platform_delivery_subsidy, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-[#8B9EB7]">
                    <span>{{ $isAr ? 'مساهمة العميل في التوصيل' : 'Total Delivery Fee' }}</span>
                    <span class="font-mono text-white">{{ number_format((float) $order->shipping_fee, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                </div>
                @if((float) $order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-400">
                        <span>{{ $isAr ? 'الخصم' : 'Discount' }}</span>
                        <span class="font-mono">-{{ number_format((float) $order->discount_amount, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                @endif
                <div class="flex justify-between pt-2 border-t border-[#1e3557] text-sm font-bold text-white">
                    <span>{{ $isAr ? 'الإجمالي الكلي' : 'Grand Total' }}</span>
                    <span class="font-mono text-[#E89725]">{{ number_format((float) $order->total_amount, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                </div>
                @if($approvedRefundTotal > 0)
                    <div class="flex justify-between text-emerald-400 font-medium pt-1">
                        <span>{{ $isAr ? 'المبلغ المسترد المعتمد' : 'Approved Refund' }}</span>
                        <span class="font-mono">-{{ number_format($approvedRefundTotal, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-[#1e3557] text-xs font-bold text-white">
                        <span>{{ $isAr ? 'الصافي بعد الاسترجاع' : 'Net Paid After Refund' }}</span>
                        <span class="font-mono text-emerald-300">{{ number_format($netAfterRefund, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                @endif
                @if($pendingRefundTotal > 0)
                    <div class="flex justify-between text-amber-300 font-medium pt-1">
                        <span>{{ $isAr ? 'مطالبة استرجاع قيد المراجعة' : 'Pending Return Claim' }}</span>
                        <span class="font-mono">{{ number_format($pendingRefundTotal, 2) }} {{ $order->currency ?? 'EGP' }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-7 bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-2">
            <h2 class="text-sm font-semibold text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-lg text-[#E89725]">location_on</span>
                <span>{{ $isAr ? 'عنوان التوصيل المسجل بالطلب' : 'Shipping address' }}</span>
            </h2>
            @if(!empty($shippingSnapshot))
                <div class="text-xs text-[#8B9EB7] space-y-1">
                    <p class="text-white font-semibold">
                        {{ $shippingSnapshot['recipient_name'] ?? $order->customer?->name }}
                        @if(!empty($shippingSnapshot['phone']))
                            · <span class="font-mono">{{ $shippingSnapshot['phone'] }}</span>
                        @endif
                    </p>
                    @if(!empty($shippingSnapshot['location_label']) || !empty($shippingSnapshot['governorate']) || !empty($shippingSnapshot['city']))
                        <p>{{ $shippingSnapshot['location_label'] ?? implode(', ', array_filter([$shippingSnapshot['governorate'] ?? null, $shippingSnapshot['city'] ?? null])) }}</p>
                    @endif
                    <p>{{ $shippingSnapshot['street_address'] ?? '' }}</p>
                </div>
            @else
                <p class="text-xs text-[#8B9EB7]">
                    {{ $isAr ? 'استلام مباشر من فروع المتاجر المحددة أدناه.' : 'Direct store counter pickup selected across suborders.' }}
                </p>
            @endif
            @if($order->customer_notes)
                <p class="text-xs text-slate-300 bg-[#0a1424] border border-[#1e3557] rounded-xl px-3 py-2 mt-2">
                    <strong class="text-[#E89725]">{{ $isAr ? 'ملاحظاتك:' : 'Note:' }}</strong> {{ $order->customer_notes }}
                </p>
            @endif
        </div>
    </div>

    <!-- Per-Store Suborder Shipments -->
    @foreach($order->suborders as $suborder)
        @php
            $storeName = $isAr ? ($suborder->store?->name_ar ?? $suborder->store?->name_en ?? 'متجر') : ($suborder->store?->name_en ?? $suborder->store?->name_ar ?? 'Store');
            $marketName = $isAr ? ($suborder->store?->market?->name_ar ?? $suborder->store?->market?->name_en) : ($suborder->store?->market?->name_en ?? $suborder->store?->market?->name_ar);

            $isTerminated = in_array($suborder->status, ['cancelled', 'rejected', 'refunded', 'delivery_failed'], true);
            $stepIndex = match ($suborder->status) {
                'pending' => 0,
                'confirmed' => 1,
                'in_preparation', 'preparing' => 2,
                'ready_for_pickup', 'handed_to_courier', 'out_for_delivery' => 3,
                'delivered', 'completed' => 4,
                default => 0,
            };

            $steps = $suborder->fulfillment_type === 'store_pickup'
                ? [
                    $isAr ? 'طلب جديد' : 'Placed',
                    $isAr ? 'مؤكد' : 'Confirmed',
                    $isAr ? 'تجهيز' : 'Preparing',
                    $isAr ? 'جاهز بالفرع' : 'Ready Pickup',
                    $isAr ? 'تم الاستلام' : 'Picked Up',
                ]
                : [
                    $isAr ? 'طلب جديد' : 'Placed',
                    $isAr ? 'مؤكد' : 'Confirmed',
                    $isAr ? 'تجهيز' : 'Preparing',
                    $isAr ? 'في الطريق' : 'Out for Delivery',
                    $isAr ? 'تم التسليم' : 'Delivered',
                ];

            $hasOpenRefund = $suborder->refundRequests->whereIn('status', ['pending', 'under_review'])->isNotEmpty();
            $primarySuborderRefund = $suborder->refundRequests
                ->sortBy(fn ($r): int => ['under_review' => 1, 'pending' => 2, 'approved' => 3, 'rejected' => 4][$r->status] ?? 99)
                ->first();
        @endphp

        <div class="bg-[#132238] border border-[#1e3557] rounded-xl overflow-hidden">
            <!-- Suborder Header -->
            <div class="bg-[#0a1424] px-6 py-4 border-b border-[#1e3557] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="text-base font-bold text-white">{{ $storeName }}</h3>
                        @if($marketName)
                            <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#182a45] text-[#E89725] border border-[#E89725]/30">
                                {{ $marketName }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-[#8B9EB7] font-mono mt-0.5">
                        {{ $suborder->suborder_number }} ·
                        {{ $suborder->fulfillment_type === 'store_pickup' ? ($isAr ? 'استلام من المتجر' : 'Store Pickup') : ($isAr ? 'توصيل بالمندوب' : 'Courier Delivery') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $suborder->statusBadgeClasses() }}">
                        {{ $isAr ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}
                    </span>
                    @if($primarySuborderRefund)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $primarySuborderRefund->statusBadgeClasses() }}">
                            <span class="material-symbols-outlined text-sm">{{ $primarySuborderRefund->statusIcon() }}</span>
                            <span>{{ $primarySuborderRefund->statusLabel() }}</span>
                        </span>
                    @endif
                    <span class="font-mono font-bold text-sm text-[#E89725]">
                        {{ number_format((float) $suborder->total_amount, 2) }} {{ $order->currency ?? 'EGP' }}
                    </span>
                </div>
            </div>

            <div class="p-6 space-y-6">
                <!-- Return & Refund Claims (Prominent Top Section) -->
                @if($suborder->refundRequests->isNotEmpty())
                    <div class="space-y-2.5">
                        <h4 class="text-xs font-semibold text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-base text-[#E89725]">assignment_return</span>
                            <span>{{ $isAr ? 'طلبات الاسترجاع والنزاعات' : 'Return & refund claims' }}</span>
                        </h4>
                        @foreach($suborder->refundRequests as $refund)
                            @php
                                $refundCardBorder = match ($refund->status) {
                                    'approved' => 'border-emerald-500/40 bg-emerald-500/5',
                                    'under_review' => 'border-sky-500/40 bg-sky-500/5',
                                    'rejected' => 'border-rose-500/40 bg-rose-500/5',
                                    default => 'border-amber-500/40 bg-amber-500/5',
                                };
                            @endphp
                            <div class="p-4 rounded-xl border {{ $refundCardBorder }} space-y-2 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="material-symbols-outlined text-base {{ $refund->status === 'approved' ? 'text-emerald-400' : ($refund->status === 'rejected' ? 'text-rose-400' : ($refund->status === 'under_review' ? 'text-sky-400' : 'text-amber-400')) }}">
                                            {{ $refund->statusIcon() }}
                                        </span>
                                        <span class="font-semibold text-white">{{ $refund->reasonLabel() }}</span>
                                        @if($refund->created_at)
                                            <span class="text-[11px] text-[#8B9EB7] font-mono">· {{ $refund->created_at->format('M d, Y') }}</span>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $refund->statusBadgeClasses() }}">
                                        <span>{{ $refund->statusLabel() }}</span>
                                        <span class="font-mono">· {{ number_format((float) $refund->amount, 2) }} {{ $order->currency ?? 'EGP' }}</span>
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
                <!-- Handover OTP & Store Pickup Code Alerts -->
                @php $handoverOtp = $suborder->revealCustomerHandoverOtp(); @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if(!empty($handoverOtp) && !$isTerminated)
                        <div class="p-4 rounded-xl bg-[#E89725]/10 border border-[#E89725]/40 flex items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-medium text-[#E89725] block">
                                    {{ __('customer.orders.delivery_otp') }}
                                </span>
                                <p class="text-xs text-slate-300 mt-0.5">
                                    {{ $isAr ? 'أعط هذا الرمز للمندوب أو المتجر عند استلام الطرد فقط' : 'Share this 6-digit code only when receiving your items' }}
                                </p>
                            </div>
                            <div class="px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#E89725] font-mono text-lg font-extrabold tracking-widest text-[#E89725]">
                                {{ $handoverOtp }}
                            </div>
                        </div>
                    @endif

                    @if($suborder->fulfillment_type === 'store_pickup' && !empty($suborder->pickup_code) && !$isTerminated)
                        <div class="p-4 rounded-xl bg-sky-500/10 border border-sky-500/30 flex items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-medium text-sky-400 block">
                                    {{ __('customer.orders.pickup_code') }}
                                </span>
                                <p class="text-xs text-slate-300 mt-0.5">
                                    {{ $isAr ? 'قدّم هذا الكود لصاحب المتجر عند التوجه للاستلام' : 'Present this reference code at the merchant store counter' }}
                                </p>
                            </div>
                            <div class="px-3.5 py-2 rounded-xl bg-[#0a1424] border border-sky-400/50 font-mono text-base font-extrabold text-sky-300">
                                {{ $suborder->pickup_code }}
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Real Status Pipeline -->
                @if($isTerminated)
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 flex items-center gap-2">
                        <span class="material-symbols-outlined text-rose-400">cancel</span>
                        <span>
                            {{ $isAr ? 'تم إغلاق هذه الشحنة بحالة:' : 'Shipment ended with status:' }}
                            <strong class="text-white ms-1">{{ $isAr ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}</strong>
                            @if($suborder->cancellation_reason)
                                — {{ $suborder->cancellation_reason }}
                            @endif
                        </span>
                    </div>
                @else
                    <div class="grid grid-cols-5 gap-2">
                        @foreach($steps as $idx => $stepLabel)
                            <div class="space-y-1.5">
                                <div class="h-2 rounded-full {{ $idx <= $stepIndex ? 'bg-[#E89725]' : 'bg-[#0a1424] border border-[#1e3557]' }}"></div>
                                <p class="text-[11px] text-center {{ $idx <= $stepIndex ? 'text-white font-medium' : 'text-[#5D7290]' }}">
                                    {{ $stepLabel }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Shipping Estimate Meta -->
                @if($suborder->deliveryPriceEstimate || (float) $suborder->shipping_fee > 0)
                    <div class="flex flex-wrap items-center gap-4 text-xs text-[#8B9EB7] bg-[#0a1424] px-4 py-2.5 rounded-xl border border-[#1e3557]">
                        <span>
                            {{ $isAr ? 'رسوم توصيل الشحنة:' : 'Shipment Delivery Fee:' }}
                            <strong class="text-white font-mono ms-1">{{ number_format((float) $suborder->shipping_fee, 2) }} {{ $order->currency ?? 'EGP' }}</strong>
                        </span>
                        @if($suborder->deliveryPriceEstimate?->distance_km)
                            <span>·</span>
                            <span>{{ number_format((float) $suborder->deliveryPriceEstimate->distance_km, 1) }} km</span>
                        @endif
                    </div>
                @endif

                <!-- Itemized OrderItems Table & Verified Review Triggers -->
                <div class="overflow-x-auto rounded-xl border border-[#1e3557]">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-[#0a1424] text-[#5D7290]">
                            <tr>
                                <th class="px-4 py-2.5 text-start font-medium">{{ $isAr ? 'المنتج' : 'Item' }}</th>
                                <th class="px-4 py-2.5 text-center font-medium">{{ $isAr ? 'الكمية' : 'Qty' }}</th>
                                <th class="px-4 py-2.5 text-end font-medium">{{ $isAr ? 'سعر الوحدة' : 'Unit price' }}</th>
                                <th class="px-4 py-2.5 text-end font-medium">{{ $isAr ? 'الإجمالي' : 'Total' }}</th>
                                @if($suborder->isDelivered())
                                    <th class="px-4 py-2.5 text-end font-medium">{{ $isAr ? 'التقييم' : 'Review' }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1e3557]">
                            @foreach($suborder->items as $item)
                                @php
                                    $itemName = $isAr ? ($item->product_name_ar ?: $item->product_name_en) : ($item->product_name_en ?: $item->product_name_ar);
                                    $alreadyReviewed = in_array($item->id, $reviewedItemIds ?? [], true);
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-white font-medium">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span>{{ $itemName }}</span>
                                            @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#0a1424] border border-[#1e3557] text-[11px] text-gray-300">
                                                    @if(!empty($item->selected_color['hex']))
                                                        <span class="w-2.5 h-2.5 rounded-full border border-black/20" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                                    @endif
                                                    <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                                </span>
                                            @endif
                                        </div>
                                        @if($item->listing?->variant?->variant_name)
                                            <span class="block text-[11px] text-[#8B9EB7]">{{ $item->listing->variant->variant_name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono text-white">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-[#8B9EB7]">{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="px-4 py-3 text-end font-mono font-bold text-white">{{ number_format((float) $item->total_price, 2) }}</td>
                                    @if($suborder->isDelivered())
                                        <td class="px-4 py-3 text-end">
                                            @if($alreadyReviewed)
                                                <a href="{{ route($lp.'customer.reviews.index') }}" class="text-emerald-400 font-bold hover:underline">
                                                    {{ $isAr ? 'تم التقييم ✓' : 'Reviewed ✓' }}
                                                </a>
                                            @else
                                                <details class="inline-block text-start">
                                                    <summary class="px-3 py-1 rounded-lg bg-[#E89725]/15 text-[#E89725] border border-[#E89725]/30 font-bold cursor-pointer list-none">
                                                        {{ __('customer.orders.write_review') }}
                                                    </summary>
                                                    <form method="POST" action="{{ route($lp.'customer.reviews.store') }}" class="mt-2 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-2 w-64">
                                                        @csrf
                                                        <input type="hidden" name="order_item_id" value="{{ $item->id }}">
                                                        <select name="rating" required class="w-full rounded-lg bg-[#132238] border-[#1e3557] text-xs text-white">
                                                            <option value="5">5 ★ — {{ $isAr ? 'ممتاز' : 'Excellent' }}</option>
                                                            <option value="4">4 ★ — {{ $isAr ? 'جيد جداً' : 'Very Good' }}</option>
                                                            <option value="3">3 ★ — {{ $isAr ? 'جيد' : 'Good' }}</option>
                                                            <option value="2">2 ★ — {{ $isAr ? 'مقبول' : 'Fair' }}</option>
                                                            <option value="1">1 ★ — {{ $isAr ? 'سيء' : 'Poor' }}</option>
                                                        </select>
                                                        <input type="text" name="title" placeholder="{{ $isAr ? 'عنوان مختصر (اختياري)' : 'Short headline' }}" class="w-full rounded-lg bg-[#132238] border-[#1e3557] text-xs text-white">
                                                        <textarea name="comment" rows="2" placeholder="{{ $isAr ? 'رأيك في المنتج...' : 'Share your experience...' }}" class="w-full rounded-lg bg-[#132238] border-[#1e3557] text-xs text-white"></textarea>
                                                        <button type="submit" class="w-full py-1.5 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold text-xs cursor-pointer">
                                                            {{ __('customer.reviews.submit_btn') }}
                                                        </button>
                                                    </form>
                                                </details>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Suborder Status History Timeline -->
                @if($suborder->statusHistory->isNotEmpty())
                    <div class="space-y-2">
                        <h4 class="text-[11px] font-medium text-[#5D7290]">
                            {{ $isAr ? 'سجل التحديثات الزمني' : 'Status history' }}
                        </h4>
                        <div class="space-y-2">
                            @foreach($suborder->statusHistory as $event)
                                <div class="flex items-start justify-between gap-3 text-xs bg-[#0a1424] border border-[#1e3557] rounded-xl px-4 py-2.5">
                                    <div>
                                        <span class="font-bold text-white">{{ ucfirst(str_replace('_', ' ', $event->to_status)) }}</span>
                                        @if($event->notes)
                                            <span class="text-[#8B9EB7] ms-2">— {{ $event->notes }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-mono text-[#8B9EB7] shrink-0">
                                        {{ $event->created_at?->format('M d, H:i') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Customer Actions: Pending Negotiate/Cancel & Delivered 14-Day Return -->
                <div class="flex flex-wrap items-start gap-3 pt-2 border-t border-[#1e3557]">
                    @if($suborder->status === 'pending')
                        <details class="group">
                            <summary class="px-3.5 py-2 rounded-xl bg-[#fea619]/15 hover:bg-[#fea619]/25 text-[#fea619] border border-[#fea619]/40 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                <span class="material-symbols-outlined text-base">forum</span>
                                <span>{{ $isAr ? 'تفاوض على السعر / راسل المتجر' : 'Negotiate Price / Ask Store' }}</span>
                            </summary>
                            <form method="POST" action="{{ route($lp.'customer.negotiations.store') }}"
                                  class="mt-3 p-4 rounded-xl bg-[#0a1424] border border-[#fea619]/35 space-y-3 w-full sm:w-96">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->public_id }}">
                                <input type="hidden" name="suborder_id" value="{{ $suborder->public_id }}">
                                <div>
                                    <label class="block text-xs font-medium text-white mb-1">
                                        {{ $isAr ? 'الإجمالي المقترح للمنتجات (' . number_format((float) $suborder->subtotal, 2) . ' ج.م حالياً)' : 'Proposed Combined Total (Currently ' . number_format((float) $suborder->subtotal, 2) . ' EGP)' }}
                                    </label>
                                    <input type="number" step="0.01" min="1" name="proposed_total" required
                                           placeholder="{{ number_format((float) $suborder->subtotal, 2, '.', '') }}"
                                           class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white focus:border-[#fea619] focus:ring-[#fea619]">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">
                                        {{ $isAr ? 'رسالة اختيارية للمتجر' : 'Optional note to store' }}
                                    </label>
                                    <input type="text" name="message" placeholder="{{ $isAr ? 'مثال: هل يمكن خصم على إجمالي القطع؟' : 'e.g. Can we adjust the total for these items?' }}"
                                           class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white focus:border-[#fea619] focus:ring-[#fea619]">
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold cursor-pointer transition-colors">
                                    {{ $isAr ? 'إرسال طلب التعديل' : 'Send Price Request' }}
                                </button>
                            </form>
                        </details>
                    @endif

                    @if($suborder->canBeCancelledByCustomer())
                        <details class="group">
                            <summary class="px-3.5 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                <span class="material-symbols-outlined text-base">cancel</span>
                                <span>{{ __('customer.orders.cancel_shipment') }}</span>
                            </summary>
                            <form method="POST" action="{{ route($lp.'customer.orders.suborders.cancel', [$order->public_id, $suborder->public_id]) }}"
                                  class="mt-3 p-4 rounded-xl bg-[#0a1424] border border-rose-500/30 space-y-3 w-full sm:w-96">
                                @csrf
                                <label class="block text-xs font-medium text-white">
                                    {{ $isAr ? 'سبب إلغاء الشحنة *' : 'Reason for cancellation *' }}
                                </label>
                                <input type="text" name="reason" required minlength="3" placeholder="{{ $isAr ? 'مثال: تغيير العنوان أو الخطأ في الطلب' : 'e.g. Ordered wrong variant or changed mind' }}"
                                       class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white focus:border-rose-400 focus:ring-rose-400">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer transition-colors">
                                    {{ $isAr ? 'تأكيد الإلغاء وإعادة المخزون' : 'Confirm shipment cancellation' }}
                                </button>
                            </form>
                        </details>
                    @endif

                    @if($suborder->canRequestReturn() && !$hasOpenRefund)
                        <details class="group">
                            <summary class="px-3.5 py-2 rounded-xl bg-[#E89725]/15 hover:bg-[#E89725]/25 text-[#E89725] border border-[#E89725]/40 text-xs font-semibold cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors">
                                <span class="material-symbols-outlined text-base">assignment_return</span>
                                <span>{{ __('customer.orders.request_return') }}</span>
                            </summary>
                            <form method="POST"
                                  action="{{ route($lp.'customer.orders.suborders.refunds.store', [$order->public_id, $suborder->public_id]) }}"
                                  enctype="multipart/form-data"
                                  class="mt-3 p-5 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-3 w-full sm:w-[440px]">
                                @csrf
                                <h5 class="text-xs font-semibold text-white">{{ $isAr ? 'نموذج طلب الاسترجاع القانوني (١٤ يوماً)' : '14-Day Return / Refund claim' }}</h5>
                                <div>
                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'سبب الاسترجاع *' : 'Return reason *' }}</label>
                                    <select name="reason" required class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white">
                                        <option value="defective">{{ $isAr ? 'عيب صناعة / المنتج لا يعمل' : 'Defective product' }}</option>
                                        <option value="wrong_item">{{ $isAr ? 'وصل منتج مختلف' : 'Wrong item received' }}</option>
                                        <option value="not_as_described">{{ $isAr ? 'غير مطابق للمواصفات' : 'Not as described' }}</option>
                                        <option value="damaged_in_transit">{{ $isAr ? 'تلف أثناء الشحن' : 'Damaged in transit' }}</option>
                                        <option value="missing_parts">{{ $isAr ? 'نقص في الملحقات' : 'Missing parts' }}</option>
                                        <option value="other">{{ $isAr ? 'أخرى' : 'Other' }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'المبلغ المطلوب (الحد الأقصى ' . number_format((float) $suborder->total_amount, 2) . ')' : 'Requested refund amount (Max ' . number_format((float) $suborder->total_amount, 2) . ')' }}</label>
                                    <input type="number" step="0.01" min="1" max="{{ (float) $suborder->total_amount }}" name="amount" value="{{ round((float) $suborder->total_amount, 2) }}"
                                           class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white tabular-nums">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'شرح المشكلة' : 'Issue details' }}</label>
                                    <textarea name="description" rows="2" class="w-full rounded-xl bg-[#132238] border-[#1e3557] text-xs text-white"></textarea>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-[#8B9EB7] mb-1">{{ $isAr ? 'صور إثبات (اختياري، بحد أقصى ٣ صور)' : 'Photo evidence (Optional, up to 3 images)' }}</label>
                                    <input type="file" name="evidence[]" multiple accept="image/*" class="text-xs text-[#8B9EB7]">
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-[#0E1B2E] text-xs font-semibold cursor-pointer transition-colors">
                                    {{ $isAr ? 'إرسال طلب الاسترجاع' : 'Submit return request' }}
                                </button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
