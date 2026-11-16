<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full bg-[#051424] text-[#E2EAF4]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('merchant.onboarding.meta_title')) — {{ config('app.name', 'Shaabyati') }}</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#051424">

    <!-- Fonts: Cairo & Plus Jakarta Sans + Material Symbols Outlined -->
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
                            gold: '#FEA619',
                            dark: '#051424',
                            surface: '#081628',
                            card: '#0B1B30',
                            cardHigh: '#10243E',
                            border: '#1A304E',
                            borderLight: '#264268',
                            muted: '#8A9DB5',
                            text: '#E2EAF4'
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                        latin: ['Plus Jakarta Sans', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <style>
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="min-h-full flex flex-col antialiased bg-[#051424] text-[#E2EAF4] selection:bg-[#FEA619] selection:text-[#051424]">
    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    @php
        $currentLocale = app()->getLocale();
        $targetLang = $currentLocale === 'ar' ? 'en' : 'ar';
        $targetLabel = $currentLocale === 'ar' ? 'English' : 'العربية';
        $lp = $currentLocale === 'ar' ? 'ar.' : '';
    @endphp

    <!-- Top Navigation Header -->
    <header class="bg-[#081628] border-b border-[#1A304E] px-4 sm:px-6 py-3.5 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-3 sm:gap-4">
            <a href="{{ route($lp.'merchant.onboarding') }}" class="flex items-center gap-2.5 transition-opacity hover:opacity-95">
                <x-brand-logo size="32" variant="mark" />
                <div class="flex flex-col">
                    <span class="font-bold text-base sm:text-lg tracking-tight text-white leading-tight">
                        شعبياتي <span class="text-[#FEA619] font-bold">{{ app()->getLocale() === 'ar' ? 'للتجار' : 'Merchants' }}</span>
                    </span>
                    <span class="text-[10px] text-slate-400 font-latin uppercase tracking-wider hidden sm:inline">{{ __('merchant.onboarding.portal_badge') }}</span>
                </div>
            </a>

            <!-- Commercial District Tag -->
            <div class="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#10243E] border border-[#1A304E] text-xs text-slate-300">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FEA619]"></span>
                <span class="font-medium">{{ __('merchant.onboarding.district_tag') }}</span>
                <span class="text-[10px] text-slate-500">| {{ __('merchant.onboarding.district_badge') }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2.5 sm:gap-4">
            <!-- Language Switcher -->
            <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
               class="text-xs text-[#E2EAF4] hover:text-white flex items-center gap-1.5 transition-colors px-2.5 py-1.5 rounded-lg border border-[#1A304E] bg-[#0B1B30] hover:bg-[#10243E]">
                <span class="material-symbols-outlined text-sm text-[#FEA619]">language</span>
                <span class="font-semibold">{{ $targetLabel }}</span>
            </a>

            <!-- Public Marketplace Link -->
            <a href="{{ route($lp.'store.index') }}" target="_blank" class="hidden sm:flex text-xs text-slate-400 hover:text-[#FEA619] items-center gap-1.5 transition-colors px-2 py-1.5">
                <span class="material-symbols-outlined text-sm">storefront</span>
                <span>{{ __('merchant.onboarding.marketplace_link') }}</span>
            </a>

            <!-- User Menu & Sign Out -->
            <div class="flex items-center gap-3 border-l rtl:border-l-0 rtl:border-r border-[#1A304E] pl-3 rtl:pl-0 rtl:pr-3">
                <div class="flex flex-col text-right rtl:text-right ltr:text-left">
                    <span class="text-xs font-semibold text-white leading-tight">{{ auth()->user()->name ?? 'Merchant' }}</span>
                    <span class="text-[10px] text-slate-400 leading-tight">{{ auth()->user()->phone ?? auth()->user()->email }}</span>
                </div>
                <form action="{{ route($lp.'logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="{{ __('merchant.onboarding.logout') }}" class="p-1.5 text-slate-400 hover:text-rose-400 rounded-lg hover:bg-[#10243E] transition-colors flex items-center justify-center">
                        <span class="material-symbols-outlined text-base">logout</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Container: 68% / 32% Stage & Live Preview Host -->
    <main class="flex-1 max-w-[1360px] w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
        <!-- Flash Alerts -->
        @if(session('success'))
            <div class="bg-emerald-950/80 border border-emerald-500/40 text-emerald-200 px-4 py-3 rounded-xl flex items-center gap-3 text-xs sm:text-sm shadow-sm">
                <span class="material-symbols-outlined text-emerald-400 text-lg flex-shrink-0">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="bg-sky-950/80 border border-sky-500/40 text-sky-200 px-4 py-3 rounded-xl flex items-center gap-3 text-xs sm:text-sm shadow-sm">
                <span class="material-symbols-outlined text-sky-400 text-lg flex-shrink-0">info</span>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-950/80 border border-rose-500/40 text-rose-200 px-4 py-3.5 rounded-xl text-xs sm:text-sm space-y-1.5 shadow-sm">
                <div class="font-bold flex items-center gap-2 text-rose-400">
                    <span class="material-symbols-outlined text-base">error</span>
                    <span>{{ __('merchant.onboarding.errors_heading') }}</span>
                </div>
                <ul class="list-disc list-inside text-xs text-rose-300 pr-4 rtl:pr-4 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Grounded Egyptian Commercial District Footer -->
    <footer class="border-t border-[#1A304E] bg-[#081628]/60 py-6 text-center text-xs text-slate-400">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-slate-400">
                <span class="material-symbols-outlined text-sm text-[#FEA619]">verified</span>
                <span>{{ __('merchant.onboarding.footer_notice') }}</span>
            </div>
            <div class="flex items-center gap-3 text-[11px] text-slate-500 font-latin">
                <span>{{ __('merchant.onboarding.footer_pilot') }}</span>
                <span>•</span>
                <span>{{ __('merchant.onboarding.tax_number') }}</span>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    @stack('scripts')
</body>
</html>
