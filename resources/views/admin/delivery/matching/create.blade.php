@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة إعدادات مطابقة جديدة' : 'New Matching Config')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'مطابقة المناديب' : 'Matching' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'إضافة إعداد' : 'Create' }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'إضافة إعدادات محرك المطابقة الجغرافية' : 'Create Proximity Matching Configuration' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'تحديد أبعاد حلقات البحث الجغرافي وعدد المرشحين وشروط الأهلية.' : 'Define concentric radius limits, candidate batch size, and eligibility filters.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'إلغاء والعودة' : 'Cancel & Back' }}
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <p class="font-bold mb-1">{{ app()->getLocale() === 'ar' ? 'يرجى مراجعة الأخطاء التالية:' : 'Please fix the errors below:' }}</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.store') }}" class="space-y-6">
        @csrf

        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'التعريف والنطاقات الجغرافية' : 'Concentric Matching Radii' }}
            </h2>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم إعداد المطابقة *' : 'Config Name *' }}</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="نمط المطابقة السريعة - القاهرة الكبرى"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'النطاق المبدئي (كم) *' : 'Initial Radius (km) *' }}</label>
                    <input type="number" step="0.5" name="initial_radius_km" value="{{ old('initial_radius_km', 3.0) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'خطوة التوسع الدوري (كم) *' : 'Expansion Step (km) *' }}</label>
                    <input type="number" step="0.5" name="radius_expansion_km" value="{{ old('radius_expansion_km', 2.0) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى مسافة مطابقة (كم) *' : 'Max Radius (km) *' }}</label>
                    <input type="number" step="0.5" name="max_radius_km" value="{{ old('max_radius_km', 15.0) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى عدد مرشحين للدفعة *' : 'Max Drivers / Batch *' }}</label>
                    <input type="number" name="max_drivers_per_batch" value="{{ old('max_drivers_per_batch', 10) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى عمر لموقع المندوب (دقيقة) *' : 'Max Location Staleness (min) *' }}</label>
                    <input type="number" name="max_location_age_minutes" value="{{ old('max_location_age_minutes', 30) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'شرط توثيق المندوب *' : 'Driver Verification *' }}</label>
                    <select name="required_driver_verification_status" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="verified">موثق ومعتمد فقط (Verified Only)</option>
                        <option value="any">أي حالة (Any)</option>
                    </select>
                </div>
            </div>

            <input type="hidden" name="required_vehicle_verification_status" value="verified">

            <div class="pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded text-[#E89725] bg-[#0a1424] border-[#1e3557]">
                    <span class="text-xs text-white">{{ app()->getLocale() === 'ar' ? 'تفعيل كإعداد مطابقة نشط فور الحفظ' : 'Activate configuration immediately' }}</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ملاحظات إضافية' : 'Notes' }}</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'حفظ إعدادات المطابقة' : 'Save Matching Config' }}
            </button>
        </div>
    </form>
</div>
@endsection

