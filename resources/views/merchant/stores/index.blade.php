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
                    <span class="material-symbols-outlined text-base">add_business</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'إضافة متجر جديد' : 'Add New Store' }}</span>
                </a>
            @else
                <div class="group relative">
                    <button type="button" disabled
                            class="px-4 py-2.5 rounded-xl font-bold text-xs bg-[#182a45] text-[#8B9EB7] cursor-not-allowed border border-[#1e3557] flex items-center gap-2 opacity-70">
                        <span class="material-symbols-outlined text-base">lock</span>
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
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-base">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-base">error</span>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Managed Stores Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($stores as $store)
            @php
                $isActive = $activeStore && $activeStore->id === $store->id;
                $isPublic = ($store->visibility?->value ?? (string)$store->visibility) === 'public';
                $storeStatusVal = $store->status?->value ?? (string)$store->status;
                $isInactive = $storeStatusVal === 'inactive';
            @endphp
            <div x-data="{ showDeactivateModal: false, showReactivateModal: false }"
                 class="rounded-2xl bg-[#132238] border {{ $isActive ? 'border-[#E89725] ring-2 ring-[#E89725]/30' : ($isInactive ? 'border-slate-700/60 opacity-90' : 'border-[#1e3557] hover:border-[#27446e]') }} transition-all flex flex-col justify-between overflow-hidden group shadow-lg">
                <div>
                    <!-- Visual Cover / Banner -->
                    <div class="relative h-36 w-full bg-[#0E1B2E] overflow-hidden border-b border-[#1e3557]">
                        @if($store->storefront_photo_key)
                            <img src="{{ route($lp.'merchant.stores.photo', [$store, 'storefront']) }}"
                                 alt="{{ $store->name }}"
                                 class="w-full h-full object-cover transition duration-300 group-hover:scale-105"
                                 onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" />
                            <div class="hidden w-full h-full flex items-center justify-center bg-gradient-to-br from-[#101e33] to-[#0a1424]">
                                <span class="material-symbols-outlined text-4xl text-[#1e3557]">storefront</span>
                            </div>
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-[#16273f] to-[#0a1424] relative">
                                <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#E89725 1px, transparent 1px); background-size: 16px 16px;"></div>
                                <span class="material-symbols-outlined text-4xl text-[#27446e]">storefront</span>
                            </div>
                        @endif

                        <!-- Dark Overlay Gradient -->
                        <div class="absolute inset-0 bg-gradient-to-t from-[#132238] via-black/30 to-black/60 pointer-events-none"></div>

                        <!-- Top Status Chips -->
                        <div class="absolute top-2.5 inset-x-3 flex items-center justify-between gap-1.5 z-10">
                            <!-- Verification Status -->
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold border backdrop-blur-md shadow-sm {{ $store->verification_status?->badgeClasses() ?? 'bg-slate-500/20 text-slate-300 border-slate-500/30' }}">
                                {{ app()->getLocale() === 'ar' ? $store->verification_status?->labelAr() : $store->verification_status?->labelEn() }}
                            </span>

                            <div class="flex items-center gap-1.5">
                                <!-- Operational Status (Active vs Inactive) -->
                                @if($isInactive)
                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold border backdrop-blur-md bg-slate-700/60 text-slate-300 border-slate-600/50 flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>{{ app()->getLocale() === 'ar' ? 'متوقف مؤقتاً' : 'Inactive' }}</span>
                                    </span>
                                @else
                                    <!-- Visibility Status -->
                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold border backdrop-blur-md {{ $isPublic ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border-amber-500/40' }}">
                                        {{ $isPublic ? (app()->getLocale() === 'ar' ? 'معروض للجمهور' : 'Public') : (app()->getLocale() === 'ar' ? 'مخفي' : 'Hidden') }}
                                    </span>
                                @endif

                                @if($isActive)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E89725] text-[#0E1B2E] shadow-sm flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0E1B2E] animate-pulse"></span>
                                        <span>{{ app()->getLocale() === 'ar' ? 'المحدد' : 'Selected' }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Floating Logo Avatar (Bottom Corner of Banner) -->
                        <div class="absolute -bottom-3 start-4 z-10">
                            <div class="w-14 h-14 rounded-2xl bg-[#0E1B2E] border-2 {{ $isActive ? 'border-[#E89725]' : 'border-[#1e3557]' }} shadow-xl overflow-hidden flex items-center justify-center">
                                @if($store->logo_key)
                                    <img src="{{ route($lp.'merchant.stores.photo', [$store, 'logo']) }}"
                                         alt="{{ $store->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" />
                                    <div class="hidden w-full h-full flex items-center justify-center bg-[#182a45] text-[#E89725] font-black text-sm">
                                        {{ mb_substr($store->name, 0, 2) }}
                                    </div>
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-[#182a45] text-[#E89725] font-black text-sm">
                                        {{ mb_substr($store->name, 0, 2) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Store Market Badge in Banner -->
                        <div class="absolute bottom-2.5 end-3 z-10">
                            <span class="text-[10px] font-bold text-[#E89725] bg-[#0E1B2E]/90 px-2.5 py-0.5 rounded-lg border border-[#E89725]/30 backdrop-blur-sm">
                                {{ $store->market?->name ?? ($store->district ?? 'شارع عبد العزيز') }}
                            </span>
                        </div>
                    </div>

                    <!-- Store Card Content -->
                    <div class="p-5 pt-5 space-y-3.5">
                        <!-- Store Title & Type -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-white group-hover:text-[#E89725] transition truncate" title="{{ $store->name }}">
                                    {{ $store->name }}
                                </h3>
                                @if(app()->getLocale() === 'ar' && $store->name_en)
                                    <p class="text-[11px] text-[#8B9EB7] font-mono truncate" dir="ltr">{{ $store->name_en }}</p>
                                @elseif(app()->getLocale() !== 'ar' && $store->name_ar)
                                    <p class="text-[11px] text-[#8B9EB7] truncate">{{ $store->name_ar }}</p>
                                @endif
                            </div>

                            @if($store->storeType)
                                <span class="text-[10px] font-semibold text-[#8B9EB7] bg-[#182a45] px-2 py-0.5 rounded-lg border border-[#1e3557] shrink-0">
                                    {{ $store->storeType->name }}
                                </span>
                            @endif
                        </div>

                        <!-- Rejection Warning Banner (If rejected) -->
                        @if(($store->verification_status?->value ?? (string)$store->verification_status) === 'rejected')
                            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-[11px] space-y-1">
                                <div class="font-bold flex items-center gap-1 text-rose-400">
                                    <span class="material-symbols-outlined text-sm">warning</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'سبب رفض التوثيق:' : 'Rejection Reason:' }}</span>
                                </div>
                                <p class="text-[11px] leading-relaxed text-rose-200">
                                    {{ $store->rejection_reason ?: (app()->getLocale() === 'ar' ? 'يرجى مراجعة وتحديث بيانات ومستندات المتجر.' : 'Please review and update store details and documents.') }}
                                </p>
                            </div>
                        @endif

                        @if($store->description)
                            <p class="text-xs text-[#8B9EB7] line-clamp-2 leading-relaxed">
                                {{ $store->description }}
                            </p>
                        @endif

                        <!-- Location & Hierarchy -->
                        <div class="space-y-1.5 text-xs text-[#8B9EB7] bg-[#0E1B2E]/60 p-3 rounded-xl border border-[#1e3557]/60">
                            <div class="flex items-center gap-1.5 text-white font-medium">
                                <span class="material-symbols-outlined text-[#E89725] text-sm shrink-0">location_on</span>
                                <span class="truncate">
                                    {{ $store->governorate?->name ?? 'القاهرة' }} · {{ $store->city?->name ?? $store->district ?? 'وسط البلد' }}
                                    @if($store->district && $store->city?->name !== $store->district)
                                        ({{ $store->district }})
                                    @endif
                                </span>
                            </div>

                            <p class="text-[11px] text-[#8B9EB7] ps-5 truncate">
                                {{ $store->location?->address_text ?? ($store->market?->name . '، القاهرة') }}
                            </p>

                            @if($store->location?->plus_code)
                                <div class="ps-5 pt-0.5 flex items-center gap-1.5 font-mono text-[10px] text-[#E89725]">
                                    <span class="material-symbols-outlined text-xs">explore</span>
                                    <span dir="ltr">{{ $store->location->plus_code }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Categories Tags -->
                        @if($store->categories && $store->categories->isNotEmpty())
                            <div class="flex items-center gap-1 flex-wrap">
                                @foreach($store->categories->take(3) as $cat)
                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-[#182a45] text-[#8B9EB7] border border-[#1e3557]">
                                        {{ app()->getLocale() === 'ar' ? $cat->name_ar : ($cat->name_en ?? $cat->name_ar) }}
                                    </span>
                                @endforeach
                                @if($store->categories->count() > 3)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-[#182a45] text-[#8B9EB7] border border-[#1e3557]">
                                        +{{ $store->categories->count() - 3 }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <!-- Store Stats Grid -->
                        <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                            <div class="p-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                                <div class="text-[10px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المنتجات' : 'Products' }}</div>
                                <div class="text-xs font-bold text-white mt-0.5">{{ $store->listings_count ?? 0 }}</div>
                            </div>
                            <div class="p-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                                <div class="text-[10px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الطلبات' : 'Orders' }}</div>
                                <div class="text-xs font-bold text-white mt-0.5">{{ $store->suborders_count ?? 0 }}</div>
                            </div>
                            <div class="p-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                                <div class="text-[10px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'ساعات العمل' : 'Hours' }}</div>
                                <div class="text-xs font-bold {{ $store->hours && $store->hours->isNotEmpty() ? 'text-emerald-400' : 'text-slate-400' }} mt-0.5">
                                    {{ $store->hours && $store->hours->isNotEmpty() ? (app()->getLocale() === 'ar' ? 'محددة' : 'Set') : (app()->getLocale() === 'ar' ? 'غير محددة' : 'None') }}
                                </div>
                            </div>
                        </div>

                        <!-- Contact Details -->
                        <div class="space-y-1 text-xs text-[#8B9EB7] pt-1">
                            <div class="flex items-center justify-between">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-xs">call</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'الهاتف:' : 'Phone:' }}</span>
                                </span>
                                <span class="text-white font-mono text-[11px]" dir="ltr">{{ $store->contact_phone ?: '—' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Actions Footer -->
                <div class="p-4 bg-[#0E1B2E] border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        @if($isActive)
                            <button type="button" disabled class="px-3 py-1.5 rounded-xl text-xs font-bold bg-[#E89725]/15 text-[#E89725] border border-[#E89725]/30 cursor-default flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">check</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'المحدد' : 'Selected' }}</span>
                            </button>
                        @else
                            <form method="POST" action="{{ route($lp.'merchant.stores.switch', $store) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-[#182a45] hover:bg-[#E89725] text-white hover:text-[#0E1B2E] border border-[#1e3557] transition flex items-center gap-1">
                                    <span class="material-symbols-outlined text-xs">swap_horiz</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'التبديل له' : 'Switch' }}</span>
                                </button>
                            </form>
                        @endif

                        <a href="{{ route($lp.'merchant.stores.edit', $store) }}"
                           class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">edit</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}</span>
                        </a>

                        <!-- Deactivate / Reactivate Toggle Button -->
                        @if($isInactive)
                            <button type="button" @click="showReactivateModal = true"
                                    class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-400 border border-emerald-500/30 transition flex items-center gap-1"
                                    title="{{ app()->getLocale() === 'ar' ? 'إعادة تنشيط هذا المتجر' : 'Reactivate store' }}">
                                <span class="material-symbols-outlined text-xs">play_circle</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'تنشيط' : 'Activate' }}</span>
                            </button>
                        @else
                            <button type="button" @click="showDeactivateModal = true"
                                    class="px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-amber-500/15 text-[#8B9EB7] hover:text-amber-400 border border-[#1e3557] hover:border-amber-500/30 transition flex items-center gap-1"
                                    title="{{ app()->getLocale() === 'ar' ? 'إيقاف هذا المتجر مؤقتاً وحجب منتجاته' : 'Temporarily deactivate store & pause products' }}">
                                <span class="material-symbols-outlined text-xs">pause_circle</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'إيقاف مؤقت' : 'Deactivate' }}</span>
                            </button>
                        @endif
                    </div>

                    @if(! $isInactive)
                        <a href="{{ route($lp.'stores.show', $store->slug) }}" target="_blank"
                           class="text-xs text-[#8B9EB7] hover:text-[#E89725] flex items-center gap-1 transition font-medium">
                            <span>{{ app()->getLocale() === 'ar' ? 'معاينة الواجهة' : 'View Store' }}</span>
                            <span class="material-symbols-outlined text-xs rtl:rotate-180">open_in_new</span>
                        </a>
                    @else
                        <span class="text-[11px] text-slate-500 italic">
                            {{ app()->getLocale() === 'ar' ? 'محجوب عن العملاء' : 'Hidden from customers' }}
                        </span>
                    @endif
                </div>

                <!-- Deactivate Store Modal -->
                <div x-show="showDeactivateModal"
                     x-cloak
                     class="fixed inset-0 z-50 overflow-y-auto"
                     aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <!-- Backdrop -->
                    <div x-show="showDeactivateModal"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 bg-black/80 backdrop-blur-sm transition-opacity"
                         @click="showDeactivateModal = false"></div>

                    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                        <div x-show="showDeactivateModal"
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             class="relative transform overflow-hidden rounded-2xl bg-[#132238] border border-[#1e3557] text-start shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6 space-y-4">

                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-2xl">pause_circle</span>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-white">
                                        {{ app()->getLocale() === 'ar' ? 'تأكيد إيقاف المتجر مؤقتاً' : 'Confirm Store Deactivation' }}
                                    </h3>
                                    <p class="text-xs text-[#8B9EB7]">{{ $store->name }}</p>
                                </div>
                            </div>

                            <!-- Warning Information Box -->
                            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs space-y-2">
                                <div class="font-bold text-white flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-amber-400 text-sm">info</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'ماذا سيحدث عند إيقاف هذا المتجر؟' : 'What happens upon deactivation?' }}</span>
                                </div>
                                <ul class="space-y-1.5 text-xs text-[#8B9EB7] ps-1 list-disc list-inside">
                                    <li>
                                        <strong class="text-white">{{ app()->getLocale() === 'ar' ? 'حجب المتجر عن الشارع التجاري:' : 'Hidden storefront:' }}</strong>
                                        {{ app()->getLocale() === 'ar' ? 'لن يظهر المتجر في نتائج البحث للمستهلكين أثناء فترة الإغلاق.' : 'The store is removed from customer discovery.' }}
                                    </li>
                                    <li>
                                        <strong class="text-amber-300">{{ app()->getLocale() === 'ar' ? 'إيقاف كافة المنتجات تلقائياً:' : 'All offers paused:' }}</strong>
                                        {{ app()->getLocale() === 'ar' ? "سيتم إيقاف كافة منتجات هذا المتجر النشطة ({$store->listings_count} منتج) تلقائياً لتجنب استقبال طلبات بدون جاهزية." : "All associated active products ({$store->listings_count} offers) will be paused automatically." }}
                                    </li>
                                    <li>
                                        <strong class="text-emerald-400">{{ app()->getLocale() === 'ar' ? 'أمان وحفظ كامل للبيانات:' : '100% Data Preserved:' }}</strong>
                                        {{ app()->getLocale() === 'ar' ? 'لا يتم حذف أي بيانات أو كميات مخزون أو أسعار على الإطلاق.' : 'No products, inventory counts, or prices will be deleted.' }}
                                    </li>
                                    <li>
                                        <strong class="text-white">{{ app()->getLocale() === 'ar' ? 'الطلبات السابقة والتسويات المالية:' : 'Orders & Financials:' }}</strong>
                                        {{ app()->getLocale() === 'ar' ? 'الطلبات الجارية والتسويات المالية لا تتأثر مطلقاً.' : 'Existing orders and settlements remain completely intact.' }}
                                    </li>
                                </ul>
                            </div>

                            <p class="text-xs text-[#8B9EB7] leading-relaxed">
                                {{ app()->getLocale() === 'ar'
                                    ? 'يمكنك إعادة تنشيط المتجر في أي وقت عندما تكون مستعداً لمراجعة المخزون والأسعار قبل إتاحتها للجمهور.'
                                    : 'You can reactivate the store at any time when ready to review stock and pricing.' }}
                            </p>

                            <!-- Actions Form -->
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="showDeactivateModal = false"
                                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                                </button>
                                <form method="POST" action="{{ route($lp.'merchant.stores.deactivate', $store) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-400 text-[#0E1B2E] transition shadow-md flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-sm">pause_circle</span>
                                        <span>{{ app()->getLocale() === 'ar' ? 'نعم، أوقف المتجر والمنتجات' : 'Confirm Deactivation' }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reactivate Store Modal -->
                <div x-show="showReactivateModal"
                     x-cloak
                     class="fixed inset-0 z-50 overflow-y-auto"
                     aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <!-- Backdrop -->
                    <div x-show="showReactivateModal"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 bg-black/80 backdrop-blur-sm transition-opacity"
                         @click="showReactivateModal = false"></div>

                    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                        <div x-show="showReactivateModal"
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             class="relative transform overflow-hidden rounded-2xl bg-[#132238] border border-[#1e3557] text-start shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6 space-y-4">

                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-2xl">play_circle</span>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-white">
                                        {{ app()->getLocale() === 'ar' ? 'إعادة تنشيط المتجر' : 'Reactivate Store' }}
                                    </h3>
                                    <p class="text-xs text-[#8B9EB7]">{{ $store->name }}</p>
                                </div>
                            </div>

                            <!-- Guidance Information Box -->
                            <div class="p-4 rounded-xl bg-blue-500/10 border border-blue-500/30 text-blue-200 text-xs space-y-2">
                                <div class="font-bold text-white flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-blue-400 text-sm">verified_user</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'سياسة حماية المخزون والأسعار:' : 'Inventory & Pricing Safety Rule:' }}</span>
                                </div>
                                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                                    {{ app()->getLocale() === 'ar'
                                        ? 'سيتم إعادة واجهة متجرك للعمل، ولكن عروض المنتجات لن يتم تفعيلها عشوائياً بدون مراجعة. ستظل المنتجات متوقفة مؤقتاً لتتمكن من مراجعة أسعارها والكميات المتوفرة بالمحل قبل إتاحتها للعملاء.'
                                        : 'Reactivating will restore your store profile, but product offers will remain paused so you can verify prices and stock before making them available.' }}
                                </p>
                                <div class="p-2.5 rounded-lg bg-[#0E1B2E]/60 text-xs text-white/90 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-emerald-400 text-sm">checklist</span>
                                    <span>{{ app()->getLocale() === 'ar' ? 'سيتم نقلك فوراً إلى صفحة مراجعة المخزون لتفعيل المنتجات الجاهزة للبيع.' : 'You will be redirected to the product inventory checklist to selectively activate items.' }}</span>
                                </div>
                            </div>

                            <!-- Actions Form -->
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="showReactivateModal = false"
                                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                                </button>
                                <form method="POST" action="{{ route($lp.'merchant.stores.activate', $store) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-sm">play_circle</span>
                                        <span>{{ app()->getLocale() === 'ar' ? 'تنشيط ومراجعة المنتجات' : 'Reactivate & Review Products' }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3">
                <div class="w-16 h-16 rounded-2xl bg-[#182a45] text-[#8B9EB7] flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-3xl">storefront</span>
                </div>
                <h3 class="text-base font-bold text-white">{{ app()->getLocale() === 'ar' ? 'لا توجد متاجر مسجلة حالياً' : 'No Stores Registered' }}</h3>
                <p class="text-xs text-[#8B9EB7] max-w-sm mx-auto">
                    {{ app()->getLocale() === 'ar' ? 'يمكنك تسجيل متجرك الجديد فور اعتماد حساب التاجر الخاص بك.' : 'Register your first store once your merchant account is verified.' }}
                </p>
            </div>
        @endforelse
    </div>
</div>
@endsection
