@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?: $market->name_ar))

@section('content')
<div class="space-y-6">
    <!-- Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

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
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?: $market->name_ar) }}</span>
    </div>

    <!-- Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-white">
                    {{ app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?: $market->name_ar) }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $market->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($market->status === 'coming_soon' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-[#1e3557] text-[#8B9EB7]') }}">
                    @if($market->status === 'active')
                        {{ app()->getLocale() === 'ar' ? 'نشط ومفتوح' : 'Active' }}
                    @elseif($market->status === 'coming_soon')
                        {{ app()->getLocale() === 'ar' ? 'قريباً' : 'Coming Soon' }}
                    @else
                        {{ app()->getLocale() === 'ar' ? 'متوقف مؤقتاً' : 'Inactive' }}
                    @endif
                </span>
            </div>
            <p class="text-xs text-[#8B9EB7] mt-1 flex items-center gap-3">
                <span>{{ $market->city?->name_ar }} - {{ $market->city?->governorate?->name_ar ?? 'مصر' }}</span>
                <span>•</span>
                <span class="font-mono text-[#5D7290]">{{ $market->slug }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('/markets/' . $market->slug) }}" target="_blank"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-1.5">
                <span>{{ app()->getLocale() === 'ar' ? 'معاينة بالواجهة' : 'View Public Hub' }}</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                </svg>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.edit', $market) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'تعديل السوق' : 'Edit District' }}
            </a>

            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.toggle-status', $market) }}">
                @csrf
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                    {{ $market->status === 'active' ? (app()->getLocale() === 'ar' ? 'إيقاف النشاط' : 'Deactivate') : (app()->getLocale() === 'ar' ? 'تفعيل النشاط' : 'Activate') }}
                </button>
            </form>

            <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.destroy', $market) }}"
                  onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذا السوق التجاري؟ لا يمكن الحذف في حال وجود متاجر مسجلة.' : 'Are you sure you want to delete this district?' }}');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="px-3 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                    {{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}
                </button>
            </form>
        </div>
    </div>

    @if($market->banner_image_key)
        @php
            $adminBannerUrl = (str_starts_with($market->banner_image_key, 'http://') || str_starts_with($market->banner_image_key, 'https://'))
                ? $market->banner_image_key
                : asset('storage/' . ltrim($market->banner_image_key, '/'));
        @endphp
        <div class="rounded-2xl overflow-hidden border border-[#1e3557] bg-[#132238] h-48 sm:h-60 relative">
            <img src="{{ $adminBannerUrl }}" alt="{{ $market->name_en ?: $market->name_ar }}" class="w-full h-full object-cover">
            <div class="absolute bottom-3 start-3 px-3 py-1 rounded-lg bg-[#0E1B2E]/80 backdrop-blur-sm text-[11px] font-semibold text-white border border-white/10">
                {{ app()->getLocale() === 'ar' ? 'صورة العرض في المتجر' : 'Storefront District Image' }}
            </div>
        </div>
    @endif

    <!-- Overview Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Main Info -->
        <div class="md:col-span-2 p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'نبذة ووصف السوق' : 'District Overview' }}
            </h2>

            <div class="space-y-3 text-xs leading-relaxed text-[#8B9EB7]">
                @if($market->description_ar)
                    <div>
                        <span class="font-semibold text-white block mb-0.5">{{ app()->getLocale() === 'ar' ? 'الوصف العربي:' : 'Arabic Description:' }}</span>
                        <p class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] text-white/90">{{ $market->description_ar }}</p>
                    </div>
                @endif

                @if($market->description_en)
                    <div>
                        <span class="font-semibold text-white block mb-0.5">{{ app()->getLocale() === 'ar' ? 'الوصف الإنجليزي:' : 'English Description:' }}</span>
                        <p class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] text-white/90">{{ $market->description_en }}</p>
                    </div>
                @endif

                @if($market->opening_hours_note)
                    <div class="pt-2 flex items-center gap-2 text-white">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span class="font-semibold">{{ app()->getLocale() === 'ar' ? 'مواعيد العمل:' : 'Opening Hours:' }}</span>
                        <span class="text-[#8B9EB7]">{{ $market->opening_hours_note }}</span>
                    </div>
                @endif
            </div>

            <!-- Specialties & Categories -->
            <div class="pt-4 border-t border-[#1e3557]">
                <h3 class="text-xs font-bold text-white mb-2.5 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    {{ app()->getLocale() === 'ar' ? 'الأنشطة والتصنيفات المتخصصة' : 'Specialized Categories' }}
                </h3>
                <div class="flex flex-wrap gap-2">
                    @forelse($market->categories as $category)
                        <span class="px-3 py-1 rounded-lg text-xs font-medium bg-[#0a1424] text-white border border-[#1e3557]">
                            {{ app()->getLocale() === 'ar' ? $category->name_ar : ($category->name_en ?: $category->name_ar) }}
                        </span>
                    @empty
                        <span class="text-xs text-[#5D7290]">{{ app()->getLocale() === 'ar' ? 'لم يتم ربط تصنيفات بعد بهذا السوق.' : 'No categories assigned yet.' }}</span>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Geography & Coordinates -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي' : 'Location Data' }}
            </h2>

            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'خط العرض (Lat)' : 'Latitude' }}</span>
                    <span class="font-mono font-bold text-white">{{ $market->latitude ?? '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'خط الطول (Lng)' : 'Longitude' }}</span>
                    <span class="font-mono font-bold text-white">{{ $market->longitude ?? '-' }}</span>
                </div>

                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المضلع الجغرافي' : 'Boundary Polygon' }}</span>
                        <span class="text-[10px] font-bold text-[#E89725]">
                            {{ is_array($market->boundary_coordinates) ? count($market->boundary_coordinates) . ' نقاط' : ($market->boundary_coordinates ? 'محدد' : 'غير محدد') }}
                        </span>
                    </div>
                    <p class="text-[10px] text-[#5D7290] leading-normal">
                        {{ app()->getLocale() === 'ar' ? 'يستخدم لربط المحلات المادية بالسوق وعرض الخريطة، ولا يقيّد التوصيل.' : 'Used for store physical association and map display. Delivery is open and unconstrained.' }}
                    </p>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المتاجر التابعة' : 'Stores Count' }}</span>
                    <span class="font-bold text-[#E89725] text-sm">{{ $market->stores->count() }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Associated Stores Section -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                <span>{{ app()->getLocale() === 'ar' ? 'المحلات والمتاجر التابعة لهذا السوق' : 'Associated Stores in District' }}</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-[#182a45] text-[#8B9EB7] font-mono">{{ $market->stores->count() }}</span>
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] border-b border-[#1e3557]">
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'اسم المتجر' : 'Store Name' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'العنوان المادي' : 'Address' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الهاتف' : 'Phone' }}</th>
                        <th class="py-2.5 px-3 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($market->stores as $store)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3 px-3 font-bold text-white">
                                {{ app()->getLocale() === 'ar' ? $store->name_ar : ($store->name_en ?: $store->name_ar) }}
                            </td>
                            <td class="py-3 px-3">
                                {{ $store->location?->address_text ?? ($store->district ?: '-') }}
                            </td>
                            <td class="py-3 px-3 font-mono">
                                {{ $store->contact_phone ?: '-' }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $store->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-[#0a1424] text-[#8B9EB7]' }}">
                                    {{ $store->status ?? 'active' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لا توجد متاجر مرتبطة بهذا السوق حالياً.' : 'No stores associated with this district yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

