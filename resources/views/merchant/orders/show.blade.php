@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تفاصيل ومعالجة الطلب' : 'Order Fulfillment')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $payment = $suborder->order?->payment_method ?? 'cash_on_delivery';
@endphp

<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'merchant.orders.index') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الطلبات' : 'Orders' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium font-mono text-[#E89725]">{{ $suborder->suborder_number }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'تفاصيل الطلب' : 'Order Details' }}
                <span class="text-sm font-mono text-[#E89725]">#{{ $suborder->suborder_number }}</span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs px-3.5 py-1 rounded-full font-bold border {{ $suborder->statusBadgeClasses() }}">
                {{ app()->getLocale() === 'ar' ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}
            </span>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- LIFECYCLE PROGRESS PIPELINE -->
    @php
        $statuses = ['pending', 'confirmed', 'in_preparation', 'out_for_delivery', 'delivered'];
        $currentIdx = array_search($suborder->status, $statuses);
        if ($currentIdx === false && in_array($suborder->status, ['completed'])) $currentIdx = 4;
        if ($currentIdx === false && in_array($suborder->status, ['ready_for_pickup', 'handed_to_courier'])) $currentIdx = 3;
    @endphp

    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h3 class="text-xs font-bold text-[#8B9EB7] uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'مراحل الطلب' : 'Order Progress' }}</h3>
        
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 0 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 0 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">1</span>
                <span>{{ app()->getLocale() === 'ar' ? 'طلب جديد' : 'Pending' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 1 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 1 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">2</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تم التأكيد' : 'Confirmed' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 2 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 2 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">3</span>
                <span>{{ app()->getLocale() === 'ar' ? 'جاري التجهيز' : 'Preparing' }}</span>
            </div>

            @php
                $step4Done = $currentIdx !== false && $currentIdx >= 4;
                $step4Active = $currentIdx === 3;
            @endphp
            <div class="p-3 rounded-xl border {{ $step4Done ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : ($step4Active ? 'bg-amber-500/10 border-amber-500/40 text-amber-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]') }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $step4Done ? 'bg-emerald-500 text-[#0E1B2E]' : ($step4Active ? 'bg-amber-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]') }} font-bold text-[10px] flex items-center justify-center">4</span>
                <span>{{ app()->getLocale() === 'ar' ? 'خرج للتوصيل' : 'Out for Delivery' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 4 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2 col-span-2 sm:col-span-1">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 4 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">5</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تم التسليم' : 'Delivered' }}</span>
            </div>
        </div>

        @if(in_array($suborder->status, ['pending', 'confirmed', 'in_preparation', 'preparing'], true))
        <!-- Action Buttons for Status Progression -->
        <div class="pt-3 border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'الخطوة التالية:' : 'Next Step:' }}
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if($suborder->status === 'pending')
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="status" value="confirmed">
                        @if($suborder->fulfillment_type === 'courier_delivery')
                            <select name="weight_range" required
                                    class="px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white focus:border-[#E89725] outline-none">
                                <option value="">{{ app()->getLocale() === 'ar' ? 'اختر نطاق وزن الشحنة...' : 'Select Parcel Weight Bracket...' }}</option>
                                @foreach(\App\Modules\Orders\Enums\WeightRange::cases() as $range)
                                    <option value="{{ $range->value }}">{{ $range->label() }}</option>
                                @endforeach
                            </select>
                        @endif
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            ✓ {{ app()->getLocale() === 'ar' ? 'تأكيد وقبول الطلب' : 'Confirm Order' }}
                        </button>
                    </form>
                @elseif($suborder->status === 'confirmed')
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}">
                        @csrf
                        <input type="hidden" name="status" value="in_preparation">
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            ⚙ {{ app()->getLocale() === 'ar' ? 'بدء التجهيز والتغليف' : 'Start Preparation' }}
                        </button>
                    </form>
                @elseif(in_array($suborder->status, ['in_preparation', 'preparing'], true))
                    @php
                        $nextDispatchStatus = $suborder->fulfillment_type === 'store_pickup' ? 'ready_for_pickup' : 'out_for_delivery';
                        $nextDispatchLabel = $suborder->fulfillment_type === 'store_pickup'
                            ? (app()->getLocale() === 'ar' ? 'جاهز للاستلام بالفرع' : 'Mark Ready for Pickup')
                            : (app()->getLocale() === 'ar' ? 'إرسال مع المندوب' : 'Dispatch for Delivery');
                    @endphp
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $nextDispatchStatus }}">
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            {{ $nextDispatchLabel }}
                        </button>
                    </form>
                @endif

                @if(in_array($suborder->status, ['pending', 'confirmed', 'in_preparation', 'preparing'], true))
                    <details class="inline-block">
                        <summary class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-500/15 hover:bg-rose-500/25 text-rose-400 border border-rose-500/30 cursor-pointer list-none">
                            {{ app()->getLocale() === 'ar' ? 'إلغاء الشحنة' : 'Cancel Shipment' }}
                        </summary>
                        <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}" class="mt-2 p-3 rounded-xl bg-[#0E1B2E] border border-rose-500/30 flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="status" value="cancelled">
                            <input type="text" name="notes" required minlength="3" placeholder="{{ app()->getLocale() === 'ar' ? 'سبب الإلغاء...' : 'Cancellation reason...' }}"
                                   class="px-3 py-1.5 rounded-lg bg-[#132238] border border-[#1e3557] text-white text-xs outline-none">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                                {{ app()->getLocale() === 'ar' ? 'تأكيد' : 'Confirm' }}
                            </button>
                        </form>
                    </details>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- ASSIGNED DRIVER & HANDOFF VERIFICATION CODE (Courier Delivery Only) -->
    @if($suborder->fulfillment_type === 'courier_delivery' && isset($driverAssignment) && $driverAssignment && $driverAssignment->driver && in_array($driverAssignment->status, ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination', 'delivered'], true))
        @php
            $assignedDriver = $driverAssignment->driver;
            $isAr = app()->getLocale() === 'ar';
            $handoffVerified = ! empty($driverStop?->pickup_code_verified_at ?? $driverAssignment->pickup_code_verified_at ?? null);
        @endphp
        <div class="p-6 rounded-2xl bg-[#132238] border-2 {{ $handoffVerified ? 'border-emerald-500/40' : 'border-amber-500/50' }} shadow-lg">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold {{ $handoffVerified ? 'text-emerald-400' : 'text-amber-400' }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>{{ $isAr ? 'رمز تسليم الشحنة للمندوب' : 'Courier Pickup Handoff Code' }}</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $handoffVerified ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-400 border-amber-500/30' }}">
                            {{ $handoffVerified ? ($isAr ? 'تم التحقق والتسليم' : 'Verified') : ($isAr ? 'بانتظار التسليم' : 'Awaiting Pickup') }}
                        </span>
                    </div>

                    <div class="text-xs text-[#CBD7E8] flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span>
                            {{ $isAr ? 'المندوب:' : 'Courier:' }}
                            <strong class="text-white">{{ $isAr ? ($assignedDriver->name_ar ?: $assignedDriver->name_en) : ($assignedDriver->name_en ?: $assignedDriver->name_ar) }}</strong>
                        </span>
                        @if($assignedDriver->phone)
                            <a href="tel:{{ $assignedDriver->phone }}" dir="ltr" class="font-mono text-[#E89725] hover:underline">{{ $assignedDriver->phone }}</a>
                        @endif
                        @if($assignedDriver->activeVehicle?->plate_number)
                            <span class="text-[#8B9EB7]">
                                {{ $isAr ? 'اللوحة:' : 'Plate:' }}
                                <strong class="text-white font-mono">{{ $assignedDriver->activeVehicle->plate_number }}</strong>
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-[#8B9EB7]">
                        {{ $handoffVerified
                            ? ($isAr ? 'تم التحقق من الرمز وتسليم الشحنة للمندوب بنجاح.' : 'This handoff code has been verified and the parcel was collected by the courier.')
                            : ($isAr ? 'أعطِ هذا الرمز المكوّن من 6 أرقام للمندوب عند استلام الشحنة من المتجر.' : 'Share this 6-digit code with the courier when handing over the parcel.') }}
                    </p>
                </div>

                @if(! empty($pickupHandoffCode))
                    <div class="flex items-center gap-3 bg-[#0E1B2E] border border-[#1e3557] rounded-2xl px-5 py-3.5 shrink-0">
                        <div class="text-center">
                            <div class="text-[10px] uppercase tracking-wider text-[#8B9EB7] mb-0.5">{{ $isAr ? 'رمز الاستلام' : 'Handoff Code' }}</div>
                            <div id="handoff-code-value" dir="ltr" class="font-mono text-2xl sm:text-3xl font-extrabold tracking-[0.28em] {{ $handoffVerified ? 'text-emerald-400' : 'text-[#E89725]' }}">
                                {{ $pickupHandoffCode }}
                            </div>
                        </div>
                        <button type="button"
                                onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $pickupHandoffCode }}'); this.textContent='{{ $isAr ? 'تم النسخ' : 'Copied' }}'; setTimeout(() => this.textContent='{{ $isAr ? 'نسخ' : 'Copy' }}', 1500)"
                                class="px-3 py-1.5 rounded-lg bg-[#182a45] hover:bg-[#203454] border border-[#27446e] text-xs font-semibold text-white transition">
                            {{ $isAr ? 'نسخ' : 'Copy' }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- DELIVERY CONFIRMATION CARD (Store Pickup Only) -->
    @if($suborder->fulfillment_type === 'store_pickup' && $suborder->status === 'ready_for_pickup' && empty($suborder->delivery_otp_verified_at))
        <div class="p-6 rounded-2xl bg-amber-500/10 border-2 border-amber-500/50 space-y-4 shadow-lg">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-amber-400 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'تأكيد التسليم' : 'Confirm Delivery' }}</span>
                    </h3>
                    <p class="text-xs text-[#8B9EB7] mt-1 leading-relaxed">
                        {{ app()->getLocale() === 'ar' ? 'أدخل رمز التسليم المكوّن من 6 أرقام الذي يقدمه العميل عند الاستلام لتأكيد إتمام الطلب.' : 'Enter the 6-digit delivery code from the customer at handover to mark this order as delivered.' }}
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route($lp.'merchant.orders.verify_delivery_otp', $suborder) }}" class="flex flex-col sm:flex-row items-center gap-3 pt-2">
                @csrf
                <input type="text" name="delivery_otp" maxlength="6" pattern="[0-9]{6}" required
                       placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: 123456' : 'e.g. 123456' }}"
                       class="w-full sm:w-64 px-4 py-2.5 rounded-xl bg-[#0E1B2E] border-2 border-amber-500/60 text-white font-mono text-center text-lg tracking-widest font-bold focus:border-[#E89725] outline-none">
                
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-md">
                    {{ app()->getLocale() === 'ar' ? 'تأكيد التسليم' : 'Confirm Delivery' }}
                </button>
            </form>
        </div>
    @elseif($suborder->delivery_otp_verified_at)
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'تم تأكيد التسليم بتاريخ' : 'Delivery confirmed on' }} {{ $suborder->delivery_otp_verified_at->format('Y-m-d H:i') }}</span>
            </div>
            <span class="font-bold text-[11px] bg-emerald-500/20 px-2.5 py-0.5 rounded-full">{{ app()->getLocale() === 'ar' ? 'مؤكد' : 'Verified' }}</span>
        </div>
    @endif

    <!-- DISPUTES & REFUND CLAIMS -->
    @if($suborder->refundRequests->isNotEmpty())
        <div class="p-6 rounded-2xl bg-rose-500/10 border border-rose-500/30 space-y-4">
            <h3 class="text-sm font-bold text-rose-400 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'طلب استرجاع / نزاع مقدم من العميل' : 'Customer Dispute & Refund Request' }}</span>
            </h3>

            @foreach($suborder->refundRequests as $refund)
                <div class="p-4 rounded-xl bg-[#0E1B2E] border border-rose-500/30 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white">{{ app()->getLocale() === 'ar' ? 'سبب النزاع:' : 'Reason:' }} {{ $refund->reason }}</span>
                        <span class="font-bold text-[#E89725]">{{ number_format($refund->amount, 2) }} EGP</span>
                    </div>
                    @if($refund->description)
                        <p class="text-[#8B9EB7] leading-relaxed">{{ $refund->description }}</p>
                    @endif

                    @if(!empty($refund->evidence_media))
                        <div class="space-y-1.5">
                            <span class="text-[11px] text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'صور إثبات العميل:' : 'Customer Evidence:' }}</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach($refund->evidence_media as $mediaKey)
                                    @php $evUrl = \App\Services\ProductImageResolver::resolve($mediaKey); @endphp
                                    <a href="{{ $evUrl }}" target="_blank" rel="noopener" class="block w-16 h-16 rounded-lg overflow-hidden border border-[#1e3557] hover:border-[#E89725]">
                                        <img src="{{ $evUrl }}" alt="Evidence" class="w-full h-full object-cover">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($refund->merchant_response === 'pending' && in_array($refund->status, ['pending', 'under_review'], true))
                        <form method="POST" action="{{ route($lp.'merchant.orders.respond_dispute', $refund) }}" enctype="multipart/form-data" class="pt-3 border-t border-[#1e3557] space-y-3">
                            @csrf
                            <input type="text" name="notes" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظات الرد أو سبب الاعتراض...' : 'Response notes or contest evidence...' }}"
                                   class="w-full px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white text-xs outline-none">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-4">
                                    <label class="text-[11px] text-[#8B9EB7] flex items-center gap-2">
                                        <span>{{ app()->getLocale() === 'ar' ? 'إرفاق صور (اختياري):' : 'Counter-evidence (optional):' }}</span>
                                        <input type="file" name="merchant_evidence[]" multiple accept="image/*" class="text-[11px] text-[#8B9EB7]">
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-300 cursor-pointer">
                                        <input type="checkbox" name="restock_items" value="1" class="rounded bg-[#132238] border-[#1e3557] text-[#E89725]">
                                        <span>{{ app()->getLocale() === 'ar' ? 'إرجاع الكمية للمخزون عند القبول' : 'Restock returned items if accepted' }}</span>
                                    </label>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" name="response" value="accepted" class="px-4 py-2 rounded-xl font-bold bg-emerald-500 hover:bg-emerald-600 text-white transition">
                                        {{ app()->getLocale() === 'ar' ? 'قبول المرتجع' : 'Accept Refund' }}
                                    </button>
                                    <button type="submit" name="response" value="contested" class="px-4 py-2 rounded-xl font-bold bg-rose-500 hover:bg-rose-600 text-white transition">
                                        {{ app()->getLocale() === 'ar' ? 'الاعتراض والتحكيم' : 'Contest Claim' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="pt-2 border-t border-[#1e3557] text-[11px] text-[#8B9EB7] space-y-1">
                            <div>{{ app()->getLocale() === 'ar' ? 'حالة النزاع:' : 'Dispute Status:' }} <strong class="text-white">{{ $refund->status }}</strong> ({{ $refund->merchant_response }})</div>
                            @if($refund->merchant_notes)
                                <div>{{ app()->getLocale() === 'ar' ? 'رد المتجر:' : 'Merchant Note:' }} <span class="text-white">{{ $refund->merchant_notes }}</span></div>
                            @endif
                            @if($refund->admin_notes)
                                <div>{{ app()->getLocale() === 'ar' ? 'قرار الإدارة:' : 'Admin Decision:' }} <span class="text-emerald-400">{{ $refund->admin_notes }}</span></div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <!-- Items in this Suborder -->
    @if($suborder->negotiations->isNotEmpty())
        @php
            $isAr = app()->getLocale() === 'ar';
            $activeNeg = $suborder->negotiations->first();
        @endphp
        <div id="negotiation-live-root" class="p-6 rounded-2xl bg-[#132238] border border-[#E89725]/40 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#1e3557]">
                <div>
                    <h3 class="text-sm font-bold text-[#E89725]">
                        {{ $isAr ? 'طلب تعديل السعر والمحادثة مع العميل' : 'Customer Price Adjustment Request & Chat' }}
                    </h3>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ $isAr ? 'حالة التفاوض:' : 'Status:' }}
                        <strong class="text-white">{{ $activeNeg->status->label($isAr ? 'ar' : 'en') }}</strong>
                        @if($activeNeg->original_unit_price)
                            &bull; {{ $isAr ? 'الأصلي:' : 'Original:' }} <span class="font-mono">{{ number_format((float) $activeNeg->original_unit_price, 2) }} EGP</span>
                        @endif
                        @if($activeNeg->proposed_unit_price)
                            &bull; {{ $isAr ? 'المقترح:' : 'Proposed:' }} <span class="font-mono text-[#E89725]">{{ number_format((float) $activeNeg->proposed_unit_price, 2) }} EGP</span>
                        @endif
                        @if($activeNeg->accepted_unit_price)
                            &bull; {{ $isAr ? 'المعتمد:' : 'Agreed:' }} <span class="font-mono text-emerald-400">{{ number_format((float) $activeNeg->accepted_unit_price, 2) }} EGP</span>
                        @endif
                    </p>
                </div>

                @if($activeNeg->status->isOpen() && $suborder->status === 'pending' && $activeNeg->last_offer_by === 'customer')
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route($lp.'merchant.orders.negotiations.accept', [$suborder, $activeNeg]) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                ✓ {{ $isAr ? 'قبول السعر المطلوب' : 'Accept Requested Total' }} ({{ number_format((float) $activeNeg->proposed_unit_price, 2) }} EGP)
                            </button>
                        </form>
                        <form method="POST" action="{{ route($lp.'merchant.orders.negotiations.reject', [$suborder, $activeNeg]) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 text-xs font-bold cursor-pointer">
                                {{ $isAr ? 'رفض' : 'Decline' }}
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            @php
                $effRate = (float) ($commissionRate ?? 10.0);
                $origSub = (float) ($activeNeg->original_unit_price ?? $suborder->subtotal);
                $origComm = round($origSub * ($effRate / 100), 2);
                $origNet = round($origSub - $origComm, 2);
                $targetTotal = $activeNeg->accepted_unit_price ?? $activeNeg->proposed_unit_price;
                $targetFloat = $targetTotal !== null ? (float) $targetTotal : null;
                $targetComm = $targetFloat !== null ? round($targetFloat * ($effRate / 100), 2) : null;
                $targetNet = $targetFloat !== null ? round($targetFloat - $targetComm, 2) : null;
                $costBasis = isset($totalCostBasis) && $totalCostBasis !== null ? (float) $totalCostBasis : null;
                $origProfit = $costBasis !== null ? round($origNet - $costBasis, 2) : null;
                $targetProfit = ($costBasis !== null && $targetNet !== null) ? round($targetNet - $costBasis, 2) : null;
            @endphp

            <div class="p-3.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="space-y-1">
                    <div class="text-[11px] font-bold text-[#8B9EB7]">
                        {{ $isAr ? 'الوضع الأصلي (عمولة المنصة ' . number_format($effRate, 2) . '%)' : 'Original Breakdown (' . number_format($effRate, 2) . '% Platform Commission)' }}
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>{{ $isAr ? 'الإجمالي الأصلي:' : 'Original Subtotal:' }}</span>
                        <span class="font-mono">{{ number_format($origSub, 2) }} EGP</span>
                    </div>
                    <div class="flex justify-between text-rose-300">
                        <span>{{ $isAr ? 'عمولة المنصة:' : 'Platform Commission:' }}</span>
                        <span class="font-mono">-{{ number_format($origComm, 2) }} EGP</span>
                    </div>
                    <div class="flex justify-between text-white font-bold">
                        <span>{{ $isAr ? 'صافي مستحق المتجر:' : 'Net Payout:' }}</span>
                        <span class="font-mono">{{ number_format($origNet, 2) }} EGP</span>
                    </div>
                    @if($origProfit !== null)
                        <div class="flex justify-between {{ $origProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} font-bold">
                            <span>{{ $isAr ? 'صافي الربح (بعد التكلفة ' . number_format($costBasis, 2) . '):' : 'Est. Net Profit (cost ' . number_format($costBasis, 2) . '):' }}</span>
                            <span class="font-mono">{{ number_format($origProfit, 2) }} EGP</span>
                        </div>
                    @endif
                </div>

                @if($targetFloat !== null)
                    <div class="space-y-1 md:border-s md:border-[#1e3557] md:ps-3">
                        <div class="text-[11px] font-bold text-[#E89725]">
                            {{ $activeNeg->accepted_unit_price !== null
                                ? ($isAr ? 'بعد الاتفاق (عمولة ' . number_format($effRate, 2) . '%)' : 'Agreed Breakdown (' . number_format($effRate, 2) . '% Commission)')
                                : ($isAr ? 'حسب العرض المقترح (عمولة ' . number_format($effRate, 2) . '%)' : 'Proposed Breakdown (' . number_format($effRate, 2) . '% Commission)') }}
                        </div>
                        <div class="flex justify-between text-slate-300">
                            <span>{{ $isAr ? 'الإجمالي الجديد:' : 'Target Total:' }}</span>
                            <span class="font-mono text-[#E89725]">{{ number_format($targetFloat, 2) }} EGP</span>
                        </div>
                        <div class="flex justify-between text-rose-300">
                            <span>{{ $isAr ? 'العمولة الجديدة:' : 'New Commission:' }}</span>
                            <span class="font-mono">-{{ number_format($targetComm, 2) }} EGP</span>
                        </div>
                        <div class="flex justify-between text-white font-bold">
                            <span>{{ $isAr ? 'الصافي الجديد للمتجر:' : 'New Net Payout:' }}</span>
                            <span class="font-mono">{{ number_format($targetNet, 2) }} EGP</span>
                        </div>
                        @if($targetProfit !== null)
                            <div class="flex justify-between {{ $targetProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} font-bold">
                                <span>{{ $isAr ? 'صافي الربح الجديد:' : 'New Est. Net Profit:' }}</span>
                                <span class="font-mono">{{ number_format($targetProfit, 2) }} EGP</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Messages Timeline -->
            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                @foreach($activeNeg->messages as $msg)
                    @php $isMerchantMsg = $msg->sender_role === 'merchant'; @endphp
                    <div class="flex {{ $isMerchantMsg ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-lg rounded-xl px-3.5 py-2.5 text-xs space-y-1 {{ $isMerchantMsg ? 'bg-[#E89725]/15 border border-[#E89725]/40 text-white' : 'bg-[#0E1B2E] border border-[#1e3557] text-slate-200' }}">
                            <div class="flex items-center justify-between gap-4 text-[10px] text-[#8B9EB7]">
                                <span class="font-bold">{{ $isMerchantMsg ? ($isAr ? 'المتجر' : 'Store') : ($msg->sender?->name ?? ($isAr ? 'العميل' : 'Customer')) }}</span>
                                <span>{{ $msg->created_at?->format('Y-m-d H:i') }}</span>
                            </div>
                            <p class="leading-relaxed">{{ $msg->body }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Reply + Counter-Offer Forms -->
            @if($activeNeg->isInteractable())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#1e3557]">
                    <form method="POST" action="{{ route($lp.'merchant.orders.negotiations.messages.store', [$suborder, $activeNeg]) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="body" required placeholder="{{ $isAr ? 'اكتب رداً للعميل...' : 'Reply to customer...' }}"
                               class="flex-1 px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white outline-none focus:border-[#E89725]">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] text-xs font-bold cursor-pointer">
                            {{ $isAr ? 'إرسال' : 'Send' }}
                        </button>
                    </form>

                    @if($activeNeg->status->isOpen() && $suborder->status === 'pending')
                        <div class="space-y-1.5">
                            <form method="POST" action="{{ route($lp.'merchant.orders.negotiations.offers.store', [$suborder, $activeNeg]) }}" class="flex flex-wrap sm:flex-nowrap gap-2">
                                @csrf
                                <input type="number" step="0.01" min="0.01" name="offered_total" required
                                       id="merchant-counter-total-input"
                                       value="{{ $activeNeg->proposed_unit_price ? (float) $activeNeg->proposed_unit_price : '' }}"
                                       placeholder="{{ $isAr ? 'عرض مقابل (إجمالي ج.م)' : 'Counter total (EGP)' }}"
                                       class="w-36 px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white outline-none focus:border-[#E89725]">
                                <input type="text" name="note" placeholder="{{ $isAr ? 'ملاحظة (اختياري)' : 'Optional note' }}"
                                       class="flex-1 min-w-[120px] px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white outline-none focus:border-[#E89725]">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold cursor-pointer">
                                    {{ $isAr ? 'عرض مقابل' : 'Counter' }}
                                </button>
                            </form>
                            <div id="merchant-counter-commission-preview" class="text-[11px] text-[#8B9EB7] font-mono"></div>
                            <script>
                                (function () {
                                    const inp = document.getElementById('merchant-counter-total-input');
                                    const out = document.getElementById('merchant-counter-commission-preview');
                                    if (!inp || !out) { return; }
                                    const rate = {{ json_encode($effRate) }};
                                    const costBasis = {{ json_encode($costBasis) }};
                                    const isAr = {{ json_encode($isAr) }};
                                    function render() {
                                        const val = parseFloat(inp.value);
                                        if (isNaN(val) || val <= 0) { out.textContent = ''; return; }
                                        const comm = val * (rate / 100);
                                        const net = val - comm;
                                        let txt = (isAr ? 'العمولة: ' : 'Commission: ') + comm.toFixed(2) + ' EGP · '
                                            + (isAr ? 'الصافي: ' : 'Net: ') + net.toFixed(2) + ' EGP';
                                        if (costBasis !== null) {
                                            txt += ' · ' + (isAr ? 'الربح: ' : 'Profit: ') + (net - costBasis).toFixed(2) + ' EGP';
                                        }
                                        out.textContent = txt;
                                    }
                                    inp.addEventListener('input', render);
                                    render();
                                })();
                            </script>
                        </div>
                    @endif
                </div>
            @else
                <div class="pt-3 border-t border-[#1e3557] text-xs text-[#8B9EB7] flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-[#E89725]">lock</span>
                    <span>
                        {{ $isAr
                            ? 'تم إغلاق المحادثة (للقراءة فقط) بعد الاتفاق على السعر أو تأكيد الطلب، وتم حفظها لدى الإدارة لحل النزاعات.'
                            : 'This chat is locked (read-only) because the price was agreed or the order is confirmed. Transcript preserved for Admin dispute resolution.' }}
                    </span>
                </div>
            @endif
        </div>
        @include('partials.negotiation-websocket', ['negotiationPublicId' => $activeNeg->public_id])
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 space-y-6">
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'الأصناف المطلوب تجهيزها في هذه الشحنة' : 'Items to Pack' }}</h3>
                <div class="divide-y divide-[#1e3557]">
                    @foreach($suborder->items as $item)
                        <div class="py-3.5 flex items-center justify-between text-xs gap-3">
                            <div>
                                <div class="font-bold text-white text-sm flex items-center gap-2 flex-wrap">
                                    <span>{{ app()->getLocale() === 'ar' ? $item->product_name_ar : ($item->product_name_en ?: $item->product_name_ar) }}</span>
                                    @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#0E1B2E] border border-[#1e3557] text-[11px] text-gray-300">
                                            @if(!empty($item->selected_color['hex']))
                                                <span class="w-2.5 h-2.5 rounded-full border border-black/20" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                            @endif
                                            <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? $item->product_name_en : $item->product_name_ar }} &bull; {{ number_format($item->unit_price, 2) }} EGP &times; {{ $item->quantity }}
                                </div>
                            </div>
                            <div class="font-bold text-white text-sm text-end">{{ number_format($item->total_price, 2) }} EGP</div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-[#1e3557] space-y-1.5 text-xs text-[#8B9EB7]">
                    <div class="flex items-center justify-between">
                        <span>{{ app()->getLocale() === 'ar' ? 'المجموع الفرعي:' : 'Subtotal:' }}</span>
                        <span class="text-white">{{ number_format($suborder->subtotal, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>{{ app()->getLocale() === 'ar' ? 'رسوم التوصيل:' : 'Delivery Fee:' }}</span>
                        <span class="text-white">{{ number_format($suborder->shipping_fee, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between text-sm font-bold text-white pt-2 border-t border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'الإجمالي المطلوب تحصيله:' : 'Total Amount:' }}</span>
                        <span class="text-[#E89725]">{{ number_format($suborder->total_amount, 2) }} EGP</span>
                    </div>
                </div>
            </div>

            <!-- Order Timeline -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h3 class="text-xs font-bold text-[#8B9EB7] uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>{{ app()->getLocale() === 'ar' ? 'سجل حالة الطلب' : 'Order Timeline' }}</span>
                </h3>

                <div class="space-y-3">
                    @forelse($suborder->statusHistory as $hist)
                        @php
                            $actorRole = match ($hist->actor_type) {
                                'merchant' => app()->getLocale() === 'ar' ? 'التاجر' : 'Merchant',
                                'customer' => app()->getLocale() === 'ar' ? 'العميل' : 'Customer',
                                'admin' => app()->getLocale() === 'ar' ? 'الإدارة' : 'Admin',
                                default => app()->getLocale() === 'ar' ? 'النظام' : 'System',
                            };
                        @endphp
                        <div class="flex items-start gap-3 text-xs border-s-2 border-[#1e3557] ps-3 py-1">
                            <span class="w-2 h-2 rounded-full bg-[#E89725] mt-1 shrink-0"></span>
                            <div class="space-y-0.5 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-white">{{ \App\Modules\Orders\Models\Suborder::labelForStatus($hist->to_status) }}</span>
                                    <span class="text-[10px] text-[#5D7290]">{{ $hist->created_at->format('Y-m-d H:i') }}</span>
                                </div>
                                <div class="text-[11px] text-[#8B9EB7]">
                                    {{ app()->getLocale() === 'ar' ? 'بواسطة:' : 'By:' }} {{ $hist->actor?->name ?? (app()->getLocale() === 'ar' ? 'النظام' : 'System') }} ({{ $actorRole }})
                                </div>
                                @if($hist->notes)
                                    <div class="text-[11px] text-[#E2EAF4] italic">{{ $hist->notes }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد حركات مسجلة بعد.' : 'No updates yet.' }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Sidebar: Customer & Payment Details -->
        <div class="space-y-6">
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'بيانات العميل والتوصيل' : 'Customer & Shipping' }}</h3>

                <div class="space-y-2">
                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'اسم العميل:' : 'Customer Name:' }}</div>
                        <div class="text-white font-bold">{{ $suborder->order?->customer?->name ?? 'Customer' }}</div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف:' : 'Phone:' }}</div>
                        <div class="text-white font-mono" dir="ltr">{{ $suborder->order?->customer?->phone ?? 'N/A' }}</div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'طريقة الاستلام:' : 'Fulfillment Type:' }}</div>
                        <div class="text-white font-semibold">
                            {{ $suborder->fulfillment_type === 'store_pickup' ? (app()->getLocale() === 'ar' ? 'استلام من المحل' : 'In-Store Pickup') : (app()->getLocale() === 'ar' ? 'توصيل للمنزل' : 'Courier Home Delivery') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'طريقة الدفع:' : 'Payment Method:' }}</div>
                        <div class="mt-1">
                            @if($payment === 'cash_on_delivery')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'دفع عند الاستلام (COD)' : 'Cash on Delivery' }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'مدفوع مقدماً إلكترونياً' : 'Prepaid Online' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Commission Information -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
                <h3 class="text-sm font-bold text-white flex items-center gap-1.5">
                    <span class="text-[#E89725] font-bold">%</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'حساب عمولة المنصة' : 'Platform Commission' }}</span>
                </h3>
                <p class="text-[11px] text-[#8B9EB7]">
                    {{ app()->getLocale() === 'ar' ? 'تُحسب عمولة المنصة تلقائياً على كل طلب ناجح (حتى في الدفع عند الاستلام كالتزام مالي).' : 'Platform commission is calculated on every successful transaction regardless of payment method.' }}
                </p>
                <div class="p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-1">
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span>{{ app()->getLocale() === 'ar' ? 'نسبة العمولة:' : 'Rate:' }}</span>
                        <span class="font-bold text-white">5.00%</span>
                    </div>
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span>{{ app()->getLocale() === 'ar' ? 'قيمة العمولة:' : 'Commission Fee:' }}</span>
                        <span class="font-bold text-[#E89725]">{{ number_format($suborder->total_amount * 0.05, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between text-[#8B9EB7] pt-1 border-t border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'صافي مستحقات التاجر:' : 'Net Merchant:' }}</span>
                        <span class="font-bold text-emerald-400">{{ number_format($suborder->total_amount * 0.95, 2) }} EGP</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
