@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة المتاجر والفروع' : 'Managed Stores')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المتاجر المدارة' : 'Managed Stores' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'المتاجر المدارة تحت حسابك' : 'Managed Stores Under Your Account' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'إدارة متاجرك المستقلة، التبديل بينها، متابعة حالة التوثيق، والموقع على الخريطة.' : 'Manage independent stores, switch active store context, and track verification statuses.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            @if($canAddStore)
                <a href="{{ route($lp.'merchant.stores.create') }}"
                   class="px-4 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>{{ app()->getLocale() === 'ar' ? 'إضافة متجر جديد' : 'Add New Store' }}</span>
                </a>
            @else
                <div class="group relative">
                    <button type="button" disabled
                            class="px-4 py-2.5 rounded-xl font-bold text-xs bg-[#182a45] text-[#8B9EB7] cursor-not-allowed border border-[#1e3557] flex items-center gap-2 opacity-70">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'إضافة متجر جديد' : 'Add New Store' }}</span>
                    </button>
                    <div class="absolute right-0 sm:left-0 -bottom-8 hidden group-hover:block bg-[#0E1B2E] text-amber-400 text-[11px] py-1 px-2.5 rounded-lg border border-amber-500/30 whitespace-nowrap z-20 shadow-lg">
                        {{ app()->getLocale() === 'ar' ? 'يلزم توثيق واعتماد متجرك الأول لتتمكن من إضافة متاجر إضافية.' : 'Initial store verification is required before registering additional stores.' }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Managed Stores Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($stores as $store)
            @php
                $isActive = $activeStore && $activeStore->id === $store->id;
            @endphp
            <div class="p-5 rounded-2xl bg-[#132238] border {{ $isActive ? 'border-[#E89725] ring-1 ring-[#E89725]/50' : 'border-[#1e3557] hover:border-[#27446e]' }} transition flex flex-col justify-between group">
                <div>
                    <!-- Status Badges -->
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold border {{ $store->verification_status?->badgeClasses() ?? 'bg-slate-500/10 text-slate-400 border-slate-500/20' }}">
                            {{ app()->getLocale() === 'ar' ? $store->verification_status?->labelAr() : $store->verification_status?->labelEn() }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            @if($store->storeType)
                                <span class="text-[11px] font-semibold text-[#8B9EB7] bg-[#182a45] px-2 py-0.5 rounded-lg border border-[#1e3557]">
                                    {{ $store->storeType->name }}
                                </span>
                            @endif
                            <span class="text-[11px] font-semibold text-[#E89725] bg-[#E89725]/10 px-2 py-0.5 rounded-lg border border-[#E89725]/20">
                                {{ $store->market?->name ?? 'شارع عبد العزيز' }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg font-bold text-white group-hover:text-[#E89725] transition truncate">
                            {{ $store->name }}
                        </h3>
                        @if($isActive)
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#E89725] text-[#0E1B2E]">
                                {{ app()->getLocale() === 'ar' ? 'النشط حالياً' : 'Active' }}
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-[#8B9EB7] mt-2 flex items-start gap-1.5">
                        <svg class="w-4 h-4 text-[#5D7290] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span>{{ $store->location?->address_text ?? ($store->district ? $store->district . '، ' : '') . 'شارع عبد العزيز، القاهرة' }}</span>
                    </p>

                    <!-- Store Stats -->
                    <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-[#1e3557] text-center">
                        <div class="p-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                            <div class="text-[10px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المنتجات المعروضة' : 'Products' }}</div>
                            <div class="text-sm font-bold text-white mt-0.5">{{ $store->listings_count ?? 0 }}</div>
                        </div>
                        <div class="p-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                            <div class="text-[10px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الطلبات' : 'Orders' }}</div>
                            <div class="text-sm font-bold text-white mt-0.5">{{ $store->suborders_count ?? 0 }}</div>
                        </div>
                    </div>

                    <div class="mt-3 space-y-1 text-xs text-[#8B9EB7]">
                        <div class="flex items-center justify-between">
                            <span>{{ app()->getLocale() === 'ar' ? 'هاتف المحل:' : 'Phone:' }}</span>
                            <span class="text-white font-mono">{{ $store->contact_phone ?? 'N/A' }}</span>
                        </div>
                        @if($store->whatsapp_phone)
                            <div class="flex items-center justify-between">
                                <span>{{ app()->getLocale() === 'ar' ? 'واتساب المبيعات:' : 'WhatsApp:' }}</span>
                                <span class="text-emerald-400 font-mono">{{ $store->whatsapp_phone }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        @if($isActive)
                            <button type="button" disabled class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#E89725]/15 text-[#E89725] border border-[#E89725]/30 cursor-default">
                                ✓ {{ app()->getLocale() === 'ar' ? 'المتجر المحدد' : 'Selected Store' }}
                            </button>
                        @else
                            <form method="POST" action="{{ route($lp.'merchant.stores.switch', $store->public_id) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#182a45] hover:bg-[#E89725] text-white hover:text-[#0E1B2E] border border-[#1e3557] transition">
                                    ⇄ {{ app()->getLocale() === 'ar' ? 'التبديل لهذا المتجر' : 'Switch Store' }}
                                </button>
                            </form>
                        @endif

                        <a href="{{ route($lp.'merchant.stores.edit', $store) }}"
                           class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span>{{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}</span>
                        </a>
                    </div>

                    <a href="{{ url('/stores/' . $store->slug) }}" target="_blank"
                       class="text-xs text-[#8B9EB7] hover:text-white flex items-center gap-1 transition">
                        <span>{{ app()->getLocale() === 'ar' ? 'معاينة الواجهة' : 'View Store' }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <line x1="10" y1="14" x2="21" y2="3"></line>
                        </svg>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لم تقم بتسجيل أي متجر حتى الآن.' : 'No stores registered.' }}</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
