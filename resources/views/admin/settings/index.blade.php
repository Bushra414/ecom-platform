@extends('admin.layouts.app')

@section('title', __('admin.nav.settings'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                {{ __('admin.nav.dashboard') }}
            </a>
            <span>/</span>
            <span class="text-white font-medium">{{ __('admin.nav.settings') }}</span>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
            {{ __('admin.nav.settings') }}
        </h1>
        <p class="text-xs text-[#8B9EB7] mt-0.5">
            {{ app()->getLocale() === 'ar' ? 'إعدادات المنصة المركزية، نسب العمولات، بوابات الدفع، وقواعد التوثيق التجاري.' : 'Platform-wide marketplace parameters, commission structure, payment providers, and KYC rules.' }}
        </p>
    </div>

    <!-- Settings Sections -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- 1. Marketplace Policy -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-[#1e3557]">
                <div class="w-10 h-10 rounded-xl bg-[#182a45] text-[#E89725] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">{{ app()->getLocale() === 'ar' ? 'السياسات العامة والعمولات' : 'Marketplace & Commission' }}</h3>
                    <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'النسب المقتطعة والحدود الائتمانية' : 'Platform fee & credit limits' }}</p>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'عمولة المنصة الافتراضية (%)' : 'Default Platform Commission (%)' }}</label>
                    <input type="number" step="0.5" value="5.0" class="w-full py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'سوق التجربة الرائد' : 'Pilot Commercial District' }}</label>
                    <input type="text" value="شارع عبد العزيز - القاهرة (Abdel Aziz Street)" readonly class="w-full py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#8B9EB7] outline-none">
                </div>
                <div>
                    <label class="block text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'المهلة القانونية لطلبات الاسترجاع (أيام)' : 'Statutory Return Window (Days)' }}</label>
                    <input type="number" value="14" class="w-full py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                </div>
            </div>
        </div>

        <!-- 2. KYC Requirements -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-[#1e3557]">
                <div class="w-10 h-10 rounded-xl bg-[#182a45] text-emerald-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">{{ app()->getLocale() === 'ar' ? 'متطلبات توثيق التجار (KYC)' : 'Merchant KYC Protocols' }}</h3>
                    <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المستندات الإلزامية قبل النشر' : 'Mandatory regulatory documents' }}</p>
                </div>
            </div>

            <div class="space-y-2.5 text-xs">
                <label class="flex items-center gap-2.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] cursor-pointer">
                    <input type="checkbox" checked class="rounded border-[#1e3557] text-[#E89725] focus:ring-[#E89725]">
                    <span class="text-white">{{ app()->getLocale() === 'ar' ? 'السجل التجاري ساري المفعول (CR)' : 'Valid Commercial Register (CR)' }}</span>
                </label>
                <label class="flex items-center gap-2.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] cursor-pointer">
                    <input type="checkbox" checked class="rounded border-[#1e3557] text-[#E89725] focus:ring-[#E89725]">
                    <span class="text-white">{{ app()->getLocale() === 'ar' ? 'البطاقة الضريبية الرسمية' : 'Official Tax Card' }}</span>
                </label>
                <label class="flex items-center gap-2.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] cursor-pointer">
                    <input type="checkbox" checked class="rounded border-[#1e3557] text-[#E89725] focus:ring-[#E89725]">
                    <span class="text-white">{{ app()->getLocale() === 'ar' ? 'بطاقة الرقم القومي للمفوض بالإدارة' : 'Manager National ID Copy' }}</span>
                </label>
            </div>
        </div>
    </div>

    <div class="flex justify-end pt-4">
        <button type="button" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
            {{ app()->getLocale() === 'ar' ? 'حفظ إعدادات المنصة' : 'Save Platform Settings' }}
        </button>
    </div>
</div>
@endsection

