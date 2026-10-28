<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full bg-slate-900 text-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Merchant Partner Portal') }} — NileMart</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        merchant: {
                            gold: '#fea619',
                            dark: '#0f172a',
                            surface: '#1e293b',
                            border: '#334155'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Cairo', 'sans-serif']
                    }
                }
            }
        };
    </script>
</head>
<body class="min-h-full flex flex-col antialiased">
    @php
        $currentLocale = app()->getLocale();
        $targetLang = $currentLocale === 'ar' ? 'en' : 'ar';
        $targetLabel = $currentLocale === 'ar' ? 'English' : 'العربية';
        $lp = $currentLocale === 'ar' ? 'ar.' : '';
    @endphp

    <!-- Top Navigation Bar -->
    <header class="bg-merchant-surface border-b border-merchant-border px-6 py-4 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-4">
            <a href="{{ route($lp.'merchant.dashboard') }}" class="flex items-center gap-2">
                <span class="material-symbols-outlined text-merchant-gold text-2xl">store</span>
                <span class="font-bold text-lg tracking-tight">NileMart <span class="text-merchant-gold">Merchant Hub</span></span>
            </a>
            <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-medium">
                {{ __('Verified Store Owner') }}
            </span>
        </div>

        <div class="flex items-center gap-4">
            <!-- Language Switcher -->
            <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
               class="text-xs text-slate-300 hover:text-white flex items-center gap-1 transition-colors px-2 py-1 rounded border border-merchant-border">
                <span class="material-symbols-outlined text-sm">language</span>
                <span>{{ $targetLabel }}</span>
            </a>

            <!-- Storefront Link -->
            <a href="{{ route($lp.'store.index') }}" class="text-xs text-slate-300 hover:text-merchant-gold flex items-center gap-1 transition-colors">
                <span class="material-symbols-outlined text-sm">visibility</span>
                <span>{{ __('View Customer Store') }}</span>
            </a>

            <!-- User Menu & Logout -->
            <div class="flex items-center gap-3 border-l rtl:border-l-0 rtl:border-r border-merchant-border pl-4 rtl:pl-0 rtl:pr-4">
                <span class="text-sm font-medium">{{ $user->name ?? 'Store Partner' }}</span>
                <form action="{{ route($lp.'logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-sm">logout</span>
                        <span>{{ __('Logout') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content Grid -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-6 space-y-6">
        <!-- Welcome Hero -->
        <div class="bg-gradient-to-r from-merchant-surface to-slate-800 rounded-2xl p-6 border border-merchant-border flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white">{{ __('Welcome back, :name', ['name' => $user->name ?? 'Merchant']) }}</h1>
                <p class="text-sm text-slate-400 mt-1">{{ __('Manage your products, fulfillment operations, inventory, and payout statements.') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" class="bg-merchant-gold hover:bg-amber-500 text-slate-900 font-bold px-4 py-2 rounded-xl text-sm transition-colors flex items-center gap-1 shadow-md">
                    <span class="material-symbols-outlined text-base">add</span>
                    <span>{{ __('Add New Product') }}</span>
                </button>
            </div>
        </div>

        <!-- 4 Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-merchant-surface rounded-xl p-5 border border-merchant-border">
                <div class="flex items-center justify-between text-slate-400 text-xs font-medium">
                    <span>{{ __('Total Store Sales') }}</span>
                    <span class="material-symbols-outlined text-emerald-400">trending_up</span>
                </div>
                <div class="text-2xl font-extrabold text-white mt-2">EGP 124,500</div>
                <div class="text-xs text-emerald-400 mt-1 flex items-center gap-1 font-medium">
                    <span>+14.2%</span>
                    <span class="text-slate-400">{{ __('vs previous 30 days') }}</span>
                </div>
            </div>

            <div class="bg-merchant-surface rounded-xl p-5 border border-merchant-border">
                <div class="flex items-center justify-between text-slate-400 text-xs font-medium">
                    <span>{{ __('Active Orders') }}</span>
                    <span class="material-symbols-outlined text-merchant-gold">shopping_bag</span>
                </div>
                <div class="text-2xl font-extrabold text-white mt-2">18</div>
                <div class="text-xs text-amber-400 mt-1 font-medium">
                    <span>5 {{ __('awaiting packaging') }}</span>
                </div>
            </div>

            <div class="bg-merchant-surface rounded-xl p-5 border border-merchant-border">
                <div class="flex items-center justify-between text-slate-400 text-xs font-medium">
                    <span>{{ __('Live Listed Products') }}</span>
                    <span class="material-symbols-outlined text-blue-400">inventory_2</span>
                </div>
                <div class="text-2xl font-extrabold text-white mt-2">64</div>
                <div class="text-xs text-slate-400 mt-1 font-medium">
                    <span>2 {{ __('low stock warnings') }}</span>
                </div>
            </div>

            <div class="bg-merchant-surface rounded-xl p-5 border border-merchant-border">
                <div class="flex items-center justify-between text-slate-400 text-xs font-medium">
                    <span>{{ __('Merchant Trust Score') }}</span>
                    <span class="material-symbols-outlined text-amber-400">star</span>
                </div>
                <div class="text-2xl font-extrabold text-white mt-2">4.9 / 5.0</div>
                <div class="text-xs text-emerald-400 mt-1 font-medium">
                    <span>{{ __('Top Nile Retail Tier') }}</span>
                </div>
            </div>
        </div>

        <!-- Operational Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Recent Store Orders -->
            <div class="lg:col-span-2 bg-merchant-surface rounded-xl p-5 border border-merchant-border">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-base text-white">{{ __('Recent Store Orders') }}</h2>
                    <span class="text-xs text-slate-400">{{ __('Showing latest 3 orders') }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left rtl:text-right text-xs">
                        <thead>
                            <tr class="text-slate-400 border-b border-slate-700">
                                <th class="pb-2">{{ __('Order ID') }}</th>
                                <th class="pb-2">{{ __('Customer') }}</th>
                                <th class="pb-2">{{ __('Items') }}</th>
                                <th class="pb-2">{{ __('Total') }}</th>
                                <th class="pb-2">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            <tr>
                                <td class="py-3 font-mono font-bold text-merchant-gold">#EG-9481</td>
                                <td class="py-3">Ahmed M. (Maadi, Cairo)</td>
                                <td class="py-3">Sony WH-1000XM5</td>
                                <td class="py-3 font-semibold text-white">EGP 18,200</td>
                                <td class="py-3"><span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-300">{{ __('Ready for Pickup') }}</span></td>
                            </tr>
                            <tr>
                                <td class="py-3 font-mono font-bold text-merchant-gold">#EG-9480</td>
                                <td class="py-3">Sara K. (Sheikh Zayed)</td>
                                <td class="py-3">Philips Air Fryer XXL</td>
                                <td class="py-3 font-semibold text-white">EGP 7,499</td>
                                <td class="py-3"><span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300">{{ __('Shipped via NileExpress') }}</span></td>
                            </tr>
                            <tr>
                                <td class="py-3 font-mono font-bold text-merchant-gold">#EG-9478</td>
                                <td class="py-3">Tarek H. (Alexandria)</td>
                                <td class="py-3">Anker 65W GaN Charger</td>
                                <td class="py-3 font-semibold text-white">EGP 1,850</td>
                                <td class="py-3"><span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300">{{ __('Delivered') }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right 1 Col: Quick Links & Store Settings -->
            <div class="bg-merchant-surface rounded-xl p-5 border border-merchant-border space-y-4">
                <h2 class="font-bold text-base text-white">{{ __('Store Tools & Management') }}</h2>
                <div class="space-y-2 text-sm">
                    <a href="#" class="flex items-center justify-between p-3 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-merchant-gold text-base">inventory_2</span>
                            <span>{{ __('Product Catalog') }}</span>
                        </div>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                    <a href="#" class="flex items-center justify-between p-3 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-emerald-400 text-base">local_shipping</span>
                            <span>{{ __('Fulfillment & Shipping') }}</span>
                        </div>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                    <a href="#" class="flex items-center justify-between p-3 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-blue-400 text-base">payments</span>
                            <span>{{ __('Payouts & Settlement') }}</span>
                        </div>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                    <a href="#" class="flex items-center justify-between p-3 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-slate-400 text-base">settings</span>
                            <span>{{ __('Store Profile & Policies') }}</span>
                        </div>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
