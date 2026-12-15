@extends('customer.layouts.app')

@section('customer_title', app()->getLocale() === 'ar' ? 'محادثة تعديل السعر' : 'Price Adjustment Chat')

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $isAr ? 'ج.م' : 'EGP';
    $storeName = $negotiation->store ? ($isAr ? $negotiation->store->name_ar : ($negotiation->store->name_en ?? $negotiation->store->name_ar)) : 'Store';
    $isPendingSuborder = $negotiation->suborder?->status === 'pending';
@endphp

<div id="negotiation-live-root" class="space-y-5">
    <!-- Top Header & Price Summary -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-2xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route($lp.'customer.negotiations.index') }}" class="inline-flex items-center gap-1 text-xs text-[#fea619] hover:underline font-medium">
                    <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                    <span>{{ $isAr ? 'كل المحادثات' : 'All Negotiations' }}</span>
                </a>
                <h1 class="text-lg font-bold text-white mt-1">{{ $storeName }}</h1>
                <p class="text-xs text-slate-400">
                    @if($negotiation->suborder)
                        <span class="font-mono text-slate-300">#{{ $negotiation->suborder->suborder_number }}</span>
                        <span class="mx-1.5">&bull;</span>
                    @endif
                    <span>{{ $negotiation->status->label($isAr ? 'ar' : 'en') }}</span>
                    @if($negotiation->expires_at && $negotiation->status->isOpen())
                        <span class="mx-1.5">&bull;</span>
                        <span>{{ $isAr ? 'ينتهي' : 'Expires' }} {{ $negotiation->expires_at->diffForHumans() }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($negotiation->status->value === 'accepted' && $negotiation->order)
                    <a href="{{ route($lp.'customer.orders.show', $negotiation->order->public_id) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition-colors">
                        <span class="material-symbols-outlined text-base">check_circle</span>
                        <span>{{ $isAr ? 'تم تحديث إجمالي الطلب — عرض الطلب' : 'Order Total Updated — View Order' }}</span>
                    </a>
                @elseif($negotiation->status->isOpen() && $isPendingSuborder && $negotiation->proposed_unit_price && $negotiation->last_offer_by === 'merchant')
                    <form method="POST" action="{{ route($lp.'customer.negotiations.accept', $negotiation->public_id) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                            ✓ {{ $isAr ? 'قبول عرض المتجر' : 'Accept Store Offer' }} ({{ number_format((float) $negotiation->proposed_unit_price, 2) }} {{ $currency }})
                        </button>
                    </form>
                    <form method="POST" action="{{ route($lp.'customer.negotiations.reject', $negotiation->public_id) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 text-xs font-bold cursor-pointer">
                            {{ $isAr ? 'رفض' : 'Decline' }}
                        </button>
                    </form>
                @elseif($negotiation->order)
                    <a href="{{ route($lp.'customer.orders.show', $negotiation->order->public_id) }}"
                       class="px-3.5 py-2 rounded-xl bg-[#162638] hover:bg-[#1e334a] text-xs font-semibold text-slate-200 border border-[#1c2d42]">
                        {{ $isAr ? 'العودة للطلب' : 'Back to Order' }}
                    </a>
                @endif
            </div>
        </div>

        <!-- 3-Column Price Comparison Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-[#1c2d42]">
            <div class="bg-[#091426] rounded-xl px-3.5 py-2.5 border border-[#1c2d42]">
                <span class="block text-[11px] text-slate-400">{{ $isAr ? 'إجمالي الطلب الأصلي' : 'Original Subtotal' }}</span>
                <span class="font-mono text-sm font-bold text-white tabular-nums">
                    {{ $negotiation->original_unit_price ? number_format((float) $negotiation->original_unit_price, 2) . ' ' . $currency : '—' }}
                </span>
            </div>
            <div class="bg-[#091426] rounded-xl px-3.5 py-2.5 border border-[#1c2d42]">
                <span class="block text-[11px] text-slate-400">{{ $isAr ? 'العرض الحالي' : 'Current Proposed Total' }}</span>
                <span class="font-mono text-sm font-bold text-[#fea619] tabular-nums">
                    {{ $negotiation->proposed_unit_price ? number_format((float) $negotiation->proposed_unit_price, 2) . ' ' . $currency : '—' }}
                </span>
            </div>
            <div class="bg-[#091426] rounded-xl px-3.5 py-2.5 border border-[#1c2d42]">
                <span class="block text-[11px] text-slate-400">{{ $isAr ? 'الإجمالي المتفق عليه' : 'Agreed Total' }}</span>
                <span class="font-mono text-sm font-bold text-emerald-400 tabular-nums">
                    {{ $negotiation->accepted_unit_price ? number_format((float) $negotiation->accepted_unit_price, 2) . ' ' . $currency : '—' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Clean Chat Card -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-2xl overflow-hidden flex flex-col">
        <!-- Messages Stream -->
        <div class="p-5 space-y-3 max-h-[420px] overflow-y-auto bg-[#091426]/40">
            @forelse($negotiation->messages as $msg)
                @php $isMine = $msg->sender_role === 'customer'; @endphp
                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-lg rounded-2xl px-4 py-3 text-xs space-y-1.5 {{ $isMine ? 'bg-[#fea619]/15 border border-[#fea619]/35 text-white rounded-te-sm' : 'bg-[#162638] border border-[#1c2d42] text-slate-200 rounded-ts-sm' }}">
                        <div class="flex items-center justify-between gap-6 text-[10px] text-slate-400">
                            <span class="font-bold {{ $isMine ? 'text-[#fea619]' : 'text-slate-300' }}">
                                {{ $isMine ? ($isAr ? 'أنت' : 'You') : $storeName }}
                            </span>
                            <span class="font-mono">{{ $msg->created_at?->format('H:i · M d') }}</span>
                        </div>
                        <p class="leading-relaxed text-[13px]">{{ $msg->body }}</p>
                        @if($msg->attachedSuborder)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#091426] border border-[#1c2d42] text-[11px] font-mono text-[#fea619]">
                                <span class="material-symbols-outlined text-xs">receipt_long</span>
                                <span>#{{ $msg->attachedSuborder->suborder_number }}</span>
                            </div>
                        @elseif($msg->attachedOrder)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#091426] border border-[#1c2d42] text-[11px] font-mono text-[#fea619]">
                                <span class="material-symbols-outlined text-xs">receipt_long</span>
                                <span>{{ $msg->attachedOrder->order_number }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-center text-xs text-slate-500 py-6">
                    {{ $isAr ? 'لا توجد رسائل بعد.' : 'No messages yet.' }}
                </p>
            @endforelse
        </div>

        <!-- Unified Composer Footer -->
        <div class="p-4 border-t border-[#1c2d42] bg-[#0d1c2d] space-y-3">
            @if($negotiation->isInteractable())
                <form method="POST" action="{{ route($lp.'customer.negotiations.messages.store', $negotiation->public_id) }}" class="flex items-center gap-2">
                    @csrf
                    <input type="text" name="body" required
                           placeholder="{{ $isAr ? 'اكتب رسالتك للمتجر...' : 'Write a message to the store...' }}"
                           class="flex-1 rounded-xl bg-[#091426] border border-[#1c2d42] focus:border-[#fea619] focus:ring-0 text-xs text-white px-3.5 py-2.5">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold cursor-pointer transition-colors shrink-0">
                        <span class="material-symbols-outlined text-base">send</span>
                        <span>{{ $isAr ? 'إرسال' : 'Send' }}</span>
                    </button>
                </form>

                @if($negotiation->status->isOpen() && $isPendingSuborder)
                    <details class="pt-1">
                        <summary class="list-none cursor-pointer inline-flex items-center gap-1.5 text-xs font-semibold text-[#fea619] hover:underline">
                            <span class="material-symbols-outlined text-sm">payments</span>
                            <span>{{ $isAr ? 'تقديم عرض إجمالي جديد' : 'Propose a New Combined Total' }}</span>
                        </summary>
                        <form method="POST" action="{{ route($lp.'customer.negotiations.offers.store', $negotiation->public_id) }}"
                              class="mt-2.5 flex flex-wrap sm:flex-nowrap items-center gap-2 p-3 rounded-xl bg-[#091426] border border-[#1c2d42]">
                            @csrf
                            <input type="number" step="0.01" min="1" name="offered_total" required
                                   value="{{ $negotiation->proposed_unit_price ? (float) $negotiation->proposed_unit_price : '' }}"
                                   placeholder="{{ $isAr ? 'الإجمالي المقترح (' . $currency . ')' : 'Combined total (' . $currency . ')' }}"
                                   class="w-44 rounded-lg bg-[#162638] border border-[#1c2d42] text-xs text-white px-3 py-2">
                            <input type="text" name="note"
                                   placeholder="{{ $isAr ? 'ملاحظة اختيارية...' : 'Optional note...' }}"
                                   class="flex-1 min-w-[140px] rounded-lg bg-[#162638] border border-[#1c2d42] text-xs text-white px-3 py-2">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                                {{ $isAr ? 'إرسال العرض' : 'Submit Offer' }}
                            </button>
                        </form>
                    </details>
                @endif
            @else
                <div class="flex items-center gap-2 text-xs text-[#9eb6cf] bg-[#091426] border border-[#1c2d42] rounded-xl px-3.5 py-2.5">
                    <span class="material-symbols-outlined text-base text-[#fea619]">lock</span>
                    <span>
                        {{ $isAr
                            ? 'تم إغلاق هذه المحادثة (للقراءة فقط) بعد الاتفاق على السعر أو تأكيد الطلب، وتم حفظها كمرجع لحماية الطرفين.'
                            : 'This conversation is now read-only because the price was agreed or the order has been confirmed. It is archived for dispute protection.' }}
                    </span>
                </div>
            @endif
        </div>
    </div>
</div>
@include('partials.negotiation-websocket', ['negotiationPublicId' => $negotiation->public_id])
@endsection
