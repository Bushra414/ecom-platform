@extends('store.layout.app')

@section('title', (app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?? $market->name_ar)) . ' — شعبياتي')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-[#8B9EB7]">
        <a href="{{ url('/') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home' }}</a>
        <span>/</span>
        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'markets') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الأسواق' : 'Markets' }}</a>
        <span>/</span>
        <span class="text-gray-900 dark:text-white font-bold">{{ $market->name_ar }}</span>
    </div>

    <!-- Street Hub Hero -->
    <div class="p-8 sm:p-12 rounded-3xl bg-[#0E1B2E] text-white border border-[#1e3557] space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E89725] text-[#0E1B2E]">
                        {{ app()->getLocale() === 'ar' ? 'سوق تجاري رائد' : 'Flagship Commercial District' }}
                    </span>
                    <span class="text-xs text-[#8B9EB7]">{{ $market->stores->count() }} {{ app()->getLocale() === 'ar' ? 'محل معتمد على الأرض' : 'Physical Shops' }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold">{{ $market->name_ar }}</h1>
                <p class="text-sm text-[#8B9EB7] max-w-2xl leading-relaxed">
                    {{ $market->description_ar ?? 'سوق ومحلات شارع عبد العزيز بقلب القاهرة — المركز الأول لتجارة الإلكترونيات والهواتف والأجهزة المنزلية في مصر.' }}
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557] text-xs space-y-2 shrink-0">
                <div class="flex items-center gap-2 text-white font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>{{ app()->getLocale() === 'ar' ? 'المحلات مفتوحة الآن' : 'Stores Open Today' }}</span>
                </div>
                <div class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'من 10:00 صباحاً حتى 11:30 مساءً' : '10:00 AM – 11:30 PM' }}</div>
                <div class="text-[11px] text-[#E89725]">{{ app()->getLocale() === 'ar' ? 'استلام فوري متاح من فروع الشارع' : 'Counter pickup available' }}</div>
            </div>
        </div>
    </div>

    <!-- Stores on this Commercial Street -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                {{ app()->getLocale() === 'ar' ? 'محلات ومعارض ' . $market->name_ar : 'Stores on ' . $market->name_en }}
            </h2>
            <span class="text-xs text-gray-500 dark:text-[#8B9EB7]">{{ $market->stores->count() }} {{ app()->getLocale() === 'ar' ? 'محل مسجل' : 'Stores' }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($market->stores as $store)
                <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] hover:border-[#E89725] dark:hover:border-[#E89725] transition flex flex-col justify-between group shadow-sm">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                {{ app()->getLocale() === 'ar' ? 'محل موثق' : 'Verified Shop' }}
                            </span>
                            <span class="text-xs text-gray-400 dark:text-[#8B9EB7] font-mono">ID: {{ substr($store->public_id, -6) }}</span>
                        </div>

                        <h3 class="text-lg font-bold text-gray-900 dark:text-white group-hover:text-[#E89725] transition">
                            {{ $store->name_ar }}
                        </h3>

                        <p class="text-xs text-gray-500 dark:text-[#8B9EB7] flex items-start gap-1.5">
                            <svg class="w-4 h-4 text-[#5D7290] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>{{ $store->location?->address_text ?? 'شارع عبد العزيز، العتبة، القاهرة' }}</span>
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-[#1e3557] flex items-center justify-between">
                        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'stores/' . $store->slug) }}"
                           class="text-xs font-bold text-[#E89725] hover:underline flex items-center gap-1">
                            <span>{{ app()->getLocale() === 'ar' ? 'تصفح عروض ومخزون المحل' : 'View Store Stock' }}</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-12 text-center rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557]">
                    <p class="text-sm text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'جاري توثيق وإضافة أولى المحلات في هذا الشارع التجاري.' : 'Stores are currently onboarding for this district.' }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

