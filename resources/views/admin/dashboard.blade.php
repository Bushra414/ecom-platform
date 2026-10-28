<!DOCTYPE html>

<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>{{ __('admin.brand_name') }} — {{ __('admin.brand_subtitle') }} | {{ __('admin.nav.dashboard') }}</title>
    <!-- Fonts: Cairo for Arabic & Plus Jakarta Sans / Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Tajawal:wght@400;500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
    <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif
    <!-- Tailwind CSS CDN with forms and container queries -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script data-purpose="tailwind-config">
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
                        sans: ['Cairo', 'Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto',
                            'sans-serif'
                        ],
                    }
                }
            }
        }
    </script>
    <style data-purpose="custom-scrollbars">
        /* Subtle custom scrollbar */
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
    </style>
    <style data-purpose="chart-animations">
        /* Subtle hover transitions for bar segments */
        .bar-segment {
            transition: opacity 0.15s ease, transform 0.15s ease;
            cursor: pointer;
        }

        .bar-segment:hover {
            filter: brightness(1.12);
            transform: scaleX(1.03);
        }

        @keyframes pulseDot {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.5;
                transform: scale(0.85);
            }
        }

        .pulse-animation {
            animation: pulseDot 2s infinite ease-in-out;
        }

        /* Fluid transition helper for active view swapping */
        .dashboard-section {
            transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1), transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .dashboard-section.hidden {
            display: none !important;
            opacity: 0;
            transform: translateY(6px);
        }
        .dashboard-section:not(.hidden) {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        /* Drawer slide-over animation */
        .drawer-overlay {
            transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .drawer-panel {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Modal backdrop & scale animation */
        .modal-overlay {
            transition: opacity 0.2s ease;
        }
        .modal-card {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.2s ease;
        }
    </style>
</head>

<body
    class="bg-[#111512] text-[#F0F4F1] font-sans antialiased selection:bg-[#C2E88F] selection:text-black min-h-screen flex overflow-x-hidden relative">

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-black/60 z-30 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- BEGIN: Sidebar -->
    <aside id="main-sidebar"
        class="fixed md:sticky top-0 left-0 z-40 md:z-10 w-64 flex-shrink-0 border-r border-[#242d25] bg-[#141915] flex flex-col justify-between min-h-screen p-3 h-screen select-none transition-transform -translate-x-full md:translate-x-0 overflow-y-auto"
        data-purpose="primary-sidebar">
        <div class="space-y-6">
            <!-- Brand Logo & Store Selector -->
            <div class="flex items-center justify-between px-2 pt-1">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-[#202922] border border-[#2d3a30] flex items-center justify-center text-[#C2E88F] shadow-sm">
                        <!-- Wavy coffee steam logo mark -->
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2.2" viewbox="0 0 24 24">
                            <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                            <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                            <path d="M6 1v3"></path>
                            <path d="M10 1v3"></path>
                            <path d="M14 1v3"></path>
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <h1 class="text-base font-semibold tracking-wide text-white flex items-center gap-1.5">
                            {{ __('admin.brand_name') }}
                        </h1>
                        <span class="text-xs text-[#7a8c7e] font-normal">{{ __('admin.brand_subtitle') }}</span>
                    </div>
                </div>
                <!-- Close Mobile Sidebar Button -->
                <button id="close-mobile-sidebar" class="md:hidden p-1.5 text-[#728575] hover:text-white rounded-lg hover:bg-[#1f2720]" title="{{ __('admin.close_menu') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Navigation Menus -->
            <div class="space-y-5 text-sm" id="sidebar-nav-container">
                <!-- 1. STORE Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.store') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Dashboard -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl bg-[#C2E88F] text-[#141915] font-semibold shadow-sm transition"
                            data-nav-target="section-dashboard" href="#dashboard">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="2.2" viewbox="0 0 24 24">
                                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                                <span>{{ __('admin.nav.dashboard') }}</span>
                            </div>
                        </a>
                        <!-- Orders with count -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-orders" href="#orders">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                    <path d="M3 6h18"></path>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>{{ __('admin.nav.orders') }}</span>
                            </div>
                            <span id="nav-badge-orders"
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#C2E88F] font-medium border border-[#2b382e]">54</span>
                        </a>
                        <!-- Customers -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-customers" href="#customers">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>{{ __('admin.nav.customers') }}</span>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#9cb0a0] font-medium border border-[#2b382e]">1.4k</span>
                        </a>
                    </nav>
                </div>

                <!-- 2. CATALOG & MERCHANTS Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.catalog_merchants') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Products with count -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-products" href="#products">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path
                                        d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z">
                                    </path>
                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                </svg>
                                <span>{{ __('admin.nav.products') }}</span>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#9cb0a0] font-medium border border-[#2b382e]">4</span>
                        </a>
                        <!-- Categories & Brands -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-categories" href="#categories">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                <span>{{ __('admin.nav.categories') }}</span>
                            </div>
                        </a>
                        <!-- Stores & Verification -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-merchants" href="#merchants">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                                <span>{{ __('admin.nav.merchants') }}</span>
                            </div>
                            <span id="nav-badge-merchants"
                                class="px-2 py-0.5 text-xs rounded-full bg-[#342419] text-[#E5A93C] font-semibold border border-[#4d3521]">{{ __('admin.nav.new_badge', ['count' => 3]) }}</span>
                        </a>
                    </nav>
                </div>

                <!-- 3. FINANCE & GROW Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.finance_grow') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Payments & Refunds -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-payments" href="#payments">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                <span>{{ __('admin.nav.payments') }}</span>
                            </div>
                        </a>
                        <!-- Promotions & Discounts -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-promotions" href="#promotions">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <line x1="19" y1="5" x2="5" y2="19"></line>
                                    <circle cx="6.5" cy="6.5" r="2.5"></circle>
                                    <circle cx="17.5" cy="17.5" r="2.5"></circle>
                                </svg>
                                <span>{{ __('admin.nav.promotions') }}</span>
                            </div>
                        </a>
                        <!-- Reports & Analytics -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-reports" href="#reports">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <line x1="18" y1="20" x2="18" y2="10"></line>
                                    <line x1="12" y1="20" x2="12" y2="4"></line>
                                    <line x1="6" y1="20" x2="6" y2="14"></line>
                                </svg>
                                <span>{{ __('admin.nav.reports') }}</span>
                            </div>
                        </a>
                        <!-- Messages & Notifications with count -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-notifications" href="#notifications">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                                <span>{{ __('admin.nav.notifications') }}</span>
                            </div>
                            <span id="nav-badge-notifications"
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#C2E88F] font-medium border border-[#2b382e]">4</span>
                        </a>
                    </nav>
                </div>

                <!-- 4. SYSTEM Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">{{ __('admin.nav.system') }}</span>
                    <nav class="space-y-0.5">
                        <!-- Admins & Roles -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-admins" href="#admins">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>{{ __('admin.nav.admins') }}</span>
                            </div>
                        </a>
                        <!-- Settings -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-settings" href="#settings">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path
                                        d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                                    </path>
                                </svg>
                                <span>{{ __('admin.nav.settings') }}</span>
                            </div>
                        </a>
                        <!-- Help -->
                        <a class="nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            data-nav-target="section-help" href="#help">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                                    <line x1="12" x2="12.01" y1="17" y2="17"></line>
                                </svg>
                                <span>{{ __('admin.nav.help') }}</span>
                            </div>
                        </a>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Sidebar Bottom: Growth Plan Banner + User Profile -->
        <div class="space-y-3 pt-4 border-t border-[#202922]">
            <!-- Growth Plan Card -->
            <div class="p-3.5 rounded-2xl bg-[#1a221b] border border-[#253227] text-xs"
                data-purpose="growth-plan-card">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-medium text-white tracking-wide">{{ __('admin.nav.growth_plan') }}</span>
                    <button data-toast="Scale plan simulation: Unlimited monthly orders unlocked" data-toast-type="info"
                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#C2E88F] text-[#141915] uppercase tracking-wider hover:opacity-90 cursor-pointer">{{ __('admin.nav.upgrade') }}</button>
                </div>
                <p class="text-[#7e9182] mb-3 text-[11px] leading-relaxed">
                    {{ __('admin.nav.orders_monthly_progress') }}
                </p>
                <a class="inline-flex items-center gap-1.5 text-[#C2E88F] hover:underline font-medium text-[11.5px] group cursor-pointer"
                    data-toast="Roast forecasting module loaded for current batch" data-toast-type="info">
                    <span>{{ __('admin.nav.roast_forecasting') }}</span>
                    <svg class="w-3.5 h-3.5 transform group-hover:translate-x-0.5 transition-transform" fill="none"
                        stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        viewbox="0 0 24 24">
                        <line x1="5" x2="19" y1="12" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
            <!-- User Profile Row -->
            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1a221c] transition"
                data-purpose="user-profile">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-full bg-[#27352a] text-[#C2E88F] font-semibold text-xs flex items-center justify-center border border-[#324536]">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'AD', 0, 2)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-white">{{ auth()->user()?->name ?? 'Admin User' }}</div>
                        <div class="text-[11px] text-[#718474]">{{ auth()->user()?->getRoleNames()->first() ?? 'Super Admin' }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="{{ __('admin.nav.logout') }}" aria-label="{{ __('admin.nav.logout') }}" class="text-[#657668] hover:text-[#f87171] p-1.5 rounded-lg hover:bg-[#28352b] transition">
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

    <!-- BEGIN: Main Dashboard Content Area -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#111512] min-h-screen">
        <!-- BEGIN: Top Navigation Bar -->
        <header
            class="h-16 border-b border-[#242d25] bg-[#141915]/90 backdrop-blur-md px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30"
            data-purpose="top-header">
            <div class="flex items-center gap-3">
                <!-- Mobile Sidebar Trigger -->
                <button id="open-mobile-sidebar" class="md:hidden p-2 rounded-xl border border-[#28362b] bg-[#19211b] text-[#869989] hover:text-white" title="{{ __('admin.toggle_navigation') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                <!-- Search Input Container (Command Palette Trigger) -->
                <div class="relative w-64 sm:w-80 md:w-96 cursor-pointer" id="top-search-trigger">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#5c6e60]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" x2="16.65" y1="21" y2="16.65"></line>
                        </svg>
                    </div>
                    <input readonly
                        class="w-full bg-[#1b221d] text-xs text-[#e1ece3] placeholder-[#5c6e60] pl-10 pr-12 py-2 rounded-xl border border-[#28362b] focus:outline-none focus:border-[#C2E88F] focus:ring-1 focus:ring-[#C2E88F] transition cursor-pointer select-none"
                        placeholder="{{ __('admin.search_placeholder') }}" type="text" />
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                        <kbd
                            class="text-[10px] font-medium bg-[#243026] text-[#7d9281] px-1.5 py-0.5 rounded border border-[#304033]">⌘K</kbd>
                    </div>
                </div>
            </div>

            <!-- Header Right Status & Utility Actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Live Courier Status Badge -->
                <div
                    class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#1a231c] border border-[#2a382d] text-xs text-[#cad8cd] cursor-pointer hover:border-[#3d503f] transition"
                    data-drawer-target="drawer-order-detail" data-drawer-order="1042" title="Inspect latest batch">
                    <span class="w-2 h-2 rounded-full bg-[#48c774] pulse-animation"></span>
                    <span>{!! __('admin.courier_status', ['time' => '<strong class="text-white font-semibold">0:44</strong>', 'count' => 41]) !!}</span>
                </div>

                <!-- Theme Mode Toggle Button -->
                <button id="theme-toggle-btn"
                    class="w-9 h-9 rounded-xl border border-[#243026] bg-[#19211b] text-[#869989] hover:text-white flex items-center justify-center hover:bg-[#202922] transition"
                    title="{{ __('admin.toggle_theme') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" x2="12" y1="1" y2="3"></line>
                        <line x1="12" x2="12" y1="21" y2="23"></line>
                        <line x1="4.22" x2="5.64" y1="4.22" y2="5.64"></line>
                        <line x1="18.36" x2="19.78" y1="18.36" y2="19.78"></line>
                        <line x1="1" x2="3" y1="12" y2="12"></line>
                        <line x1="21" x2="23" y1="12" y2="12"></line>
                        <line x1="4.22" x2="5.64" y1="19.78" y2="18.36"></line>
                        <line x1="18.36" x2="19.78" y1="5.64" y2="4.22"></line>
                    </svg>
                </button>

                <!-- Notification Bell with Dropdown Flyout -->
                <div class="relative">
                    <button id="notifications-bell-btn"
                        class="w-9 h-9 rounded-xl border border-[#243026] bg-[#19211b] text-[#869989] hover:text-white flex items-center justify-center hover:bg-[#202922] relative transition"
                        title="{{ __('admin.nav.notifications') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span id="bell-unread-dot" class="absolute top-2 right-2 w-2 h-2 rounded-full bg-[#E89269] ring-2 ring-[#141915]"></span>
                    </button>

                    <!-- Notifications Dropdown Flyout -->
                    <div id="dropdown-notifications"
                        class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-[#181e19] border border-[#2b382e] shadow-2xl p-4 z-50 text-xs space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-[#253227]">
                            <div class="font-semibold text-white flex items-center gap-2">
                                <span>{{ __('admin.nav.notifications') }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-[#202922] text-[#C2E88F] text-[10px] font-bold border border-[#2c3a2f]">4 Unread</span>
                            </div>
                            <button id="mark-all-read-btn" class="text-[11px] text-[#C2E88F] hover:underline">{{ __('admin.mark_all_read') }}</button>
                        </div>
                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            <div class="p-2.5 rounded-xl bg-[#202922] border border-[#2d3a30] cursor-pointer hover:bg-[#242f27] transition flex gap-3">
                                <span class="w-2 h-2 mt-1.5 rounded-full bg-[#E89269] flex-shrink-0"></span>
                                <div class="leading-tight">
                                    <div class="font-medium text-white">Courier Window Departing Soon</div>
                                    <div class="text-[11px] text-[#819484] mt-0.5">41 packed parcels scheduled for 0:44 pickup.</div>
                                    <div class="text-[10px] text-[#5e7162] mt-1">12 min ago</div>
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-[#202922] border border-[#2d3a30] cursor-pointer hover:bg-[#242f27] transition flex gap-3">
                                <span class="w-2 h-2 mt-1.5 rounded-full bg-[#E5A93C] flex-shrink-0"></span>
                                <div class="leading-tight">
                                    <div class="font-medium text-white">Low Stock: Yirgacheffe Gedeb</div>
                                    <div class="text-[11px] text-[#819484] mt-0.5">Inventory dipped to 9 bags. Trigger roast restock.</div>
                                    <div class="text-[10px] text-[#5e7162] mt-1">28 min ago</div>
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-[#202922] border border-[#2d3a30] cursor-pointer hover:bg-[#242f27] transition flex gap-3">
                                <span class="w-2 h-2 mt-1.5 rounded-full bg-[#C2E88F] flex-shrink-0"></span>
                                <div class="leading-tight">
                                    <div class="font-medium text-white">New Merchant Application</div>
                                    <div class="text-[11px] text-[#819484] mt-0.5">North Shore Coffee Lab uploaded compliance files.</div>
                                    <div class="text-[10px] text-[#5e7162] mt-1">1 hour ago</div>
                                </div>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-[#253227] text-center">
                            <a href="#notifications" data-nav-target="section-notifications" class="text-xs text-[#C2E88F] hover:underline font-medium">{{ __('admin.view_all_activity') }}</a>
                        </div>
                    </div>
                </div>

                <!-- Language Switcher Dropdown (Mcamara Localization) -->
                <div class="relative">
                    <button id="lang-switch-btn" type="button"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#243026] bg-[#19211b] text-xs font-medium text-[#cad8cd] hover:text-white hover:bg-[#202922] transition shadow-sm"
                        title="{{ __('admin.switch_language') }}">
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

                <!-- Quick "+ New" Global Action Button (opens Quick Menu) -->
                <div class="relative">
                    <button id="quick-new-btn"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#C2E88F] text-[#111512] hover:bg-[#b5dc82] text-xs font-semibold shadow transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2.5" viewbox="0 0 24 24">
                            <line x1="12" x2="12" y1="5" y2="19"></line>
                            <line x1="5" x2="19" y1="12" y2="12"></line>
                        </svg>
                        <span>{{ __('admin.new') }}</span>
                    </button>
                    <!-- Quick New Dropdown -->
                    <div id="quick-new-menu" class="hidden absolute right-0 mt-2 w-48 rounded-xl bg-[#181e19] border border-[#2b382e] shadow-2xl p-2 z-50 text-xs space-y-1">
                        <button data-modal-target="modal-new-order" class="w-full text-left px-3 py-2 rounded-lg hover:bg-[#222b24] text-white flex items-center gap-2.5">
                            <svg class="w-3.5 h-3.5 text-[#C2E88F]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path></svg>
                            <span>{{ __('admin.new_order') }}</span>
                        </button>
                        <button data-modal-target="modal-add-product" class="w-full text-left px-3 py-2 rounded-lg hover:bg-[#222b24] text-white flex items-center gap-2.5">
                            <svg class="w-3.5 h-3.5 text-[#7EA8F8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path></svg>
                            <span>{{ __('admin.add_product') }}</span>
                        </button>
                        <button data-modal-target="modal-add-customer" class="w-full text-left px-3 py-2 rounded-lg hover:bg-[#222b24] text-white flex items-center gap-2.5">
                            <svg class="w-3.5 h-3.5 text-[#E5A93C]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                            <span>{{ __('admin.add_customer') }}</span>
                        </button>
                        <button data-modal-target="modal-create-promo" class="w-full text-left px-3 py-2 rounded-lg hover:bg-[#222b24] text-white flex items-center gap-2.5">
                            <svg class="w-3.5 h-3.5 text-[#E89269]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="6.5" cy="6.5" r="2.5"></circle><line x1="19" y1="5" x2="5" y2="19"></line></svg>
                            <span>{{ __('admin.new_promo') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>
        <!-- END: Top Navigation Bar -->

        <!-- BEGIN: Main Page Content -->
        <main class="flex-1 p-4 sm:p-8 space-y-6 overflow-y-auto">

            <!-- ============================================================== -->
            <!-- SECTION 1: DASHBOARD OVERVIEW (PRESERVED & ENHANCED)           -->
            <!-- ============================================================== -->
            <div id="section-dashboard" class="dashboard-section space-y-6 block">
                <!-- Header Greeting & Main Actions -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4"
                    data-purpose="greeting-banner">
                    <div>
                        <!-- Breadcrumb trail -->
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>{{ __('admin.brand_subtitle') }}</span>
                            <span class="breadcrumb-separator">›</span>
                            <span class="text-[#a5b9a8]">{{ __('admin.nav.dashboard') }}</span>
                        </div>
                        <!-- Hero greeting -->
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.dashboard.greeting', ['name' => auth()->user()?->name ?? 'Admin']) }}</h2>
                        <p class="text-xs text-[#809483] mt-1 font-normal">
                            {!! __('admin.dashboard.greeting_subtext', ['orders' => '<strong class="text-[#deeade] font-semibold">32</strong>', 'waiting' => '<strong class="text-[#deeade] font-semibold">5</strong>']) !!}
                        </p>
                    </div>
                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2.5 self-start md:self-auto">
                        <!-- New order button -->
                        <button data-modal-target="modal-new-order"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#deeade] transition shadow-sm">
                            <svg class="w-3.5 h-3.5 text-[#8fa292]" fill="none" stroke="currentColor"
                                stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                <path d="M3 6h18"></path>
                                <path d="M16 10a4 4 0 0 1-8 0"></path>
                            </svg>
                            <span>{{ __('admin.new_order') }}</span>
                        </button>
                        <!-- Add product button (Lime accent) -->
                        <button data-modal-target="modal-add-product"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round"
                                stroke-linejoin="round" stroke-width="2.5" viewbox="0 0 24 24">
                                <line x1="12" x2="12" y1="5" y2="19"></line>
                                <line x1="5" x2="19" y1="12" y2="12"></line>
                            </svg>
                            <span>{{ __('admin.add_product') }}</span>
                        </button>
                    </div>
                </div>

                <!-- BEGIN: Dashboard Grid (Left Charts + Right Live Panel) -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    <!-- Left: Takings by Channel Chart & Metrics (approx 8 of 12 cols) -->
                    <div class="xl:col-span-8 bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-6"
                        data-purpose="takings-card">
                        <!-- Card Header & Date Filters -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-white">{{ __('admin.dashboard.sales_channels_title') }}</h3>
                                <p class="text-xs text-[#718474] mt-0.5" id="takings-period-label">Oct 17 – Oct 23, 2026 · day by day</p>
                            </div>
                            <!-- Time Filter Pills & Navigation -->
                            <div class="flex items-center gap-2">
                                <div class="inline-flex p-0.5 rounded-xl bg-[#141915] border border-[#242e26]" id="chart-period-tabs">
                                    <button data-period="week"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold bg-[#263328] text-white shadow-xs">{{ __('admin.dashboard.time_filter_week') }}</button>
                                    <button data-period="month"
                                        class="px-3 py-1 rounded-lg text-xs text-[#798e7d] hover:text-white transition">{{ __('admin.dashboard.time_filter_month') }}</button>
                                    <button data-period="year"
                                        class="px-3 py-1 rounded-lg text-xs text-[#798e7d] hover:text-white transition">{{ __('admin.dashboard.time_filter_year') }}</button>
                                </div>
                                <!-- Pagination arrows -->
                                <div class="flex items-center gap-1">
                                    <button aria-label="Previous week" data-toast="Shifted to previous timeframe" data-toast-type="info"
                                        class="w-7 h-7 rounded-lg border border-[#242e26] bg-[#141915] text-[#798e7d] hover:text-white flex items-center justify-center transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            viewbox="0 0 24 24">
                                            <polyline points="15 18 9 12 15 6"></polyline>
                                        </svg>
                                    </button>
                                    <button aria-label="Next week" data-toast="Shifted to next timeframe" data-toast-type="info"
                                        class="w-7 h-7 rounded-lg border border-[#242e26] bg-[#141915] text-[#798e7d] hover:text-white flex items-center justify-center transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            viewbox="0 0 24 24">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 4 Stat Summary Blocks -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-1">
                            <!-- Takings -->
                            <div class="space-y-1">
                                <span class="text-xs text-[#758978] block">Takings</span>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xl font-bold tracking-tight text-white">$11,626</span>
                                </div>
                                <span class="inline-flex items-center text-[11px] font-medium text-[#e0776b]">
                                    <svg class="w-3 h-3 mr-0.5" fill="currentColor" viewbox="0 0 24 24">
                                        <path d="M12 16l-6-6h12z"></path>
                                    </svg>
                                    1%
                                </span>
                            </div>
                            <!-- Orders -->
                            <div class="space-y-1">
                                <span class="text-xs text-[#758978] block">Orders</span>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xl font-bold tracking-tight text-white">267</span>
                                </div>
                                <span class="inline-flex items-center text-[11px] font-medium text-[#5dd986]">
                                    <svg class="w-3 h-3 mr-0.5" fill="currentColor" viewbox="0 0 24 24">
                                        <path d="M12 8l6 6H6z"></path>
                                    </svg>
                                    2%
                                </span>
                            </div>
                            <!-- Average order -->
                            <div class="space-y-1">
                                <span class="text-xs text-[#758978] block">Average order</span>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xl font-bold tracking-tight text-white">$43.51</span>
                                </div>
                                <span class="inline-flex items-center text-[11px] font-medium text-[#e0776b]">
                                    <svg class="w-3 h-3 mr-0.5" fill="currentColor" viewbox="0 0 24 24">
                                        <path d="M12 16l-6-6h12z"></path>
                                    </svg>
                                    3%
                                </span>
                            </div>
                            <!-- Over the goal -->
                            <div class="space-y-1">
                                <span class="text-xs text-[#758978] block">Over the goal</span>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xl font-bold tracking-tight text-white">1</span>
                                </div>
                                <span class="text-[11px] text-[#718474]">of 7 days</span>
                            </div>
                        </div>

                        <!-- Stacked Bar Chart Graphic -->
                        <div class="relative pt-6" data-purpose="stacked-bar-chart">
                            <!-- Goal Threshold Dashed Line across chart -->
                            <div
                                class="absolute left-10 right-0 top-24 border-b border-dashed border-[#e67373]/70 z-10 flex justify-end">
                                <span
                                    class="text-[10px] bg-[#342022] text-[#ff9e9e] px-2 py-0.5 rounded-full font-medium -mt-2.5 mr-1 border border-[#683034]">Goal
                                    $1.9k</span>
                            </div>
                            <!-- Y-Axis + Bars Container -->
                            <div class="flex gap-4 h-64 items-end pb-7 relative">
                                <!-- Y-Axis Labels -->
                                <div
                                    class="flex flex-col justify-between h-full text-[11px] text-[#5d7060] font-mono select-none pr-1 w-8 text-right">
                                    <span>$3.2k</span>
                                    <span>$2.4k</span>
                                    <span>$1.6k</span>
                                    <span>$800</span>
                                    <span>$0</span>
                                </div>
                                <!-- Bar Grid Columns (7 days) -->
                                <div
                                    class="flex-1 grid grid-cols-7 gap-3 sm:gap-5 h-full items-end border-b border-[#253227]">
                                    <!-- Saturday Oct 17 -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#E5A93C] h-14 rounded-t-sm bar-segment"
                                                title="Tide Club: $480"></div>
                                            <div class="w-full bg-[#E89269] h-9 bar-segment" title="Wholesale: $310">
                                            </div>
                                            <div class="w-full bg-[#B4E876] h-20 rounded-b-sm bar-segment"
                                                title="Web Shop: $690"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#cad8cd] block">Sat</span>
                                            <span class="text-[10px] text-[#697d6c]">Oct 17</span>
                                        </div>
                                    </div>
                                    <!-- Sunday Oct 18 -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#E5A93C] h-12 rounded-t-sm bar-segment"
                                                title="Tide Club: $410"></div>
                                            <div class="w-full bg-[#E89269] h-10 bar-segment" title="Wholesale: $340">
                                            </div>
                                            <div class="w-full bg-[#B4E876] h-16 rounded-b-sm bar-segment"
                                                title="Web Shop: $550"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#cad8cd] block">Sun</span>
                                            <span class="text-[10px] text-[#697d6c]">Oct 18</span>
                                        </div>
                                    </div>
                                    <!-- Monday Oct 19 (Over Goal Peak Day) -->
                                    <div class="flex flex-col items-center justify-end h-full group relative">
                                        <div class="w-1.5 h-1.5 rounded-full bg-[#5dd986] mb-1.5 shadow-[0_0_8px_#5dd986]">
                                        </div>
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#7EA8F8] h-20 rounded-t-sm bar-segment"
                                                title="Wholesale: $720"></div>
                                            <div class="w-full bg-[#E89269] h-12 bar-segment" title="Club: $430"></div>
                                            <div class="w-full bg-[#B4E876] h-32 rounded-b-sm bar-segment"
                                                title="Web: $1,100"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-bold text-white block">Mon</span>
                                            <span class="text-[10px] text-[#8fa392]">Oct 19</span>
                                        </div>
                                    </div>
                                    <!-- Tuesday Oct 20 -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-8 h-1 bg-[#334235] rounded-full mb-1"></div>
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#7EA8F8] h-16 rounded-t-sm bar-segment" title="Wholesale: $580"></div>
                                            <div class="w-full bg-[#E89269] h-8 bar-segment" title="Club: $290"></div>
                                            <div class="w-full bg-[#B4E876] h-24 rounded-b-sm bar-segment" title="Web: $820"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#cad8cd] block">Tue</span>
                                            <span class="text-[10px] text-[#697d6c]">Oct 20</span>
                                        </div>
                                    </div>
                                    <!-- Wednesday Oct 21 -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#7EA8F8] h-14 rounded-t-sm bar-segment" title="Wholesale: $490"></div>
                                            <div class="w-full bg-[#E89269] h-8 bar-segment" title="Club: $310"></div>
                                            <div class="w-full bg-[#B4E876] h-20 rounded-b-sm bar-segment" title="Web: $710"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#cad8cd] block">Wed</span>
                                            <span class="text-[10px] text-[#697d6c]">Oct 21</span>
                                        </div>
                                    </div>
                                    <!-- Thursday Oct 22 -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#7EA8F8] h-12 rounded-t-sm bar-segment" title="Wholesale: $410"></div>
                                            <div class="w-full bg-[#E89269] h-8 bar-segment" title="Club: $280"></div>
                                            <div class="w-full bg-[#B4E876] h-20 rounded-b-sm bar-segment" title="Web: $730"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#cad8cd] block">Thu</span>
                                            <span class="text-[10px] text-[#697d6c]">Oct 22</span>
                                        </div>
                                    </div>
                                    <!-- Friday Oct 23 (Current Day) -->
                                    <div class="flex flex-col items-center justify-end h-full group">
                                        <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                            <div class="w-full bg-[#7EA8F8] h-16 rounded-t-sm bar-segment" title="Wholesale: $520"></div>
                                            <div class="w-full bg-[#E89269] h-9 bar-segment" title="Club: $320"></div>
                                            <div class="w-full bg-[#B4E876] h-16 rounded-b-sm bar-segment" title="Web: $644"></div>
                                        </div>
                                        <div class="mt-2.5 text-center leading-none">
                                            <span class="text-xs font-semibold text-[#C2E88F] block">Fri</span>
                                            <span class="text-[10px] text-[#8da290]">Oct 23</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Channel Legend Pills at Bottom -->
                            <div class="flex flex-wrap items-center gap-2 pt-4 border-t border-[#232d24]">
                                <!-- Web shop -->
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#1e261f] text-xs text-[#dde7df] border border-[#2c382e]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#C2E88F]"></span>
                                    <span>Web shop <strong class="text-white font-semibold">51%</strong></span>
                                </span>
                                <!-- Tide Club -->
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#1e261f] text-xs text-[#dde7df] border border-[#2c382e]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E5A93C]"></span>
                                    <span>Tide Club <strong class="text-white font-semibold">19%</strong></span>
                                </span>
                                <!-- Wholesale -->
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#1e261f] text-xs text-[#dde7df] border border-[#2c382e]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#7EA8F8]"></span>
                                    <span>Wholesale <strong class="text-white font-semibold">21%</strong></span>
                                </span>
                                <!-- Markets -->
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#1e261f] text-xs text-[#dde7df] border border-[#2c382e]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#B5C978]"></span>
                                    <span>Markets <strong class="text-white font-semibold">8%</strong></span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- END: Takings by channel -->

                    <!-- Right: Today, Live Panel (approx 4 of 12 cols) -->
                    <div class="xl:col-span-4 bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-6"
                        data-purpose="today-live-card">
                        <!-- Section Title & Meta -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#E89269] pulse-animation"></span>
                                <h3 class="text-base font-semibold text-white">{{ __('admin.dashboard.live_ops_title') }}</h3>
                            </div>
                        </div>
                        <p class="text-xs text-[#7d9280] -mt-3">
                            32 orders · $47.03 average
                        </p>
                        <!-- Donut Circular Progress Ring Chart -->
                        <div class="flex flex-col items-center justify-center py-1" data-purpose="gauge-progress">
                            <div class="relative w-48 h-48 flex items-center justify-center">
                                <svg class="w-full h-full transform -rotate-90" viewbox="0 0 100 100">
                                    <circle cx="50" cy="50" fill="transparent" r="40" stroke="#232d25"
                                        stroke-width="9"></circle>
                                    <circle cx="50" cy="50" fill="transparent" r="40" stroke="#C2E88F"
                                        stroke-dasharray="251.2" stroke-dashoffset="55" stroke-linecap="round"
                                        stroke-width="9"></circle>
                                    <line stroke="#ffffff" stroke-width="2.5" x1="50" x2="50"
                                        y1="6" y2="14"></line>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span
                                        class="text-[10px] font-semibold tracking-wider text-[#6b7f6e] uppercase mb-0.5">Taken
                                        so far</span>
                                    <span class="text-2xl font-bold tracking-tight text-white">$1,484</span>
                                    <span class="text-[11px] text-[#718474] mt-0.5">of the $1,900 goal</span>
                                </div>
                            </div>
                            <!-- Projection Subtitle -->
                            <div class="mt-3 flex items-center gap-1.5 text-xs text-[#8da390]">
                                <svg class="w-3.5 h-3.5 text-[#5dd986]" fill="none" stroke="currentColor"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                    viewbox="0 0 24 24">
                                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                    <polyline points="17 6 23 6 23 12"></polyline>
                                </svg>
                                <span>On pace for <strong class="text-white font-semibold">$1,849</strong> by
                                    midnight</span>
                            </div>
                            <!-- Quick Channel Summary row -->
                            <div class="grid grid-cols-3 gap-2 w-full mt-5 pt-4 border-t border-[#232d24] text-center">
                                <div>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-[#718474]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#C2E88F]"></span> Web
                                    </span>
                                    <div class="text-sm font-semibold text-white mt-0.5">$695</div>
                                </div>
                                <div>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-[#718474]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#E5A93C]"></span> Club
                                    </span>
                                    <div class="text-sm font-semibold text-white mt-0.5">$316</div>
                                </div>
                                <div>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-[#718474]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#7EA8F8]"></span> Cafés
                                    </span>
                                    <div class="text-sm font-semibold text-white mt-0.5">$494</div>
                                </div>
                            </div>
                        </div>

                        <!-- BEGIN: Just In Recent Orders List -->
                        <div class="space-y-3 pt-1" data-purpose="just-in-feed">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-[#627665] tracking-wider uppercase block">{{ __('admin.dashboard.recent_orders_title') }}</span>
                                <a href="#orders" data-nav-target="section-orders" class="text-[11px] text-[#C2E88F] hover:underline">{{ __('admin.view_all') }}</a>
                            </div>
                            <div class="space-y-2">
                                <!-- Order Item 1 -->
                                <div data-drawer-target="drawer-order-detail" data-drawer-order="1042"
                                    class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer border border-transparent hover:border-[#2b382e]">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                            RT
                                        </div>
                                        <div class="leading-snug">
                                            <div
                                                class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                                Rowan T.</div>
                                            <div class="text-[11px] text-[#6d8070]">Kerinci · 1 min ago</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-semibold text-white">$34.00</div>
                                        <span class="text-[10px] text-[#C2E88F]">Inspect →</span>
                                    </div>
                                </div>
                                <!-- Order Item 2 -->
                                <div data-drawer-target="drawer-order-detail" data-drawer-order="1041"
                                    class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer border border-transparent hover:border-[#2b382e]">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                            MC
                                        </div>
                                        <div class="leading-snug">
                                            <div
                                                class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                                Maya C.</div>
                                            <div class="text-[11px] text-[#6d8070]">Santa Bárbara + 1 more · 2 min ago
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-semibold text-white">$46.00</div>
                                        <span class="text-[10px] text-[#C2E88F]">Inspect →</span>
                                    </div>
                                </div>
                                <!-- Order Item 3 -->
                                <div data-drawer-target="drawer-order-detail" data-drawer-order="1040"
                                    class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer border border-transparent hover:border-[#2b382e]">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                            LI
                                        </div>
                                        <div class="leading-snug">
                                            <div
                                                class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                                Lukas I.</div>
                                            <div class="text-[11px] text-[#6d8070]">Undertow · 3 min ago</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-semibold text-white">$40.50</div>
                                        <span class="text-[10px] text-[#C2E88F]">Inspect →</span>
                                    </div>
                                </div>
                                <!-- Order Item 4 -->
                                <div data-drawer-target="drawer-order-detail" data-drawer-order="1039"
                                    class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer border border-transparent hover:border-[#2b382e]">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                            WK
                                        </div>
                                        <div class="leading-snug">
                                            <div
                                                class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                                Wren K.</div>
                                            <div class="text-[11px] text-[#6d8070]">Undertow · 39 min ago</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-semibold text-white">$23.50</div>
                                        <span class="text-[10px] text-[#C2E88F]">Inspect →</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 1 (Dashboard) -->

            <!-- ============================================================== -->
            <!-- SECTION 2: ORDERS & FULFILLMENT                                -->
            <!-- ============================================================== -->
            <div id="section-orders" class="dashboard-section space-y-6 hidden">
                <!-- Page Header -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Store</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Orders & Fulfillment</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.orders.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.orders.subtitle') }}</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button data-toast="Exporting 267 orders to CSV..." data-toast-type="info"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#deeade] transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            <span>{{ __('admin.export_csv') }}</span>
                        </button>
                        <button data-modal-target="modal-new-order"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>{{ __('admin.orders.create_order') }}</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Quick Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">{{ __('admin.orders.kpi_unfulfilled') }}</span>
                        <div class="text-2xl font-bold text-white mt-1">32</div>
                        <span class="text-[11px] text-[#E89269] flex items-center gap-1 mt-1">{{ __('admin.orders.kpi_unfulfilled_desc') }}</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">{{ __('admin.orders.kpi_packed') }}</span>
                        <div class="text-2xl font-bold text-white mt-1">41</div>
                        <span class="text-[11px] text-[#C2E88F] flex items-center gap-1 mt-1">{{ __('admin.orders.kpi_packed_desc') }}</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">{{ __('admin.orders.kpi_transit') }}</span>
                        <div class="text-2xl font-bold text-white mt-1">18</div>
                        <span class="text-[11px] text-[#7EA8F8] flex items-center gap-1 mt-1">{{ __('admin.orders.kpi_transit_desc') }}</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">{{ __('admin.orders.kpi_delivered') }}</span>
                        <div class="text-2xl font-bold text-white mt-1">172</div>
                        <span class="text-[11px] text-[#5dd986] flex items-center gap-1 mt-1">{{ __('admin.orders.kpi_delivered_desc') }}</span>
                    </div>
                </div>

                <!-- Filter Pills and Search Bar -->
                <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- Status Filter Tabs -->
                    <div class="flex flex-wrap items-center gap-1.5" id="orders-status-filters">
                        <button data-status="all" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#263328] text-[#C2E88F] border border-[#37493a]">{{ __('admin.orders.filter_all') }}</button>
                        <button data-status="unfulfilled" class="px-3 py-1.5 rounded-xl text-xs font-medium text-[#8ea491] hover:text-white hover:bg-[#1f2720] transition">{{ __('admin.orders.filter_unfulfilled') }}</button>
                        <button data-status="packed" class="px-3 py-1.5 rounded-xl text-xs font-medium text-[#8ea491] hover:text-white hover:bg-[#1f2720] transition">{{ __('admin.orders.filter_packed') }}</button>
                        <button data-status="transit" class="px-3 py-1.5 rounded-xl text-xs font-medium text-[#8ea491] hover:text-white hover:bg-[#1f2720] transition">{{ __('admin.orders.filter_transit') }}</button>
                        <button data-status="delivered" class="px-3 py-1.5 rounded-xl text-xs font-medium text-[#8ea491] hover:text-white hover:bg-[#1f2720] transition">{{ __('admin.orders.filter_delivered') }}</button>
                    </div>
                    <!-- Live Search Input -->
                    <div class="relative w-full md:w-72">
                        <input id="orders-search-input" type="text" placeholder="Search orders or customer..."
                            class="w-full bg-[#131714] text-xs text-white placeholder-[#5c6e60] pl-9 pr-3 py-2 rounded-xl border border-[#28362b] focus:outline-none focus:border-[#C2E88F] transition" />
                        <svg class="w-4 h-4 text-[#5c6e60] absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#cad8cd]" id="orders-table">
                            <thead class="bg-[#141915] text-[11px] uppercase tracking-wider text-[#637666] border-b border-[#232d24]">
                                <tr>
                                    <th class="py-3 px-4">Order ID</th>
                                    <th class="py-3 px-4">{{ __('admin.dashboard.col_customer') }}</th>
                                    <th class="py-3 px-4">Channel</th>
                                    <th class="py-3 px-4">Items / Grind</th>
                                    <th class="py-3 px-4">Total</th>
                                    <th class="py-3 px-4">{{ __('admin.dashboard.col_status') }}</th>
                                    <th class="py-3 px-4">Placed</th>
                                    <th class="py-3 px-4 text-right">{{ __('admin.dashboard.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#232d24]">
                                <!-- Row 1 -->
                                <tr class="hover:bg-[#1f2720]/60 transition" data-status="unfulfilled">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">#1042</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Rowan Thorne</div>
                                        <div class="text-[11px] text-[#6e8271]">rowan.thorne@gmail.com</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#1f2921] text-[#C2E88F] text-[11px] border border-[#2e3e31]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#C2E88F]"></span> Web Shop
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#d8e5db]">2x Kerinci Highlands (Whole Bean)</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$34.00</td>
                                    <td class="py-3.5 px-4 order-status-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#37261a] text-[#E89269] border border-[#523925]">
                                            Unfulfilled
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#728575]">10:14 AM</td>
                                    <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                        <button data-drawer-target="drawer-order-detail" data-drawer-order="1042" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.orders.action_inspect') }}</button>
                                        <button class="quick-pack-btn px-2.5 py-1 rounded-lg bg-[#C2E88F] hover:bg-[#b0dc78] text-[#111512] font-semibold transition" data-order="1042">{{ __('admin.orders.action_quick_pack') }}</button>
                                    </td>
                                </tr>
                                <!-- Row 2 -->
                                <tr class="hover:bg-[#1f2720]/60 transition" data-status="unfulfilled">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">#1041</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Maya Chen</div>
                                        <div class="text-[11px] text-[#6e8271]">maya.chen@apple.com</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#272418] text-[#E5A93C] text-[11px] border border-[#42391e]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#E5A93C]"></span> Tide Club
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#d8e5db]">1x Santa Bárbara, 1x Undertow</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$46.00</td>
                                    <td class="py-3.5 px-4 order-status-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#37261a] text-[#E89269] border border-[#523925]">
                                            Unfulfilled
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#728575]">10:12 AM</td>
                                    <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                        <button data-drawer-target="drawer-order-detail" data-drawer-order="1041" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.orders.action_inspect') }}</button>
                                        <button class="quick-pack-btn px-2.5 py-1 rounded-lg bg-[#C2E88F] hover:bg-[#b0dc78] text-[#111512] font-semibold transition" data-order="1041">{{ __('admin.orders.action_quick_pack') }}</button>
                                    </td>
                                </tr>
                                <!-- Row 3 -->
                                <tr class="hover:bg-[#1f2720]/60 transition" data-status="packed">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">#1040</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Lukas Iversen</div>
                                        <div class="text-[11px] text-[#6e8271]">lukas@iversencoffee.no</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#1b2533] text-[#7EA8F8] text-[11px] border border-[#2b3c54]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#7EA8F8]"></span> Wholesale
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#d8e5db]">4x Undertow 1kg (Espresso)</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$140.50</td>
                                    <td class="py-3.5 px-4 order-status-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1e2f1f] text-[#C2E88F] border border-[#2e472f]">
                                            Roasted & Packed
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#728575]">09:58 AM</td>
                                    <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                        <button data-drawer-target="drawer-order-detail" data-drawer-order="1040" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.orders.action_inspect') }}</button>
                                        <button class="px-2.5 py-1 rounded-lg bg-[#243026] text-[#79917d] cursor-not-allowed text-xs" disabled>{{ __('admin.orders.action_packed_done') }}</button>
                                    </td>
                                </tr>
                                <!-- Row 4 -->
                                <tr class="hover:bg-[#1f2720]/60 transition" data-status="transit">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">#1039</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Wren Kincaid</div>
                                        <div class="text-[11px] text-[#6e8271]">wren.k@gmail.com</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#1f2921] text-[#C2E88F] text-[11px] border border-[#2e3e31]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#C2E88F]"></span> Web Shop
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#d8e5db]">1x Undertow Dark (Filter Grind)</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$23.50</td>
                                    <td class="py-3.5 px-4 order-status-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1a2538] text-[#7EA8F8] border border-[#273a57]">
                                            In Transit
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#728575]">08:30 AM</td>
                                    <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                        <button data-drawer-target="drawer-order-detail" data-drawer-order="1039" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.orders.action_inspect') }}</button>
                                    </td>
                                </tr>
                                <!-- Row 5 -->
                                <tr class="hover:bg-[#1f2720]/60 transition" data-status="delivered">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">#1038</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Elena Rostova</div>
                                        <div class="text-[11px] text-[#6e8271]">elena@rostova.design</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#272418] text-[#E5A93C] text-[11px] border border-[#42391e]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#E5A93C]"></span> Tide Club
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#d8e5db]">2x Santa Bárbara Honey 250g</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$46.00</td>
                                    <td class="py-3.5 px-4 order-status-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1d3023] text-[#5dd986] border border-[#2b4c34]">
                                            Delivered
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#728575]">Oct 22</td>
                                    <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                        <button data-drawer-target="drawer-order-detail" data-drawer-order="1038" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.orders.action_inspect') }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination Bar -->
                    <div class="p-4 bg-[#141915] border-t border-[#232d24] flex items-center justify-between text-xs text-[#718475]">
                        <span>Showing 1 to 5 of 267 orders</span>
                        <div class="flex items-center gap-2">
                            <button data-toast="Already on first page" data-toast-type="info" class="px-3 py-1 rounded-lg border border-[#242e26] bg-[#1a221b] text-[#627566] cursor-not-allowed">Previous</button>
                            <span class="px-3 py-1 rounded-lg bg-[#243026] text-white font-semibold border border-[#304033]">1</span>
                            <button data-toast="Page 2 loaded" data-toast-type="info" class="px-3 py-1 rounded-lg border border-[#242e26] bg-[#1a221b] text-white hover:bg-[#202922]">2</button>
                            <button data-toast="Page 3 loaded" data-toast-type="info" class="px-3 py-1 rounded-lg border border-[#242e26] bg-[#1a221b] text-white hover:bg-[#202922]">3</button>
                            <button data-toast="Navigating to next page..." data-toast-type="info" class="px-3 py-1 rounded-lg border border-[#242e26] bg-[#1a221b] text-white hover:bg-[#202922]">Next</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 2 (Orders) -->

            <!-- ============================================================== -->
            <!-- SECTION 3: CUSTOMERS                                           -->
            <!-- ============================================================== -->
            <div id="section-customers" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Store</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Customer Management</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.customers.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.customers.subtitle') }}</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button data-modal-target="modal-add-customer"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>{{ __('admin.customers.add_btn') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Customer KPI Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Total Customers</span>
                        <div class="text-2xl font-bold text-white mt-1">1,420</div>
                        <span class="text-[11px] text-[#5dd986] mt-1 block">+48 new this week</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Tide Club Members</span>
                        <div class="text-2xl font-bold text-[#E5A93C] mt-1">284</div>
                        <span class="text-[11px] text-[#819683] mt-1 block">Recurring subscription roasts</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Repeat Rate</span>
                        <div class="text-2xl font-bold text-[#C2E88F] mt-1">64.2%</div>
                        <span class="text-[11px] text-[#5dd986] mt-1 block">Top quartile benchmark</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Avg Lifetime Value</span>
                        <div class="text-2xl font-bold text-white mt-1">$248.50</div>
                        <span class="text-[11px] text-[#7EA8F8] mt-1 block">+$18.40 vs last quarter</span>
                    </div>
                </div>

                <!-- Customer Table Card -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-[#232d24] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="relative w-full sm:w-80">
                            <input id="customers-search-input" type="text" placeholder="Search customer name or email..."
                                class="w-full bg-[#131714] text-xs text-white placeholder-[#5c6e60] pl-9 pr-3 py-2 rounded-xl border border-[#28362b] focus:outline-none focus:border-[#C2E88F] transition" />
                            <svg class="w-4 h-4 text-[#5c6e60] absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </div>
                        <span class="text-xs text-[#728575]">Sorted by lifetime volume</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#cad8cd]" id="customers-table">
                            <thead class="bg-[#141915] text-[11px] uppercase tracking-wider text-[#637666] border-b border-[#232d24]">
                                <tr>
                                    <th class="py-3 px-4">Customer</th>
                                    <th class="py-3 px-4">Tier / Group</th>
                                    <th class="py-3 px-4">Orders</th>
                                    <th class="py-3 px-4">Total Spent</th>
                                    <th class="py-3 px-4">Preferred Roast</th>
                                    <th class="py-3 px-4">Last Order</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#232d24]">
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#C2E88F] flex items-center justify-center">RT</div>
                                        <div>
                                            <div class="font-semibold text-white">Rowan Thorne</div>
                                            <div class="text-[11px] text-[#6d8070]">rowan.thorne@gmail.com</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#2a2416] text-[#E5A93C] text-[11px] font-medium border border-[#44381e]">Tide Club Gold</span></td>
                                    <td class="py-3.5 px-4 font-semibold text-white">18</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$612.00</td>
                                    <td class="py-3.5 px-4 text-[#a5b9a8]">Single Origin Filter</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Today, 10:14 AM</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Opened customer profile: Rowan Thorne" data-toast-type="info" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.customers.action_view_profile') }}</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">MC</div>
                                        <div>
                                            <div class="font-semibold text-white">Maya Chen</div>
                                            <div class="text-[11px] text-[#6d8070]">maya.chen@apple.com</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#2a2416] text-[#E5A93C] text-[11px] font-medium border border-[#44381e]">Tide Club Regular</span></td>
                                    <td class="py-3.5 px-4 font-semibold text-white">12</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$438.50</td>
                                    <td class="py-3.5 px-4 text-[#a5b9a8]">Santa Bárbara Honey</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Today, 10:12 AM</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Opened customer profile: Maya Chen" data-toast-type="info" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.customers.action_view_profile') }}</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#7EA8F8] flex items-center justify-center">LI</div>
                                        <div>
                                            <div class="font-semibold text-white">Lukas Iversen</div>
                                            <div class="text-[11px] text-[#6d8070]">lukas@iversencoffee.no</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#1b2533] text-[#7EA8F8] text-[11px] font-medium border border-[#2b3c54]">Wholesale Partner</span></td>
                                    <td class="py-3.5 px-4 font-semibold text-white">34</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$4,720.00</td>
                                    <td class="py-3.5 px-4 text-[#a5b9a8]">Undertow Dark Blend</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Today, 09:58 AM</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Opened customer profile: Lukas Iversen" data-toast-type="info" class="px-2.5 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-medium border border-[#304033] transition">{{ __('admin.customers.action_view_profile') }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- END: Section 3 (Customers) -->

            <!-- ============================================================== -->
            <!-- SECTION 4: PRODUCTS & CATALOG                                  -->
            <!-- ============================================================== -->
            <div id="section-products" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Catalog</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Product Management</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.products.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.products.subtitle') }}</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button data-modal-target="modal-add-product"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>{{ __('admin.products.add_btn') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Product Grid (Double-bezel luxury cards) -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                    <!-- Product Card 1 -->
                    <div class="p-1.5 rounded-2xl bg-[#161d17] border border-[#242d25] shadow-lg group">
                        <div class="p-4 rounded-xl bg-[#181e19] border border-[#2a362c]/60 space-y-4">
                            <div class="flex items-start justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#223124] text-[#C2E88F] border border-[#304533]">Single Origin</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#5dd986]"></span>
                                    <span class="text-[11px] text-[#718574]">Active</span>
                                </div>
                            </div>
                            <div class="w-full h-32 rounded-xl bg-[#131714] border border-[#232d24] flex items-center justify-center text-4xl">
                                ☕
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-white group-hover:text-[#C2E88F] transition">Kerinci Highlands Natural</h3>
                                <p class="text-xs text-[#718574] mt-0.5">Sumatra · 1,450m · Natural Process</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-[#232d24]">
                                <div>
                                    <span class="text-[10px] text-[#637666] uppercase block">Price</span>
                                    <span class="text-base font-bold text-white">$22.00</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-[#637666] uppercase block">Stock</span>
                                    <span class="text-xs font-semibold text-[#C2E88F]">84 bags</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <button data-toast="Editing Kerinci Highlands..." data-toast-type="info" class="text-xs text-[#9eb2a2] hover:text-white transition">{{ __('admin.products.action_edit') }}</button>
                                <button data-modal-target="modal-confirm-dialog" class="text-xs text-[#e0776b] hover:underline">{{ __('admin.products.action_archive') }}</button>
                            </div>
                        </div>
                    </div>

                    <!-- Product Card 2 -->
                    <div class="p-1.5 rounded-2xl bg-[#161d17] border border-[#242d25] shadow-lg group">
                        <div class="p-4 rounded-xl bg-[#181e19] border border-[#2a362c]/60 space-y-4">
                            <div class="flex items-start justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#223124] text-[#C2E88F] border border-[#304533]">Single Origin</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#5dd986]"></span>
                                    <span class="text-[11px] text-[#718574]">Active</span>
                                </div>
                            </div>
                            <div class="w-full h-32 rounded-xl bg-[#131714] border border-[#232d24] flex items-center justify-center text-4xl">
                                🍯
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-white group-hover:text-[#C2E88F] transition">Santa Bárbara Honey</h3>
                                <p class="text-xs text-[#718574] mt-0.5">Honduras · 1,600m · Yellow Honey</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-[#232d24]">
                                <div>
                                    <span class="text-[10px] text-[#637666] uppercase block">Price</span>
                                    <span class="text-base font-bold text-white">$23.00</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-[#637666] uppercase block">Stock</span>
                                    <span class="text-xs font-semibold text-[#C2E88F]">42 bags</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <button data-toast="Editing Santa Bárbara..." data-toast-type="info" class="text-xs text-[#9eb2a2] hover:text-white transition">{{ __('admin.products.action_edit') }}</button>
                                <button data-modal-target="modal-confirm-dialog" class="text-xs text-[#e0776b] hover:underline">{{ __('admin.products.action_archive') }}</button>
                            </div>
                        </div>
                    </div>

                    <!-- Product Card 3 -->
                    <div class="p-1.5 rounded-2xl bg-[#161d17] border border-[#242d25] shadow-lg group">
                        <div class="p-4 rounded-xl bg-[#181e19] border border-[#2a362c]/60 space-y-4">
                            <div class="flex items-start justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#262c35] text-[#7EA8F8] border border-[#344154]">Signature Blend</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#5dd986]"></span>
                                    <span class="text-[11px] text-[#718574]">Active</span>
                                </div>
                            </div>
                            <div class="w-full h-32 rounded-xl bg-[#131714] border border-[#232d24] flex items-center justify-center text-4xl">
                                🌊
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-white group-hover:text-[#C2E88F] transition">Undertow Dark Blend</h3>
                                <p class="text-xs text-[#718574] mt-0.5">Brazil / Colombia · Full City Dark</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-[#232d24]">
                                <div>
                                    <span class="text-[10px] text-[#637666] uppercase block">Price</span>
                                    <span class="text-base font-bold text-white">$19.50</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-[#637666] uppercase block">Stock</span>
                                    <span class="text-xs font-semibold text-[#C2E88F]">112 bags</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <button data-toast="Editing Undertow Dark..." data-toast-type="info" class="text-xs text-[#9eb2a2] hover:text-white transition">{{ __('admin.products.action_edit') }}</button>
                                <button data-modal-target="modal-confirm-dialog" class="text-xs text-[#e0776b] hover:underline">{{ __('admin.products.action_archive') }}</button>
                            </div>
                        </div>
                    </div>

                    <!-- Product Card 4 (Low Stock Warning) -->
                    <div class="p-1.5 rounded-2xl bg-[#221c17] border border-[#3b2b20] shadow-lg group">
                        <div class="p-4 rounded-xl bg-[#1a1715] border border-[#3d2c20]/60 space-y-4">
                            <div class="flex items-start justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#372418] text-[#E5A93C] border border-[#523522]">Single Origin</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#E89269] pulse-animation"></span>
                                    <span class="text-[11px] text-[#E89269] font-medium">Low Stock</span>
                                </div>
                            </div>
                            <div class="w-full h-32 rounded-xl bg-[#141210] border border-[#30241b] flex items-center justify-center text-4xl">
                                🌸
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-white group-hover:text-[#C2E88F] transition">Yirgacheffe Gedeb Organic</h3>
                                <p class="text-xs text-[#718574] mt-0.5">Ethiopia · 2,050m · Jasmine & Bergamot</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-[#30241b]">
                                <div>
                                    <span class="text-[10px] text-[#637666] uppercase block">Price</span>
                                    <span class="text-base font-bold text-white">$24.50</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-[#E89269] uppercase block font-semibold">Low Stock</span>
                                    <span class="text-xs font-bold text-[#E89269]">9 bags left</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <button data-toast="Triggered Roast Batch for Yirgacheffe" data-toast-type="info" class="text-xs text-[#C2E88F] font-semibold hover:underline">{{ __('admin.products.action_schedule_roast') }}</button>
                                <button data-toast="Editing Yirgacheffe..." data-toast-type="info" class="text-xs text-[#9eb2a2] hover:text-white transition">Edit</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 4 (Products) -->

            <!-- ============================================================== -->
            <!-- SECTION 5: CATEGORIES & BRANDS                                 -->
            <!-- ============================================================== -->
            <div id="section-categories" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Catalog</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Categories & Origin Hierarchy</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.categories.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.categories.subtitle') }}</p>
                    </div>
                    <button data-toast="Opened category creation modal" data-toast-type="info"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>{{ __('admin.categories.add_btn') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-white">Whole Bean Roasts</span>
                            <span class="text-[11px] text-[#C2E88F]">4 Items</span>
                        </div>
                        <p class="text-[11px] text-[#718574]">Single origin lots, espresso blends, decaf mountain water.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-white">Grind & Drip Packs</span>
                            <span class="text-[11px] text-[#7EA8F8]">6 Items</span>
                        </div>
                        <p class="text-[11px] text-[#718574]">Aeropress, V60 Chemex, Coarse Cold Brew.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-white">Brew Gear & Filters</span>
                            <span class="text-[11px] text-[#E5A93C]">12 Items</span>
                        </div>
                        <p class="text-[11px] text-[#718574]">Fellow kettles, Hario papers, precision scales.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-white">Tide Club Merch</span>
                            <span class="text-[11px] text-[#E89269]">8 Items</span>
                        </div>
                        <p class="text-[11px] text-[#718574]">Ceramic diner mugs, canvas tote bags, pin badges.</p>
                    </div>
                </div>

                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                    <h3 class="text-base font-semibold text-white">Origin Normalization & Direct Trade Partners</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-[#141915] border border-[#242e26]">
                            <div class="font-semibold text-white">Sumatra, Indonesia</div>
                            <div class="text-[11px] text-[#728575] mt-1">Koerintji Barokah Bersama Cooperative</div>
                            <div class="text-[10px] text-[#C2E88F] mt-2">Active Partnership · 2026 Season</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#141915] border border-[#242e26]">
                            <div class="font-semibold text-white">Santa Bárbara, Honduras</div>
                            <div class="text-[11px] text-[#728575] mt-1">San Vicente Exporters · Yellow Honey</div>
                            <div class="text-[10px] text-[#C2E88F] mt-2">Active Partnership · 2026 Season</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#141915] border border-[#242e26]">
                            <div class="font-semibold text-white">Gedeb, Yirgacheffe, Ethiopia</div>
                            <div class="text-[11px] text-[#728575] mt-1">Halo Beriti Washing Station</div>
                            <div class="text-[10px] text-[#C2E88F] mt-2">Active Partnership · 2026 Season</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 5 (Categories) -->

            <!-- ============================================================== -->
            <!-- SECTION 6: STORES & VERIFICATION (MERCHANTS)                   -->
            <!-- ============================================================== -->
            <div id="section-merchants" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Merchants</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Store Verification & Compliance</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.merchants.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.merchants.subtitle') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-[#342419] text-[#E5A93C] text-xs font-semibold border border-[#4d3521]">3 Pending Verification</span>
                    </div>
                </div>

                <!-- Verification Queue Table -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-[#232d24] flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-white">Compliance Review Queue</h3>
                        <span class="text-xs text-[#718574]">Target SLA: 24h</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#cad8cd]">
                            <thead class="bg-[#141915] text-[11px] uppercase tracking-wider text-[#637666] border-b border-[#232d24]">
                                <tr>
                                    <th class="py-3 px-4">Merchant Store</th>
                                    <th class="py-3 px-4">Owner / Contact</th>
                                    <th class="py-3 px-4">Registration #</th>
                                    <th class="py-3 px-4">Submitted</th>
                                    <th class="py-3 px-4">Uploaded Files</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#232d24]">
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">North Shore Coffee Lab</div>
                                        <div class="text-[11px] text-[#6e8271]">Specialty Café & Micro-Roaster</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-medium text-white">David Miller</div>
                                        <div class="text-[11px] text-[#6e8271]">david@northshorelab.com</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[#8ca18f]">EG-COFF-98214</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Today, 09:15 AM</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#202922] text-[#C2E88F] text-[10px] font-semibold border border-[#2b382e]">3 Files (Tax, License, SCA)</span></td>
                                    <td class="py-3.5 px-4"><span id="merchant-status-1" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#37261a] text-[#E5A93C] border border-[#523925]">Pending Review</span></td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-drawer-target="drawer-verification-review" class="px-3 py-1 rounded-lg bg-[#C2E88F] hover:bg-[#b0dc78] text-[#111512] font-semibold transition text-xs">Review Documents</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Beacon Specialty Beans</div>
                                        <div class="text-[11px] text-[#6e8271]">Online Retailer</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-medium text-white">Sara Vance</div>
                                        <div class="text-[11px] text-[#6e8271]">sara@beaconbeans.io</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[#8ca18f]">EG-COFF-87411</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Yesterday</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#202922] text-[#C2E88F] text-[10px] font-semibold border border-[#2b382e]">2 Files (Commercial Reg)</span></td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#37261a] text-[#E5A93C] border border-[#523925]">Pending Review</span></td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-drawer-target="drawer-verification-review" class="px-3 py-1 rounded-lg bg-[#222b24] hover:bg-[#2b372d] text-[#C2E88F] font-semibold transition text-xs border border-[#304033]">Review Documents</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-white">Artisan Roast Hub</div>
                                        <div class="text-[11px] text-[#6e8271]">Commercial Espresso Supplier</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-medium text-white">Tariq Mansour</div>
                                        <div class="text-[11px] text-[#6e8271]">tariq@artisanroasthub.com</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[#8ca18f]">EG-COFF-77129</td>
                                    <td class="py-3.5 px-4 text-[#728575]">Oct 21</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#202922] text-[#C2E88F] text-[10px] font-semibold border border-[#2b382e]">3 Files</span></td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1d3023] text-[#5dd986] border border-[#2b4c34]">Verified ✓</span></td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Inspecting compliance audit for Artisan Roast Hub" data-toast-type="info" class="px-3 py-1 rounded-lg bg-[#1a221b] text-[#79907e] text-xs">View Audit</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- END: Section 6 (Merchants) -->

            <!-- ============================================================== -->
            <!-- SECTION 7: PAYMENTS & REFUNDS                                  -->
            <!-- ============================================================== -->
            <div id="section-payments" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Finance</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Payments & Settlement Ledger</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.payments.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.payments.subtitle') }}</p>
                    </div>
                    <button data-toast="Exporting financial statement..." data-toast-type="info"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#deeade] transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>{{ __('admin.payments.btn_download_stmt') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Gross Volume</span>
                        <div class="text-2xl font-bold text-white mt-1">$11,626.00</div>
                        <span class="text-[11px] text-[#5dd986] mt-1 block">Past 7 days</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Pending Payouts</span>
                        <div class="text-2xl font-bold text-[#C2E88F] mt-1">$3,420.50</div>
                        <span class="text-[11px] text-[#718574] mt-1 block">Transfer scheduled for Monday</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Refunds Issued</span>
                        <div class="text-2xl font-bold text-white mt-1">$142.50</div>
                        <span class="text-[11px] text-[#e0776b] mt-1 block">3 orders refunded (1.2%)</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24]">
                        <span class="text-xs text-[#738876] block">Dispute Rate</span>
                        <div class="text-2xl font-bold text-[#5dd986] mt-1">0.02%</div>
                        <span class="text-[11px] text-[#5dd986] mt-1 block">Well below 0.5% threshold</span>
                    </div>
                </div>

                <!-- Transactions Table -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-[#232d24] flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-white">Recent Gateway Settlements</h3>
                        <span class="text-xs text-[#718574]">Auto-reconciled with Stripe</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#cad8cd]">
                            <thead class="bg-[#141915] text-[11px] uppercase tracking-wider text-[#637666] border-b border-[#232d24]">
                                <tr>
                                    <th class="py-3 px-4">Transaction ID</th>
                                    <th class="py-3 px-4">Method</th>
                                    <th class="py-3 px-4">{{ __('admin.dashboard.col_order') }}</th>
                                    <th class="py-3 px-4">Customer</th>
                                    <th class="py-3 px-4">Gross</th>
                                    <th class="py-3 px-4">Gateway Fee</th>
                                    <th class="py-3 px-4">Net</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#232d24]">
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">TX-984210</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#1e2720] text-[#C2E88F] text-[11px]">Apple Pay</span></td>
                                    <td class="py-3.5 px-4 font-mono text-[#8ca18f]">#1042</td>
                                    <td class="py-3.5 px-4 text-white font-medium">Rowan Thorne</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$34.00</td>
                                    <td class="py-3.5 px-4 text-[#e0776b]">-$1.02</td>
                                    <td class="py-3.5 px-4 font-semibold text-[#C2E88F]">$32.98</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#1d3023] text-[#5dd986] text-[11px]">Settled</span></td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-modal-target="modal-issue-refund" class="text-xs text-[#e0776b] hover:underline">Issue Refund</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 font-mono font-semibold text-white">TX-984209</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#1e2720] text-[#7EA8F8] text-[11px]">Credit Card</span></td>
                                    <td class="py-3.5 px-4 font-mono text-[#8ca18f]">#1041</td>
                                    <td class="py-3.5 px-4 text-white font-medium">Maya Chen</td>
                                    <td class="py-3.5 px-4 font-semibold text-white">$46.00</td>
                                    <td class="py-3.5 px-4 text-[#e0776b]">-$1.38</td>
                                    <td class="py-3.5 px-4 font-semibold text-[#C2E88F]">$44.62</td>
                                    <td class="py-3.5 px-4"><span class="px-2 py-0.5 rounded bg-[#1d3023] text-[#5dd986] text-[11px]">Settled</span></td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-modal-target="modal-issue-refund" class="text-xs text-[#e0776b] hover:underline">Issue Refund</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- END: Section 7 (Payments) -->

            <!-- ============================================================== -->
            <!-- SECTION 8: PROMOTIONS & DISCOUNTS                              -->
            <!-- ============================================================== -->
            <div id="section-promotions" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Marketing</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Promotions & Campaigns</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.promotions.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.promotions.subtitle') }}</p>
                    </div>
                    <button data-modal-target="modal-create-promo"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>{{ __('admin.promotions.add_btn') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#223124] text-[#C2E88F] font-mono text-xs font-bold border border-[#304533]">ROAST10</span>
                            <span class="px-2 py-0.5 rounded-md bg-[#1d3023] text-[#5dd986] text-[10px] font-semibold">Active</span>
                        </div>
                        <div class="text-sm font-semibold text-white">10% Off Single Origin Roasts</div>
                        <p class="text-xs text-[#718574]">Valid for all Kerinci and Santa Bárbara whole bean orders.</p>
                        <div class="pt-2 border-t border-[#232d24] flex items-center justify-between text-xs">
                            <span class="text-[#718574]">Redeemed: <strong class="text-white">142 times</strong></span>
                            <span class="text-[#718574]">Expires: <strong class="text-white">Oct 31</strong></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#223124] text-[#C2E88F] font-mono text-xs font-bold border border-[#304533]">FREESHIP</span>
                            <span class="px-2 py-0.5 rounded-md bg-[#1d3023] text-[#5dd986] text-[10px] font-semibold">Active</span>
                        </div>
                        <div class="text-sm font-semibold text-white">Free Courier Over $40</div>
                        <p class="text-xs text-[#718574]">Automatic cart threshold for domestic courier delivery.</p>
                        <div class="pt-2 border-t border-[#232d24] flex items-center justify-between text-xs">
                            <span class="text-[#718574]">Redeemed: <strong class="text-white">389 times</strong></span>
                            <span class="text-[#C2E88F]">Always On</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#181e19] border border-[#232d24] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#272418] text-[#E5A93C] font-mono text-xs font-bold border border-[#42391e]">TIDECLUB15</span>
                            <span class="px-2 py-0.5 rounded-md bg-[#1d3023] text-[#5dd986] text-[10px] font-semibold">Active</span>
                        </div>
                        <div class="text-sm font-semibold text-white">15% Exclusive Club Perk</div>
                        <p class="text-xs text-[#718574]">Restricted to registered Tide Club subscription members.</p>
                        <div class="pt-2 border-t border-[#232d24] flex items-center justify-between text-xs">
                            <span class="text-[#718574]">Redeemed: <strong class="text-white">98 times</strong></span>
                            <span class="text-[#E5A93C]">Member Exclusive</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 8 (Promotions) -->

            <!-- ============================================================== -->
            <!-- SECTION 9: REPORTS & ANALYTICS                                 -->
            <!-- ============================================================== -->
            <div id="section-reports" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Intelligence</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Reports & Sales Performance</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.reports.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.reports.subtitle') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button data-toast="Generated PDF Business Report" data-toast-type="info"
                            class="px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#deeade] transition">Download PDF</button>
                        <button data-toast="Exported BI dataset (CSV)" data-toast-type="info"
                            class="px-3.5 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b0dc78] text-xs font-semibold text-[#111512] transition">Export Data</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                        <h3 class="text-base font-semibold text-white">Revenue by Channel Share</h3>
                        <div class="space-y-3">
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-white">Web Direct Shop</span>
                                    <span class="text-[#C2E88F] font-semibold">$5,929.00 (51%)</span>
                                </div>
                                <div class="w-full bg-[#141915] h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#C2E88F] h-full rounded-full" style="width: 51%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-white">Wholesale Cafés</span>
                                    <span class="text-[#7EA8F8] font-semibold">$2,441.00 (21%)</span>
                                </div>
                                <div class="w-full bg-[#141915] h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#7EA8F8] h-full rounded-full" style="width: 21%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-white">Tide Club Memberships</span>
                                    <span class="text-[#E5A93C] font-semibold">$2,208.00 (19%)</span>
                                </div>
                                <div class="w-full bg-[#141915] h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#E5A93C] h-full rounded-full" style="width: 19%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-white">Weekend Market Pop-ups</span>
                                    <span class="text-[#B5C978] font-semibold">$1,048.00 (9%)</span>
                                </div>
                                <div class="w-full bg-[#141915] h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#B5C978] h-full rounded-full" style="width: 9%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                        <h3 class="text-base font-semibold text-white">Top Roasts Leaderboard</h3>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#141915] border border-[#242e26] text-xs">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-bold text-[#C2E88F]">#1</span>
                                    <span class="text-white font-medium">Kerinci Highlands Natural</span>
                                </div>
                                <span class="font-semibold text-white">412 bags · $9,064</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#141915] border border-[#242e26] text-xs">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-bold text-[#7EA8F8]">#2</span>
                                    <span class="text-white font-medium">Undertow Dark Blend</span>
                                </div>
                                <span class="font-semibold text-white">380 bags · $7,410</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#141915] border border-[#242e26] text-xs">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-bold text-[#E5A93C]">#3</span>
                                    <span class="text-white font-medium">Santa Bárbara Honey</span>
                                </div>
                                <span class="font-semibold text-white">294 bags · $6,762</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 9 (Reports) -->

            <!-- ============================================================== -->
            <!-- SECTION 10: NOTIFICATIONS & ACTIVITY                           -->
            <!-- ============================================================== -->
            <div id="section-notifications" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>System</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Notification Center</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.notifications.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.notifications.subtitle') }}</p>
                    </div>
                    <button id="mark-all-read-page-btn"
                        class="px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#C2E88F] transition">
                        Mark All as Read
                    </button>
                </div>

                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-4 space-y-3" id="notifications-list-container">
                    <div class="notification-item p-3.5 rounded-xl bg-[#202922] border border-[#2d3a30] flex items-start justify-between gap-4 cursor-pointer hover:bg-[#242f27] transition" data-id="notif-1">
                        <div class="flex items-start gap-3">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-[#E89269] flex-shrink-0"></span>
                            <div>
                                <div class="font-semibold text-white text-xs">Courier Window Approaching (0:44)</div>
                                <div class="text-xs text-[#9eb2a2] mt-0.5">Courier #04 arriving to collect 41 packed orders for North Coast delivery.</div>
                                <div class="text-[10px] text-[#637666] mt-1.5">12 minutes ago · Fulfillment Priority</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#C2E88F] font-medium whitespace-nowrap">Mark Read</span>
                    </div>

                    <div class="notification-item p-3.5 rounded-xl bg-[#202922] border border-[#2d3a30] flex items-start justify-between gap-4 cursor-pointer hover:bg-[#242f27] transition" data-id="notif-2">
                        <div class="flex items-start gap-3">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-[#E5A93C] flex-shrink-0"></span>
                            <div>
                                <div class="font-semibold text-white text-xs">Low Stock Alert: Yirgacheffe Gedeb</div>
                                <div class="text-xs text-[#9eb2a2] mt-0.5">Inventory reached 9 bags. Restock recommended prior to weekend rush.</div>
                                <div class="text-[10px] text-[#637666] mt-1.5">28 minutes ago · Inventory Warning</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#C2E88F] font-medium whitespace-nowrap">Mark Read</span>
                    </div>

                    <div class="notification-item p-3.5 rounded-xl bg-[#202922] border border-[#2d3a30] flex items-start justify-between gap-4 cursor-pointer hover:bg-[#242f27] transition" data-id="notif-3">
                        <div class="flex items-start gap-3">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-[#C2E88F] flex-shrink-0"></span>
                            <div>
                                <div class="font-semibold text-white text-xs">New Merchant Compliance Documents</div>
                                <div class="text-xs text-[#9eb2a2] mt-0.5">North Shore Coffee Lab uploaded commercial registration and tax certificate.</div>
                                <div class="text-[10px] text-[#637666] mt-1.5">1 hour ago · Compliance</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#C2E88F] font-medium whitespace-nowrap">Mark Read</span>
                    </div>

                    <div class="notification-item p-3.5 rounded-xl bg-[#141915] border border-[#242e26] flex items-start justify-between gap-4 cursor-pointer hover:bg-[#1a221b] transition opacity-70" data-id="notif-4">
                        <div class="flex items-start gap-3">
                            <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-[#5dd986] flex-shrink-0"></span>
                            <div>
                                <div class="font-medium text-white text-xs">Nightly Automated Database Backup</div>
                                <div class="text-xs text-[#9eb2a2] mt-0.5">Secure encrypted database snapshot completed without warnings.</div>
                                <div class="text-[10px] text-[#637666] mt-1.5">03:00 AM · System Health</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#728575] font-medium whitespace-nowrap">Read</span>
                    </div>
                </div>
            </div>
            <!-- END: Section 10 (Notifications) -->

            <!-- ============================================================== -->
            <!-- SECTION 11: ADMINS & ROLES                                     -->
            <!-- ============================================================== -->
            <div id="section-admins" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Administration</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Team Roster & Role Access</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.admins.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.admins.subtitle') }}</p>
                    </div>
                    <button data-toast="Opened invite team member modal" data-toast-type="info"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>{{ __('admin.admins.invite_btn') }}</span>
                    </button>
                </div>

                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-[#232d24] flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-white">Active Administrator Accounts</h3>
                        <span class="px-2 py-0.5 rounded bg-[#1e2f1f] text-[#C2E88F] text-[11px] font-medium border border-[#2e472f]">100% 2FA Enforcement</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#cad8cd]">
                            <thead class="bg-[#141915] text-[11px] uppercase tracking-wider text-[#637666] border-b border-[#232d24]">
                                <tr>
                                    <th class="py-3 px-4">Admin Member</th>
                                    <th class="py-3 px-4">Role</th>
                                    <th class="py-3 px-4">2FA Status</th>
                                    <th class="py-3 px-4">Last Active</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#232d24]">
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#27352a] text-[#C2E88F] font-semibold text-xs flex items-center justify-center border border-[#324536]">AD</div>
                                        <div>
                                            <div class="font-semibold text-white">{{ auth()->user()?->name ?? 'Admin User' }} (You)</div>
                                            <div class="text-[11px] text-[#718475]">{{ auth()->user()?->email ?? 'admin@shoppingstreets.eg' }}</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#223124] text-[#C2E88F] text-[11px] font-semibold border border-[#304533]">Super Admin</span></td>
                                    <td class="py-3.5 px-4"><span class="text-[#5dd986] font-medium flex items-center gap-1">✓ Hardware Key</span></td>
                                    <td class="py-3.5 px-4 text-[#728575]">Right Now</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span class="text-xs text-[#718574]">Active Session</span>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#262c35] text-[#7EA8F8] font-semibold text-xs flex items-center justify-center border border-[#344154]">TM</div>
                                        <div>
                                            <div class="font-semibold text-white">Tariq Mansour</div>
                                            <div class="text-[11px] text-[#718475]">roaster@mavoracoffee.com</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#1b2533] text-[#7EA8F8] text-[11px] font-semibold border border-[#2b3c54]">Roaster Manager</span></td>
                                    <td class="py-3.5 px-4"><span class="text-[#5dd986] font-medium flex items-center gap-1">✓ Authenticator</span></td>
                                    <td class="py-3.5 px-4 text-[#728575]">45m ago</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Inspecting permissions for Tariq" data-toast-type="info" class="text-xs text-[#C2E88F] hover:underline">Edit Role</button>
                                    </td>
                                </tr>
                                <tr class="hover:bg-[#1f2720]/60 transition">
                                    <td class="py-3.5 px-4 flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#272418] text-[#E5A93C] font-semibold text-xs flex items-center justify-center border border-[#42391e]">SL</div>
                                        <div>
                                            <div class="font-semibold text-white">Sophie Laurent</div>
                                            <div class="text-[11px] text-[#718475]">fulfillment@mavoracoffee.com</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-[#2a2416] text-[#E5A93C] text-[11px] font-semibold border border-[#44381e]">Fulfillment Lead</span></td>
                                    <td class="py-3.5 px-4"><span class="text-[#5dd986] font-medium flex items-center gap-1">✓ Authenticator</span></td>
                                    <td class="py-3.5 px-4 text-[#728575]">2 hours ago</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button data-toast="Inspecting permissions for Sophie" data-toast-type="info" class="text-xs text-[#C2E88F] hover:underline">Edit Role</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- END: Section 11 (Admins) -->

            <!-- ============================================================== -->
            <!-- SECTION 12: SETTINGS                                           -->
            <!-- ============================================================== -->
            <div id="section-settings" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>System</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Platform Settings</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.settings.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.settings.subtitle') }}</p>
                    </div>
                    <button id="save-settings-btn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                        <span>{{ __('admin.settings.save_btn') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- General Settings -->
                    <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                        <h3 class="text-base font-semibold text-white">Store Identity & Currency</h3>
                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="text-[#8ca18f] font-medium block mb-1">Store Legal Name</label>
                                <input type="text" value="Mavora — Low Tide Coffee Roasters" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                            </div>
                            <div>
                                <label class="text-[#8ca18f] font-medium block mb-1">Support Email</label>
                                <input type="email" value="support@mavoracoffee.com" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[#8ca18f] font-medium block mb-1">Default Currency</label>
                                    <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                                        <option selected>USD ($)</option>
                                        <option>EUR (€)</option>
                                        <option>EGP (E£)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[#8ca18f] font-medium block mb-1">Timezone</label>
                                    <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                                        <option selected>UTC-4 (Eastern)</option>
                                        <option>UTC+2 (Cairo)</option>
                                        <option>UTC+0 (London)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Roasting & Courier Operations -->
                    <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                        <h3 class="text-base font-semibold text-white">Roasting & Fulfillment Schedule</h3>
                        <div class="space-y-4 text-xs">
                            <div class="flex items-center justify-between p-3 rounded-xl bg-[#141915] border border-[#242e26]">
                                <div>
                                    <div class="font-medium text-white">Daily Roast Cutoff Time</div>
                                    <div class="text-[11px] text-[#718574]">Orders placed before this hour enter morning batch</div>
                                </div>
                                <span class="font-mono text-[#C2E88F] font-semibold text-sm">06:00 AM</span>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-[#141915] border border-[#242e26]">
                                <div>
                                    <div class="font-medium text-white">Automated Batch Printing</div>
                                    <div class="text-[11px] text-[#718574]">Print bag labels when batch completes degassing</div>
                                </div>
                                <button type="button" role="switch" aria-checked="true" class="interactive-switch w-11 h-6 bg-[#C2E88F] rounded-full relative transition-colors p-0.5">
                                    <span class="dot block w-5 h-5 bg-[#141915] rounded-full transition-transform translate-x-5"></span>
                                </button>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-[#141915] border border-[#242e26]">
                                <div>
                                    <div class="font-medium text-white">Courier Window SMS Pings</div>
                                    <div class="text-[11px] text-[#718574]">Send dispatch notifications to assigned couriers</div>
                                </div>
                                <button type="button" role="switch" aria-checked="true" class="interactive-switch w-11 h-6 bg-[#C2E88F] rounded-full relative transition-colors p-0.5">
                                    <span class="dot block w-5 h-5 bg-[#141915] rounded-full transition-transform translate-x-5"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 12 (Settings) -->

            <!-- ============================================================== -->
            <!-- SECTION 13: HELP & CHEATSHEET                                  -->
            <!-- ============================================================== -->
            <div id="section-help" class="dashboard-section space-y-6 hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                            <span>Support</span>
                            <span>›</span>
                            <span class="text-[#a5b9a8]">Cheatsheet & Shortcuts</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.help.title') }}</h2>
                        <p class="text-xs text-[#809483] mt-1">{{ __('admin.help.subtitle') }}</p>
                    </div>
                </div>

                <!-- Shortcuts Card -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-4">
                    <h3 class="text-base font-semibold text-white">Keyboard Shortcuts</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-[#141915] border border-[#242e26] flex items-center justify-between">
                            <span class="text-[#cad8cd]">Open Command Palette</span>
                            <kbd class="px-2 py-0.5 rounded bg-[#243026] text-[#C2E88F] font-mono text-xs border border-[#304033]">⌘K</kbd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#141915] border border-[#242e26] flex items-center justify-between">
                            <span class="text-[#cad8cd]">Close Modal / Drawer</span>
                            <kbd class="px-2 py-0.5 rounded bg-[#243026] text-[#C2E88F] font-mono text-xs border border-[#304033]">ESC</kbd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#141915] border border-[#242e26] flex items-center justify-between">
                            <span class="text-[#cad8cd]">Jump to Orders</span>
                            <kbd class="px-2 py-0.5 rounded bg-[#243026] text-[#C2E88F] font-mono text-xs border border-[#304033]">G then O</kbd>
                        </div>
                    </div>
                </div>

                <!-- Interactive FAQ Accordion -->
                <div class="bg-[#181e19] border border-[#232d24] rounded-2xl p-6 space-y-3">
                    <h3 class="text-base font-semibold text-white mb-2">Frequently Asked Questions</h3>
                    <div class="space-y-2 text-xs">
                        <div class="accordion-item rounded-xl bg-[#141915] border border-[#242e26] overflow-hidden">
                            <button class="accordion-header w-full p-3.5 text-left font-semibold text-white flex items-center justify-between">
                                <span>How do courier pickup windows synchronize with roasting?</span>
                                <svg class="w-4 h-4 text-[#728575] transform transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="accordion-content hidden p-3.5 pt-0 text-[#8ca18f] leading-relaxed border-t border-[#202922]">
                                All orders placed before the 06:00 AM cutoff time are automatically compiled into the morning roast batch. When roasting completes at 10:30 AM, bags undergo nitrogen flushing and packing for the 0:44 courier dispatch window.
                            </div>
                        </div>
                        <div class="accordion-item rounded-xl bg-[#141915] border border-[#242e26] overflow-hidden">
                            <button class="accordion-header w-full p-3.5 text-left font-semibold text-white flex items-center justify-between">
                                <span>How are merchant store verification documents reviewed?</span>
                                <svg class="w-4 h-4 text-[#728575] transform transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="accordion-content hidden p-3.5 pt-0 text-[#8ca18f] leading-relaxed border-t border-[#202922]">
                                Merchants submit commercial registries, tax IDs, and food safety licenses. Administrators inspect high-resolution documents directly in the slide-over review drawer and can approve or request revisions with one click.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Section 13 (Help) -->

        </main>
        <!-- END: Main Page Content -->
    </div>
    <!-- END: Main Dashboard Content Area -->

    <!-- =================================================================== -->
    <!-- OVERLAYS: MODALS, DRAWERS, COMMAND PALETTE & TOASTS                 -->
    <!-- =================================================================== -->

    <!-- 1. RIGHT SLIDE-OVER DRAWER: ORDER INSPECTION -->
    <div id="drawer-order-detail" class="fixed inset-0 z-50 pointer-events-none hidden">
        <!-- Backdrop -->
        <div class="drawer-overlay fixed inset-0 bg-black/60 opacity-0 transition-opacity duration-300 pointer-events-none" data-drawer-close="drawer-order-detail"></div>
        <!-- Slide-over panel -->
        <div class="drawer-panel fixed top-0 right-0 bottom-0 w-full max-w-md bg-[#141915] border-l border-[#242d25] shadow-2xl flex flex-col justify-between translate-x-full duration-300 pointer-events-auto">
            <div class="p-6 border-b border-[#242d25] flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-[#6e8171] uppercase tracking-wider block">Order Inspection</span>
                    <h3 class="text-lg font-bold text-white mt-0.5" id="drawer-order-title">Order #1042</h3>
                </div>
                <button data-drawer-close="drawer-order-detail" class="p-2 text-[#718574] hover:text-white rounded-lg hover:bg-[#1f2720] transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-6 text-xs text-[#cad8cd]">
                <!-- Customer Details Card -->
                <div class="p-4 rounded-xl bg-[#181e19] border border-[#242d25] space-y-2">
                    <div class="font-semibold text-white text-sm">Rowan Thorne</div>
                    <div class="text-[#718574]">rowan.thorne@gmail.com · +1 (555) 392-1849</div>
                    <div class="text-[#718574] pt-1">Shipping: <span class="text-white">742 Evergreen Terrace, Springfield, OR 97477</span></div>
                </div>
                <!-- Items list -->
                <div class="space-y-3">
                    <span class="text-[11px] font-bold text-[#627665] tracking-wider uppercase block">Order Contents</span>
                    <div class="p-3 rounded-xl bg-[#181e19] border border-[#242d25] flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-xl">☕</span>
                            <div>
                                <div class="font-semibold text-white">Kerinci Highlands Natural</div>
                                <div class="text-[11px] text-[#718574]">Whole Bean · 250g bag · Qty: 2</div>
                            </div>
                        </div>
                        <div class="font-bold text-white">$34.00</div>
                    </div>
                </div>
                <!-- Timeline milestones -->
                <div class="space-y-3">
                    <span class="text-[11px] font-bold text-[#627665] tracking-wider uppercase block">Fulfillment Journey</span>
                    <div class="space-y-2">
                        <div class="flex items-center gap-3">
                            <span class="w-2 h-2 rounded-full bg-[#5dd986]"></span>
                            <span class="text-white">Order placed via Web Shop (10:14 AM)</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-2 h-2 rounded-full bg-[#5dd986]"></span>
                            <span class="text-white">Payment captured ($34.00 via Apple Pay)</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-2 h-2 rounded-full bg-[#E5A93C]"></span>
                            <span class="text-[#E5A93C]">Awaiting Courier Window in 0:44</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Drawer Footer Actions -->
            <div class="p-6 border-t border-[#242d25] bg-[#141915] flex items-center justify-between gap-3">
                <button data-toast="Printed packing slip for Order #1042" data-toast-type="info"
                    class="flex-1 py-2 rounded-xl bg-[#1f2720] hover:bg-[#28352b] text-white font-medium text-xs border border-[#2c3a2f] transition">
                    Print Packing Slip
                </button>
                <button data-toast="Order #1042 marked as Ready for Courier" data-toast-type="success"
                    class="flex-1 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b0dc78] text-[#111512] font-semibold text-xs transition">
                    Mark Ready
                </button>
            </div>
        </div>
    </div>

    <!-- 2. RIGHT SLIDE-OVER DRAWER: VERIFICATION REVIEW -->
    <div id="drawer-verification-review" class="fixed inset-0 z-50 pointer-events-none hidden">
        <div class="drawer-overlay fixed inset-0 bg-black/60 opacity-0 transition-opacity duration-300 pointer-events-none" data-drawer-close="drawer-verification-review"></div>
        <div class="drawer-panel fixed top-0 right-0 bottom-0 w-full max-w-md bg-[#141915] border-l border-[#242d25] shadow-2xl flex flex-col justify-between translate-x-full duration-300 pointer-events-auto">
            <div class="p-6 border-b border-[#242d25] flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-[#6e8171] uppercase tracking-wider block">Merchant Compliance Audit</span>
                    <h3 class="text-lg font-bold text-white mt-0.5">North Shore Coffee Lab</h3>
                </div>
                <button data-drawer-close="drawer-verification-review" class="p-2 text-[#718574] hover:text-white rounded-lg hover:bg-[#1f2720] transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-5 text-xs text-[#cad8cd]">
                <div class="p-4 rounded-xl bg-[#181e19] border border-[#242d25] space-y-2">
                    <div class="font-semibold text-white text-sm">North Shore Roasting LLC</div>
                    <div class="text-[#718574]">Commercial Registration: <span class="text-white font-mono">EG-COFF-98214</span></div>
                    <div class="text-[#718574]">Tax Identification Number: <span class="text-white font-mono">928-112-409</span></div>
                    <div class="text-[#718574]">Food Safety Permit: <span class="text-[#5dd986]">Active (Class A Roastery)</span></div>
                </div>
                <div class="space-y-3">
                    <span class="text-[11px] font-bold text-[#627665] tracking-wider uppercase block">Uploaded Documentation</span>
                    <div class="p-3 rounded-xl bg-[#181e19] border border-[#242d25] flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-lg">📄</span>
                            <div>
                                <div class="font-semibold text-white">Commercial_Registry_2026.pdf</div>
                                <div class="text-[11px] text-[#718574]">2.4 MB · Verified Digital Signature</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#C2E88F] cursor-pointer hover:underline" data-toast="Inspecting Commercial Registry PDF" data-toast-type="info">View</span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#181e19] border border-[#242d25] flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-lg">🛡️</span>
                            <div>
                                <div class="font-semibold text-white">SCA_Roaster_Certification.pdf</div>
                                <div class="text-[11px] text-[#718574]">1.1 MB · Certified Q-Grader</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#C2E88F] cursor-pointer hover:underline" data-toast="Inspecting SCA Certificate" data-toast-type="info">View</span>
                    </div>
                </div>
            </div>
            <div class="p-6 border-t border-[#242d25] bg-[#141915] flex items-center justify-between gap-3">
                <button id="reject-store-btn" class="flex-1 py-2 rounded-xl bg-[#372022] hover:bg-[#48282b] text-[#ff8e8e] font-semibold text-xs border border-[#522b2f] transition">
                    Reject Store
                </button>
                <button id="approve-store-btn" class="flex-1 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b0dc78] text-[#111512] font-semibold text-xs transition">
                    Approve Store ✓
                </button>
            </div>
        </div>
    </div>

    <!-- 3. CENTERED MODAL: ADD PRODUCT -->
    <div id="modal-add-product" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-add-product"></div>
        <div class="modal-card relative w-full max-w-lg bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto space-y-4 transform scale-95 transition-transform duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-[#242d25]">
                <h3 class="text-base font-bold text-white">Add New Coffee Roast</h3>
                <button data-modal-close="modal-add-product" class="text-[#718574] hover:text-white p-1 rounded-lg">✕</button>
            </div>
            <form id="form-add-product" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Product Title</label>
                    <input required type="text" placeholder="e.g. Guatemala Huehuetenango" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Origin / Country</label>
                        <input required type="text" placeholder="e.g. Huehuetenango, Guatemala" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                    </div>
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Roast Profile</label>
                        <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                            <option>Light Roast</option>
                            <option selected>Medium Roast</option>
                            <option>Dark Roast / Espresso</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Retail Price ($)</label>
                        <input required type="number" step="0.5" placeholder="22.50" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                    </div>
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Initial Stock (Bags)</label>
                        <input required type="number" placeholder="50" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                    </div>
                </div>
                <div class="pt-3 border-t border-[#242d25] flex items-center justify-end gap-2">
                    <button type="button" data-modal-close="modal-add-product" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#C2E88F] text-[#111512] font-semibold text-xs hover:bg-[#b0dc78]">Save Roast</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 4. CENTERED MODAL: NEW ORDER -->
    <div id="modal-new-order" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-new-order"></div>
        <div class="modal-card relative w-full max-w-lg bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto space-y-4 transform scale-95 transition-transform duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-[#242d25]">
                <h3 class="text-base font-bold text-white">Create Manual Order</h3>
                <button data-modal-close="modal-new-order" class="text-[#718574] hover:text-white p-1 rounded-lg">✕</button>
            </div>
            <form id="form-new-order" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Customer Name</label>
                    <input required type="text" placeholder="e.g. Jordan Blake" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Coffee Selection</label>
                    <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                        <option>Kerinci Highlands Natural ($22.00)</option>
                        <option>Santa Bárbara Honey ($23.00)</option>
                        <option>Undertow Dark Espresso Blend ($19.50)</option>
                        <option>Yirgacheffe Gedeb Organic ($24.50)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Quantity (Bags)</label>
                        <input required type="number" min="1" value="1" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                    </div>
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Channel</label>
                        <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                            <option>Web Shop Direct</option>
                            <option>Tide Club Subscription</option>
                            <option>Wholesale Partner</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3 border-t border-[#242d25] flex items-center justify-end gap-2">
                    <button type="button" data-modal-close="modal-new-order" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#C2E88F] text-[#111512] font-semibold text-xs hover:bg-[#b0dc78]">Place Order</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. CENTERED MODAL: ADD CUSTOMER -->
    <div id="modal-add-customer" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-add-customer"></div>
        <div class="modal-card relative w-full max-w-lg bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto space-y-4 transform scale-95 transition-transform duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-[#242d25]">
                <h3 class="text-base font-bold text-white">Add New Customer</h3>
                <button data-modal-close="modal-add-customer" class="text-[#718574] hover:text-white p-1 rounded-lg">✕</button>
            </div>
            <form id="form-add-customer" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Full Name</label>
                    <input required type="text" placeholder="e.g. Julian Hayes" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Email Address</label>
                    <input required type="email" placeholder="julian@example.com" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Membership Tier</label>
                    <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                        <option>Regular Store Customer</option>
                        <option>Tide Club (Fortnightly Roast)</option>
                        <option>Tide Club Gold (Weekly Reserve)</option>
                        <option>Wholesale Partner</option>
                    </select>
                </div>
                <div class="pt-3 border-t border-[#242d25] flex items-center justify-end gap-2">
                    <button type="button" data-modal-close="modal-add-customer" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#C2E88F] text-[#111512] font-semibold text-xs hover:bg-[#b0dc78]">Create Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 6. CENTERED MODAL: CREATE PROMOTION -->
    <div id="modal-create-promo" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-create-promo"></div>
        <div class="modal-card relative w-full max-w-lg bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto space-y-4 transform scale-95 transition-transform duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-[#242d25]">
                <h3 class="text-base font-bold text-white">Create Promotion Code</h3>
                <button data-modal-close="modal-create-promo" class="text-[#718574] hover:text-white p-1 rounded-lg">✕</button>
            </div>
            <form id="form-create-promo" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Promo Code (Uppercase)</label>
                    <input required type="text" placeholder="e.g. HARVEST20" class="w-full font-mono uppercase bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-[#C2E88F] font-bold focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Discount Type</label>
                        <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                            <option>Percentage Off (%)</option>
                            <option>Fixed Amount Off ($)</option>
                            <option>Free Courier Shipping</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[#8ca18f] font-medium mb-1">Discount Value</label>
                        <input required type="number" placeholder="15" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]" />
                    </div>
                </div>
                <div class="pt-3 border-t border-[#242d25] flex items-center justify-end gap-2">
                    <button type="button" data-modal-close="modal-create-promo" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#C2E88F] text-[#111512] font-semibold text-xs hover:bg-[#b0dc78]">Launch Promo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 7. CENTERED MODAL: ISSUE REFUND -->
    <div id="modal-issue-refund" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-issue-refund"></div>
        <div class="modal-card relative w-full max-w-md bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto space-y-4 transform scale-95 transition-transform duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-[#242d25]">
                <h3 class="text-base font-bold text-white">Issue Gateway Refund</h3>
                <button data-modal-close="modal-issue-refund" class="text-[#718574] hover:text-white p-1 rounded-lg">✕</button>
            </div>
            <form id="form-issue-refund" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Refund Amount ($)</label>
                    <input required type="number" step="0.5" value="34.00" class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white font-semibold focus:outline-none focus:border-[#C2E88F]" />
                </div>
                <div>
                    <label class="block text-[#8ca18f] font-medium mb-1">Refund Reason</label>
                    <select class="w-full bg-[#131714] border border-[#28362b] rounded-xl px-3 py-2 text-white focus:outline-none focus:border-[#C2E88F]">
                        <option>Customer Request / Cancellation</option>
                        <option>Courier Delivery Delay</option>
                        <option>Incorrect Grind Selected</option>
                    </select>
                </div>
                <div class="pt-3 border-t border-[#242d25] flex items-center justify-end gap-2">
                    <button type="button" data-modal-close="modal-issue-refund" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#e0776b] text-white font-semibold text-xs hover:bg-[#cf665a]">Process Refund</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 8. CENTERED MODAL: CONFIRMATION DIALOG -->
    <div id="modal-confirm-dialog" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/70 backdrop-blur-xs pointer-events-auto" data-modal-close="modal-confirm-dialog"></div>
        <div class="modal-card relative w-full max-w-sm bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl p-6 pointer-events-auto text-center space-y-4 transform scale-95 transition-transform duration-200">
            <div class="w-12 h-12 mx-auto rounded-full bg-[#372022] text-[#e0776b] flex items-center justify-center border border-[#532e31]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-white">Are you sure?</h3>
                <p class="text-xs text-[#8ca18f] mt-1">This action cannot be undone. Selected record will be archived.</p>
            </div>
            <div class="pt-2 flex items-center justify-center gap-2">
                <button data-modal-close="modal-confirm-dialog" class="px-4 py-2 rounded-xl text-xs text-[#8ca18f] hover:text-white">Cancel</button>
                <button id="confirm-action-btn" class="px-4 py-2 rounded-xl bg-[#e0776b] text-white font-semibold text-xs hover:bg-[#cf665a]">Yes, Confirm</button>
            </div>
        </div>
    </div>

    <!-- 9. COMMAND PALETTE (⌘K SPOTLIGHT MODAL) -->
    <div id="command-palette" class="fixed inset-0 z-50 flex items-start justify-center pt-20 p-4 pointer-events-none opacity-0 transition-opacity duration-200 hidden">
        <div class="modal-overlay fixed inset-0 bg-black/75 backdrop-blur-sm pointer-events-auto" id="command-palette-backdrop"></div>
        <div class="modal-card relative w-full max-w-xl bg-[#181e19] border border-[#2b382e] rounded-2xl shadow-2xl overflow-hidden pointer-events-auto transform scale-95 transition-transform duration-200">
            <div class="p-3 border-b border-[#242d25] flex items-center gap-3">
                <svg class="w-5 h-5 text-[#C2E88F] ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="command-palette-input" type="text" placeholder="Type a section or action... (e.g. Orders, Add Product, Settings)"
                    class="w-full bg-transparent text-sm text-white placeholder-[#627566] focus:outline-none" />
                <kbd class="text-[10px] font-mono bg-[#243026] text-[#7d9281] px-1.5 py-0.5 rounded border border-[#304033]">ESC</kbd>
            </div>
            <div class="p-2 max-h-80 overflow-y-auto space-y-1 text-xs" id="command-results-list">
                <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-[#5a6c5d]">Quick Navigation</div>
                <button data-nav-target="section-dashboard" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">🏠</span>
                        <span>Dashboard Overview</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>
                <button data-nav-target="section-orders" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">📦</span>
                        <span>Orders & Fulfillment</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>
                <button data-nav-target="section-customers" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">👥</span>
                        <span>Customers & Memberships</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>
                <button data-nav-target="section-products" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">☕</span>
                        <span>Products & Catalog</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>
                <button data-nav-target="section-merchants" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">🛡️</span>
                        <span>Store Verification Review</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>
                <button data-nav-target="section-settings" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">⚙️</span>
                        <span>Platform Settings & Cutoffs</span>
                    </span>
                    <span class="text-[10px] text-[#637666] group-hover:text-[#C2E88F]">Jump →</span>
                </button>

                <div class="px-3 pt-2 py-1 text-[10px] font-bold uppercase tracking-wider text-[#5a6c5d]">Actions & Modals</div>
                <button data-modal-target="modal-new-order" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">➕</span>
                        <span>Create New Order</span>
                    </span>
                    <span class="text-[10px] text-[#C2E88F]">Open modal</span>
                </button>
                <button data-modal-target="modal-add-product" class="command-item w-full text-left px-3 py-2 rounded-xl hover:bg-[#202922] text-white flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="text-sm">☕</span>
                        <span>Add New Coffee Product</span>
                    </span>
                    <span class="text-[10px] text-[#C2E88F]">Open modal</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 10. FLOATING TOAST NOTIFICATION STACK -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2.5 pointer-events-none max-w-sm w-full"></div>

    <!-- =================================================================== -->
    <!-- VANILLA JAVASCRIPT ENGINE (ZERO DEPENDENCIES)                       -->
    <!-- =================================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Language Switcher Dropdown Toggle
            const langBtn = document.getElementById('lang-switch-btn');
            const langMenu = document.getElementById('lang-switch-menu');
            if (langBtn && langMenu) {
                langBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    langMenu.classList.toggle('hidden');
                });
                document.addEventListener('click', function (e) {
                    if (!langMenu.contains(e.target) && e.target !== langBtn) {
                        langMenu.classList.add('hidden');
                    }
                });
            }

            // -------------------------------------------------------------
            // 1. Toast Notification Dispatcher
            // -------------------------------------------------------------
            function showToast(message, type = 'success') {
                const container = document.getElementById('toast-container');
                if (!container) return;

                const toast = document.createElement('div');
                toast.className = 'pointer-events-auto flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#141915] border border-[#2b382e] shadow-2xl text-xs text-white transform translate-y-4 opacity-0 transition-all duration-300';

                let iconColor = '#C2E88F';
                let iconSvg = '<svg class="w-4 h-4 text-[#C2E88F]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>';
                if (type === 'info') {
                    iconColor = '#7EA8F8';
                    iconSvg = '<svg class="w-4 h-4 text-[#7EA8F8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
                } else if (type === 'warning') {
                    iconColor = '#E5A93C';
                    iconSvg = '<svg class="w-4 h-4 text-[#E5A93C]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
                } else if (type === 'error') {
                    iconColor = '#e0776b';
                    iconSvg = '<svg class="w-4 h-4 text-[#e0776b]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
                }

                toast.innerHTML = `
                    <div class="flex items-center gap-2.5">
                        <span class="flex-shrink-0">${iconSvg}</span>
                        <span class="leading-snug">${message}</span>
                    </div>
                    <button class="toast-close-btn text-[#718574] hover:text-white p-1 rounded">✕</button>
                `;

                container.appendChild(toast);
                requestAnimationFrame(() => {
                    toast.classList.remove('translate-y-4', 'opacity-0');
                });

                const closeToast = () => {
                    toast.classList.add('opacity-0', 'translate-y-2');
                    setTimeout(() => toast.remove(), 250);
                };

                toast.querySelector('.toast-close-btn').addEventListener('click', closeToast);
                setTimeout(closeToast, 4000);
            }

            // Expose globally for declarative data-toast triggers
            window.showDashboardToast = showToast;

            document.addEventListener('click', function (e) {
                const toastTrigger = e.target.closest('[data-toast]');
                if (toastTrigger) {
                    const msg = toastTrigger.getAttribute('data-toast');
                    const type = toastTrigger.getAttribute('data-toast-type') || 'success';
                    showToast(msg, type);
                }
            });

            // -------------------------------------------------------------
            // 2. Client-side Navigation Router across 13 Sections
            // -------------------------------------------------------------
            const navItems = document.querySelectorAll('[data-nav-target]');
            const sections = document.querySelectorAll('.dashboard-section');

            function switchSection(targetSectionId) {
                if (!targetSectionId) return;

                // Hide all sections
                sections.forEach(sec => {
                    sec.classList.add('hidden');
                });

                // Show target section
                const targetSec = document.getElementById(targetSectionId);
                if (targetSec) {
                    targetSec.classList.remove('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }

                // Update active sidebar styling
                navItems.forEach(item => {
                    const isTarget = item.getAttribute('data-nav-target') === targetSectionId;
                    if (isTarget && item.classList.contains('nav-item')) {
                        item.className = 'nav-item flex items-center justify-between px-3 py-2 rounded-xl bg-[#C2E88F] text-[#141915] font-semibold shadow-sm transition';
                        const icon = item.querySelector('svg');
                        if (icon) icon.className = 'w-4 h-4';
                    } else if (item.classList.contains('nav-item')) {
                        item.className = 'nav-item flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group';
                        const icon = item.querySelector('svg');
                        if (icon) icon.className = 'w-4 h-4 text-[#728575] group-hover:text-white transition';
                    }
                });

                // Close mobile sidebar if open
                closeMobileSidebar();
                closeCommandPalette();
            }

            // Handle nav click
            document.addEventListener('click', function (e) {
                const navLink = e.target.closest('[data-nav-target]');
                if (navLink) {
                    e.preventDefault();
                    const target = navLink.getAttribute('data-nav-target');
                    switchSection(target);
                }
            });

            // -------------------------------------------------------------
            // 3. Modals Manager (Open & Close with ESC and backdrop support)
            // -------------------------------------------------------------
            function openModal(modalId) {
                const modal = document.getElementById(modalId);
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    const card = modal.querySelector('.modal-card');
                    if (card) card.classList.remove('scale-95');
                });
                closeDropdowns();
            }

            function closeModal(modalId) {
                const modal = document.getElementById(modalId);
                if (!modal) return;
                const card = modal.querySelector('.modal-card');
                if (card) card.classList.add('scale-95');
                modal.classList.add('opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 200);
            }

            document.addEventListener('click', function (e) {
                const openTrigger = e.target.closest('[data-modal-target]');
                if (openTrigger) {
                    e.preventDefault();
                    const target = openTrigger.getAttribute('data-modal-target');
                    openModal(target);
                }
                const closeTrigger = e.target.closest('[data-modal-close]');
                if (closeTrigger) {
                    e.preventDefault();
                    const target = closeTrigger.getAttribute('data-modal-close');
                    closeModal(target);
                }
            });

            // -------------------------------------------------------------
            // 4. Slide-Over Drawers (Order Detail & Verification Review)
            // -------------------------------------------------------------
            function openDrawer(drawerId, metaOrder) {
                const drawer = document.getElementById(drawerId);
                if (!drawer) return;
                drawer.classList.remove('hidden');
                if (drawerId === 'drawer-order-detail' && metaOrder) {
                    const title = document.getElementById('drawer-order-title');
                    if (title) title.textContent = `Order #${metaOrder}`;
                }
                requestAnimationFrame(() => {
                    const overlay = drawer.querySelector('.drawer-overlay');
                    const panel = drawer.querySelector('.drawer-panel');
                    if (overlay) overlay.classList.remove('opacity-0');
                    if (panel) panel.classList.remove('translate-x-full');
                });
            }

            function closeDrawer(drawerId) {
                const drawer = document.getElementById(drawerId);
                if (!drawer) return;
                const overlay = drawer.querySelector('.drawer-overlay');
                const panel = drawer.querySelector('.drawer-panel');
                if (panel) panel.classList.add('translate-x-full');
                if (overlay) overlay.classList.add('opacity-0');
                setTimeout(() => {
                    drawer.classList.add('hidden');
                }, 300);
            }

            document.addEventListener('click', function (e) {
                const drawerTrigger = e.target.closest('[data-drawer-target]');
                if (drawerTrigger) {
                    e.preventDefault();
                    const target = drawerTrigger.getAttribute('data-drawer-target');
                    const orderId = drawerTrigger.getAttribute('data-drawer-order');
                    openDrawer(target, orderId);
                }
                const drawerClose = e.target.closest('[data-drawer-close]');
                if (drawerClose) {
                    e.preventDefault();
                    const target = drawerClose.getAttribute('data-drawer-close');
                    closeDrawer(target);
                }
            });

            // -------------------------------------------------------------
            // 5. Command Palette (⌘K)
            // -------------------------------------------------------------
            const commandPalette = document.getElementById('command-palette');
            const commandInput = document.getElementById('command-palette-input');
            const commandSearchTrigger = document.getElementById('top-search-trigger');

            function openCommandPalette() {
                if (!commandPalette) return;
                commandPalette.classList.remove('hidden');
                requestAnimationFrame(() => {
                    commandPalette.classList.remove('opacity-0');
                    const card = commandPalette.querySelector('.modal-card');
                    if (card) card.classList.remove('scale-95');
                });
                if (commandInput) {
                    commandInput.value = '';
                    setTimeout(() => commandInput.focus(), 60);
                }
            }

            function closeCommandPalette() {
                if (!commandPalette) return;
                const card = commandPalette.querySelector('.modal-card');
                if (card) card.classList.add('scale-95');
                commandPalette.classList.add('opacity-0');
                setTimeout(() => {
                    commandPalette.classList.add('hidden');
                }, 200);
            }

            if (commandSearchTrigger) {
                commandSearchTrigger.addEventListener('click', openCommandPalette);
            }

            const commandBackdrop = document.getElementById('command-palette-backdrop');
            if (commandBackdrop) {
                commandBackdrop.addEventListener('click', closeCommandPalette);
            }

            // Keyboard Shortcuts (⌘K & ESC)
            document.addEventListener('keydown', function (e) {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (commandPalette.classList.contains('opacity-0')) {
                        openCommandPalette();
                    } else {
                        closeCommandPalette();
                    }
                }
                if (e.key === 'Escape') {
                    closeCommandPalette();
                    document.querySelectorAll('[data-drawer-close]').forEach(el => {
                        const id = el.getAttribute('data-drawer-close');
                        closeDrawer(id);
                    });
                    document.querySelectorAll('[data-modal-close]').forEach(el => {
                        const id = el.getAttribute('data-modal-close');
                        closeModal(id);
                    });
                    closeDropdowns();
                }
            });

            // Live filter in command palette
            if (commandInput) {
                commandInput.addEventListener('input', function () {
                    const q = this.value.toLowerCase().trim();
                    const items = document.querySelectorAll('#command-results-list .command-item');
                    items.forEach(item => {
                        const text = item.textContent.toLowerCase();
                        if (!q || text.includes(q)) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            }

            // -------------------------------------------------------------
            // 6. Notifications & Quick New Dropdowns
            // -------------------------------------------------------------
            const notifBtn = document.getElementById('notifications-bell-btn');
            const notifDropdown = document.getElementById('dropdown-notifications');
            const quickNewBtn = document.getElementById('quick-new-btn');
            const quickNewMenu = document.getElementById('quick-new-menu');

            function closeDropdowns() {
                if (notifDropdown) notifDropdown.classList.add('hidden');
                if (quickNewMenu) quickNewMenu.classList.add('hidden');
            }

            if (notifBtn && notifDropdown) {
                notifBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    quickNewMenu?.classList.add('hidden');
                    notifDropdown.classList.toggle('hidden');
                });
            }

            if (quickNewBtn && quickNewMenu) {
                quickNewBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    notifDropdown?.classList.add('hidden');
                    quickNewMenu.classList.toggle('hidden');
                });
            }

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#dropdown-notifications') && !e.target.closest('#notifications-bell-btn')) {
                    notifDropdown?.classList.add('hidden');
                }
                if (!e.target.closest('#quick-new-menu') && !e.target.closest('#quick-new-btn')) {
                    quickNewMenu?.classList.add('hidden');
                }
            });

            // Mark all notifications read
            const markAllBtn = document.getElementById('mark-all-read-btn');
            const markAllPageBtn = document.getElementById('mark-all-read-page-btn');
            const bellDot = document.getElementById('bell-unread-dot');
            const navBadgeNotif = document.getElementById('nav-badge-notifications');

            function markNotificationsRead() {
                if (bellDot) bellDot.style.display = 'none';
                if (navBadgeNotif) navBadgeNotif.textContent = '0';
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.classList.add('opacity-70');
                    const span = item.querySelector('span:last-child');
                    if (span) span.textContent = 'Read';
                });
                showToast('All notifications marked as read', 'info');
            }

            if (markAllBtn) markAllBtn.addEventListener('click', markNotificationsRead);
            if (markAllPageBtn) markAllPageBtn.addEventListener('click', markNotificationsRead);

            // -------------------------------------------------------------
            // 7. Orders Live Search & Status Filters
            // -------------------------------------------------------------
            const ordersSearch = document.getElementById('orders-search-input');
            const ordersRows = document.querySelectorAll('#orders-table tbody tr');
            const statusFilterBtns = document.querySelectorAll('#orders-status-filters button');

            let currentStatus = 'all';

            function filterOrders() {
                const query = ordersSearch ? ordersSearch.value.toLowerCase().trim() : '';
                ordersRows.forEach(row => {
                    const rowStatus = row.getAttribute('data-status');
                    const text = row.textContent.toLowerCase();
                    const statusMatches = (currentStatus === 'all') || (rowStatus === currentStatus);
                    const queryMatches = !query || text.includes(query);

                    if (statusMatches && queryMatches) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            if (ordersSearch) {
                ordersSearch.addEventListener('input', filterOrders);
            }

            statusFilterBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    statusFilterBtns.forEach(b => {
                        b.className = 'px-3 py-1.5 rounded-xl text-xs font-medium text-[#8ea491] hover:text-white hover:bg-[#1f2720] transition';
                    });
                    this.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#263328] text-[#C2E88F] border border-[#37493a]';
                    currentStatus = this.getAttribute('data-status');
                    filterOrders();
                });
            });

            // Quick Pack Action Simulation
            document.addEventListener('click', function (e) {
                const packBtn = e.target.closest('.quick-pack-btn');
                if (packBtn) {
                    const orderId = packBtn.getAttribute('data-order');
                    const row = packBtn.closest('tr');
                    if (row) {
                        row.setAttribute('data-status', 'packed');
                        const statusCell = row.querySelector('.order-status-cell');
                        if (statusCell) {
                            statusCell.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1e2f1f] text-[#C2E88F] border border-[#2e472f]">Roasted & Packed</span>`;
                        }
                    }
                    packBtn.className = 'px-2.5 py-1 rounded-lg bg-[#243026] text-[#79917d] cursor-not-allowed text-xs';
                    packBtn.textContent = 'Packed ✓';
                    packBtn.disabled = true;

                    // Decrement unfulfilled badge
                    const navOrders = document.getElementById('nav-badge-orders');
                    if (navOrders) {
                        const count = parseInt(navOrders.textContent, 10);
                        if (!isNaN(count) && count > 0) navOrders.textContent = (count - 1).toString();
                    }
                    showToast(`Order #${orderId} marked as Packed & Sealed`, 'success');
                }
            });

            // -------------------------------------------------------------
            // 8. Customers Live Search Filter
            // -------------------------------------------------------------
            const customersSearch = document.getElementById('customers-search-input');
            const customerRows = document.querySelectorAll('#customers-table tbody tr');

            if (customersSearch) {
                customersSearch.addEventListener('input', function () {
                    const q = this.value.toLowerCase().trim();
                    customerRows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = (!q || text.includes(q)) ? '' : 'none';
                    });
                });
            }

            // -------------------------------------------------------------
            // 9. Merchant Store Approval & Rejection Actions
            // -------------------------------------------------------------
            const approveStoreBtn = document.getElementById('approve-store-btn');
            const rejectStoreBtn = document.getElementById('reject-store-btn');
            const merchantStatus1 = document.getElementById('merchant-status-1');
            const navBadgeMerchants = document.getElementById('nav-badge-merchants');

            if (approveStoreBtn) {
                approveStoreBtn.addEventListener('click', function () {
                    if (merchantStatus1) {
                        merchantStatus1.className = 'px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#1d3023] text-[#5dd986] border border-[#2b4c34]';
                        merchantStatus1.textContent = 'Verified ✓';
                    }
                    if (navBadgeMerchants) {
                        navBadgeMerchants.textContent = '2 new';
                    }
                    closeDrawer('drawer-verification-review');
                    showToast('North Shore Coffee Lab approved as Verified Merchant', 'success');
                });
            }

            if (rejectStoreBtn) {
                rejectStoreBtn.addEventListener('click', function () {
                    closeDrawer('drawer-verification-review');
                    openModal('modal-confirm-dialog');
                });
            }

            // -------------------------------------------------------------
            // 10. Forms Submission Simulation (Adds toasts & resets)
            // -------------------------------------------------------------
            const forms = [
                { id: 'form-add-product', modal: 'modal-add-product', msg: 'New Coffee Roast saved to Catalog', type: 'success' },
                { id: 'form-new-order', modal: 'modal-new-order', msg: 'Order created and queued for roasting', type: 'success' },
                { id: 'form-add-customer', modal: 'modal-add-customer', msg: 'Customer profile saved', type: 'success' },
                { id: 'form-create-promo', modal: 'modal-create-promo', msg: 'Promo code activated across storefront', type: 'success' },
                { id: 'form-issue-refund', modal: 'modal-issue-refund', msg: 'Refund processed to card ending in 4210', type: 'info' }
            ];

            forms.forEach(cfg => {
                const f = document.getElementById(cfg.id);
                if (f) {
                    f.addEventListener('submit', function (e) {
                        e.preventDefault();
                        closeModal(cfg.modal);
                        f.reset();
                        showToast(cfg.msg, cfg.type);
                    });
                }
            });

            const confirmBtn = document.getElementById('confirm-action-btn');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function () {
                    closeModal('modal-confirm-dialog');
                    showToast('Action confirmed successfully', 'info');
                });
            }

            // Settings Save Button
            const saveSettingsBtn = document.getElementById('save-settings-btn');
            if (saveSettingsBtn) {
                saveSettingsBtn.addEventListener('click', function () {
                    this.innerHTML = '<span>Saving...</span>';
                    setTimeout(() => {
                        this.innerHTML = '<span>Save Configuration</span>';
                        showToast('Platform schedule and settings updated', 'success');
                    }, 500);
                });
            }

            // Interactive Switches (Toggle appearance)
            document.querySelectorAll('.interactive-switch').forEach(sw => {
                sw.addEventListener('click', function () {
                    const isChecked = this.getAttribute('aria-checked') === 'true';
                    const next = !isChecked;
                    this.setAttribute('aria-checked', next.toString());
                    const dot = this.querySelector('.dot');
                    if (next) {
                        this.classList.remove('bg-[#243026]');
                        this.classList.add('bg-[#C2E88F]');
                        dot.classList.add('translate-x-5');
                    } else {
                        this.classList.remove('bg-[#C2E88F]');
                        this.classList.add('bg-[#243026]');
                        dot.classList.remove('translate-x-5');
                    }
                });
            });

            // -------------------------------------------------------------
            // 11. FAQ Accordions (Expand & Collapse)
            // -------------------------------------------------------------
            document.querySelectorAll('.accordion-header').forEach(header => {
                header.addEventListener('click', function () {
                    const content = this.nextElementSibling;
                    const icon = this.querySelector('svg');
                    if (content) {
                        content.classList.toggle('hidden');
                        if (icon) icon.classList.toggle('rotate-180');
                    }
                });
            });

            // -------------------------------------------------------------
            // 12. Chart Timeframe Buttons (Week / Month / Year)
            // -------------------------------------------------------------
            const chartButtons = document.querySelectorAll('#chart-period-tabs button');
            const takingsLabel = document.getElementById('takings-period-label');
            chartButtons.forEach(btn => {
                btn.addEventListener('click', function () {
                    chartButtons.forEach(b => {
                        b.className = 'px-3 py-1 rounded-lg text-xs text-[#798e7d] hover:text-white transition';
                    });
                    this.className = 'px-3 py-1 rounded-lg text-xs font-semibold bg-[#263328] text-white shadow-xs';
                    const period = this.getAttribute('data-period');
                    if (takingsLabel) {
                        if (period === 'month') {
                            takingsLabel.textContent = 'October 2026 · aggregated weekly';
                        } else if (period === 'year') {
                            takingsLabel.textContent = 'Jan – Dec 2026 · aggregated monthly';
                        } else {
                            takingsLabel.textContent = 'Oct 17 – Oct 23, 2026 · day by day';
                        }
                    }
                    showToast(`Updated chart timeline to ${period}`, 'info');
                });
            });

            // -------------------------------------------------------------
            // 13. Mobile Sidebar Toggle & Responsiveness
            // -------------------------------------------------------------
            const sidebar = document.getElementById('main-sidebar');
            const mobileBackdrop = document.getElementById('mobile-sidebar-backdrop');
            const openSidebarBtn = document.getElementById('open-mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-mobile-sidebar');

            function openMobileSidebar() {
                if (sidebar) {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('mobile-open');
                }
                if (mobileBackdrop) mobileBackdrop.classList.remove('hidden');
            }

            function closeMobileSidebar() {
                if (sidebar) {
                    sidebar.classList.add('-translate-x-full');
                    sidebar.classList.remove('mobile-open');
                }
                if (mobileBackdrop) mobileBackdrop.classList.add('hidden');
            }

            if (openSidebarBtn) openSidebarBtn.addEventListener('click', openMobileSidebar);
            if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', closeMobileSidebar);
            if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeMobileSidebar);

            // Theme toggle button notification
            const themeBtn = document.getElementById('theme-toggle-btn');
            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    showToast('Mavora Dark Forest is locked as primary brand theme', 'info');
                });
            }
        });
    </script>
</body>

</html>
