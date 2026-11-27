@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تفاصيل ومعالجة الطلب' : 'Order Fulfillment')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $payment = $suborder->order?->payment_method ?? 'cash_on_delivery';
@endphp

<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'merchant.orders.index') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الطلبات' : 'Orders' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium font-mono text-[#E89725]">{{ $suborder->suborder_number }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'معالجة الشحنة' : 'Suborder Fulfillment' }}
                <span class="text-sm font-mono text-[#E89725]">#{{ $suborder->suborder_number }}</span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs px-3.5 py-1 rounded-full font-bold border {{ $suborder->statusBadgeClasses() }}">
                {{ app()->getLocale() === 'ar' ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- LIFECYCLE PROGRESS PIPELINE -->
    @php
        $statuses = ['pending', 'confirmed', 'in_preparation', 'out_for_delivery', 'delivered'];
        $currentIdx = array_search($suborder->status, $statuses);
        if ($currentIdx === false && in_array($suborder->status, ['completed'])) $currentIdx = 4;
        if ($currentIdx === false && in_array($suborder->status, ['ready_for_pickup', 'handed_to_courier'])) $currentIdx = 3;
    @endphp

    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h3 class="text-xs font-bold text-[#8B9EB7] uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'مراحل تنفيذ الطلب:' : 'Fulfillment Lifecycle Pipeline:' }}</h3>
        
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 0 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 0 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">1</span>
                <span>{{ app()->getLocale() === 'ar' ? 'طلب جديد' : 'Pending' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 1 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 1 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">2</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تم التأكيد' : 'Confirmed' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 2 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 2 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">3</span>
                <span>{{ app()->getLocale() === 'ar' ? 'جاري التجهيز' : 'In Prep' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 3 ? 'bg-amber-500/10 border-amber-500/40 text-amber-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 3 ? 'bg-amber-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">4</span>
                <span>{{ app()->getLocale() === 'ar' ? 'خرج للتوصيل' : 'Out for Delivery' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $currentIdx !== false && $currentIdx >= 4 ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-400 font-bold' : 'bg-[#0E1B2E] border-[#1e3557] text-[#8B9EB7]' }} flex items-center gap-2 col-span-2 sm:col-span-1">
                <span class="w-5 h-5 rounded-full {{ $currentIdx !== false && $currentIdx >= 4 ? 'bg-emerald-500 text-[#0E1B2E]' : 'bg-[#182a45] text-[#8B9EB7]' }} font-bold text-[10px] flex items-center justify-center">5</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تم التسليم (OTP)' : 'Delivered' }}</span>
            </div>
        </div>

        <!-- Action Buttons for Status Progression -->
        <div class="pt-3 border-t border-[#1e3557] flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'الإجراء التالي للشحنة:' : 'Next Fulfillment Action:' }}
            </div>

            <div class="flex items-center gap-2">
                @if($suborder->status === 'pending')
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}">
                        @csrf
                        <input type="hidden" name="status" value="confirmed">
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            ✓ {{ app()->getLocale() === 'ar' ? 'تأكيد وقبول الطلب' : 'Confirm Order' }}
                        </button>
                    </form>
                @elseif($suborder->status === 'confirmed')
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}">
                        @csrf
                        <input type="hidden" name="status" value="in_preparation">
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            ⚙ {{ app()->getLocale() === 'ar' ? 'بدء التجهيز والتغليف' : 'Start Preparation' }}
                        </button>
                    </form>
                @elseif($suborder->status === 'in_preparation')
                    <form method="POST" action="{{ route($lp.'merchant.orders.update_status', $suborder) }}">
                        @csrf
                        <input type="hidden" name="status" value="out_for_delivery">
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                            🚚 {{ app()->getLocale() === 'ar' ? 'جاهز للاستلام / إرسال مع المندوب' : 'Dispatch / Ready for Delivery' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- FRAUD PREVENTION & OTP HANDSHAKE VERIFICATION CARD -->
    @if(in_array($suborder->status, ['out_for_delivery', 'ready_for_pickup', 'handed_to_courier']) && empty($suborder->delivery_otp_verified_at))
        <div class="p-6 rounded-2xl bg-amber-500/10 border-2 border-amber-500/50 space-y-4 shadow-lg">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-amber-400 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'توثيق التسليم برمز الاستلام (OTP Handshake)' : 'Delivery Confirmation OTP' }}</span>
                    </h3>
                    <p class="text-xs text-[#8B9EB7] mt-1 leading-relaxed">
                        {{ app()->getLocale() === 'ar' ? 'حماية من الادعاءات الكاذبة بعدم الاستلام: يمتلك العميل رمز تحقق سري مكوّن من 6 أرقام. اطلب الرمز من العميل أو المندوب عند تسليم الطرد وأدخله هنا لتأكيد التسليم وتسجيل العمولة.' : 'To protect against false undelivery claims, enter the 6-digit confirmation code provided by the customer at physical handover.' }}
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route($lp.'merchant.orders.verify_delivery_otp', $suborder) }}" class="flex flex-col sm:flex-row items-center gap-3 pt-2">
                @csrf
                <input type="text" name="delivery_otp" maxlength="6" pattern="[0-9]{6}" required
                       placeholder="مثال: 123456"
                       class="w-full sm:w-64 px-4 py-2.5 rounded-xl bg-[#0E1B2E] border-2 border-amber-500/60 text-white font-mono text-center text-lg tracking-widest font-bold focus:border-[#E89725] outline-none">
                
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-md">
                    {{ app()->getLocale() === 'ar' ? 'التحقق وإتمام التسليم' : 'Verify & Complete Delivery' }}
                </button>
            </form>
        </div>
    @elseif($suborder->delivery_otp_verified_at)
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'تم توثيق تسليم الشحنة بنجاح عبر رمز العميل (OTP) بتاريخ:' : 'Delivery OTP verified on:' }} {{ $suborder->delivery_otp_verified_at->format('Y-m-d H:i') }}</span>
            </div>
            <span class="font-bold text-[11px] bg-emerald-500/20 px-2.5 py-0.5 rounded-full">{{ app()->getLocale() === 'ar' ? 'موثق ضد النزاعات' : 'Tamper Protected' }}</span>
        </div>
    @endif

    <!-- DISPUTES & REFUND CLAIMS -->
    @if($suborder->refundRequests->isNotEmpty())
        <div class="p-6 rounded-2xl bg-rose-500/10 border border-rose-500/30 space-y-4">
            <h3 class="text-sm font-bold text-rose-400 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'طلب استرجاع / نزاع مقدم من العميل' : 'Customer Dispute & Refund Request' }}</span>
            </h3>

            @foreach($suborder->refundRequests as $refund)
                <div class="p-4 rounded-xl bg-[#0E1B2E] border border-rose-500/30 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white">{{ app()->getLocale() === 'ar' ? 'سبب النزاع:' : 'Reason:' }} {{ $refund->reason }}</span>
                        <span class="font-bold text-[#E89725]">{{ number_format($refund->amount, 2) }} EGP</span>
                    </div>
                    @if($refund->description)
                        <p class="text-[#8B9EB7] leading-relaxed">{{ $refund->description }}</p>
                    @endif

                    @if($refund->status === 'pending')
                        <form method="POST" action="{{ route($lp.'merchant.orders.respond_dispute', $refund) }}" class="pt-2 border-t border-[#1e3557] flex items-center gap-3">
                            @csrf
                            <input type="text" name="notes" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظات الرد أو سبب الاعتراض...' : 'Response notes or contest evidence...' }}"
                                   class="flex-1 px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white text-xs outline-none">
                            <button type="submit" name="response" value="accepted" class="px-4 py-2 rounded-xl font-bold bg-emerald-500 hover:bg-emerald-600 text-white transition">
                                {{ app()->getLocale() === 'ar' ? 'قبول المرتجع' : 'Accept Refund' }}
                            </button>
                            <button type="submit" name="response" value="contested" class="px-4 py-2 rounded-xl font-bold bg-rose-500 hover:bg-rose-600 text-white transition">
                                {{ app()->getLocale() === 'ar' ? 'الاعتراض والتحكيم' : 'Contest Claim' }}
                            </button>
                        </form>
                    @else
                        <div class="pt-2 border-t border-[#1e3557] text-[11px] text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'حالة النزاع:' : 'Dispute Status:' }} <strong class="text-white">{{ $refund->status }}</strong> ({{ $refund->merchant_response }})
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <!-- Items in this Suborder -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 space-y-6">
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'الأصناف المطلوب تجهيزها في هذه الشحنة' : 'Items to Pack' }}</h3>
                <div class="divide-y divide-[#1e3557]">
                    @foreach($suborder->items as $item)
                        <div class="py-3.5 flex items-center justify-between text-xs gap-3">
                            <div>
                                <div class="font-bold text-white text-sm flex items-center gap-2 flex-wrap">
                                    <span>{{ app()->getLocale() === 'ar' ? $item->product_name_ar : ($item->product_name_en ?: $item->product_name_ar) }}</span>
                                    @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#0E1B2E] border border-[#1e3557] text-[11px] text-gray-300">
                                            @if(!empty($item->selected_color['hex']))
                                                <span class="w-2.5 h-2.5 rounded-full border border-black/20" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                            @endif
                                            <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? $item->product_name_en : $item->product_name_ar }} &bull; {{ number_format($item->unit_price, 2) }} EGP &times; {{ $item->quantity }}
                                </div>
                            </div>
                            <div class="font-bold text-white text-sm text-end">{{ number_format($item->total_price, 2) }} EGP</div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-[#1e3557] space-y-1.5 text-xs text-[#8B9EB7]">
                    <div class="flex items-center justify-between">
                        <span>{{ app()->getLocale() === 'ar' ? 'المجموع الفرعي:' : 'Subtotal:' }}</span>
                        <span class="text-white">{{ number_format($suborder->subtotal, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>{{ app()->getLocale() === 'ar' ? 'رسوم التوصيل:' : 'Delivery Fee:' }}</span>
                        <span class="text-white">{{ number_format($suborder->shipping_fee, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between text-sm font-bold text-white pt-2 border-t border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'الإجمالي المطلوب تحصيله:' : 'Total Amount:' }}</span>
                        <span class="text-[#E89725]">{{ number_format($suborder->total_amount, 2) }} EGP</span>
                    </div>
                </div>
            </div>

            <!-- Immutable Status History Audit Log -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h3 class="text-xs font-bold text-[#8B9EB7] uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>{{ app()->getLocale() === 'ar' ? 'سجل تتبع الشحنة غير القابل للتعديل (Audit Trail)' : 'Immutable Status Audit Trail' }}</span>
                </h3>

                <div class="space-y-3">
                    @forelse($suborder->statusHistory as $hist)
                        <div class="flex items-start gap-3 text-xs border-s-2 border-[#1e3557] ps-3 py-1">
                            <span class="w-2 h-2 rounded-full bg-[#E89725] mt-1 shrink-0"></span>
                            <div class="space-y-0.5 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-white">{{ $hist->to_status }}</span>
                                    <span class="text-[10px] text-[#5D7290]">{{ $hist->created_at->format('Y-m-d H:i') }}</span>
                                </div>
                                <div class="text-[11px] text-[#8B9EB7]">
                                    {{ app()->getLocale() === 'ar' ? 'بواسطة:' : 'By:' }} {{ $hist->actor?->name ?? 'System' }} ({{ $hist->actor_type }})
                                </div>
                                @if($hist->notes)
                                    <div class="text-[11px] text-[#E2EAF4] italic">{{ $hist->notes }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد حركات مسجلة بعد.' : 'No recorded movement yet.' }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Sidebar: Customer & Payment Details -->
        <div class="space-y-6">
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'بيانات العميل والتوصيل' : 'Customer & Shipping' }}</h3>

                <div class="space-y-2">
                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'اسم العميل:' : 'Customer Name:' }}</div>
                        <div class="text-white font-bold">{{ $suborder->order?->customer?->name ?? 'Customer' }}</div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف:' : 'Phone:' }}</div>
                        <div class="text-white font-mono" dir="ltr">{{ $suborder->order?->customer?->phone ?? 'N/A' }}</div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'طريقة الاستلام:' : 'Fulfillment Type:' }}</div>
                        <div class="text-white font-semibold">
                            {{ $suborder->fulfillment_type === 'store_pickup' ? (app()->getLocale() === 'ar' ? 'استلام من المحل' : 'In-Store Pickup') : (app()->getLocale() === 'ar' ? 'توصيل للمنزل' : 'Courier Home Delivery') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-[#8B9EB7] text-[11px]">{{ app()->getLocale() === 'ar' ? 'طريقة الدفع:' : 'Payment Method:' }}</div>
                        <div class="mt-1">
                            @if($payment === 'cash_on_delivery')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'دفع عند الاستلام (COD)' : 'Cash on Delivery' }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'مدفوع مقدماً إلكترونياً' : 'Prepaid Online' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Commission Information -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
                <h3 class="text-sm font-bold text-white flex items-center gap-1.5">
                    <span class="text-[#E89725] font-bold">%</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'حساب عمولة المنصة' : 'Platform Commission' }}</span>
                </h3>
                <p class="text-[11px] text-[#8B9EB7]">
                    {{ app()->getLocale() === 'ar' ? 'تُحسب عمولة المنصة تلقائياً على كل طلب ناجح (حتى في الدفع عند الاستلام كالتزام مالي).' : 'Platform commission is calculated on every successful transaction regardless of payment method.' }}
                </p>
                <div class="p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-1">
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span>{{ app()->getLocale() === 'ar' ? 'نسبة العمولة:' : 'Rate:' }}</span>
                        <span class="font-bold text-white">5.00%</span>
                    </div>
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span>{{ app()->getLocale() === 'ar' ? 'قيمة العمولة:' : 'Commission Fee:' }}</span>
                        <span class="font-bold text-[#E89725]">{{ number_format($suborder->total_amount * 0.05, 2) }} EGP</span>
                    </div>
                    <div class="flex items-center justify-between text-[#8B9EB7] pt-1 border-t border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'صافي مستحقات التاجر:' : 'Net Merchant:' }}</span>
                        <span class="font-bold text-emerald-400">{{ number_format($suborder->total_amount * 0.95, 2) }} EGP</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
