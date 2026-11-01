<!DOCTYPE html>
<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>@yield('title', __('admin.brand_name')) — {{ __('admin.brand_name') }}</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">

    <!-- Fonts: Cairo for Arabic & Plus Jakarta Sans / Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <!-- Tailwind CSS CDN with forms and container queries -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            lime: '#C2E88F',
                            limeHover: '#b2de7a',
                            darkGreen: '#1a2916',
                            bg: '#111512',
                            card: '#181e19',
                            cardHover: '#1d251f',
                            border: '#242d25',
                            borderLight: '#2c372e',
                            muted: '#7a8c7e',
                            subtle: '#47564a',
                            blue: '#7EA8F8',
                            orange: '#E89269',
                            gold: '#E5A93C',
                            highlight: '#F0F4F1'
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #111512;
        }
        ::-webkit-scrollbar-thumb {
            background: #242d25;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #374639;
        }
        .pulse-animation {
            animation: pulseDot 2s infinite ease-in-out;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }
    </style>
    @stack('styles')
</head>

<body class="bg-[#111512] text-[#F0F4F1] font-sans antialiased selection:bg-[#C2E88F] selection:text-black min-h-screen flex overflow-x-hidden relative">

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-black/60 z-30 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- BEGIN: Sidebar -->
    <aside id="main-sidebar"
        class="fixed md:sticky top-0 left-0 z-40 md:z-10 w-64 flex-shrink-0 border-r border-[#242d25] bg-[#141915] flex flex-col justify-between min-h-screen p-3 h-screen select-none transition-transform -translate-x-full md:translate-x-0 overflow-y-auto">
        <div class="space-y-6">
            <!-- Brand Logo -->
            <div class="flex items-center justify-between px-2 pt-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-[#202922] border border-[#2d3a30] flex items-center justify-center shadow-sm overflow-hidden group-hover:border-[#C2E88F]/50 transition">
                        <x-brand-logo size="32" variant="mark" />
                    </div>
                    <div class="leading-tight">
                        <h1 class="text-base font-semibold tracking-wide text-white flex items-center gap-1.5">
                            {{ __('admin.brand_name') }}
                        </h1>
                        <span class="text-xs text-[#7a8c7e] font-normal">{{ __('admin.brand_subtitle') }}</span>
                    </div>
                </a>
                <button id="close-mobile-sidebar" class="md:hidden p-1.5 text-[#728575] hover:text-white rounded-lg hover:bg-[#1f2720]" title="{{ __('admin.close_menu') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            @php
                $currentRoute = request()->route()?->getName() ?? '';
                $isVerif = str_contains($currentRoute, 'merchants.verification');
                $isDash = str_contains($currentRoute, 'admin.dashboard');
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
            @endphp

            <!-- Navigation Menus -->
            <div class="space-y-5 text-sm" id="sidebar-nav-container">
                <!-- 1. STORE Section -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.store') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Dashboard -->
                        <a href="{{ route($lp.'admin.dashboard') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ $isDash ? 'bg-[#C2E88F] text-[#141915] font-semibold shadow-sm' : 'text-[#9cb0a0] hover:text-white hover:bg-[#1c241e]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isDash ? 'text-[#141915]' : 'text-[#728575]' }}" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                                <span>{{ __('admin.nav.dashboard') }}</span>
                            </div>
                        </a>

                        <!-- Orders -->
                        <a href="{{ route($lp.'admin.dashboard') }}#orders"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                    <path d="M3 6h18"></path>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>{{ __('admin.nav.orders') }}</span>
                            </div>
                        </a>

                        <!-- Customers -->
                        <a href="{{ route($lp.'admin.dashboard') }}#customers"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>{{ __('admin.nav.customers') }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 2. CATALOG & MERCHANTS Section -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.catalog_merchants') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Products -->
                        <a href="{{ route($lp.'admin.dashboard') }}#products"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                </svg>
                                <span>{{ __('admin.nav.products') }}</span>
                            </div>
                        </a>

                        <!-- Merchant Verification Queue (Highlighted!) -->
                        <a href="{{ route($lp.'admin.merchants.verification.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isVerif ? 'bg-[#C2E88F] text-[#141915] font-semibold shadow-sm' : 'text-[#9cb0a0] hover:text-white hover:bg-[#1c241e]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isVerif ? 'text-[#141915]' : 'text-[#E5A93C]' }}" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                                <span>{{ __('admin.nav.merchants') }}</span>
                            </div>
                            @php
                                $pendingCount = \App\Modules\Merchants\Models\Merchant::where('verification_status', \App\Modules\Merchants\Enums\VerificationStatus::Pending)->count();
                            @endphp
                            @if($pendingCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isVerif ? 'bg-[#141915] text-[#C2E88F]' : 'bg-[#342419] text-[#E5A93C] border border-[#4d3521]' }}">
                                    {{ $pendingCount }}
                                </span>
                            @endif
                        </a>
                    </nav>
                </div>

                <!-- 3. FINANCE & GROW Section -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.finance_grow') }}</span>
                    <nav class="space-y-0.5">
                        <a href="{{ route($lp.'admin.dashboard') }}#payments"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                <span>{{ __('admin.nav.payments') }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 4. SYSTEM Section -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.system') }}</span>
                    <nav class="space-y-0.5">
                        <a href="{{ route($lp.'admin.dashboard') }}#settings"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                </svg>
                                <span>{{ __('admin.nav.settings') }}</span>
                            </div>
                        </a>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Sidebar Bottom: User Profile -->
        <div class="space-y-3 pt-4 border-t border-[#202922]">
            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1a221c] transition">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#27352a] text-[#C2E88F] font-semibold text-xs flex items-center justify-center border border-[#324536]">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-white">{{ auth()->user()?->name ?? 'Admin User' }}</div>
                        <div class="text-[11px] text-[#718474]">{{ auth()->user()?->getRoleNames()->first() ?? 'Admin' }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route($lp.'admin.logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="{{ __('admin.nav.logout') }}" class="text-[#657668] hover:text-[#f87171] p-1.5 rounded-lg hover:bg-[#28352b] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>
    <!-- END: Sidebar -->

    <!-- BEGIN: Main Page Shell -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#111512] min-h-screen">
        <!-- Top Navigation Bar -->
        <header class="h-16 border-b border-[#242d25] bg-[#141915]/90 backdrop-blur-md px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button id="open-mobile-sidebar" class="md:hidden p-2 rounded-xl border border-[#28362b] bg-[#19211b] text-[#869989] hover:text-white" title="{{ __('admin.toggle_navigation') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                <!-- Search Input Form -->
                <form method="GET" action="{{ route($lp.'admin.merchants.verification.index') }}" class="relative w-64 sm:w-80 md:w-96">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#5c6e60]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="16.65" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <input name="search" value="{{ request('search') }}"
                        class="w-full bg-[#1b221d] text-xs text-[#e1ece3] placeholder-[#5c6e60] pl-10 pr-4 py-2 rounded-xl border border-[#28362b] focus:outline-none focus:border-[#C2E88F] focus:ring-1 focus:ring-[#C2E88F] transition"
                        placeholder="{{ __('admin.search_placeholder') }}" type="text" />
                </form>
            </div>

            <!-- Header Right Utility Actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Status Badge -->
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#1a231c] border border-[#2a382d] text-xs text-[#cad8cd]">
                    <span class="w-2 h-2 rounded-full bg-[#48c774] pulse-animation"></span>
                    <span>Admin Console Active</span>
                </div>

                <!-- Language Switcher -->
                <div class="relative">
                    <button id="lang-switch-btn" type="button"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#243026] bg-[#19211b] text-xs font-medium text-[#cad8cd] hover:text-white hover:bg-[#202922] transition shadow-sm">
                        <span class="text-sm">{{ app()->getLocale() === 'ar' ? '🇸🇦' : '🇬🇧' }}</span>
                        <span class="hidden sm:inline">{{ app()->getLocale() === 'ar' ? 'العربية' : 'English' }}</span>
                        <svg class="w-3.5 h-3.5 text-[#728575]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div id="lang-switch-menu" class="hidden absolute {{ LaravelLocalization::getCurrentLocaleDirection() === 'rtl' ? 'left-0' : 'right-0' }} mt-2 w-36 rounded-xl bg-[#181e19] border border-[#2b382e] shadow-2xl p-1.5 z-50 text-xs space-y-1">
                        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                            <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                                class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ app()->getLocale() === $localeCode ? 'bg-[#202922] text-[#C2E88F] font-semibold' : 'text-[#9cb0a0] hover:text-white hover:bg-[#222b24]' }}">
                                <span class="flex items-center gap-2">
                                    <span>{{ $localeCode === 'ar' ? '🇸🇦' : '🇬🇧' }}</span>
                                    <span>{{ $properties['native'] }}</span>
                                </span>
                                @if(app()->getLocale() === $localeCode)
                                    <svg class="w-3.5 h-3.5 text-[#C2E88F]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Body -->
        <main class="flex-1 p-4 sm:p-8 space-y-6 overflow-y-auto">
            <!-- Flash Message Alerts -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-[#1d2d20] border border-[#345339] text-[#bbf7d0] text-sm flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-[#4ade80] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-[#86efac] hover:text-white text-xs">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-[#341d1d] border border-[#582d2d] text-[#fca5a5] text-sm flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-[#f87171] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-[#fca5a5] hover:text-white text-xs">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Script: Mobile Drawer & Dropdowns -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Mobile Sidebar Toggle
            const sidebar = document.getElementById('main-sidebar');
            const mobileBackdrop = document.getElementById('mobile-sidebar-backdrop');
            const openSidebarBtn = document.getElementById('open-mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-mobile-sidebar');

            function openSidebar() {
                if (sidebar) sidebar.classList.remove('-translate-x-full');
                if (mobileBackdrop) mobileBackdrop.classList.remove('hidden');
            }

            function closeSidebar() {
                if (sidebar) sidebar.classList.add('-translate-x-full');
                if (mobileBackdrop) mobileBackdrop.classList.add('hidden');
            }

            if (openSidebarBtn) openSidebarBtn.addEventListener('click', openSidebar);
            if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', closeSidebar);
            if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeSidebar);

            // Language Switcher Dropdown
            const langBtn = document.getElementById('lang-switch-btn');
            const langMenu = document.getElementById('lang-switch-menu');
            if (langBtn && langMenu) {
                langBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    langMenu.classList.toggle('hidden');
                });
                document.addEventListener('click', function () {
                    langMenu.classList.add('hidden');
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

