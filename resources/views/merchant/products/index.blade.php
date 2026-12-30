@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'المنتجات وعروض الأسعار' : 'Products & Listing Offers')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'عروض الأسعار' : 'Listings' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'عروض المنتجات والمخزون' : 'Product Offers & Stock' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'عروض أسعار متجرك على المنتجات القياسية في الشارع التجاري.' : 'Your store pricing and inventory offers on canonical marketplace products.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            @php $lp = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
            <a href="{{ route($lp.'merchant.products.bulk.index') }}" class="px-4 py-2 rounded-xl font-bold text-xs bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-[#E89725] transition flex items-center gap-2">
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk' }}</span>
            </a>
            <a href="{{ route($lp.'merchant.products.create') }}" class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة عرض / منتج جديد' : 'Add New Offer' }}</span>
            </a>
        </div>
    </div>

    <!-- Reactivation / Inventory Review Guidance Banner -->
    @if(!empty($isReactivated) || $status === 'paused')
        <div class="p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 shadow-sm space-y-3">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-400 text-2xl shrink-0 mt-0.5">verified_user</span>
                <div class="space-y-1">
                    <h3 class="font-bold text-sm text-white flex items-center gap-2">
                        {{ app()->getLocale() === 'ar' ? 'قائمة مراجعة المخزون والأسعار قبل تفعيل المنتجات' : 'Inventory & Pricing Verification Checklist' }}
                    </h3>
                    <p class="text-xs text-[#8B9EB7] leading-relaxed">
                        {{ app()->getLocale() === 'ar'
                            ? 'حرصاً على حماية تقييم متجرك وثقة عملائك، تظل المنتجات متوقفة مؤقتاً لتتمكن من مراجعة تفاصيلها بدقة. يرجى التحقق من الخطوات الثلاث التالية وتفعيل المنتجات الجاهزة للبيع فقط:'
                            : 'To protect your seller rating and customer trust, product offers remain paused until you review them. Please complete the following 3 verification steps and selectively activate items ready for sale:' }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1 text-xs">
                <div class="flex items-center gap-2.5 bg-[#0E1B2E]/70 p-3 rounded-xl border border-amber-500/20">
                    <span class="w-5 h-5 rounded-full bg-amber-500/20 text-amber-400 font-bold flex items-center justify-center text-[11px] shrink-0">1</span>
                    <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'تأكيد الكمية الفعلية بالمحل' : 'Verify physical stock in store' }}</span>
                </div>
                <div class="flex items-center gap-2.5 bg-[#0E1B2E]/70 p-3 rounded-xl border border-amber-500/20">
                    <span class="w-5 h-5 rounded-full bg-amber-500/20 text-amber-400 font-bold flex items-center justify-center text-[11px] shrink-0">2</span>
                    <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'مراجعة سعر البيع والخصومات' : 'Update retail prices & discounts' }}</span>
                </div>
                <div class="flex items-center gap-2.5 bg-[#0E1B2E]/70 p-3 rounded-xl border border-amber-500/20">
                    <span class="w-5 h-5 rounded-full bg-amber-500/20 text-amber-400 font-bold flex items-center justify-center text-[11px] shrink-0">3</span>
                    <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'الضغط على زر «تفعيل العرض»' : 'Click «Activate Offer» below' }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Status Tabs Navigation -->
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-xs">
        @php
            $tabs = [
                'all' => ['label_ar' => 'جميع العروض', 'label_en' => 'All Offers', 'count' => $counts['all']],
                'active' => ['label_ar' => 'نشط ومعروض', 'label_en' => 'Active', 'count' => $counts['active']],
                'paused' => ['label_ar' => 'متوقف مؤقتاً (للمراجعة)', 'label_en' => 'Paused / Review', 'count' => $counts['paused']],
                'pending' => ['label_ar' => 'قيد المراجعة', 'label_en' => 'Pending Review', 'count' => $counts['pending']],
                'draft' => ['label_ar' => 'مسودة', 'label_en' => 'Draft', 'count' => $counts['draft']],
            ];
        @endphp
        @foreach($tabs as $tabKey => $tab)
            <a href="{{ route($lp.'merchant.products.index', array_merge(request()->query(), ['status' => $tabKey])) }}"
               class="px-3.5 py-1.5 rounded-xl font-semibold transition flex items-center gap-2 {{ $status === $tabKey ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                <span>{{ app()->getLocale() === 'ar' ? $tab['label_ar'] : $tab['label_en'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $status === $tabKey ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#0E1B2E] text-white/80' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- Listings Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المنتج القياسي' : 'Product' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الفرع' : 'Branch' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'السعر' : 'Price' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة والمخزون' : 'Stock & Condition' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة العرض' : 'Offer Status' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($listings as $listing)
                    @php
                        $listingStatusVal = $listing->status->value ?? (string)$listing->status;
                        $storeIsActive = $listing->store && $listing->store->status === \App\Modules\Stores\Enums\StoreStatus::Active;
                    @endphp
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4">
                            <div class="font-bold text-sm text-white">
                                {{ app()->getLocale() === 'ar' ? ($listing->variant?->product?->name_ar ?? 'منتج') : ($listing->variant?->product?->name_en ?? $listing->variant?->product?->name_ar ?? 'Product') }}
                            </div>
                            <div class="text-[11px] text-[#8B9EB7]">
                                {{ $listing->variant?->product?->brand?->name ?? 'Generic' }} · {{ $listing->variant?->product?->model }}
                            </div>
                            @if($listing->variant?->color_hex)
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="w-2.5 h-2.5 rounded-full border border-white/20 shadow-inner shrink-0" style="background-color: {{ $listing->variant->color_hex }}"></span>
                                    <span class="text-[10px] text-[#8B9EB7] font-medium">{{ $listing->variant->color_name }}</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-[#8B9EB7]">{{ $listing->store?->name_ar ?? 'الفرع الرئيسي' }}</td>
                        <td class="px-5 py-4 font-bold text-[#E89725] text-sm">{{ number_format($listing->price, 2) }} {{ $listing->currency }}</td>
                        <td class="px-5 py-4">
                            <div class="font-semibold">{{ $listing->stock_quantity }} {{ app()->getLocale() === 'ar' ? 'قطعة' : 'units' }}</div>
                            <div class="text-[11px] text-[#8B9EB7] capitalize">{{ $listing->condition->value ?? $listing->condition }}</div>
                        </td>
                        <td class="px-5 py-4">
                            @if($listingStatusVal === 'active')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    {{ app()->getLocale() === 'ar' ? 'نشط ومعروض' : 'Active' }}
                                </span>
                            @elseif($listingStatusVal === 'paused')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                    {{ app()->getLocale() === 'ar' ? 'متوقف مؤقتاً' : 'Paused' }}
                                </span>
                            @elseif($listingStatusVal === 'pending_review')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/30">
                                    {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review' }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#1e3557] text-[#8B9EB7]">
                                    {{ $listingStatusVal }}
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <!-- Quick Status Toggle Action -->
                                @if($listingStatusVal === 'active')
                                    <form method="POST" action="{{ route($lp.'merchant.products.toggle_status', $listing) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 border border-amber-500/30 transition inline-flex items-center gap-1 shadow-sm"
                                                title="{{ app()->getLocale() === 'ar' ? 'إيقاف هذا العرض مؤقتاً وحجبه عن العملاء' : 'Pause this offer and hide from customers' }}">
                                            <span class="material-symbols-outlined text-xs">pause_circle</span>
                                            <span>{{ app()->getLocale() === 'ar' ? 'إيقاف مؤقت' : 'Pause' }}</span>
                                        </button>
                                    </form>
                                @elseif($listingStatusVal === 'paused')
                                    <form method="POST" action="{{ route($lp.'merchant.products.toggle_status', $listing) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                @if(! $storeIsActive) disabled @endif
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition inline-flex items-center gap-1 shadow-sm {{ $storeIsActive ? 'bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-400 border border-emerald-500/30' : 'bg-slate-700/50 text-slate-400 border border-slate-600/30 cursor-not-allowed opacity-60' }}"
                                                title="{{ ! $storeIsActive ? (app()->getLocale() === 'ar' ? 'لا يمكن التفعيل لأن المتجر التابع له معطل حالياً' : 'Cannot activate because parent store is deactivated') : (app()->getLocale() === 'ar' ? 'تفعيل العرض وإتاحته للشراء فوراً' : 'Activate offer for customer purchases') }}">
                                            <span class="material-symbols-outlined text-xs">play_circle</span>
                                            <span>{{ app()->getLocale() === 'ar' ? 'تفعيل العرض' : 'Activate' }}</span>
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route($lp.'merchant.products.duplicate', $listing) }}"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#E89725] border border-[#1e3557] hover:border-[#E89725] transition inline-flex items-center gap-1.5 shadow-sm"
                                   title="{{ app()->getLocale() === 'ar' ? 'تكرار هذا العرض بمواصفات جديدة' : 'Duplicate this offer with new specifications' }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                    <span>{{ app()->getLocale() === 'ar' ? 'تكرار العرض' : 'Duplicate Offer' }}</span>
                                </a>
                                <a href="{{ route($lp.'merchant.products.edit', $listing) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition inline-block">
                                    {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                </a>
                                <form method="POST" action="{{ route($lp.'merchant.products.destroy', $listing) }}" class="inline" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذا المنتج؟' : 'Are you sure you want to delete this product?' }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold bg-red-500/15 hover:bg-red-500/25 text-red-400 border border-red-500/30 transition inline-block">
                                        {{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-[#8B9EB7]">
                            <div class="max-w-sm mx-auto space-y-3">
                                <p class="text-sm">{{ app()->getLocale() === 'ar' ? 'لم يتم العثور على أي عروض تطابق هذا التصنيف.' : 'No product offers found matching this filter.' }}</p>
                                <a href="{{ route($lp.'merchant.products.create') }}" class="inline-block px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] text-[#0E1B2E]">
                                    {{ app()->getLocale() === 'ar' ? 'ابحث في الكتالوج وأضف أول عرض' : 'Search Catalog & Add Offer' }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($listings->hasPages())
        <div class="mt-4">
            {{ $listings->links() }}
        </div>
    @endif
</div>
@endsection

