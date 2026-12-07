<!DOCTYPE html>
<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', __('admin.brand_name')) — {{ __('admin.brand_name') }}</title>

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

    <!-- Tailwind CSS (Local/Offline) with forms and container queries -->
    <script src="{{ asset('js/vendor/tailwindcss.js') }}"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            navy: '#0E1B2E',
                            surface: '#132238',
                            surfaceHover: '#182a45',
                            subsurface: '#0a1424',
                            border: '#1e3557',
                            borderLight: '#27446e',
                            orange: '#E89725',
                            orangeHover: '#f5a438',
                            orangeDeep: '#D77A0A',
                            cream: '#F6EBD6',
                            muted: '#8B9EB7',
                            subtle: '#5D7290',
                            // Backward-compatible aliases mapped to Shaabyati tokens
                            lime: '#E89725',
                            limeHover: '#f5a438',
                            darkGreen: '#132238',
                            bg: '#0E1B2E',
                            card: '#132238',
                            cardHover: '#182a45',
                            gold: '#E89725',
                            blue: '#7EA8F8',
                            highlight: '#FFFFFF'
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    <style>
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
    @stack('styles')
</head>

<body class="bg-[#0E1B2E] text-[#F0F4F1] font-sans antialiased selection:bg-[#E89725] selection:text-[#0E1B2E] min-h-screen flex overflow-x-hidden relative">

    <!-- Global Shaabyati Fullscreen Loader -->
    <x-shaabyati-loader variant="fullscreen" />

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-black/60 z-30 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- BEGIN: Sidebar -->
    <aside id="main-sidebar"
        class="fixed md:sticky top-0 left-0 z-40 md:z-10 w-64 flex-shrink-0 border-r border-[#1e3557] bg-[#0a1424] flex flex-col justify-between min-h-screen p-3 h-screen select-none transition-transform -translate-x-full md:translate-x-0 overflow-y-auto">
        <div class="space-y-6">
            <!-- Brand Logo -->
            <div class="flex items-center justify-between px-2 pt-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-[#132238] border border-[#1e3557] flex items-center justify-center shadow-sm overflow-hidden group-hover:border-[#E89725]/50 transition">
                        <x-brand-logo size="32" variant="mark" />
                    </div>
                    <div class="leading-tight">
                        <h1 class="text-base font-semibold tracking-wide text-white flex items-center gap-1.5">
                            {{ __('admin.brand_name') }}
                        </h1>
                        <span class="text-xs text-[#8B9EB7] font-normal">{{ __('admin.brand_subtitle') }}</span>
                    </div>
                </a>
                <button id="close-mobile-sidebar" class="md:hidden p-1.5 text-[#8B9EB7] hover:text-white rounded-lg hover:bg-[#132238]" title="{{ __('admin.close_menu') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            @php
                $currentRoute = request()->route()?->getName() ?? '';
                $isDash = str_contains($currentRoute, 'admin.dashboard');
                $isWorkQueue = str_contains($currentRoute, 'admin.work_queue');
                $isMarkets = str_contains($currentRoute, 'admin.markets');
                $isVerif = str_contains($currentRoute, 'merchants.verification');
                $isProposals = str_contains($currentRoute, 'admin.catalog_proposals');
                $isProducts = str_contains($currentRoute, 'products.approval');
                $isTaxonomy = str_contains($currentRoute, 'admin.taxonomy');
                $isOrders = str_contains($currentRoute, 'admin.orders');
                $isRefunds = str_contains($currentRoute, 'admin.refunds');
                $isSettlements = str_contains($currentRoute, 'admin.settlements');
                $isSettings = str_contains($currentRoute, 'admin.settings');
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

                $pendingVerifCount = \App\Modules\Merchants\Models\Merchant::where('verification_status', \App\Modules\Merchants\Enums\VerificationStatus::Pending)->count();
                $pendingListingsCount = \App\Modules\Listings\Models\Listing::where('status', \App\Modules\Listings\Enums\ListingStatus::PendingReview)->count();
                $pendingProposalsCount = \App\Modules\Catalog\Models\CatalogProposal::where('status', 'pending')->count();
                $pendingRefundsCount = \App\Modules\Orders\Models\RefundRequest::where('status', 'pending')->count();
                $pendingMarketRequestsCount = \App\Modules\Stores\Models\MarketAdditionRequest::where('status', 'pending')->count();
                $pendingDriversCount = \App\Modules\Delivery\Models\Driver::where('verification_status', \App\Modules\Delivery\Enums\DriverVerificationStatus::Pending)->count();
                $totalWorkQueueCount = $pendingVerifCount + $pendingListingsCount + $pendingProposalsCount + $pendingRefundsCount;
            @endphp

            <!-- Navigation Menus -->
            <div class="space-y-4 text-sm" id="sidebar-nav-container">
                <!-- 1. EXECUTIVE & OPERATIONS -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.store') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Dashboard -->
                        <a href="{{ route($lp.'admin.dashboard') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ $isDash ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isDash ? 'text-[#0E1B2E]' : 'text-[#5D7290]' }}" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                                <span>{{ __('admin.nav.dashboard') }}</span>
                            </div>
                        </a>

                        <!-- Unified Work Queue -->
                        <a href="{{ route($lp.'admin.work_queue.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isWorkQueue ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isWorkQueue ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                    <path d="M9 14h6"></path>
                                    <path d="M9 10h6"></path>
                                    <path d="M9 18h4"></path>
                                </svg>
                                <span>{{ __('admin.nav.work_queue') }}</span>
                            </div>
                            @if($totalWorkQueueCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isWorkQueue ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $totalWorkQueueCount }}
                                </span>
                            @endif
                        </a>
                    </nav>
                </div>

                <!-- 2. COMMERCIAL DISTRICTS -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ app()->getLocale() === 'ar' ? 'الأسواق والمناطق التجارية' : 'Commercial Districts' }}</span>
                    <nav class="space-y-0.5">
                        <!-- All Districts -->
                        <a href="{{ route($lp.'admin.markets.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isMarkets && !str_contains($currentRoute, 'requests') && !str_contains($currentRoute, 'create') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isMarkets && !str_contains($currentRoute, 'requests') && !str_contains($currentRoute, 'create') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon>
                                    <line x1="9" x2="9" y1="3" y2="18"></line>
                                    <line x1="15" x2="15" y1="6" y2="21"></line>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'جميع الأسواق' : 'All Districts' }}</span>
                            </div>
                        </a>

                        <!-- Create District -->
                        <a href="{{ route($lp.'admin.markets.create') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.markets.create') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.markets.create') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'إضافة سوق جديد' : 'Create District' }}</span>
                            </div>
                        </a>

                        <!-- District Requests -->
                        <a href="{{ route($lp.'admin.markets.requests.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.markets.requests') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.markets.requests') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'طلبات الأسواق' : 'District Requests' }}</span>
                            </div>
                            @if($pendingMarketRequestsCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ str_contains($currentRoute, 'admin.markets.requests') ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingMarketRequestsCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Categories & Specialties -->
                        <a href="{{ route($lp.'admin.taxonomy.categories.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group text-[#8B9EB7] hover:text-white hover:bg-[#132238]">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#5D7290] group-hover:text-white transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M4 9h16"></path>
                                    <path d="M4 15h16"></path>
                                    <path d="M10 3L8 21"></path>
                                    <path d="M16 3l-2 18"></path>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'الأنشطة والتصنيفات' : 'Categories & Specialties' }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 2.1 DELIVERY OPERATIONS -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ app()->getLocale() === 'ar' ? 'عمليات التوصيل والأسطول' : 'Delivery Operations' }}</span>
                    <nav class="space-y-0.5">
                        <!-- Overview -->
                        <a href="{{ route($lp.'admin.delivery.overview') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $currentRoute === ($lp.'admin.delivery.overview') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $currentRoute === ($lp.'admin.delivery.overview') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polygon points="12 6 12 12 16 14"></polygon>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'نظرة عامة' : 'Overview' }}</span>
                            </div>
                        </a>

                        <!-- Drivers -->
                        <a href="{{ route($lp.'admin.drivers.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.drivers') && !request('verification_status') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.drivers') && !request('verification_status') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'المناديب المستقلين' : 'Drivers' }}</span>
                            </div>
                        </a>

                        <!-- Driver Verification -->
                        <a href="{{ route($lp.'admin.drivers.index', ['verification_status' => 'pending']) }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ request('verification_status') === 'pending' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ request('verification_status') === 'pending' ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'توثيق المناديب' : 'Driver Verification' }}</span>
                            </div>
                            @if($pendingDriversCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ request('verification_status') === 'pending' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingDriversCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Vehicle Categories -->
                        <a href="{{ route($lp.'admin.vehicle-types.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.vehicle-types') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.vehicle-types') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'فئات المركبات' : 'Vehicle Categories' }}</span>
                            </div>
                        </a>

                        <!-- Delivery Pricing -->
                        <a href="{{ route($lp.'admin.delivery.pricing.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.delivery.pricing') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.delivery.pricing') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <line x1="12" y1="1" x2="12" y2="23"></line>
                                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'تسعير التوصيل' : 'Delivery Pricing' }}</span>
                            </div>
                        </a>

                        <!-- Driver Matching -->
                        <a href="{{ route($lp.'admin.delivery.matching.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.delivery.matching') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ str_contains($currentRoute, 'admin.delivery.matching') ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <circle cx="12" cy="12" r="6"></circle>
                                    <circle cx="12" cy="12" r="2"></circle>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'مطابقة المناديب' : 'Driver Matching' }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 3. MERCHANTS & VERIFICATION -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.catalog_merchants') }}</span>
                    <nav class="space-y-0.5">
                        <a href="{{ route($lp.'admin.merchants.verification.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isVerif ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isVerif ? 'text-[#0E1B2E]' : 'text-[#E89725]' }}" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                                <span>{{ __('admin.nav.merchants') }}</span>
                            </div>
                            @if($pendingVerifCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isVerif ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingVerifCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Listing Moderation Queue -->
                        <a href="{{ route($lp.'admin.products.approval.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isProducts ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isProducts ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                </svg>
                                <span>{{ __('admin.nav.products') }}</span>
                            </div>
                            @if($pendingListingsCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isProducts ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingListingsCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Catalog Proposals -->
                        <a href="{{ route($lp.'admin.catalog_proposals.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isProposals ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isProposals ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="12" y1="18" x2="12" y2="12"></line>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                                <span>{{ __('admin.nav.catalog_proposals') }}</span>
                            </div>
                            @if($pendingProposalsCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isProposals ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingProposalsCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Taxonomy & Attributes Management -->
                        <a href="{{ route($lp.'admin.taxonomy.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isTaxonomy ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isTaxonomy ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                <span>{{ app()->getLocale() === 'ar' ? 'التصنيفات والخصائص' : 'Taxonomy & Attributes' }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 4. ORDERS & FULFILLMENT -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.orders') }}</span>
                    <nav class="space-y-0.5">
                        <a href="{{ route($lp.'admin.orders.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isOrders ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isOrders ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                    <path d="M3 6h18"></path>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>{{ __('admin.nav.orders') }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 5. FINANCE & SETTLEMENTS -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.finance_grow') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Refunds & Disputes -->
                        <a href="{{ route($lp.'admin.refunds.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isRefunds ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isRefunds ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <polyline points="1 4 1 10 7 10"></polyline>
                                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                </svg>
                                <span>{{ __('admin.nav.refunds') }}</span>
                            </div>
                            @if($pendingRefundsCount > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full font-bold {{ $isRefunds ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#2b2216] text-[#E89725] border border-[#3d2f1c]' }}">
                                    {{ $pendingRefundsCount }}
                                </span>
                            @endif
                        </a>

                        <!-- Settlements -->
                        <a href="{{ route($lp.'admin.settlements.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isSettlements ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isSettlements ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                <span>{{ __('admin.nav.settlements') }}</span>
                            </div>
                        </a>

                        <!-- Financial Overview -->
                        <a href="{{ route($lp.'admin.finance.overview') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.finance') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <span class="w-4 h-4 text-center font-mono text-xs">£</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'الإدارة المالية' : 'Financial Overview' }}</span>
                            </div>
                        </a>

                        <!-- Analytics & Reports -->
                        <a href="{{ route($lp.'admin.reports.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.reports') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <span class="w-4 h-4 text-center font-mono text-xs">%</span>
                                <span>{{ app()->getLocale() === 'ar' ? 'التحليلات والتقارير' : 'Analytics & Reports' }}</span>
                            </div>
                        </a>
                    </nav>
                </div>

                <!-- 6. SYSTEM & GOVERNANCE -->
                <div>
                    <span class="text-[11px] font-semibold text-[#5D7290] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.system') }}</span>
                    <nav class="space-y-0.5">
                        <a href="{{ route($lp.'admin.merchants.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.merchants.index') || str_contains($currentRoute, 'admin.merchants.show') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <span>{{ app()->getLocale() === 'ar' ? 'دليل التجار' : 'Merchants Directory' }}</span>
                        </a>
                        <a href="{{ route($lp.'admin.stores.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.stores') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <span>{{ app()->getLocale() === 'ar' ? 'دليل المتاجر' : 'Stores Oversight' }}</span>
                        </a>
                        <a href="{{ route($lp.'admin.audit_logs.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.audit_logs') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <span>{{ app()->getLocale() === 'ar' ? 'سجل التدقيق' : 'Audit Logs' }}</span>
                        </a>
                        <a href="{{ route($lp.'admin.users.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ str_contains($currentRoute, 'admin.users') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <span>{{ app()->getLocale() === 'ar' ? 'إدارة المشرفين' : 'Admin & MFA' }}</span>
                        </a>
                        <a href="{{ route($lp.'admin.settings.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition group {{ $isSettings ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ $isSettings ? 'text-[#0E1B2E]' : 'text-[#5D7290] group-hover:text-white' }} transition" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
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
        <div class="space-y-3 pt-4 border-t border-[#1e3557]">
            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-[#132238] transition">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#182a45] text-[#E89725] font-semibold text-xs flex items-center justify-center border border-[#1e3557]">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-white">{{ auth()->user()?->name ?? 'Admin User' }}</div>
                        <div class="text-[11px] text-[#8B9EB7]">{{ auth()->user()?->getRoleNames()->first() ?? 'Admin' }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route($lp.'admin.logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="{{ __('admin.nav.logout') }}" class="text-[#8B9EB7] hover:text-[#f87171] p-1.5 rounded-lg hover:bg-[#182a45] transition">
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
        <header class="h-16 border-b border-[#1e3557] bg-[#0a1424]/90 backdrop-blur-md px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button id="open-mobile-sidebar" class="md:hidden p-2 rounded-xl border border-[#1e3557] bg-[#132238] text-[#8B9EB7] hover:text-white" title="{{ __('admin.toggle_navigation') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                <!-- Search Input Form -->
                <form method="GET" action="{{ route($lp.'admin.merchants.verification.index') }}" class="relative w-64 sm:w-80 md:w-96">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#5D7290]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="16.65" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <input name="search" value="{{ request('search') }}"
                        class="w-full bg-[#132238] text-xs text-[#E2EAF4] placeholder-[#5D7290] pl-10 pr-4 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] transition"
                        placeholder="{{ __('admin.search_placeholder') }}" type="text" />
                </form>
            </div>

            <!-- Header Right Utility Actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Status Badge -->
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#132238] border border-[#1e3557] text-xs text-[#E2EAF4]">
                    <span class="w-2 h-2 rounded-full bg-[#E89725] pulse-animation"></span>
                    <span>Admin Console Active</span>
                </div>

                <!-- Language Switcher -->
                <div class="relative">
                    <button id="lang-switch-btn" type="button"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#1e3557] bg-[#132238] text-xs font-medium text-[#E2EAF4] hover:text-white hover:bg-[#182a45] transition shadow-sm">
                        <span class="text-sm">{{ app()->getLocale() === 'ar' ? '🇸🇦' : '🇬🇧' }}</span>
                        <span class="hidden sm:inline">{{ app()->getLocale() === 'ar' ? 'العربية' : 'English' }}</span>
                        <svg class="w-3.5 h-3.5 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div id="lang-switch-menu" class="hidden absolute {{ LaravelLocalization::getCurrentLocaleDirection() === 'rtl' ? 'left-0' : 'right-0' }} mt-2 w-36 rounded-xl bg-[#132238] border border-[#1e3557] shadow-2xl p-1.5 z-50 text-xs space-y-1">
                        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                            <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                                class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ app()->getLocale() === $localeCode ? 'bg-[#182a45] text-[#E89725] font-semibold' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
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
            <!-- Flash Message Alerts -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-[#102d24] border border-[#1b4d3e] text-[#a7f3d0] text-sm flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-[#34d399] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-[#a7f3d0] hover:text-white text-xs">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-[#301618] border border-[#522428] text-[#fca5a5] text-sm flex items-center justify-between shadow-sm">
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

