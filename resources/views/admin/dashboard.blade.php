<!DOCTYPE html>

<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Mavora — Low Tide Coffee Roasters Dashboard</title>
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
                        sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto',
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

            0%,
            100% {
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
    </style>
</head>

<body
    class="bg-[#111512] text-[#F0F4F1] font-sans antialiased selection:bg-[#C2E88F] selection:text-black min-h-screen flex">
    <!-- BEGIN: Sidebar -->
    <aside
        class="w-64 flex-shrink-0 border-r border-[#242d25] bg-[#141915] flex flex-col justify-between min-h-screen p-3 sticky top-0 h-screen select-none"
        data-purpose="primary-sidebar">
        <div class="space-y-6">
            <!-- Brand Logo & Store Selector -->
            <div class="flex items-center gap-3 px-2 pt-1">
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
                        Mavora
                    </h1>
                    <span class="text-xs text-[#7a8c7e] font-normal">Low Tide Coffee</span>
                </div>
            </div>
            <!-- Navigation Menus -->
            <div class="space-y-5 text-sm">
                <!-- STORE Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">Store</span>
                    <nav class="space-y-0.5">
                        <!-- Active item: Dashboard -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl bg-[#C2E88F] text-[#141915] font-semibold shadow-sm transition"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="2.2" viewbox="0 0 24 24">
                                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                                <span>Dashboard</span>
                            </div>
                        </a>
                        <!-- Orders with count -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                    <path d="M3 6h18"></path>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>Orders</span>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#C2E88F] font-medium border border-[#2b382e]">54</span>
                        </a>
                        <!-- Products with count -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path
                                        d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z">
                                    </path>
                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                </svg>
                                <span>Products</span>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#9cb0a0] font-medium border border-[#2b382e]">4</span>
                        </a>
                        <!-- Customers -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Customers</span>
                            </div>
                        </a>
                    </nav>
                </div>
                <!-- GROW Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">Grow</span>
                    <nav class="space-y-0.5">
                        <!-- Insights -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                                    <polyline points="16 7 22 7 22 13"></polyline>
                                </svg>
                                <span>Insights</span>
                            </div>
                        </a>
                        <!-- Messages with count -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                                <span>Messages</span>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full bg-[#202922] text-[#C2E88F] font-medium border border-[#2b382e]">4</span>
                        </a>
                    </nav>
                </div>
                <!-- ACCOUNT Section -->
                <div>
                    <span
                        class="text-[11px] font-semibold text-[#5a6c5d] uppercase tracking-wider px-3.5 mb-1.5 block">Account</span>
                    <nav class="space-y-0.5">
                        <!-- Settings -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path
                                        d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                                    </path>
                                </svg>
                                <span>Settings</span>
                            </div>
                        </a>
                        <!-- Help -->
                        <a class="flex items-center justify-between px-3 py-2 rounded-xl text-[#9cb0a0] hover:text-white hover:bg-[#1c241e] transition group"
                            href="#">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#728575] group-hover:text-white transition" fill="none"
                                    stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" viewbox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                                    <line x1="12" x2="12.01" y1="17" y2="17"></line>
                                </svg>
                                <span>Help</span>
                            </div>
                        </a>
                    </nav>
                </div>
            </div>
        </div>
        <!-- Sidebar Bottom: Growth Plan Banner + User Profile -->
        <div class="space-y-3 pt-3">
            <!-- Growth Plan Card -->
            <div class="p-3.5 rounded-2xl bg-[#1a221b] border border-[#253227] text-xs"
                data-purpose="growth-plan-card">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-medium text-white tracking-wide">Growth plan</span>
                    <span
                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#C2E88F] text-[#141915] uppercase tracking-wider hover:opacity-90 cursor-pointer">Upgrade</span>
                </div>
                <p class="text-[#7e9182] mb-3 text-[11px] leading-relaxed">
                    840 orders this month of 2,000
                </p>
                <a class="inline-flex items-center gap-1.5 text-[#C2E88F] hover:underline font-medium text-[11.5px] group"
                    href="#">
                    <span>Roast forecasting on Scale</span>
                    <svg class="w-3.5 h-3.5 transform group-hover:translate-x-0.5 transition-transform" fill="none"
                        stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        viewbox="0 0 24 24">
                        <line x1="5" x2="19" y1="12" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
            <!-- User Profile Row -->
            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1a221c] cursor-pointer transition"
                data-purpose="user-profile">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-full bg-[#27352a] text-[#C2E88F] font-semibold text-xs flex items-center justify-center border border-[#324536]">
                        NH
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-white">Noor Haddad</div>
                        <div class="text-[11px] text-[#718475]">Head of e-commerce</div>
                    </div>
                </div>
                <button aria-label="Account options" class="text-[#657668] hover:text-white p-1 rounded transition">
                    <svg class="w-4 h-4" fill="currentColor" viewbox="0 0 24 24">
                        <circle cx="12" cy="12" r="1.5"></circle>
                        <circle cx="19" cy="12" r="1.5"></circle>
                        <circle cx="5" cy="12" r="1.5"></circle>
                    </svg>
                </button>
            </div>
        </div>
    </aside>
    <!-- END: Sidebar -->
    <!-- BEGIN: Main Dashboard Content Area -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#111512]">
        <!-- BEGIN: Top Navigation Bar -->
        <header
            class="h-16 border-b border-[#242d25] bg-[#141915]/80 backdrop-blur-md px-8 flex items-center justify-between sticky top-0 z-30"
            data-purpose="top-header">
            <!-- Search Input Container -->
            <div class="relative w-96 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#5c6e60]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" x2="16.65" y1="21" y2="16.65"></line>
                    </svg>
                </div>
                <input
                    class="w-full bg-[#1b221d] text-xs text-[#e1ece3] placeholder-[#5c6e60] pl-10 pr-12 py-2 rounded-xl border border-[#28362b] focus:outline-none focus:border-[#C2E88F] focus:ring-1 focus:ring-[#C2E88F] transition"
                    placeholder="Search orders, coffees, customers..." type="text" />
                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                    <kbd
                        class="text-[10px] font-medium bg-[#243026] text-[#7d9281] px-1.5 py-0.5 rounded border border-[#304033]">⌘K</kbd>
                </div>
            </div>
            <!-- Header Right Status & Utility Actions -->
            <div class="flex items-center gap-3">
                <!-- Live Courier Status Badge -->
                <div
                    class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#1a231c] border border-[#2a382d] text-xs text-[#cad8cd]">
                    <span class="w-2 h-2 rounded-full bg-[#48c774] pulse-animation"></span>
                    <span>Courier in <strong class="text-white font-semibold">0:44</strong> · 41 packed</span>
                </div>
                <!-- Theme Mode Toggle Button -->
                <button
                    class="w-9 h-9 rounded-xl border border-[#243026] bg-[#19211b] text-[#869989] hover:text-white flex items-center justify-center hover:bg-[#202922] transition"
                    title="Toggle theme">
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
                <!-- Notification Bell with Ping Dot -->
                <button
                    class="w-9 h-9 rounded-xl border border-[#243026] bg-[#19211b] text-[#869989] hover:text-white flex items-center justify-center hover:bg-[#202922] relative transition"
                    title="Notifications">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span class="absolute top-2 right-2 w-1.5 h-1.5 rounded-full bg-[#E89269]"></span>
                </button>
                <!-- Quick "+ New" Global Action Button -->
                <button
                    class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#C2E88F] text-[#111512] hover:bg-[#b5dc82] text-xs font-semibold shadow transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2.5" viewbox="0 0 24 24">
                        <line x1="12" x2="12" y1="5" y2="19"></line>
                        <line x1="5" x2="19" y1="12" y2="12"></line>
                    </svg>
                    <span>New</span>
                </button>
            </div>
        </header>
        <!-- END: Top Navigation Bar -->
        <!-- BEGIN: Main Page Content -->
        <main class="flex-1 p-8 space-y-6 overflow-y-auto">
            <!-- Header Greeting & Main Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4"
                data-purpose="greeting-banner">
                <div>
                    <!-- Breadcrumb trail -->
                    <div class="flex items-center gap-1.5 text-xs text-[#6e8171] mb-1.5 font-normal">
                        <span>Low Tide Coffee Roasters</span>
                        <span>›</span>
                        <span class="text-[#a5b9a8]">Dashboard</span>
                    </div>
                    <!-- Hero greeting -->
                    <h2 class="text-2xl font-bold tracking-tight text-white">Good afternoon, Noor</h2>
                    <p class="text-xs text-[#809483] mt-1 font-normal">
                        Friday, October 23 · <strong class="text-[#deeade] font-semibold">32</strong> orders so far
                        today, <strong class="text-[#deeade] font-semibold">5</strong> waiting for the 8:00 AM roast.
                    </p>
                </div>
                <!-- Action Buttons -->
                <div class="flex items-center gap-2.5 self-start md:self-auto">
                    <!-- New order button -->
                    <button
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1b231d] hover:bg-[#232c25] border border-[#2b392e] text-xs font-medium text-[#deeade] transition shadow-sm">
                        <svg class="w-3.5 h-3.5 text-[#8fa292]" fill="none" stroke="currentColor"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewbox="0 0 24 24">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                            <path d="M3 6h18"></path>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span>New order</span>
                    </button>
                    <!-- Add product button (Lime accent) -->
                    <button
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C2E88F] hover:bg-[#b3dd7e] text-xs font-semibold text-[#111512] transition shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2.5" viewbox="0 0 24 24">
                            <line x1="12" x2="12" y1="5" y2="19"></line>
                            <line x1="5" x2="19" y1="12" y2="12"></line>
                        </svg>
                        <span>Add product</span>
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
                            <h3 class="text-base font-semibold text-white">Takings by channel</h3>
                            <p class="text-xs text-[#718474] mt-0.5">Oct 17 – Oct 23, 2026 · day by day</p>
                        </div>
                        <!-- Time Filter Pills & Navigation -->
                        <div class="flex items-center gap-2">
                            <div class="inline-flex p-0.5 rounded-xl bg-[#141915] border border-[#242e26]">
                                <button
                                    class="px-3 py-1 rounded-lg text-xs font-semibold bg-[#263328] text-white shadow-xs">Week</button>
                                <button
                                    class="px-3 py-1 rounded-lg text-xs text-[#798e7d] hover:text-white transition">Month</button>
                                <button
                                    class="px-3 py-1 rounded-lg text-xs text-[#798e7d] hover:text-white transition">Year</button>
                            </div>
                            <!-- Pagination arrows -->
                            <div class="flex items-center gap-1">
                                <button aria-label="Previous week"
                                    class="w-7 h-7 rounded-lg border border-[#242e26] bg-[#141915] text-[#798e7d] hover:text-white flex items-center justify-center transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        viewbox="0 0 24 24">
                                        <polyline points="15 18 9 12 15 6"></polyline>
                                    </svg>
                                </button>
                                <button aria-label="Next week"
                                    class="w-7 h-7 rounded-lg border border-[#242e26] bg-[#141915] text-[#798e7d] hover:text-white flex items-center justify-center transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        viewbox="0 0 24 24">
                                        <polyline points="9 18 15 12 9 6"></polyline>
                                    </svg>
                                </button>
                                <button
                                    class="w-7 h-7 rounded-lg border border-[#242e26] bg-[#141915] text-[#798e7d] hover:text-white flex items-center justify-center transition"
                                    title="Expand view">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        viewbox="0 0 24 24">
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <line x1="10" x2="21" y1="14" y2="3"></line>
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
                                        <!-- Stack segments bottom-up -->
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
                                    <!-- Green dot marker above bar indicating peak over goal -->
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
                                    <!-- Grey pill indicator for roast threshold -->
                                    <div class="w-8 h-1 bg-[#334235] rounded-full mb-1"></div>
                                    <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                        <div class="w-full bg-[#7EA8F8] h-16 rounded-t-sm bar-segment"></div>
                                        <div class="w-full bg-[#E89269] h-8 bar-segment"></div>
                                        <div class="w-full bg-[#B4E876] h-24 rounded-b-sm bar-segment"></div>
                                    </div>
                                    <div class="mt-2.5 text-center leading-none">
                                        <span class="text-xs font-semibold text-[#cad8cd] block">Tue</span>
                                        <span class="text-[10px] text-[#697d6c]">Oct 20</span>
                                    </div>
                                </div>
                                <!-- Wednesday Oct 21 -->
                                <div class="flex flex-col items-center justify-end h-full group">
                                    <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                        <div class="w-full bg-[#7EA8F8] h-14 rounded-t-sm bar-segment"></div>
                                        <div class="w-full bg-[#E89269] h-8 bar-segment"></div>
                                        <div class="w-full bg-[#B4E876] h-20 rounded-b-sm bar-segment"></div>
                                    </div>
                                    <div class="mt-2.5 text-center leading-none">
                                        <span class="text-xs font-semibold text-[#cad8cd] block">Wed</span>
                                        <span class="text-[10px] text-[#697d6c]">Oct 21</span>
                                    </div>
                                </div>
                                <!-- Thursday Oct 22 -->
                                <div class="flex flex-col items-center justify-end h-full group">
                                    <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                        <div class="w-full bg-[#7EA8F8] h-12 rounded-t-sm bar-segment"></div>
                                        <div class="w-full bg-[#E89269] h-8 bar-segment"></div>
                                        <div class="w-full bg-[#B4E876] h-20 rounded-b-sm bar-segment"></div>
                                    </div>
                                    <div class="mt-2.5 text-center leading-none">
                                        <span class="text-xs font-semibold text-[#cad8cd] block">Thu</span>
                                        <span class="text-[10px] text-[#697d6c]">Oct 22</span>
                                    </div>
                                </div>
                                <!-- Friday Oct 23 (Current Day) -->
                                <div class="flex flex-col items-center justify-end h-full group">
                                    <div class="w-full max-w-[42px] flex flex-col gap-1 items-center">
                                        <div class="w-full bg-[#7EA8F8] h-16 rounded-t-sm bar-segment"></div>
                                        <div class="w-full bg-[#E89269] h-9 bar-segment"></div>
                                        <div class="w-full bg-[#B4E876] h-16 rounded-b-sm bar-segment"></div>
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
                            <h3 class="text-base font-semibold text-white">Today, live</h3>
                        </div>
                    </div>
                    <p class="text-xs text-[#7d9280] -mt-3">
                        32 orders · $47.03 average
                    </p>
                    <!-- Donut Circular Progress Ring Chart -->
                    <div class="flex flex-col items-center justify-center py-1" data-purpose="gauge-progress">
                        <div class="relative w-48 h-48 flex items-center justify-center">
                            <svg class="w-full h-full transform -rotate-90" viewbox="0 0 100 100">
                                <!-- Outer background ring -->
                                <circle cx="50" cy="50" fill="transparent" r="40" stroke="#232d25"
                                    stroke-width="9"></circle>
                                <!-- Lime completed progress ring: ~78% of 251.2 circumference = ~196 -->
                                <circle cx="50" cy="50" fill="transparent" r="40" stroke="#C2E88F"
                                    stroke-dasharray="251.2" stroke-dashoffset="55" stroke-linecap="round"
                                    stroke-width="9"></circle>
                                <!-- Target threshold needle marker notch -->
                                <line stroke="#ffffff" stroke-width="2.5" x1="50" x2="50"
                                    y1="6" y2="14"></line>
                            </svg>
                            <!-- Central Metric Text -->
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
                        <span class="text-[10px] font-bold text-[#627665] tracking-wider uppercase block">Just
                            in</span>
                        <div class="space-y-2">
                            <!-- Order Item 1 -->
                            <div
                                class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                        JK
                                    </div>
                                    <div class="leading-snug">
                                        <div
                                            class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                            Joaquín K.</div>
                                        <div class="text-[11px] text-[#6d8070]">Kerinci · just now</div>
                                    </div>
                                </div>
                                <div class="text-xs font-semibold text-white">$24.50</div>
                            </div>
                            <!-- Order Item 2 -->
                            <div
                                class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-full bg-[#273229] border border-[#334236] text-[11px] font-semibold text-[#8ca18f] flex items-center justify-center">
                                        FR
                                    </div>
                                    <div class="leading-snug">
                                        <div
                                            class="text-xs font-semibold text-white group-hover:text-[#C2E88F] transition">
                                            Fatima R.</div>
                                        <div class="text-[11px] text-[#6d8070]">Santa Bárbara + 1 more · 2 min ago
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs font-semibold text-white">$46.00</div>
                            </div>
                            <!-- Order Item 3 -->
                            <div
                                class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer">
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
                                <div class="text-xs font-semibold text-white">$40.50</div>
                            </div>
                            <!-- Order Item 4 -->
                            <div
                                class="flex items-center justify-between p-2 rounded-xl hover:bg-[#1f2720] transition group cursor-pointer">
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
                                <div class="text-xs font-semibold text-white">$23.50</div>
                            </div>
                        </div>
                    </div>
                    <!-- END: Just In Feed -->
                </div>
                <!-- END: Today, Live -->
            </div>
            <!-- END: Dashboard Grid -->
        </main>
        <!-- END: Main Page Content -->
    </div>
    <!-- END: Main Dashboard Content Area -->
</body>

</html>
