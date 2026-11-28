<!DOCTYPE html>
<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>@yield('title', 'Merchant Hub') — {{ __('admin.brand_name') }}</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">

    <!-- Fonts: Cairo & Plus Jakarta Sans & Material Symbols (Local/Offline) -->
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">

    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <!-- Tailwind CSS (Local/Offline) -->
    <script src="{{ asset('js/vendor/tailwindcss.js') }}"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            lime: '#E89725',
                            limeHover: '#d48518',
                            darkGreen: '#182a45',
                            bg: '#0E1B2E',
                            card: '#132238',
                            cardHover: '#182a45',
                            border: '#1e3557',
                            borderLight: '#27446e',
                            muted: '#8B9EB7',
                            gold: '#E89725',
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Product Color Engine (Real-time typed color resolution) -->
    <script src="{{ asset('js/product-color-engine.js') }}"></script>

    <!-- Alpine.js (Local/Offline) -->
    <script defer src="{{ asset('js/vendor/alpine.min.js') }}"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0E1B2E;
        }
        ::-webkit-scrollbar-thumb {
            background: #1e3557;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #27446e;
        }
        .pulse-animation {
            animation: pulseDot 2s infinite ease-in-out;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }
    </style>
</head>

<body class="bg-[#0E1B2E] text-[#F0F4F1] font-sans antialiased selection:bg-[#E89725] selection:text-[#0E1B2E] min-h-screen flex overflow-x-hidden relative">

    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-black/60 z-30 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
        $merchantUser = auth()->user();
        $merchantModel = $merchant ?? $merchantUser?->merchantMemberships()->with('merchant.stores')->first()?->merchant;
        $allStores = $merchantModel ? $merchantModel->stores : collect();
        $currentActiveStoreId = session('active_store_id');
        $currentActiveStore = $allStores->firstWhere('id', $currentActiveStoreId) ?? $allStores->first();
    @endphp

    <!-- BEGIN: Merchant Sidebar -->
    <aside id="main-sidebar"
        class="fixed md:sticky top-0 left-0 z-40 md:z-10 w-64 flex-shrink-0 border-r border-[#1e3557] bg-[#101e33] flex flex-col justify-between min-h-screen p-3 h-screen select-none transition-transform -translate-x-full md:translate-x-0 overflow-y-auto">
        <div class="space-y-6">
            <!-- Brand Logo & Merchant Hub Indicator -->
            <div class="flex items-center justify-between px-2 pt-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-[#182a45] border border-[#27446e] flex items-center justify-center shadow-sm overflow-hidden group-hover:border-[#E89725]/50 transition">
                        <x-brand-logo size="32" variant="mark" />
                    </div>
                    <div class="leading-tight">
                        <h1 class="text-base font-semibold tracking-wide text-white flex items-center gap-1.5">
                            {{ __('admin.brand_name') }}
                        </h1>
                        <span class="text-xs text-[#E89725] font-semibold">Merchant Hub</span>
                    </div>
                </a>
                <button id="close-mobile-sidebar" class="md:hidden p-1.5 text-[#8B9EB7] hover:text-white rounded-lg hover:bg-[#182a45]" title="Close menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Merchant Store Selector Card -->
            @if(isset($merchant) && $merchant)
                <div class="p-3 rounded-xl bg-[#132238] border border-[#1e3557]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#182a45] border border-[#27446e] text-[#E89725] font-bold text-xs flex items-center justify-center">
                            {{ strtoupper(substr($merchant->display_name, 0, 2)) }}
                        </div>
                        <div class="leading-tight min-w-0 flex-1">
                            <div class="text-xs font-semibold text-white truncate">{{ $merchant->display_name }}</div>
                            <div class="text-[10px] text-[#8B9EB7] truncate">{{ $primaryMarket?->name ?? 'Abdel Aziz Street' }}</div>
                        </div>
                    </div>
                </div>
            @endif

            @php
                $currentRoute = request()->route()?->getName() ?? '';
                $isDash = str_contains($currentRoute, 'merchant.dashboard');
                $isOrders = str_contains($currentRoute, 'merchant.orders');
                $isProducts = str_contains($currentRoute, 'merchant.products');
                $isDiscounts = str_contains($currentRoute, 'merchant.discounts');
                $isInventory = str_contains($currentRoute, 'merchant.inventory');
                $isStores = str_contains($currentRoute, 'merchant.stores');
                $isFinance = str_contains($currentRoute, 'merchant.finance');
            @endphp

            <!-- Navigation Menu -->
            <div class="space-y-1 text-sm">
                <!-- Dashboard (M-01) -->
                <a href="{{ route($lp.'merchant.dashboard') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ $isDash ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isDash ? 'text-[#0E1B2E]' : 'text-[#8B9EB7]' }}" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'نظرة عامة' : 'Overview' }}</span>
                    </div>
                </a>

                <!-- Orders Queue (M-03) -->
                <a href="{{ route($lp.'merchant.orders.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isOrders ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isOrders ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                            <path d="M3 6h18"></path>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'طلبات الزبائن' : 'Orders' }}</span>
                    </div>
                </a>

                <!-- Products & Catalog Offers (M-05) -->
                <a href="{{ route($lp.'merchant.products.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isProducts ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isProducts ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            <line x1="7" x2="7.01" y1="7" y2="7"></line>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'المنتجات والكتالوج' : 'Products & Catalog' }}</span>
                    </div>
                </a>

                <!-- Discounts & Special Offers -->
                <a href="{{ route($lp.'merchant.discounts.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isDiscounts ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-base {{ $isDiscounts ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }}">percent</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'العروض والتخفيضات' : 'Discounts & Offers' }}</span>
                    </div>
                </a>

                <!-- Branch Inventory & Movements (M-09) -->
                <a href="{{ route($lp.'merchant.inventory.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isInventory ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isInventory ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'مخزون الفروع' : 'Branch Inventory' }}</span>
                    </div>
                </a>

                <!-- Managed Stores -->
                <a href="{{ route($lp.'merchant.stores.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isStores ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isStores ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'المتاجر المدارة' : 'Managed Stores' }}</span>
                    </div>
                </a>

                <!-- Finance & Settlements (M-15) -->
                <a href="{{ route($lp.'merchant.finance.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isFinance ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ $isFinance ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        <span>{{ app()->getLocale() === 'ar' ? 'المالية والتسويات' : 'Finance & Payouts' }}</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Sidebar Bottom: Merchant User Profile -->
        <div class="pt-4 border-t border-[#1e3557]">
            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-[#182a45] transition">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#182a45] text-[#E89725] font-semibold text-xs flex items-center justify-center border border-[#27446e]">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'ME', 0, 2)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-white">{{ auth()->user()?->name ?? 'Merchant Owner' }}</div>
                        <div class="text-[11px] text-[#E89725] font-medium">{{ __('Verified Store Owner') }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route($lp.'logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="{{ __('Logout') }}" class="text-[#8B9EB7] hover:text-[#f87171] p-1.5 rounded-lg hover:bg-[#203657] transition">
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
    <div class="flex-1 flex flex-col min-w-0 bg-[#0E1B2E] min-h-screen">
        <!-- Top Navigation Bar -->
        <header class="h-16 border-b border-[#1e3557] bg-[#101e33]/90 backdrop-blur-md px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button id="open-mobile-sidebar" class="md:hidden p-2 rounded-xl border border-[#27446e] bg-[#182a45] text-[#8B9EB7] hover:text-white" title="Toggle navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                @if($allStores->count() > 1)
                    <div class="relative">
                        <button id="store-switcher-btn" type="button" onclick="document.getElementById('store-switcher-dropdown').classList.toggle('hidden')"
                                class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#182a45] border border-[#27446e] text-xs text-[#E2EAF4] hover:border-[#E89725]/60 transition">
                            <span class="w-2 h-2 rounded-full {{ $currentActiveStore?->isVerified() ? 'bg-[#10B981]' : 'bg-amber-400' }} pulse-animation"></span>
                            <span class="font-bold text-white truncate max-w-[140px] sm:max-w-[200px]">{{ $currentActiveStore?->name ?? 'Select Store' }}</span>
                            <svg class="w-3.5 h-3.5 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div id="store-switcher-dropdown" class="hidden absolute top-full mt-2 start-0 w-64 bg-[#132238] border border-[#1e3557] rounded-xl shadow-xl z-50 p-2 space-y-1">
                            <div class="px-2 py-1 text-[10px] font-bold text-[#8B9EB7] uppercase tracking-wider">
                                {{ app()->getLocale() === 'ar' ? 'التبديل بين متاجرك' : 'Switch Store Context' }}
                            </div>
                            @foreach($allStores as $s)
                                <form method="POST" action="{{ route($lp.'merchant.stores.switch', $s->public_id) }}">
                                    @csrf
                                    <button type="submit" class="w-full text-start flex items-center justify-between px-2.5 py-2 rounded-lg text-xs {{ $s->id === $currentActiveStore?->id ? 'bg-[#E89725]/15 text-[#E89725] font-bold' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                                        <span class="truncate">{{ $s->name }}</span>
                                        @if($s->id === $currentActiveStore?->id)
                                            <span>✓</span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                            <div class="pt-1 border-t border-[#1e3557]">
                                <a href="{{ route($lp.'merchant.stores.index') }}" class="block px-2.5 py-1.5 rounded-lg text-[11px] text-[#E89725] hover:bg-[#182a45] text-center font-semibold">
                                    {{ app()->getLocale() === 'ar' ? 'عرض جميع المتاجر (+)' : 'View All Managed Stores (+)' }}
                                </a>
                            </div>
                        </div>
                    </div>
                @elseif($currentActiveStore)
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#182a45] border border-[#27446e] text-xs text-[#E2EAF4]">
                        <span class="w-2 h-2 rounded-full {{ $currentActiveStore->isVerified() ? 'bg-[#10B981]' : 'bg-amber-400' }} pulse-animation"></span>
                        <span class="font-semibold text-white truncate max-w-[150px]">{{ $currentActiveStore->name }}</span>
                        <span class="text-[#8B9EB7]">&bull; {{ $currentActiveStore->market?->name ?? 'Abdel Aziz Street' }}</span>
                    </div>
                @endif
            </div>

            <!-- Header Right Utility Actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- View Customer Storefront Link -->
                <a href="{{ route($lp.'store.index') }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#203657] text-xs font-semibold text-[#E2EAF4] hover:text-white border border-[#27446e] transition shadow-sm">
                    <span>View Customer Store</span>
                    <svg class="w-3.5 h-3.5 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                </a>

                <!-- Language Switcher -->
                <div class="relative">
                    <button id="lang-switch-btn" type="button"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#27446e] bg-[#182a45] text-xs font-medium text-[#E2EAF4] hover:text-white hover:bg-[#203657] transition shadow-sm">
                        <span class="text-sm">{{ app()->getLocale() === 'ar' ? '🇸🇦' : '🇬🇧' }}</span>
                        <span class="hidden sm:inline">{{ app()->getLocale() === 'ar' ? 'العربية' : 'English' }}</span>
                        <svg class="w-3.5 h-3.5 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div id="lang-switch-menu" class="hidden absolute {{ LaravelLocalization::getCurrentLocaleDirection() === 'rtl' ? 'left-0' : 'right-0' }} mt-2 w-36 rounded-xl bg-[#132238] border border-[#1e3557] shadow-2xl p-1.5 z-50 text-xs space-y-1">
                        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                            <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                                class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ app()->getLocale() === $localeCode ? 'bg-[#182a45] text-[#E89725] font-semibold' : 'text-[#8B9EB7] hover:text-white hover:bg-[#203657]' }}">
                                <span class="flex items-center gap-2">
                                    <span>{{ $localeCode === 'ar' ? '🇸🇦' : '🇬🇧' }}</span>
                                    <span>{{ $properties['native'] }}</span>
                                </span>
                                @if(app()->getLocale() === $localeCode)
                                    <svg class="w-3.5 h-3.5 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Body -->
        <main class="flex-1 p-4 sm:p-8 space-y-6 overflow-y-auto">
            @if(config('services.otp.enabled') && empty(auth()->user()?->phone_verified_at))
                <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/40 text-amber-200 text-xs sm:text-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-md">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-400 text-2xl shrink-0">phonelink_lock</span>
                        <div>
                            <strong class="text-white block font-bold">
                                {{ app()->getLocale() === 'ar' ? 'تأكيد رقم الهاتف مطلوب لتفعيل المتجر!' : 'Phone Verification Required to Launch Store!' }}
                            </strong>
                            <p class="text-[11px] sm:text-xs text-amber-300/80 mt-0.5">
                                {{ app()->getLocale() === 'ar'
                                    ? 'تم حفظ إعدادات حسابك بنجاح، ولكن متجرك غير ظاهر للعملاء ولن يستقبل أي طلبات حتى يتم تأكيد رقم هاتفك برمز OTP.'
                                    : 'Your store setup is saved, but your store cannot be activated or receive customer orders until your phone number is verified via OTP.' }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route($lp.'merchant.onboarding.phone_otp') }}"
                       class="px-4 py-2 rounded-xl bg-[#FEA619] hover:bg-[#fea619]/90 text-[#0E1B2E] font-bold text-xs transition shrink-0 flex items-center gap-1.5 shadow-sm">
                        <span>{{ app()->getLocale() === 'ar' ? 'تأكيد الهاتف الآن' : 'Verify Phone Now' }}</span>
                        <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_forward</span>
                    </a>
                </div>
            @endif
            @if(session('info'))
                <div class="p-4 rounded-xl bg-[#122538] border border-[#1e456e] text-[#93c5fd] text-sm flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-[#60a5fa] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        <span>{{ session('info') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-[#93c5fd] hover:text-white text-xs">&times;</button>
                </div>
            @endif

            @if(session('success'))
                <div class="p-4 rounded-xl bg-[#122e23] border border-[#1e4e3b] text-[#A7F3D0] text-sm flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-[#34D399] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-[#A7F3D0] hover:text-white text-xs">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Script: Mobile Drawer & Language Menu -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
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
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    @stack('scripts')
</body>
</html>
