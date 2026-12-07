@extends('customer.layouts.app')

@section('customer_title', app()->getLocale() === 'ar' ? 'المحادثات والتفاوض' : 'Negotiations & Store Chat')

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $isAr ? 'ج.م' : 'EGP';
@endphp

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-[#1c2d42]">
        <div>
            <h1 class="text-xl font-bold text-white">{{ $isAr ? 'المحادثات والتفاوض مع المتاجر' : 'Store Conversations & Price Negotiations' }}</h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ $isAr ? 'اطلب تعديل السعر الإجمالي على أي طلب قيد الانتظار قبل تأكيد المتجر، أو تابع محادثاتك.' : 'Request a combined total price adjustment on any pending placed order before merchant confirmation.' }}
            </p>
        </div>
    </div>

    <!-- Start Conversation Card (Pending Suborders Only) -->
    <form method="POST" action="{{ route($lp.'customer.negotiations.store') }}" class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-5 space-y-4">
        @csrf
        <h2 class="text-sm font-bold text-[#fea619] flex items-center gap-2">
            <span class="material-symbols-outlined text-base">forum</span>
            <span>{{ $isAr ? 'طلب تعديل سعر لطلب قيد الانتظار' : 'Request Price Adjustment on a Pending Order' }}</span>
        </h2>

        @if($pendingSuborders->isEmpty())
            <p class="text-xs text-slate-400">
                {{ $isAr ? 'لا توجد شحنات قيد الانتظار حالياً. التفاوض متاح فقط بعد إتمام الطلب وقبل تأكيد المتجر.' : 'You have no pending shipments right now. Price negotiation is available only after checkout and before merchant confirmation.' }}
            </p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $isAr ? 'اختر الشحنة قيد الانتظار' : 'Select Pending Shipment' }}</label>
                    <select name="suborder_id" required class="w-full rounded-lg bg-[#091426] border border-[#1c2d42] text-xs text-white px-3 py-2.5">
                        <option value="">{{ $isAr ? 'اختر شحنة...' : 'Select a pending shipment...' }}</option>
                        @foreach($pendingSuborders as $sub)
                            @php $sName = $sub->store ? ($isAr ? $sub->store->name_ar : ($sub->store->name_en ?? $sub->store->name_ar)) : 'Store'; @endphp
                            <option value="{{ $sub->public_id }}">#{{ $sub->suborder_number }} — {{ $sName }} ({{ number_format((float) $sub->subtotal, 2) }} {{ $currency }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $isAr ? 'الإجمالي المقترح للمنتجات' : 'Proposed Combined Total' }} ({{ $currency }})</label>
                    <input type="number" step="0.01" min="1" name="proposed_total" required placeholder="{{ $isAr ? 'مثال: 18000' : 'e.g. 18000' }}" class="w-full rounded-lg bg-[#091426] border border-[#1c2d42] text-xs text-white px-3 py-2.5">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $isAr ? 'رسالتك للتاجر' : 'Your Message' }}</label>
                <textarea name="message" rows="2" required placeholder="{{ $isAr ? 'اكتب سبب طلب تعديل السعر...' : 'Explain your combined price adjustment request...' }}" class="w-full rounded-lg bg-[#091426] border border-[#1c2d42] text-xs text-white px-3 py-2.5"></textarea>
            </div>

            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#fea619] hover:bg-[#e69512] text-[#091426] text-xs font-bold transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-base">send</span>
                <span>{{ $isAr ? 'إرسال طلب التفاوض' : 'Send Price Request' }}</span>
            </button>
        @endif
    </form>

    <!-- Conversations List -->
    <div class="space-y-3">
        @forelse($negotiations as $neg)
            @php
                $storeTitle = $neg->store ? ($isAr ? $neg->store->name_ar : ($neg->store->name_en ?? $neg->store->name_ar)) : ($isAr ? 'متجر' : 'Store');
                $productTitle = $neg->listing?->variant?->product ? ($isAr ? $neg->listing->variant->product->name_ar : $neg->listing->variant->product->name_en) : null;
            @endphp
            <a href="{{ route($lp.'customer.negotiations.show', $neg->public_id) }}"
               class="block bg-[#0d1c2d] border border-[#1c2d42] hover:border-[#fea619]/60 rounded-xl p-4 transition-colors">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-white">{{ $storeTitle }}</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#162638] text-[#fea619] font-semibold">
                                {{ $neg->status->label($isAr ? 'ar' : 'en') }}
                            </span>
                        </div>
                        @if($productTitle)
                            <p class="text-xs text-slate-300">{{ $productTitle }} ({{ $neg->quantity }}×)</p>
                        @endif
                        @if($neg->order)
                            <p class="text-[11px] font-mono text-slate-400">{{ $isAr ? 'الطلب:' : 'Order:' }} {{ $neg->order->order_number }}</p>
                        @endif
                    </div>

                    <div class="text-end">
                        @if($neg->accepted_unit_price)
                            <span class="block text-sm font-bold font-mono text-[#22c55e]">{{ number_format((float) $neg->accepted_unit_price, 2) }} {{ $currency }}</span>
                            <span class="text-[10px] text-slate-400">{{ $isAr ? 'السعر المتفق عليه' : 'Agreed Price' }}</span>
                        @elseif($neg->proposed_unit_price)
                            <span class="block text-sm font-bold font-mono text-[#fea619]">{{ number_format((float) $neg->proposed_unit_price, 2) }} {{ $currency }}</span>
                            <span class="text-[10px] text-slate-400">{{ $isAr ? 'العرض الحالي' : 'Current Offer' }}</span>
                        @endif
                        <span class="block text-[10px] text-slate-500 mt-1">{{ $neg->updated_at?->diffForHumans() }}</span>
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-8 text-center text-xs text-slate-400">
                {{ $isAr ? 'لا توجد محادثات أو مفاوضات حالياً.' : 'No active store conversations or negotiations yet.' }}
            </div>
        @endforelse
    </div>

    <div>{{ $negotiations->links() }}</div>
</div>
@endsection
