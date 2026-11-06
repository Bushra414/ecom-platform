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
            <a href="{{ route($lp.'merchant.products.create') }}" class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة عرض / منتج جديد' : 'Add New Offer' }}</span>
            </a>
        </div>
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
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة الاعتماد' : 'Moderation' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($listings as $listing)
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
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                {{ $listing->status->value ?? $listing->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($listing->status->value ?? $listing->status === 'pending_review' ? 'bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/30' : 'bg-[#1e3557] text-[#8B9EB7]') }}">
                                {{ $listing->status->value ?? $listing->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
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
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-[#8B9EB7]">
                            <div class="max-w-sm mx-auto space-y-3">
                                <p class="text-sm">{{ app()->getLocale() === 'ar' ? 'لم تقم بإضافة أي عروض أسعار حتى الآن.' : 'You have not added any listing offers yet.' }}</p>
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

