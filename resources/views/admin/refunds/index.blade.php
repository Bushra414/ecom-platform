@extends('admin.layouts.app')

@section('title', __('admin.nav.refunds'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ __('admin.nav.refunds') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.refunds') }}
                @if($counts['pending'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500 text-white">
                        {{ $counts['pending'] }}
                    </span>
                @endif
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'طلبات الاسترداد القانونية والنزاعات بين العملاء ومتاجر الشوارع التجارية.' : 'Statutory 14-day customer return requests and dispute resolutions.' }}
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Status Tabs -->
    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    @endphp
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        @foreach(['all' => 'الكل', 'pending' => 'بانتظار المراجعة', 'under_review' => 'قيد التحقيق', 'approved' => 'مقبولة', 'rejected' => 'مرفوضة'] as $k => $label)
            <a href="{{ route($lp.'admin.refunds.index', ['status' => $k]) }}"
               class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === $k ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                <span>{{ app()->getLocale() === 'ar' ? $label : ucfirst(str_replace('_', ' ', $k)) }}</span>
                <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === $k ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <!-- Refunds List -->
    <div class="space-y-4">
        @forelse($refunds as $refund)
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-rose-500/40 transition flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold
                            {{ $refund->status === 'approved' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($refund->status === 'pending' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/30' : 'bg-[#1e3557] text-[#8B9EB7]') }}">
                            {{ $refund->status }}
                        </span>
                        <span class="text-xs text-[#8B9EB7]">{{ $refund->created_at->diffForHumans() }}</span>
                        <span class="text-xs font-mono text-[#E89725]">{{ $refund->order?->order_number }}</span>
                    </div>

                    <h3 class="text-base font-bold text-white">
                        {{ app()->getLocale() === 'ar' ? 'مبلغ الاسترداد المطلوب:' : 'Claimed Amount:' }}
                        <span class="text-[#E89725]">{{ number_format($refund->amount, 2) }} EGP</span>
                    </h3>

                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ app()->getLocale() === 'ar' ? 'سبب النزاع:' : 'Reason:' }} <span class="text-rose-300 font-medium">{{ $refund->reason }}</span> · {{ $refund->description }}
                    </p>

                    <div class="flex items-center gap-4 text-xs text-[#8B9EB7] pt-1 flex-wrap">
                        <span>{{ app()->getLocale() === 'ar' ? 'العميل:' : 'Customer:' }} <strong class="text-white">{{ $refund->customer?->name }}</strong></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'المتجر:' : 'Merchant:' }} <strong class="text-white">{{ $refund->merchant?->display_name }}</strong></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'رد التاجر:' : 'Merchant Response:' }} <strong class="text-white">{{ $refund->merchant_response }}</strong></span>
                        @if($refund->order)
                            <a href="{{ route($lp.'admin.orders.show', $refund->order) }}" class="text-[#E89725] hover:underline font-semibold">
                                {{ app()->getLocale() === 'ar' ? 'عرض الطلب' : 'View Order' }}
                            </a>
                        @endif
                        @if($refund->order && $refund->suborder && $refund->suborder->negotiations->isNotEmpty())
                            <a href="{{ route($lp.'admin.orders.show', $refund->order) }}#negotiation-evidence-{{ $refund->suborder->public_id }}" class="text-sky-400 hover:underline font-semibold">
                                {{ app()->getLocale() === 'ar' ? 'سجل التفاوض المحفوظ' : 'Saved Negotiation Chat' }} ({{ $refund->suborder->negotiations->count() }})
                            </a>
                        @endif
                    </div>

                    @if($refund->merchant_notes)
                        <p class="text-xs text-slate-300"><strong class="text-[#E89725]">{{ app()->getLocale() === 'ar' ? 'ملاحظات التاجر:' : 'Merchant Notes:' }}</strong> {{ $refund->merchant_notes }}</p>
                    @endif
                    @if($refund->admin_notes)
                        <p class="text-xs text-slate-300"><strong class="text-emerald-400">{{ app()->getLocale() === 'ar' ? 'قرار الإدارة:' : 'Admin Notes:' }}</strong> {{ $refund->admin_notes }}</p>
                    @endif

                    @if(!empty($refund->evidence_media) || !empty($refund->merchant_evidence_media))
                        <div class="flex flex-wrap gap-4 pt-2">
                            @if(!empty($refund->evidence_media))
                                <div class="space-y-1">
                                    <span class="text-[11px] text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'أدلة العميل:' : 'Customer Evidence:' }}</span>
                                    <div class="flex gap-2">
                                        @foreach($refund->evidence_media as $mediaKey)
                                            @php $url = \App\Services\ProductImageResolver::resolve($mediaKey); @endphp
                                            <a href="{{ $url }}" target="_blank" rel="noopener" class="w-12 h-12 rounded-lg overflow-hidden border border-[#1e3557] block">
                                                <img src="{{ $url }}" alt="Customer evidence" class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if(!empty($refund->merchant_evidence_media))
                                <div class="space-y-1">
                                    <span class="text-[11px] text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'أدلة التاجر:' : 'Merchant Evidence:' }}</span>
                                    <div class="flex gap-2">
                                        @foreach($refund->merchant_evidence_media as $mediaKey)
                                            @php $url = \App\Services\ProductImageResolver::resolve($mediaKey); @endphp
                                            <a href="{{ $url }}" target="_blank" rel="noopener" class="w-12 h-12 rounded-lg overflow-hidden border border-[#1e3557] block">
                                                <img src="{{ $url }}" alt="Merchant evidence" class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                @if(in_array($refund->status, ['pending', 'under_review'], true))
                    <form method="POST" action="{{ route($lp.'admin.refunds.decide', $refund) }}" class="w-full md:w-80 space-y-2.5 shrink-0">
                        @csrf
                        <input type="text" name="admin_notes" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظات قرار التحكيم...' : 'Arbitration notes...' }}"
                               class="w-full px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white outline-none focus:border-[#E89725]">
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-[#8B9EB7] cursor-pointer">
                            <input type="checkbox" name="restock_items" value="1" class="rounded bg-[#0E1B2E] border-[#1e3557] text-[#E89725]">
                            <span>{{ app()->getLocale() === 'ar' ? 'إرجاع الكمية للمخزون عند القبول' : 'Restock returned items on approval' }}</span>
                        </label>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="submit" name="decision" value="approved" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400 border border-emerald-500/40 transition cursor-pointer">
                                {{ app()->getLocale() === 'ar' ? 'موافقة على الاسترداد' : 'Approve Refund' }}
                            </button>
                            @if($refund->status === 'pending')
                                <button type="submit" name="decision" value="under_review" class="px-3 py-2 rounded-xl text-xs font-bold bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40 transition cursor-pointer">
                                    {{ app()->getLocale() === 'ar' ? 'قيد التحقيق' : 'Under Review' }}
                                </button>
                            @endif
                            <button type="submit" name="decision" value="rejected" class="px-3 py-2 rounded-xl text-xs font-bold bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 transition cursor-pointer">
                                {{ app()->getLocale() === 'ar' ? 'رفض الطلب' : 'Reject' }}
                            </button>
                        </div>
                    </form>
                @else
                    <div class="text-xs text-[#8B9EB7] self-end md:self-center shrink-0">
                        <div>{{ app()->getLocale() === 'ar' ? 'تم الحسم بواسطة:' : 'Reviewed by:' }} <strong class="text-white">{{ $refund->reviewer?->name ?? 'Merchant/System' }}</strong></div>
                        @if($refund->reviewed_at)
                            <div class="text-[11px]">{{ $refund->reviewed_at->format('Y-m-d H:i') }}</div>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد طلبات استرداد في هذا القسم.' : 'No refund disputes in this section.' }}</p>
            </div>
        @endforelse
    </div>

    @if($refunds->hasPages())
        <div class="mt-4">
            {{ $refunds->links() }}
        </div>
    @endif
</div>
@endsection

