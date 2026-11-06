@extends('store.layout.app')

@section('title')
    @yield('customer_title', __('customer.portal_title')) — {{ __('admin.brand_name') }}
@endsection

@section('content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $user = auth()->user();
@endphp

<div class="bg-[#0E1B2E] min-h-[calc(100vh-140px)] py-6 sm:py-8 text-[#F0F4F1] antialiased">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Mobile Header Bar & Drawer Trigger -->
        <div class="lg:hidden mb-6 bg-[#132238] border border-[#1e3557] rounded-2xl p-4 flex items-center justify-between shadow-md">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#0a1424] border border-[#E89725] flex items-center justify-center text-[#E89725] font-mono font-bold text-base shrink-0">
                    {{ strtoupper(substr($user->name ?? 'C', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-white truncate">{{ $user->name ?? __('customer.shaabyati_customer') }}</span>
                    <span class="block text-[11px] text-[#8B9EB7] font-mono truncate">{{ $user->phone ?? $user->email }}</span>
                </div>
            </div>

            <button type="button" id="customer-mobile-menu-btn"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs font-semibold text-[#E89725] hover:bg-[#182a45] transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
                <span>{{ __('admin.toggle_navigation') }}</span>
            </button>
        </div>

        <!-- Mobile Horizontal Quick Bar -->
        <div class="lg:hidden flex items-center gap-2 overflow-x-auto pb-3 mb-6 scrollbar-none text-xs">
            <a href="{{ route($lp.'customer.dashboard') }}"
                class="px-3.5 py-1.5 rounded-xl whitespace-nowrap font-medium transition-colors {{ request()->routeIs('*customer.dashboard*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold' : 'bg-[#132238] text-[#8B9EB7] border border-[#1e3557]' }}">
                {{ __('customer.nav.dashboard') }}
            </a>
            <a href="{{ route($lp.'customer.orders.index') }}"
                class="px-3.5 py-1.5 rounded-xl whitespace-nowrap font-medium transition-colors {{ request()->routeIs('*customer.orders*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold' : 'bg-[#132238] text-[#8B9EB7] border border-[#1e3557]' }}">
                {{ __('customer.nav.orders') }}
            </a>
            <a href="{{ route($lp.'customer.settings.index') }}"
                class="px-3.5 py-1.5 rounded-xl whitespace-nowrap font-medium transition-colors {{ request()->routeIs('*customer.settings*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold' : 'bg-[#132238] text-[#8B9EB7] border border-[#1e3557]' }}">
                {{ __('customer.nav.settings') }}
            </a>
            <a href="{{ route($lp.'store.index') }}"
                class="px-3.5 py-1.5 rounded-xl whitespace-nowrap font-medium bg-[#132238] text-[#8B9EB7] border border-[#1e3557] hover:text-white">
                {{ __('customer.nav.browse_store') }}
            </a>
        </div>

        <!-- Mobile Drawer Backdrop -->
        <div id="customer-drawer-backdrop" class="fixed inset-0 bg-black/70 z-40 hidden backdrop-blur-sm transition-opacity"></div>

        <!-- Mobile Drawer Container -->
        <div id="customer-drawer" class="fixed top-0 inset-y-0 start-0 w-80 max-w-[85vw] bg-[#0E1B2E] z-50 p-4 overflow-y-auto transform -translate-x-full rtl:translate-x-full transition-transform duration-300 ease-in-out hidden shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#1e3557]">
                <span class="text-xs font-bold text-white">{{ __('customer.portal_title') }}</span>
                <button type="button" id="customer-drawer-close" class="p-1 rounded-lg text-[#8B9EB7] hover:text-white hover:bg-[#182a45]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            @include('customer.components.sidebar')
        </div>

        <!-- Desktop Two-Column Layout -->
        <div class="flex flex-col lg:flex-row gap-8 items-start">
            <!-- Desktop Sidebar -->
            <aside class="hidden lg:block w-72 lg:w-80 shrink-0 sticky top-28 self-start">
                @include('customer.components.sidebar')
            </aside>

            <!-- Main Customer Portal Content Area -->
            <main class="flex-1 min-w-0 w-full space-y-6">
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-950/60 border border-emerald-500/40 text-emerald-200 text-xs flex items-center justify-between gap-3 shadow-lg">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">✕</button>
                    </div>
                @endif

                @if(session('error') || $errors->any())
                    <div class="p-4 rounded-2xl bg-red-950/60 border border-red-500/40 text-red-200 text-xs space-y-1 shadow-lg">
                        <div class="flex items-center gap-2.5 font-bold">
                            <svg class="w-5 h-5 text-red-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <span>{{ session('error') ?? __('Please check the form for errors:') }}</span>
                        </div>
                        @if($errors->any())
                            <ul class="list-disc list-inside space-y-0.5 pt-1 text-[11px] text-red-300">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                <!-- Child View Content -->
                @yield('customer_content')
            </main>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const menuBtn = document.getElementById('customer-mobile-menu-btn');
        const backdrop = document.getElementById('customer-drawer-backdrop');
        const drawer = document.getElementById('customer-drawer');
        const closeBtn = document.getElementById('customer-drawer-close');

        function openDrawer() {
            if (!drawer || !backdrop) return;
            backdrop.classList.remove('hidden');
            drawer.classList.remove('hidden');
            setTimeout(() => {
                drawer.classList.remove('-translate-x-full', 'rtl:translate-x-full');
            }, 10);
        }

        function closeDrawer() {
            if (!drawer || !backdrop) return;
            drawer.classList.add('-translate-x-full', 'rtl:translate-x-full');
            setTimeout(() => {
                drawer.classList.add('hidden');
                backdrop.classList.add('hidden');
            }, 300);
        }

        if (menuBtn) menuBtn.addEventListener('click', openDrawer);
        if (backdrop) backdrop.addEventListener('click', closeDrawer);
        if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    });
</script>
@endpush
@endsection

