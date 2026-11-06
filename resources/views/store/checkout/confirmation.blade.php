@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'تم استلام طلبك بنجاح — شعبياتي' : 'Order Confirmed — Shaabyati')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8 text-center">
    <!-- Success Icon & Header -->
    <div class="space-y-4">
        <div class="w-20 h-20 mx-auto rounded-full bg-emerald-500/10 text-emerald-500 flex items-center justify-center border-2 border-emerald-500/30">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">
            {{ app()->getLocale() === 'ar' ? 'تم تأكيد طلبك بنجاح! (C-16)' : 'Order Received & Confirmed! (C-16)' }}
        </h1>
        <p class="text-sm text-gray-500 dark:text-[#8B9EB7] max-w-lg mx-auto">
            {{ app()->getLocale() === 'ar' ? 'تم توجيه شحنتك إلى المحل في شارع عبد العزيز لبدء التجهيز الفوري، وتم إرسال تفاصيل الإيصال لهاتفك.' : 'Your suborder has been routed to the store on Abdel Aziz Street for preparation.' }}
        </p>
    </div>

    <!-- Receipt Card -->
    <div class="p-8 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-6 text-left shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-[#1e3557]">
            <div>
                <span class="text-xs text-gray-400 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'رقم الطلب المرجعي:' : 'Order Number:' }}</span>
                <div class="text-lg font-black text-[#E89725] font-mono">{{ $orderNumber ?? 'ORD-SHB-9841' }}</div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                {{ app()->getLocale() === 'ar' ? 'بانتظار تجهيز المحل' : 'Awaiting Preparation' }}
            </span>
        </div>

        <!-- Store Suborder Box -->
        <div class="p-5 rounded-2xl bg-gray-50 dark:bg-[#0a1424] border border-gray-100 dark:border-[#1e3557] space-y-3">
            <div class="flex items-center justify-between text-xs">
                <strong class="text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'فرع المحل:' : 'Store Branch:' }} الأهرام للإلكترونيات</strong>
                <span class="text-[#E89725] font-semibold">{{ app()->getLocale() === 'ar' ? 'شارع عبد العزيز' : 'Abdel Aziz St' }}</span>
            </div>
            <div class="text-xs text-gray-500 dark:text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'كود الاستلام السريع عند المحل:' : 'Counter Pickup Code:' }}
                <strong class="font-mono text-white bg-[#132238] px-2 py-0.5 rounded border border-[#1e3557] text-sm">PK-8402</strong>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
            <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'customer/orders') }}"
               class="w-full sm:w-auto px-6 py-3 rounded-xl font-bold text-xs bg-[#E89725] text-[#0E1B2E] hover:bg-[#f5a438] transition text-center shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'تتبع مسار شحنتك لحظياً (C-18)' : 'Track Order Status (C-18)' }}
            </a>

            <a href="{{ url('/') }}" class="text-xs font-bold text-gray-500 dark:text-[#8B9EB7] hover:text-white transition">
                {{ app()->getLocale() === 'ar' ? 'العودة للتسوق في الشوارع التجارية ←' : 'Continue Shopping →' }}
            </a>
        </div>
    </div>
</div>
@endsection

