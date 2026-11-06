@extends('admin.layouts.app')

@section('title', __('admin.nav.markets'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ __('admin.nav.markets') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.markets') }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'إدارة الشوارع والأسواق التجارية الحقيقية وحدودها الجغرافية ومتاجرها النشطة.' : 'Manage physical commercial streets, GPS geographic boundaries, and active stores.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة سوق تجاري جديد' : 'New Commercial District' }}</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col sm:flex-row items-center gap-3">
        <div class="relative flex-1 w-full">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'البحث باسم الشارع أو الحي أو المدينة...' : 'Search street name, neighborhood or city...' }}"
                   class="w-full pl-10 pr-4 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
            <svg class="w-4 h-4 text-[#5D7290] absolute left-3.5 top-2.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </div>

        <select name="status" class="w-full sm:w-48 py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
            <option value="">{{ app()->getLocale() === 'ar' ? 'جميع الحالات' : 'All Statuses' }}</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'متوقف مؤقتاً' : 'Inactive' }}</option>
            <option value="coming_soon" {{ request('status') === 'coming_soon' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'قريباً' : 'Coming Soon' }}</option>
        </select>

        <button type="submit" class="w-full sm:w-auto px-5 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] text-white text-xs font-bold border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'تصفية' : 'Filter' }}
        </button>
    </form>

    <!-- Markets Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($markets as $market)
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/50 transition flex flex-col justify-between group">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $market->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-[#1e3557] text-[#8B9EB7]' }}">
                            {{ $market->status === 'active' ? (app()->getLocale() === 'ar' ? 'نشط ومفتوح' : 'Active') : (app()->getLocale() === 'ar' ? 'متوقف' : 'Inactive') }}
                        </span>

                        <span class="text-xs font-semibold text-[#E89725] bg-[#E89725]/10 px-2 py-0.5 rounded-lg border border-[#E89725]/20">
                            {{ $market->stores_count ?? 0 }} {{ app()->getLocale() === 'ar' ? 'محل تجاري' : 'Stores' }}
                        </span>
                    </div>

                    <h3 class="text-lg font-bold text-white group-hover:text-[#E89725] transition">
                        {{ app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?? $market->name_ar) }}
                    </h3>

                    <p class="text-xs text-[#8B9EB7] mt-1.5 line-clamp-2">
                        {{ app()->getLocale() === 'ar' ? ($market->description_ar ?? 'سوق تجاري شعبي متخصص.') : ($market->description_en ?? $market->description_ar ?? 'Specialized physical street market.') }}
                    </p>

                    <div class="mt-4 pt-3 border-t border-[#1e3557] flex items-center justify-between text-xs text-[#8B9EB7]">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#5D7290]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>{{ $market->city?->name_ar ?? 'القاهرة' }}</span>
                        </span>

                        <span class="font-mono text-[11px] text-[#5D7290]">{{ $market->slug }}</span>
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-[#1e3557] flex items-center justify-between gap-2">
                    <a href="{{ url('/markets/' . $market->slug) }}" target="_blank"
                       class="text-xs text-[#8B9EB7] hover:text-white flex items-center gap-1 transition">
                        <span>{{ app()->getLocale() === 'ar' ? 'عرض بالواجهة' : 'View Storefront' }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <line x1="10" y1="14" x2="21" y2="3"></line>
                        </svg>
                    </a>

                    <button type="button" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                        {{ app()->getLocale() === 'ar' ? 'تعديل الحدود' : 'Edit Polygon' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لم يتم العثور على شوارع أو أسواق مطابقة.' : 'No commercial districts found.' }}</p>
            </div>
        @endforelse
    </div>

    @if($markets->hasPages())
        <div class="mt-4">
            {{ $markets->links() }}
        </div>
    @endif
</div>
@endsection

