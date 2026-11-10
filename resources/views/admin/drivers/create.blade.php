@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تسجيل مندوب جديد' : 'Register New Driver')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'المناديب' : 'Drivers' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'تسجيل مندوب' : 'Register' }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'تسجيل وتوثيق مندوب توصيل جديد' : 'Register Independent Delivery Driver' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'إدخال البيانات الرسمية للمندوب، رخصة القيادة، والمستندات الثبوتية.' : 'Enter driver personal identification, driver license, and verification docs.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}"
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

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- Driver Personal Info -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'البيانات الشخصية والرسمية' : 'Personal & Identity Data' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالكامل (بالعربية) *' : 'Full Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالإنجليزية' : 'Full Name (English)' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الرقم القومي (14 رقم) *' : 'National ID *' }}</label>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" required maxlength="14"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف المحمول *' : 'Phone Number *' }}</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email' }}</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'رقم رخصة القيادة *' : 'Driver License No. *' }}</label>
                    <input type="text" name="license_number" value="{{ old('license_number') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'تاريخ انتهاء الرخصة' : 'License Expiry' }}</label>
                    <input type="date" name="license_expiry" value="{{ old('license_expiry') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ملاحظات إدارية' : 'Admin Notes' }}</label>
                <textarea name="admin_notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">{{ old('admin_notes') }}</textarea>
            </div>
        </div>

        <!-- Verification Documents Upload -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'المستندات الثبوتية والتوثيق' : 'Verification Documents' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الصورة الشخصية' : 'Personal Photo' }}</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-xs text-[#8B9EB7] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'صورة بطاقة الرقم القومي (الوجه الأمامي)' : 'National ID (Front)' }}</label>
                    <input type="file" name="national_id_front" accept="image/*" class="w-full text-xs text-[#8B9EB7] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'صورة بطاقة الرقم القومي (الوجه الخلفي)' : 'National ID (Back)' }}</label>
                    <input type="file" name="national_id_back" accept="image/*" class="w-full text-xs text-[#8B9EB7] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'صورة رخصة القيادة' : 'Driver License Photo' }}</label>
                    <input type="file" name="license_front" accept="image/*" class="w-full text-xs text-[#8B9EB7] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
            </div>
        </div>

        <!-- Optional Initial Vehicle Registration -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    {{ app()->getLocale() === 'ar' ? 'مركبة المندوب الأولية (اختياري)' : 'Initial Vehicle Registration (Optional)' }}
                </h2>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="has_vehicle" value="1" {{ old('has_vehicle') ? 'checked' : '' }} class="rounded text-[#E89725] bg-[#0a1424] border-[#1e3557]">
                    <span class="text-xs text-white">{{ app()->getLocale() === 'ar' ? 'تسجيل مركبة الآن' : 'Register Vehicle Now' }}</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'فئة المركبة' : 'Vehicle Category' }}</label>
                    <select name="vehicle_type_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="">{{ app()->getLocale() === 'ar' ? 'اختر فئة المركبة' : 'Select Vehicle Category' }}</option>
                        @foreach($vehicleTypes as $vt)
                            <option value="{{ $vt->id }}" {{ old('vehicle_type_id') == $vt->id ? 'selected' : '' }}>
                                {{ app()->getLocale() === 'ar' ? $vt->name_ar : ($vt->name_en ?: $vt->name_ar) }} ({{ $vt->fuel_type->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'رقم اللوحة المعدنية' : 'Plate Number' }}</label>
                    <input type="text" name="plate_number" value="{{ old('plate_number') }}" placeholder="أ ب ج ١٢٣٤"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الشركة المصنعة (Make)' : 'Make' }}</label>
                    <input type="text" name="make" value="{{ old('make') }}" placeholder="Toyota, Bajaj, Honda..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الموديل (Model)' : 'Model' }}</label>
                    <input type="text" name="model" value="{{ old('model') }}" placeholder="Corolla, Pulsar..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'سنة الصنع' : 'Year' }}</label>
                    <input type="number" name="year" value="{{ old('year', date('Y')) }}" min="1990" max="{{ date('Y')+1 }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اللون' : 'Color' }}</label>
                    <input type="text" name="color" value="{{ old('color') }}" placeholder="أبيض، أسود..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'تسجيل المندوب' : 'Register Driver' }}
            </button>
        </div>
    </form>
</div>
@endsection

