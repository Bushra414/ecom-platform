@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'سلة التسوق — شعبياتي' : 'Shopping Cart — Shaabyati')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">
            {{ app()->getLocale() === 'ar' ? 'سلة التسوق (C-12)' : 'Shopping Cart (C-12)' }}
        </h1>
        <p class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-1">
            {{ app()->getLocale() === 'ar' ? 'يتم تجميع الأصناف تلقائياً حسب المحل في الشارع التجاري لاختيار الاستلام الفوري أو التوصيل.' : 'Items are automatically grouped by physical store branch on the commercial street.' }}
        </p>
    </div>

    <!-- Store Grouped Cart Card (Abdel Aziz Street demo) -->
    <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-5 shadow-sm">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-[#1e3557]">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">
                    {{ app()->getLocale() === 'ar' ? 'شحنة فرع: الأهرام للإلكترونيات (شارع عبد العزيز)' : 'Branch Suborder: Al-Ahram Electronics (Abdel Aziz St)' }}
                </h2>
            </div>
            <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#E89725]/10 text-[#E89725] font-bold">
                {{ app()->getLocale() === 'ar' ? 'استلام متاح خلال ساعتين' : 'Pickup Ready in 2h' }}
            </span>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-[#1e3557]">
            <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-gray-50 dark:bg-[#0a1424] border border-gray-100 dark:border-[#1e3557] flex items-center justify-center font-bold text-[#E89725]">
                        AP
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white">iPhone 15 Pro Max 256GB Blue Titanium</h3>
                        <div class="text-xs text-gray-400 dark:text-[#8B9EB7]">جديد بالكرتونة · ضمان محلي 12 شهراً</div>
                    </div>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-6 w-full sm:w-auto">
                    <div class="text-sm font-bold text-gray-900 dark:text-white">1 × 61,500.00 EGP</div>
                    <div class="text-base font-black text-[#E89725]">61,500.00 EGP</div>
                </div>
            </div>
        </div>

        <!-- Group Actions & Subtotal -->
        <div class="pt-4 border-t border-gray-100 dark:border-[#1e3557] flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-gray-500 dark:text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'الاستلام من المحل: مجاناً (0 ج.م) · الشحن المنزلي: 50 ج.م' : 'In-store Pickup: Free · Home Delivery: 50 EGP' }}
            </div>
            <div class="text-lg font-black text-gray-900 dark:text-white">
                {{ app()->getLocale() === 'ar' ? 'المجموع الفرعي:' : 'Subtotal:' }} <span class="text-[#E89725]">61,500.00 EGP</span>
            </div>
        </div>
    </div>

    <!-- Checkout Summary Bar -->
    <div class="p-6 rounded-3xl bg-gray-50 dark:bg-[#0a1424] border border-gray-100 dark:border-[#1e3557] flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <div class="text-xs text-gray-400 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'إجمالي الطلب الشامل:' : 'Order Grand Total:' }}</div>
            <div class="text-2xl font-black text-gray-900 dark:text-white">61,500.00 <span class="text-sm text-[#E89725]">EGP</span></div>
        </div>

        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'checkout') }}"
           class="px-8 py-3.5 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center gap-2">
            <span>{{ app()->getLocale() === 'ar' ? 'متابعة الدفع والاستلام (Checkout)' : 'Proceed to Checkout' }}</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
</div>
@endsection

