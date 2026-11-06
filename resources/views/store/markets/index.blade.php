@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'دليل الشوارع والأسواق التجارية — شعبياتي' : 'Commercial Districts — Shaabyati')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Hero Banner -->
    <div class="p-8 sm:p-12 rounded-3xl bg-[#0E1B2E] text-white relative overflow-hidden border border-[#1e3557]">
        <div class="relative z-10 max-w-2xl space-y-4">
            <span class="px-3.5 py-1 rounded-full text-xs font-bold bg-[#E89725] text-[#0E1B2E]">
                {{ app()->getLocale() === 'ar' ? 'التسوق من شوارع مصر التجارية' : 'Shop Iconic Physical Markets' }}
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                {{ app()->getLocale() === 'ar' ? 'دليل الأسواق والشوارع التجارية' : 'Commercial Districts & Street Hubs' }}
            </h1>
            <p class="text-sm sm:text-base text-[#8B9EB7] leading-relaxed">
                {{ app()->getLocale() === 'ar' ? 'اكتشف أشهر الشوارع التجارية المتخصصة في مصر. تسوق من محلات شارع عبد العزيز للإلكترونيات والأجهزة مباشرة مع ضمان الاستلام الفوري أو التوصيل لباب بيتك.' : 'Explore specialized commercial streets in Egypt. Shop directly from physical stores on Abdel Aziz Street with instant pickup or home delivery.' }}
            </p>
        </div>
    </div>

    <!-- Markets Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($markets as $market)
            <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'markets/' . $market->slug) }}"
               class="group p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] hover:border-[#E89725] dark:hover:border-[#E89725] shadow-sm hover:shadow-xl transition flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            {{ app()->getLocale() === 'ar' ? 'شارع تجاري مفتوح' : 'Open Market' }}
                        </span>
                        <span class="text-xs font-bold text-[#E89725] bg-[#E89725]/10 px-2.5 py-1 rounded-xl">
                            {{ $market->stores_count ?? 0 }} {{ app()->getLocale() === 'ar' ? 'محل معتمد' : 'Verified Stores' }}
                        </span>
                    </div>

                    <h2 class="text-xl font-bold text-gray-900 dark:text-white group-hover:text-[#E89725] transition">
                        {{ app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?? $market->name_ar) }}
                    </h2>

                    <p class="text-xs text-gray-500 dark:text-[#8B9EB7] line-clamp-3 leading-relaxed">
                        {{ app()->getLocale() === 'ar' ? ($market->description_ar ?? 'سوق تجاري متخصص يضم مئات المحلات والمعارض المتنافسة بأفضل الأسعار الحقيقية.') : ($market->description_en ?? 'Specialized physical street market offering authentic prices directly from local store counters.') }}
                    </p>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100 dark:border-[#1e3557] flex items-center justify-between text-xs font-bold text-[#E89725]">
                    <span>{{ app()->getLocale() === 'ar' ? 'تصفح محلات وعروض الشارع ←' : 'Explore Street Stores & Deals →' }}</span>
                </div>
            </a>
        @empty
            <div class="col-span-full p-12 text-center rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557]">
                <p class="text-sm text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد أسواق تجارية متاحة حالياً.' : 'No markets available at this time.' }}</p>
            </div>
        @endforelse
    </div>
</div>
@endsection

