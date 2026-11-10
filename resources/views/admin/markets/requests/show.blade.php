@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'مراجعة طلب: ' : 'Review Request: ') . $marketRequest->requested_market_name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}" class="hover:text-white transition">
            {{ __('admin.nav.markets') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'طلبات الأسواق' : 'Requests' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ $marketRequest->requested_market_name }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-3">
                <span>{{ $marketRequest->requested_market_name }}</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $marketRequest->status === 'approved' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($marketRequest->status === 'rejected' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/30') }}">
                    {{ $marketRequest->status }}
                </span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'طلب مقدم من تاجر لإضافة سوق أو شارع تجاري غير موجود بالقائمة.' : 'Merchant request to add an unlisted commercial market.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'العودة للقائمة' : 'Back to Requests' }}
        </a>
    </div>

    <!-- Request Details Card -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
            {{ app()->getLocale() === 'ar' ? 'بيانات الطلب المقدم' : 'Submitted Request Details' }}
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'اسم السوق المقترح:' : 'Proposed Market Name:' }}</span>
                <span class="font-bold text-white text-sm">{{ $marketRequest->requested_market_name }}</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'المدينة / المنطقة:' : 'City / Area:' }}</span>
                <span class="font-bold text-white text-sm">{{ $marketRequest->city_name ?: 'غير محدد' }}</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'التاجر مقدم الطلب:' : 'Requested By Merchant:' }}</span>
                <span class="font-bold text-white text-sm">{{ $marketRequest->user?->name ?? 'تاجر' }}</span>
                <span class="text-[11px] text-[#5D7290] block">{{ $marketRequest->user?->phone ?? $marketRequest->user?->email }}</span>
            </div>
        </div>

        @if($marketRequest->notes)
            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs">
                <span class="text-[#8B9EB7] block font-semibold mb-1">{{ app()->getLocale() === 'ar' ? 'ملاحظات التاجر والتفاصيل:' : 'Merchant Notes & Details:' }}</span>
                <p class="text-white leading-relaxed">{{ $marketRequest->notes }}</p>
            </div>
        @endif
    </div>

    @if($marketRequest->status === 'pending')
        <!-- Approval Form (Converts into Market) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-emerald-500/30 space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ app()->getLocale() === 'ar' ? 'الموافقة وإنشاء السوق التجاري فوراً' : 'Approve & Create Commercial District' }}
            </h2>

            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.approve', $marketRequest) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالعربية' : 'Arabic Name' }}</label>
                        <input type="text" name="name_ar" value="{{ old('name_ar', $marketRequest->requested_market_name) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالإنجليزية' : 'English Name' }}</label>
                        <input type="text" name="name_en" value="{{ old('name_en') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المدينة التابع لها' : 'Associated City' }}</label>
                        <select name="city_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" {{ (old('city_id') == $city->id || str_contains($marketRequest->city_name ?? '', $city->name_ar)) ? 'selected' : '' }}>
                                    {{ app()->getLocale() === 'ar' ? $city->name_ar : ($city->name_en ?: $city->name_ar) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مواعيد وساعات العمل' : 'Opening Hours' }}</label>
                        <input type="text" name="opening_hours_note" value="{{ old('opening_hours_note') }}" placeholder="مثال: يومياً من 10 ص حتى 11 م"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    </div>
                </div>

                <!-- Categories -->
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الأنشطة والتصنيفات المتخصصة' : 'Categories & Specialties' }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 max-h-40 overflow-y-auto p-1">
                        @foreach($categories as $cat)
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-[#0a1424] border border-[#1e3557] text-xs text-white cursor-pointer hover:border-[#E89725]/40">
                                <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" class="rounded text-[#E89725] bg-[#132238] border-[#1e3557]">
                                <span>{{ app()->getLocale() === 'ar' ? $cat->name_ar : ($cat->name_en ?: $cat->name_ar) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-emerald-500 hover:bg-emerald-600 text-white transition shadow-sm">
                        {{ app()->getLocale() === 'ar' ? 'الموافقة واعتماد السوق' : 'Approve & Create Market' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Rejection Form -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-rose-500/30 space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                {{ app()->getLocale() === 'ar' ? 'رفض الطلب' : 'Reject Request' }}
            </h2>

            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.reject', $marketRequest) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'سبب الرفض (اختياري)' : 'Rejection Reason (Optional)' }}
                    </label>
                    <textarea name="rejection_reason" rows="2" placeholder="مثال: هذا الشارع مدرج بالفعل تحت اسم آخر أو غير مؤهل كسوق تجاري..."
                              class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-rose-400 outline-none"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-xs bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                        {{ app()->getLocale() === 'ar' ? 'تأكيد رفض الطلب' : 'Confirm Rejection' }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

