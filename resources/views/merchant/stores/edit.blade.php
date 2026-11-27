@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل بيانات وموقع المتجر' : 'Edit Store Details & Location')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $selectedCategoryIds = old('category_ids', $store->categories->pluck('id')->all());
    $isPublic = old('visibility', $store->visibility?->value ?? (string)$store->visibility) === 'public';
    $storeHoursMap = $store->hours->keyBy('weekday');

    $daysOfWeek = [
        ['day' => 6, 'ar' => 'السبت', 'en' => 'Saturday'],
        ['day' => 0, 'ar' => 'الأحد', 'en' => 'Sunday'],
        ['day' => 1, 'ar' => 'الإثنين', 'en' => 'Monday'],
        ['day' => 2, 'ar' => 'الثلاثاء', 'en' => 'Tuesday'],
        ['day' => 3, 'ar' => 'الأربعاء', 'en' => 'Wednesday'],
        ['day' => 4, 'ar' => 'الخميس', 'en' => 'Thursday'],
        ['day' => 5, 'ar' => 'الجمعة', 'en' => 'Friday'],
    ];
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'لوحة التحكم' : 'Dashboard' }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'merchant.stores.index') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'المتاجر المدارة' : 'Managed Stores' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'تعديل المتجر' : 'Edit Store' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'تعديل بيانات وموقع المتجر' : 'Edit Store Details & Location' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? "تحديث الاسم، العنوان التفصيلي، السوق التجاري، الأقسام، وساعات العمل لمتجر {$store->name}." : "Update the official name, physical address, commercial market, categories, and operating hours for {$store->name}." }}
            </p>
        </div>

        <a href="{{ route($lp.'merchant.stores.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition self-start sm:self-auto flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
            <span>{{ app()->getLocale() === 'ar' ? 'العودة للمتاجر' : 'Back to Stores' }}</span>
        </a>
    </div>

    <!-- Multi-Store Context Banner -->
    @if(isset($merchantStores) && $merchantStores->count() > 1)
        <div class="p-4 rounded-2xl bg-[#132238] border border-[#FEA619]/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-md">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-center justify-center text-[#FEA619] shrink-0">
                    <span class="material-symbols-outlined text-xl">store</span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-white">{{ $store->name }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#FEA619]/20 text-[#FEA619]">
                            {{ app()->getLocale() === 'ar' ? 'المتجر النشط للتعديل' : 'Active Store' }}
                        </span>
                    </div>
                    <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                        {{ $store->storeType?->name }} · {{ $store->market?->name ?? __('Standard Marketplace') }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 self-stretch sm:self-auto">
                <label class="text-xs text-[#8B9EB7] shrink-0">{{ app()->getLocale() === 'ar' ? 'تبديل المتجر:' : 'Switch Store:' }}</label>
                <select onchange="if(this.value) window.location.href=this.value" class="px-3 py-1.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-xs focus:outline-none focus:border-[#FEA619]">
                    @foreach($merchantStores as $mStore)
                        <option value="{{ route($lp.'merchant.stores.edit', $mStore) }}" {{ $mStore->id === $store->id ? 'selected' : '' }}>
                            {{ $mStore->name }} ({{ $mStore->storeType?->name ?? 'Standard' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif

    <!-- Rejection Alert Banner (If rejected) -->
    @if(($store->verification_status?->value ?? (string)$store->verification_status) === 'rejected')
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1.5">
            <div class="font-bold flex items-center gap-2 text-rose-400">
                <span class="material-symbols-outlined text-base">warning</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تم رفض توثيق المتجر من قِبل الإدارة:' : 'Store verification rejected by administration:' }}</span>
            </div>
            <p class="ps-6 text-xs leading-relaxed text-rose-200">
                {{ $store->rejection_reason ?: (app()->getLocale() === 'ar' ? 'يرجى مراجعة وتحديث صور واجهة المحل أو مستند السجل التجاري أو العنوان الدقيق ثم حفظ التعديلات لإعادة إرساله للمراجعة.' : 'Please update your storefront photo, commercial register, or precise physical location and save changes to resubmit for review.') }}
            </p>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">error</span>
                <span>{{ app()->getLocale() === 'ar' ? 'يرجى تصحيح الأخطاء التالية:' : 'Please correct the following errors:' }}</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 ps-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $storeStatusVal = $store->status?->value ?? (string)$store->status;
        $isInactive = $storeStatusVal === 'inactive';
    @endphp

    <!-- Store Operational Status & Control Card -->
    <div x-data="{ showDeactivateModal: false, showReactivateModal: false }"
         class="p-5 rounded-2xl bg-[#132238] border {{ $isInactive ? 'border-amber-500/40 bg-gradient-to-r from-[#132238] to-[#1c2230]' : 'border-[#1e3557]' }} shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl {{ $isInactive ? 'bg-amber-500/15 text-amber-400' : 'bg-emerald-500/15 text-emerald-400' }} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">{{ $isInactive ? 'pause_circle' : 'storefront' }}</span>
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-white">
                            {{ app()->getLocale() === 'ar' ? 'الحالة التشغيلية للمتجر:' : 'Store Operational Status:' }}
                        </h2>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold border {{ $isInactive ? 'bg-slate-700/60 text-slate-300 border-slate-600/50' : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' }}">
                            {{ $isInactive ? (app()->getLocale() === 'ar' ? 'متوقف مؤقتاً (غير نشط)' : 'Temporarily Deactivated') : (app()->getLocale() === 'ar' ? 'نشط ويعمل' : 'Active & Accepting Orders') }}
                        </span>
                    </div>
                    <p class="text-xs text-[#8B9EB7]">
                        @if($isInactive)
                            {{ app()->getLocale() === 'ar'
                                ? 'هذا المتجر محجوب عن المستهلكين حالياً وكافة عروض منتجاته متوقفة مؤقتاً لحماية مخزونك.'
                                : 'This store is hidden from customers and all product offers are paused to protect your stock.' }}
                        @else
                            {{ app()->getLocale() === 'ar'
                                ? 'المتجر معروض للجمهور في الشارع التجاري ومستعد لاستقبال طلبات الشراء.'
                                : 'Store is visible in the commercial street and accepting customer orders.' }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                @if($isInactive)
                    <button type="button" @click="showReactivateModal = true"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">play_circle</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'إعادة تنشيط المتجر' : 'Reactivate Store' }}</span>
                    </button>
                @else
                    <button type="button" @click="showDeactivateModal = true"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-amber-500/15 text-[#8B9EB7] hover:text-amber-400 border border-[#1e3557] hover:border-amber-500/30 transition flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">pause_circle</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'إيقاف المتجر مؤقتاً' : 'Deactivate Store' }}</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Deactivate Modal -->
        <div x-show="showDeactivateModal"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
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

                    <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs space-y-2">
                        <div class="font-bold text-white flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-amber-400 text-sm">info</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'ماذا سيحدث عند إيقاف المتجر؟' : 'What happens upon deactivation?' }}</span>
                        </div>
                        <ul class="space-y-1.5 text-xs text-[#8B9EB7] ps-1 list-disc list-inside">
                            <li><strong class="text-white">{{ app()->getLocale() === 'ar' ? 'حجب المتجر عن الشارع التجاري' : 'Storefront hidden' }}</strong></li>
                            <li><strong class="text-amber-300">{{ app()->getLocale() === 'ar' ? 'إيقاف كافة عروض المنتجات تلقائياً' : 'All active product offers paused' }}</strong></li>
                            <li><strong class="text-emerald-400">{{ app()->getLocale() === 'ar' ? 'بيانات المخزون والأسعار محفوظة 100%' : 'All stock data preserved' }}</strong></li>
                        </ul>
                    </div>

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
                                <span>{{ app()->getLocale() === 'ar' ? 'تأكيد إيقاف المتجر' : 'Confirm Deactivation' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reactivate Modal -->
        <div x-show="showReactivateModal"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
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

                    <div class="p-4 rounded-xl bg-blue-500/10 border border-blue-500/30 text-blue-200 text-xs space-y-2">
                        <p class="text-xs text-[#8B9EB7] leading-relaxed">
                            {{ app()->getLocale() === 'ar'
                                ? 'سيتم تنشيط المتجر، وستظل عروض المنتجات متوقفة مؤقتاً لتتمكن من مراجعة جاهزيتها وأسعارها بدقة.'
                                : 'Store will be reactivated, and product offers will remain paused for your review.' }}
                        </p>
                    </div>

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

    <form method="POST" action="{{ route($lp.'merchant.stores.update', $store) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Store Type & Commercial Categories -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4" id="store-type-category-section"
             data-type-presets='@json($storeTypes->mapWithKeys(fn($t) => [$t->id => $t->getPresetCategoryIds()]))'>
            <div class="flex items-center justify-between pb-2 border-b border-[#1e3557]">
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">1</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'نوع المتجر والأقسام التجارية' : 'Store Type & Product Categories' }}</span>
                </h2>
                <span class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'تحديد تخصص المتجر' : 'Category Specialization' }}</span>
            </div>

            <!-- Store Type Selection -->
            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-2">{{ app()->getLocale() === 'ar' ? 'نوع النشاط التجاري' : 'Business & Store Type' }}</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($storeTypes as $type)
                        <label class="relative flex items-start gap-3 p-3.5 rounded-xl border border-[#1e3557] bg-[#0E1B2E] cursor-pointer hover:border-[#E89725]/50 transition has-[:checked]:border-[#E89725] has-[:checked]:bg-[#E89725]/10">
                            <input type="radio" name="store_type_id" value="{{ $type->id }}" class="mt-1 text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557] store-type-radio" {{ old('store_type_id', $store->store_type_id) == $type->id ? 'checked' : '' }}>
                            <div class="space-y-0.5">
                                <div class="text-xs font-bold text-white">{{ $type->name }}</div>
                                <div class="text-[11px] text-[#8B9EB7] leading-relaxed">{{ $type->description }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Category Eligibility Scope Toggle -->
            @php
                $currentScope = old('category_scope', $store->category_scope ?? 'preset');
            @endphp
            <div class="pt-2 border-t border-[#1e3557]/60">
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-2">
                    {{ app()->getLocale() === 'ar' ? 'نطاق الأقسام المسموح بيعها في هذا المتجر' : 'Category Eligibility Scope' }}
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-[#1e3557] bg-[#0E1B2E] cursor-pointer hover:border-[#E89725]/50 transition has-[:checked]:border-[#E89725] has-[:checked]:bg-[#E89725]/10">
                        <input type="radio" name="category_scope" value="preset" class="mt-0.5 text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557] category-scope-radio" {{ $currentScope === 'preset' ? 'checked' : '' }}>
                        <div>
                            <span class="text-xs font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'تلقائي: جميع أقسام نوع المتجر (موصى به)' : 'Preset: All Permitted Categories (Recommended)' }}</span>
                            <span class="text-[11px] text-[#8B9EB7] block mt-0.5">{{ app()->getLocale() === 'ar' ? 'يشمل تلقائياً جميع الأقسام المسموح بها لنوع النشاط مع فروعها الحالية والمستقبلية.' : 'Automatically includes all allowed categories and descendant branches.' }}</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-[#1e3557] bg-[#0E1B2E] cursor-pointer hover:border-[#E89725]/50 transition has-[:checked]:border-[#E89725] has-[:checked]:bg-[#E89725]/10">
                        <input type="radio" name="category_scope" value="custom" class="mt-0.5 text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557] category-scope-radio" {{ $currentScope === 'custom' ? 'checked' : '' }}>
                        <div>
                            <span class="text-xs font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'مخصص: تحديد أقسام معينة يدوياً' : 'Custom: Select Specific Categories' }}</span>
                            <span class="text-[11px] text-[#8B9EB7] block mt-0.5">{{ app()->getLocale() === 'ar' ? 'اختر يدوياً الأقسام التي ترغب بعرضها فقط من ضمن الحزمة المسموح بها.' : 'Manually pick specific categories from the permitted preset list.' }}</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Commercial Categories Multi-Select -->
            <div class="pt-1" id="custom-categories-container" style="{{ $currentScope === 'preset' ? 'display: none;' : '' }}">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7]">
                        {{ app()->getLocale() === 'ar' ? 'الأقسام والتصنيفات المحددة لهذا المتجر' : 'Selected Product Categories' }}
                    </label>
                    <span class="text-[10px] text-[#FEA619] bg-[#FEA619]/10 px-2 py-0.5 rounded border border-[#FEA619]/20 font-bold">
                        {{ app()->getLocale() === 'ar' ? 'محددة من حزمة نوع المتجر' : 'Filtered by Store Type' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5" id="category-checkboxes-container">
                    @foreach($categories as $cat)
                        @php
                            $checked = in_array($cat->id, (array)$selectedCategoryIds);
                        @endphp
                        <label data-category-id="{{ $cat->id }}" class="category-checkbox-wrapper flex items-center gap-2 p-2.5 rounded-xl border border-[#1e3557] bg-[#0E1B2E] hover:border-[#E89725]/40 cursor-pointer transition has-[:checked]:border-[#E89725] has-[:checked]:bg-[#E89725]/10">
                            <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" class="category-item-checkbox rounded text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557]" {{ $checked ? 'checked' : '' }}>
                            <span class="text-xs font-medium text-white truncate">{{ app()->getLocale() === 'ar' ? $cat->name_ar : ($cat->name_en ?? $cat->name_ar) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 2. Basic Store Info & Contacts -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2 pb-2 border-b border-[#1e3557]">
                <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">2</span>
                <span>{{ app()->getLocale() === 'ar' ? 'اسم المتجر وبيانات التواصل والعرض' : 'Store Name, Contacts & Visibility' }}</span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم المتجر (بالعربية) *' : 'Store Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $store->name_ar) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم المتجر (بالإنجليزية)' : 'Store Name (English)' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $store->name_en) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'وصف المتجر ونشاطه' : 'Store Description' }}</label>
                    <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">{{ old('description', $store->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'هاتف التواصل بالمحل' : 'Contact Phone' }}</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', $store->contact_phone) }}" dir="ltr"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>

                <!-- Store Visibility Switch -->
                <div class="sm:col-span-2 p-3.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold text-white flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[#E89725] text-base">visibility</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'ظهور المتجر في المنصة' : 'Storefront Visibility' }}</span>
                        </div>
                        <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                            {{ app()->getLocale() === 'ar' ? 'حدد ما إذا كان المتجر معروضاً ومتاحاً لزبائن السوق الشعبي أو مخفياً مؤقتاً لأعمال الجرد والصيانة.' : 'Choose whether the store is publicly discoverable or temporarily hidden for stocktaking.' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-white">
                            <input type="radio" name="visibility" value="public" class="text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557]" {{ $isPublic ? 'checked' : '' }}>
                            <span>{{ app()->getLocale() === 'ar' ? 'معروض للجمهور' : 'Public' }}</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-white">
                            <input type="radio" name="visibility" value="hidden" class="text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557]" {{ ! $isPublic ? 'checked' : '' }}>
                            <span>{{ app()->getLocale() === 'ar' ? 'مخفي مؤقتاً' : 'Hidden' }}</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Location, Market & Dynamic City Dropdown -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#1e3557]">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-[#fea619]/10 text-[#fea619] text-xs font-bold flex items-center justify-center border border-[#fea619]/20">3</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي والشارع التجاري' : 'Location & Commercial Market' }}</span>
                    </h2>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ app()->getLocale() === 'ar' ? 'حدد موقع محلك بدقة لتسهيل وصول مندوبي التوصيل والزبائن عبر خرائط الشارع التجاري.' : 'Pinpoint your exact storefront location on the street map for couriers and marketplace shoppers.' }}
                    </p>
                </div>

                <button type="button" id="btn-open-store-map"
                        class="px-4 py-2 rounded-xl bg-[#fea619] hover:bg-[#e69512] text-[#091426] font-bold text-xs flex items-center justify-center gap-1.5 shadow-md transition-all active:scale-95 cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-base">pin_drop</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'تحديد موقع المحل على الخريطة' : 'Pin Store Location on Map' }}</span>
                </button>
            </div>

            <!-- Map Location Status Preview Banner -->
            <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-[#fea619] shrink-0">
                        <span class="material-symbols-outlined text-xl">storefront</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-white" id="preview-store-address">{{ $store->location?->address_text ?? ($store->market?->name ?? 'Commercial Street') }}</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-400 bg-emerald-950/60 border border-emerald-500/30 px-2 py-0.5 rounded">
                                <span class="material-symbols-outlined text-xs">verified</span>
                                <span>{{ $store->location?->latitude ? (app()->getLocale() === 'ar' ? 'الإحداثيات محددة' : 'GPS Pinned') : (app()->getLocale() === 'ar' ? 'إحداثيات تقديرية' : 'Estimated GPS') }}</span>
                            </span>
                        </div>
                        <p class="text-[11px] text-[#8B9EB7] mt-0.5 font-mono" id="preview-store-coords">
                            {{ $store->location?->latitude ? "GPS: {$store->location->latitude}, {$store->location->longitude}" : (app()->getLocale() === 'ar' ? 'انقر على الزر لتحديد موقع المحل على خريطة القاهرة' : 'Click the button to pin your storefront on Cairo street map') }}
                        </p>
                    </div>
                </div>

                <span class="text-[11px] text-slate-400 font-medium">
                    {{ $store->market?->name }} · {{ $store->district ?? 'Central Cairo' }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'السوق التجاري *' : 'Commercial Market *' }}</label>
                    <select name="market_id" id="market_select" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]">
                        <option value="" disabled {{ old('market_id', $store->market_id) ? '' : 'selected' }}>{{ app()->getLocale() === 'ar' ? '-- اختر السوق التجاري --' : '-- Select Commercial Market --' }}</option>
                        @foreach($markets as $market)
                            <option value="{{ $market->id }}"
                                    data-city-id="{{ $market->city_id }}"
                                    data-gov-id="{{ $market->city?->governorate_id }}"
                                    data-city-name="{{ $market->city?->name }}"
                                    {{ old('market_id', $store->market_id) == $market->id ? 'selected' : '' }}>
                                {{ $market->name }}
                                @if(app()->getLocale() === 'ar' && $market->name_en)
                                    ({{ $market->name_en }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المحافظة' : 'Governorate' }}</label>
                    <select name="governorate_id" id="governorate_select" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]">
                        <option value="">{{ app()->getLocale() === 'ar' ? '-- اختر المحافظة --' : '-- Select Governorate --' }}</option>
                        @foreach($governorates as $gov)
                            <option value="{{ $gov->id }}" {{ old('governorate_id', $store->governorate_id) == $gov->id ? 'selected' : '' }}>
                                {{ $gov->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Hidden district input for automated geographic resolution -->
                <input type="hidden" name="district" id="store-district-input" value="{{ old('district', $store->district) }}">

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'العنوان التفصيلي للمحل *' : 'Full Street Address *' }}</label>
                    <input type="text" name="address_text" id="store-address-input" value="{{ old('address_text', $store->location?->address_text) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'رقم المحل، اسم العمارة، الشارع المتفرع...' : 'Store number, building, landmark...' }}">
                </div>

                <input type="hidden" name="latitude" id="store-lat-input" value="{{ old('latitude', $store->location?->latitude ?? '30.049444') }}">
                <input type="hidden" name="longitude" id="store-lng-input" value="{{ old('longitude', $store->location?->longitude ?? '31.248611') }}">
                <input type="hidden" name="plus_code" id="store-plus-code-input" value="{{ old('plus_code', $store->location?->plus_code) }}">

                <!-- Direct Google Maps Navigation Link & Location Summary -->
                <div class="sm:col-span-2">
                    <div class="p-3.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-center justify-center flex-shrink-0 text-[#FEA619]">
                                <span class="material-symbols-outlined text-base">pin_drop</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-white">{{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي للمحل' : 'Physical Store Coordinates' }}</span>
                                <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'يتم حفظ الموقع ورمز بلس كود تلقائياً لتمكين مناديب التوصيل من الوصول لباب محلك بدقة.' : 'Location and Plus Code are stored internally for fast courier routing and customer navigation.' }}
                                </p>
                            </div>
                        </div>
                        @if(!empty($store->location?->latitude) && !empty($store->location?->longitude))
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $store->location->latitude }},{{ $store->location->longitude }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="px-3.5 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-[#FEA619] hover:text-amber-300 transition flex items-center gap-1.5 self-stretch sm:self-auto justify-center">
                                <span class="material-symbols-outlined text-sm">open_in_new</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'فتح في خرائط Google' : 'Open in Google Maps' }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Visuals & Brand Assets with Live Previews -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-5">
            <div class="pb-2 border-b border-[#1e3557]">
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">4</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'صور وهوية المتجر' : 'Store Visuals & Brand Assets' }}</span>
                </h2>
                <p class="text-xs text-[#8B9EB7] mt-1">
                    {{ app()->getLocale() === 'ar' ? 'قم بإدارة شعار المتجر، صورة واجهة المحل، والصور الداخلية للمعروضات.' : 'Manage store logo, storefront facade photo, and interior display photos.' }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <!-- Store Logo -->
                <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-white flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[#E89725] text-sm">badge</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'شعار المتجر (Logo)' : 'Store Logo' }}</span>
                        </label>
                        @if($store->logo_key)
                            <span class="text-[10px] text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md font-semibold border border-emerald-500/20">
                                {{ app()->getLocale() === 'ar' ? 'مرفوع مسبقاً' : 'Active File' }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-16 h-16 rounded-xl bg-[#132238] border border-[#1e3557] overflow-hidden flex items-center justify-center shrink-0" id="preview-box-logo">
                            @if($store->logo_key)
                                <img src="{{ route($lp.'merchant.stores.photo', [$store, 'logo']) }}" class="w-full h-full object-cover" alt="Store Logo" />
                            @else
                                <span class="material-symbols-outlined text-2xl text-[#8B9EB7]">image</span>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" name="logo_file" id="input-logo-file" accept="image/*"
                                   class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                            <p class="text-[10px] text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'PNG, JPG بحد أقصى 5 ميجابايت' : 'PNG, JPG max 5MB' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Storefront Photo -->
                <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-white flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[#E89725] text-sm">storefront</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'صورة واجهة المحل (Storefront)' : 'Storefront Photo' }}</span>
                        </label>
                        @if($store->storefront_photo_key)
                            <span class="text-[10px] text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md font-semibold border border-emerald-500/20">
                                {{ app()->getLocale() === 'ar' ? 'مرفوعة مسبقاً' : 'Active File' }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-16 h-16 rounded-xl bg-[#132238] border border-[#1e3557] overflow-hidden flex items-center justify-center shrink-0" id="preview-box-storefront">
                            @if($store->storefront_photo_key)
                                <img src="{{ route($lp.'merchant.stores.photo', [$store, 'storefront']) }}" class="w-full h-full object-cover" alt="Storefront" />
                            @else
                                <span class="material-symbols-outlined text-2xl text-[#8B9EB7]">storefront</span>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" name="storefront_file" id="input-storefront-file" accept="image/*"
                                   class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                            <p class="text-[10px] text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'واجهة المحل واللافتة بالكامل' : 'Full facade & signage image' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Interior Photo -->
                <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-white flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[#E89725] text-sm">inventory_2</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'صورة داخلية للمحل' : 'Interior Photo' }}</span>
                        </label>
                        @if($store->interior_photo_key)
                            <span class="text-[10px] text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md font-semibold border border-emerald-500/20">
                                {{ app()->getLocale() === 'ar' ? 'مرفوعة مسبقاً' : 'Active File' }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-16 h-16 rounded-xl bg-[#132238] border border-[#1e3557] overflow-hidden flex items-center justify-center shrink-0" id="preview-box-interior">
                            @if($store->interior_photo_key)
                                <img src="{{ route($lp.'merchant.stores.photo', [$store, 'interior']) }}" class="w-full h-full object-cover" alt="Interior Photo" />
                            @else
                                <span class="material-symbols-outlined text-2xl text-[#8B9EB7]">store</span>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" name="interior_file" id="input-interior-file" accept="image/*"
                                   class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                            <p class="text-[10px] text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'صورة المعروضات والرفوف' : 'Displays & aisles visual' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit & Actions -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route($lp.'merchant.stores.index') }}" class="px-5 py-2.5 rounded-xl font-semibold text-xs text-[#8B9EB7] hover:text-white transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" class="px-7 py-2.5 rounded-xl font-bold text-xs bg-[#fea619] hover:bg-[#e69512] text-[#091426] transition shadow-md cursor-pointer flex items-center gap-2">
                <span class="material-symbols-outlined text-base">save</span>
                <span>{{ app()->getLocale() === 'ar' ? 'حفظ التعديلات' : 'Save Changes' }}</span>
            </button>
        </div>
    </form>
</div>

<!-- ========================================================================= -->
<!-- STITCH MERCHANT STORE LOCATION PICKER MODAL -->
<!-- ========================================================================= -->
<div id="store-map-modal"
     aria-labelledby="store-modal-headline"
     aria-modal="true"
     role="dialog"
     class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-sm hidden">

    <div class="relative w-full max-w-4xl bg-[#091426] border border-[#1c2d42] rounded-2xl shadow-2xl flex flex-col overflow-hidden max-h-[92vh] animate-in fade-in zoom-in-95 duration-200">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-[#0d1c2d] border-b border-[#1c2d42] shrink-0">
            <h3 class="text-base font-bold text-white tracking-tight flex items-center gap-2" id="store-modal-headline">
                <span class="material-symbols-outlined text-[#fea619] text-xl">storefront</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تحديد موقع واجهة المحل على خريطة الشارع التجاري' : 'Pin Storefront Location on Market Map' }}</span>
            </h3>
            <button type="button" id="btn-close-store-modal" aria-label="Close modal"
                    class="w-8 h-8 rounded-lg bg-[#142336] hover:bg-[#1e314b] text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <!-- Map Viewport -->
        <div class="relative flex-1 min-h-[380px] sm:min-h-[420px] bg-[#1a293c] overflow-hidden">
            <!-- Search & GPS Floating Overlay -->
            <div class="absolute top-4 start-4 end-4 z-20 flex flex-col sm:flex-row items-center gap-2.5">
                <div id="autocomplete-slot-store" class="relative flex-1 w-full shadow-xl">
                    <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-slate-400">
                        <span class="material-symbols-outlined text-lg">search</span>
                    </span>
                    <input id="store-map-search-input"
                           type="text"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث عن الشارع، السوق التجاري، مبنى المحل...' : 'Search for street, commercial market, store building...' }}"
                           value="{{ $store->location?->address_text ?? ($store->market?->name ?? 'Abdel Aziz Street, Cairo') }}"
                           class="w-full ps-10 pe-4 py-2.5 text-xs sm:text-sm bg-[#0d1c2d]/95 hover:bg-[#0d1c2d] focus:bg-[#0d1c2d] text-white placeholder-slate-400 rounded-xl border border-[#1c2d42] focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619] outline-none shadow-lg transition-all">
                </div>

                <button type="button" id="btn-store-gps"
                        class="w-full sm:w-auto shrink-0 px-4 py-2.5 bg-[#142336]/95 hover:bg-[#1e314b] border border-[#2563EB]/40 hover:border-[#2563EB] text-[#38bdf8] hover:text-sky-300 text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-lg backdrop-blur-md transition-all active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-base">my_location</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'موقع المحل الحالي (GPS)' : 'Store GPS Location' }}</span>
                </button>
            </div>

            <!-- Live Dynamic Google Map Surface -->
            <div id="gmap-viewport-merchant-store" class="absolute inset-0 z-10 w-full h-full"></div>

            <!-- Vector Map Viewport (Fallback Container) -->
            <div id="merchant-google-map-container" class="absolute inset-0 bg-[#122131]"
                 style="background-image: radial-gradient(circle at 50% 50%, rgba(254, 166, 25, 0.05) 0%, transparent 60%), linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px), linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px); background-size: 100% 100%, 48px 48px, 48px 48px;">
                <svg class="w-full h-full" preserveAspectRatio="xMidYMid slice" viewBox="0 0 900 500" xmlns="http://www.w3.org/2000/svg">
                    <rect fill="#152233" stroke="#1e334d" height="90" rx="8" width="180" x="50" y="40"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="120" rx="8" width="220" x="260" y="30"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="90" rx="310" width="310" x="520" y="50"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="150" rx="8" width="170" x="70" y="160"></rect>
                    <rect fill="#143336" stroke="#1b4b4e" height="110" rx="8" width="150" x="270" y="180"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="140" rx="8" width="210" x="470" y="170"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="130" rx="8" width="200" x="60" y="340"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="140" rx="8" width="230" x="290" y="320"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="130" rx="8" width="290" x="550" y="330"></rect>

                    <path stroke="#253952" stroke-width="2.5" d="M 50 140 L 850 135"></path>
                    <path stroke="#253952" stroke-width="2.5" d="M 60 320 L 850 310"></path>
                    <path stroke="#2e4460" stroke-width="8" stroke-linecap="round" d="M 120 490 L 460 250 L 780 40"></path>
                    <path stroke="#3c5475" stroke-width="4.5" stroke-linecap="round" d="M 120 490 L 460 250 L 780 40"></path>

                    <g transform="translate(460, 250)">
                        <circle cx="0" cy="0" fill="#fea619" r="14" opacity="0.3"></circle>
                        <circle cx="0" cy="0" fill="#fea619" r="8"></circle>
                    </g>
                </svg>
            </div>

            <!-- Central Storefront Pin (Fallback Mode) -->
            <div id="fallback-store-marker-pin" class="absolute inset-0 flex items-center justify-center pointer-events-none z-30">
                <div class="relative flex flex-col items-center -translate-y-6">
                    <div class="bg-[#051424] text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-2xl border border-[#fea619] flex items-center gap-1.5 whitespace-nowrap">
                        <span class="material-symbols-outlined text-sm text-[#fea619]">storefront</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'واجهة المحل التجاري' : 'Storefront Entrance' }}</span>
                    </div>
                    <div class="w-3 h-3 bg-[#051424] border-e border-b border-[#fea619] transform rotate-45 -mt-1.5 shadow-md"></div>
                    <div class="mt-1 relative flex items-center justify-center">
                        <div class="w-8 h-8 rounded-full bg-[#fea619] flex items-center justify-center shadow-2xl border-2 border-white animate-pulse">
                            <span class="material-symbols-outlined text-sm text-[#091426] font-bold">store</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attribution Bar -->
            <div class="absolute bottom-2 start-3 z-20 text-[10px] text-slate-400 font-semibold bg-[#091426]/90 px-2.5 py-0.5 rounded backdrop-blur-sm border border-[#1c2d42]/60">
                Google Maps Platform • Commercial Street Map • gmp_git_agentskills_v1
            </div>
        </div>

        <!-- Footer Confirmation -->
        <div class="p-4 sm:p-5 bg-[#0d1c2d] border-t border-[#1c2d42] flex flex-col sm:flex-row sm:items-center justify-between gap-4 shrink-0">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-[#38bdf8]">
                    {{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي المحدد' : 'Selected Store Location' }}
                </p>
                <h4 id="store-modal-summary-title" class="text-sm font-bold text-white mt-0.5">
                    {{ $store->name }} — {{ $store->market?->name }}
                </h4>
                <p id="store-modal-summary-coords" class="text-xs text-slate-400 font-mono">
                    {{ $store->location?->latitude ?? '30.049444' }}, {{ $store->location?->longitude ?? '31.248611' }}
                </p>
            </div>

            <button type="button" id="btn-confirm-store-location"
                    class="w-full sm:w-auto px-7 py-3 text-xs sm:text-sm font-extrabold text-[#091426] bg-[#fea619] hover:bg-[#e69512] active:scale-95 rounded-xl shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer">
                <span>{{ app()->getLocale() === 'ar' ? 'تأكيد موقع المحل' : 'CONFIRM STORE LOCATION' }}</span>
                <span class="material-symbols-outlined text-base rtl:rotate-180">check</span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/google-maps-manager.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------
    // Dynamic Store Type & Category Preset Auto-Filter
    // -------------------------------------------------------------
    const storeTypeSection = document.getElementById('store-type-category-section');
    const typePresets = storeTypeSection ? JSON.parse(storeTypeSection.getAttribute('data-type-presets') || '{}') : {};
    const categoryWrappers = document.querySelectorAll('.category-checkbox-wrapper');
    const storeTypeRadios = document.querySelectorAll('.store-type-radio');

    function applyStoreTypePreset(typeId, autoCheck = false) {
        if (!typeId) return;
        const allowedIds = (typePresets[typeId] || []).map(id => parseInt(id));

        categoryWrappers.forEach(wrapper => {
            const catId = parseInt(wrapper.getAttribute('data-category-id'));
            const checkbox = wrapper.querySelector('.category-item-checkbox');
            const isAllowed = allowedIds.length === 0 || allowedIds.includes(catId);

            if (isAllowed) {
                wrapper.classList.remove('hidden');
                if (autoCheck) {
                    checkbox.checked = true;
                }
            } else {
                wrapper.classList.add('hidden');
                checkbox.checked = false;
            }
        });
    }

    storeTypeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.checked) {
                applyStoreTypePreset(this.value, true);
            }
        });
        if (radio.checked) {
            applyStoreTypePreset(radio.value, false);
        }
    });

    const scopeRadios = document.querySelectorAll('.category-scope-radio');
    const customContainer = document.getElementById('custom-categories-container');
    scopeRadios.forEach(r => {
        r.addEventListener('change', function() {
            if (this.checked && this.value === 'custom') {
                if (customContainer) customContainer.style.display = '';
            } else if (this.checked && this.value === 'preset') {
                if (customContainer) customContainer.style.display = 'none';
            }
        });
    });

    // -------------------------------------------------------------
    // Commercial Market Auto-Sync
    // -------------------------------------------------------------
    const marketSelect = document.getElementById('market_select');
    const govSelect = document.getElementById('governorate_select');
    const districtInput = document.getElementById('store-district-input');

    function syncMarketLocation() {
        if (!marketSelect) return;
        const selectedOpt = marketSelect.options[marketSelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value) return;

        const targetGovId = selectedOpt.getAttribute('data-gov-id');
        const targetCityName = selectedOpt.getAttribute('data-city-name');

        if (targetGovId && govSelect) {
            govSelect.value = targetGovId;
        }
        if (districtInput && targetCityName) {
            districtInput.value = targetCityName;
        }
    }

    if (marketSelect) {
        marketSelect.addEventListener('change', syncMarketLocation);
    }

    // -------------------------------------------------------------
    // Live Image Upload Previews
    // -------------------------------------------------------------
    function setupImagePreview(inputId, boxId) {
        const input = document.getElementById(inputId);
        const box = document.getElementById(boxId);
        if (!input || !box) return;

        input.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    box.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover rounded-xl" alt="Preview" />`;
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    setupImagePreview('input-logo-file', 'preview-box-logo');
    setupImagePreview('input-storefront-file', 'preview-box-storefront');
    setupImagePreview('input-interior-file', 'preview-box-interior');


    // -------------------------------------------------------------
    // Google Maps Integration & Location Picker
    // -------------------------------------------------------------
    const mapsApiKey = @json(config('services.google.maps_api_key'));
    const mapsMapId = @json(config('services.google.maps_map_id', 'DEMO_MAP_ID'));
    const currentLocale = @json(app()->getLocale());

    const modal = document.getElementById('store-map-modal');
    const btnOpen = document.getElementById('btn-open-store-map');
    const btnClose = document.getElementById('btn-close-store-modal');
    const btnConfirm = document.getElementById('btn-confirm-store-location');
    const btnGps = document.getElementById('btn-store-gps');
    const searchInput = document.getElementById('store-map-search-input');

    const latInput = document.getElementById('store-lat-input');
    const lngInput = document.getElementById('store-lng-input');
    const addressInput = document.getElementById('store-address-input');

    const previewAddress = document.getElementById('preview-store-address');
    const previewCoords = document.getElementById('preview-store-coords');
    const summaryTitle = document.getElementById('store-modal-summary-title');
    const summaryCoords = document.getElementById('store-modal-summary-coords');

    let merchantMapPicker = null;
    if (mapsApiKey && window.GoogleMapPicker) {
        merchantMapPicker = new window.GoogleMapPicker({
            apiKey: mapsApiKey,
            mapId: mapsMapId,
            locale: currentLocale,
            containerId: 'gmap-viewport-merchant-store',
            fallbackContainerId: 'fallback-store-marker-pin',
            initialLat: parseFloat(latInput ? latInput.value : 30.049444) || 30.049444,
            initialLng: parseFloat(lngInput ? lngInput.value : 31.248611) || 31.248611,
            zoom: 16,
            pinLabel: @json($store->name ?? 'Storefront Entrance'),
            latInputId: 'store-lat-input',
            lngInputId: 'store-lng-input',
            plusCodeInputId: 'store-plus-code-input',
            plusCodeDisplayId: 'store-display-plus-code',
            searchInputId: 'store-map-search-input',
            autocompleteSlotId: 'autocomplete-slot-store',
            streetInputId: 'store-address-input',
            districtInputId: 'store-district-input',
            summaryDistrictId: 'store-modal-summary-title',
            summaryLocationId: 'store-modal-summary-coords',
            onLocationChanged: function(data) {
                if (previewAddress && data.formattedAddress) {
                    previewAddress.textContent = data.formattedAddress;
                }
                if (previewCoords && data.plusCode) {
                    previewCoords.textContent = 'Plus Code: ' + data.plusCode;
                } else if (previewCoords && data.lat && data.lng) {
                    previewCoords.textContent = 'GPS: ' + parseFloat(data.lat).toFixed(6) + ', ' + parseFloat(data.lng).toFixed(6);
                }
            }
        });
        merchantMapPicker.init();
    }

    function openModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (merchantMapPicker) {
            merchantMapPicker.refresh();
        }
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (btnOpen) btnOpen.addEventListener('click', openModal);
    if (btnClose) btnClose.addEventListener('click', closeModal);

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });
    }

    document.addEventListener('keydown', function(e) {
        if (modal && e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    if (btnConfirm) {
        btnConfirm.addEventListener('click', function () {
            const currentSearch = searchInput ? searchInput.value.trim() : '';
            if (currentSearch && (!addressInput.value || addressInput.value.trim() === '')) {
                addressInput.value = currentSearch;
            }

            if (previewAddress && addressInput.value) {
                previewAddress.textContent = addressInput.value;
            }

            if (previewCoords && latInput && lngInput) {
                previewCoords.textContent = 'GPS: ' + latInput.value + ', ' + lngInput.value;
            }

            closeModal();
        });
    }

    // Geolocation GPS
    if (btnGps) {
        btnGps.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }

            btnGps.classList.add('opacity-70');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnGps.classList.remove('opacity-70');
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    if (latInput) latInput.value = lat;
                    if (lngInput) lngInput.value = lng;
                    if (summaryCoords) summaryCoords.textContent = lat + ', ' + lng;
                    if (summaryTitle) summaryTitle.textContent = 'GPS: ' + lat + ', ' + lng;

                    if (merchantMapPicker) {
                        merchantMapPicker.setPosition(lat, lng, true);
                    }
                },
                function (err) {
                    btnGps.classList.remove('opacity-70');
                    alert('Could not retrieve current location.');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }
});
</script>
@endpush
@endsection
