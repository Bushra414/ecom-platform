@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'إتمام الطلب — شعبياتي' : 'Checkout — Shaabyati')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">
            {{ app()->getLocale() === 'ar' ? 'إتمام الطلب والدفع (C-13 إلى C-15)' : 'Multi-Step Checkout (C-13 to C-15)' }}
        </h1>
        <p class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-1">
            {{ app()->getLocale() === 'ar' ? 'اختر عنوان الاستلام أو الاستلام الفوري من فروع المحلات في شارع عبد العزيز.' : 'Choose delivery address or instant counter pickup directly from store branches.' }}
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Steps Column -->
        <div class="lg:col-span-8 space-y-6">
            <!-- 1. Fulfillment Option (C-14) -->
            <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-4 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#E89725] text-[#0E1B2E] text-xs font-bold flex items-center justify-center">1</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'طريقة الاستلام (C-14)' : 'Fulfillment Method (C-14)' }}</span>
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <label class="p-4 rounded-2xl border-2 border-[#E89725] bg-[#E89725]/5 dark:bg-[#E89725]/10 cursor-pointer flex flex-col justify-between space-y-3">
                        <div class="flex items-start justify-between">
                            <span class="font-bold text-gray-900 dark:text-white text-sm">{{ app()->getLocale() === 'ar' ? 'استلام من فرع المحل' : 'In-Store Pickup' }}</span>
                            <span class="text-xs font-bold text-emerald-500 bg-emerald-500/10 px-2 py-0.5 rounded-md">{{ app()->getLocale() === 'ar' ? 'مجاناً 0 ج.م' : 'Free' }}</span>
                        </div>
                        <p class="text-gray-500 dark:text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'الاستلام مباشرة من المحل بشارع عبد العزيز بعد إشعار جاهزية الطرد.' : 'Pick up from counter on Abdel Aziz Street as soon as ready.' }}
                        </p>
                        <input type="radio" name="fulfillment" value="pickup" checked class="text-[#E89725] focus:ring-[#E89725]">
                    </label>

                    <label class="p-4 rounded-2xl border border-gray-200 dark:border-[#1e3557] bg-white dark:bg-[#0a1424] cursor-pointer flex flex-col justify-between space-y-3">
                        <div class="flex items-start justify-between">
                            <span class="font-bold text-gray-900 dark:text-white text-sm">{{ app()->getLocale() === 'ar' ? 'شحن وتوصيل للمنزل' : 'Home Delivery' }}</span>
                            <span class="text-xs font-bold text-[#E89725]">50.00 EGP</span>
                        </div>
                        <p class="text-gray-500 dark:text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'توصيل عبر مناديب الشحن حتى باب المنزل خلال 24 - 48 ساعة.' : 'Direct courier delivery to your address within 24-48 hours.' }}
                        </p>
                        <input type="radio" name="fulfillment" value="delivery" class="text-[#E89725] focus:ring-[#E89725]">
                    </label>
                </div>
            </div>

            <!-- 2. Delivery Address (C-13) -->
            <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-4 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#E89725] text-[#0E1B2E] text-xs font-bold flex items-center justify-center">2</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'بيانات المستلم والتواصل (C-13)' : 'Recipient Details (C-13)' }}</span>
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block text-gray-500 dark:text-[#8B9EB7] mb-1 font-semibold">{{ app()->getLocale() === 'ar' ? 'الاسم بالكامل *' : 'Full Name *' }}</label>
                        <input type="text" value="{{ auth()->user()?->name ?? 'أحمد محمد' }}" class="w-full py-2.5 px-3 rounded-xl bg-gray-50 dark:bg-[#0a1424] border border-gray-200 dark:border-[#1e3557] text-gray-900 dark:text-white outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block text-gray-500 dark:text-[#8B9EB7] mb-1 font-semibold">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف للتواصل *' : 'Phone Number *' }}</label>
                        <input type="tel" value="{{ auth()->user()?->phone ?? '01012345678' }}" class="w-full py-2.5 px-3 rounded-xl bg-gray-50 dark:bg-[#0a1424] border border-gray-200 dark:border-[#1e3557] text-gray-900 dark:text-white outline-none focus:border-[#E89725]">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-gray-500 dark:text-[#8B9EB7] mb-1 font-semibold">{{ app()->getLocale() === 'ar' ? 'العنوان التفصيلي / الحي / المدينة' : 'Address Details' }}</label>
                        <input type="text" placeholder="مثال: الدقي، شارع مصدق، عمارة 15، شقة 4" class="w-full py-2.5 px-3 rounded-xl bg-gray-50 dark:bg-[#0a1424] border border-gray-200 dark:border-[#1e3557] text-gray-900 dark:text-white outline-none focus:border-[#E89725]">
                    </div>
                </div>
            </div>

            <!-- 3. Payment Method (C-15) -->
            <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-4 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#E89725] text-[#0E1B2E] text-xs font-bold flex items-center justify-center">3</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'طريقة الدفع (C-15)' : 'Payment Method (C-15)' }}</span>
                </h2>

                <div class="space-y-3 text-xs">
                    <label class="p-3.5 rounded-2xl border-2 border-[#E89725] bg-[#E89725]/5 dark:bg-[#E89725]/10 flex items-center justify-between cursor-pointer">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="payment_method" value="cod" checked class="text-[#E89725] focus:ring-[#E89725]">
                            <div>
                                <div class="font-bold text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'الدفع نقداً عند الاستلام أو التوصيل (COD)' : 'Cash on Delivery (COD)' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'ادفع في المحل عند الاستلام أو لمندوب التوصيل بعد الفحص' : 'Pay at the counter or to courier after inspection' }}</div>
                            </div>
                        </div>
                    </label>

                    <label class="p-3.5 rounded-2xl border border-gray-200 dark:border-[#1e3557] flex items-center justify-between cursor-pointer hover:border-[#E89725]">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="payment_method" value="card" class="text-[#E89725] focus:ring-[#E89725]">
                            <div>
                                <div class="font-bold text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'بطاقة بنكية / فيزا ومستركارد' : 'Credit / Debit Card' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'دفع إلكتروني فوري ومحمي بحساب وسيط' : 'Encrypted gateway payment with escrow protection' }}</div>
                            </div>
                        </div>
                    </label>

                    <label class="p-3.5 rounded-2xl border border-gray-200 dark:border-[#1e3557] flex items-center justify-between cursor-pointer hover:border-[#E89725]">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="payment_method" value="meeza" class="text-[#E89725] focus:ring-[#E89725]">
                            <div>
                                <div class="font-bold text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'كارت ميزة والمحافظ الإلكترونية (فودافون كاش)' : 'Meeza & Mobile Wallets' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'ادفع عبر محفظتك الذكية أو بطاقة ميزة الوطنية' : 'Pay via Meeza or mobile wallets' }}</div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Summary Column -->
        <div class="lg:col-span-4 p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-5 shadow-sm sticky top-32">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'ملخص الطلب' : 'Order Summary' }}</h2>

            <div class="space-y-3 text-xs divide-y divide-gray-100 dark:divide-[#1e3557]">
                <div class="flex items-center justify-between pt-1">
                    <span class="text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المجموع الفرعي (1 صنف):' : 'Subtotal:' }}</span>
                    <span class="font-bold text-gray-900 dark:text-white">61,500.00 EGP</span>
                </div>
                <div class="flex items-center justify-between pt-3">
                    <span class="text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'مصاريف الاستلام / الشحن:' : 'Fulfillment Fee:' }}</span>
                    <span class="font-bold text-emerald-500">{{ app()->getLocale() === 'ar' ? 'مجاناً (0 ج.م)' : 'Free (0 EGP)' }}</span>
                </div>
                <div class="flex items-center justify-between pt-3 text-base">
                    <span class="font-bold text-gray-900 dark:text-white">{{ app()->getLocale() === 'ar' ? 'الإجمالي النهائي:' : 'Grand Total:' }}</span>
                    <span class="font-black text-[#E89725]">61,500.00 EGP</span>
                </div>
            </div>

            <div class="pt-3">
                <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'checkout/confirmation/ORD-SHB-9841') }}"
                   class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center justify-center gap-2">
                    <span>{{ app()->getLocale() === 'ar' ? 'تأكيد وإرسال الطلب' : 'Confirm Order' }}</span>
                </a>
            </div>

            <p class="text-[11px] text-gray-400 dark:text-[#8B9EB7] text-center leading-relaxed">
                {{ app()->getLocale() === 'ar' ? 'بالضغط على تأكيد، أنت مشمول بضمان شعبياتي الذهبي وفترة الاسترجاع القانونية 14 يوماً.' : 'Protected by Shaabyati guarantee and statutory 14-day returns.' }}
            </p>
        </div>
    </div>
</div>
@endsection

