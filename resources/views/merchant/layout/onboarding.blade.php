<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full bg-[#0E1B2E] text-[#E2EAF4]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('Merchant Onboarding')) — Shaabyati</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">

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
                            gold: '#E89725',
                            dark: '#0E1B2E',
                            card: '#132238',
                            surface: '#182a45',
                            border: '#1e3557',
                            muted: '#8B9EB7'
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
<body class="min-h-full flex flex-col antialiased bg-[#0E1B2E] text-[#E2EAF4] selection:bg-[#E89725] selection:text-[#0E1B2E]">
    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    @php
        $currentLocale = app()->getLocale();
        $targetLang = $currentLocale === 'ar' ? 'en' : 'ar';
        $targetLabel = $currentLocale === 'ar' ? 'English' : 'العربية';
        $lp = $currentLocale === 'ar' ? 'ar.' : '';
    @endphp

    <!-- Top Navigation Header -->
    <header class="bg-[#101e33] border-b border-[#1e3557] px-6 py-4 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-4">
            <a href="{{ route($lp.'merchant.onboarding') }}" class="flex items-center gap-2.5">
                <x-brand-logo size="32" variant="mark" />
                <span class="font-bold text-lg tracking-tight text-white">شعبياتي <span class="text-[#E89725] font-extrabold">Merchant Hub</span></span>
            </a>
            <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#E89725]/10 text-[#E89725] font-medium border border-[#E89725]/20">
                {{ __('Merchant Onboarding') }}
            </span>
        </div>

        <div class="flex items-center gap-4">
            <!-- Language Switcher -->
            <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
               class="text-xs text-[#E2EAF4] hover:text-white flex items-center gap-1 transition-colors px-2.5 py-1 rounded-xl border border-[#27446e] bg-[#182a45]">
                <span class="material-symbols-outlined text-sm">language</span>
                <span>{{ $targetLabel }}</span>
            </a>

            <!-- Storefront Link -->
            <a href="{{ route($lp.'store.index') }}" target="_blank" class="text-xs text-[#8B9EB7] hover:text-[#E89725] flex items-center gap-1 transition-colors">
                <span class="material-symbols-outlined text-sm">storefront</span>
                <span>{{ __('Marketplace') }}</span>
            </a>

            <!-- User Menu & Logout -->
            <div class="flex items-center gap-3 border-l rtl:border-l-0 rtl:border-r border-[#1e3557] pl-4 rtl:pl-0 rtl:pr-4">
                <span class="text-xs font-semibold text-[#E2EAF4]">{{ auth()->user()->name ?? 'Merchant' }}</span>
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

    <!-- Main Container -->
    <main class="flex-1 max-w-5xl w-full mx-auto p-6 space-y-6">
        <!-- Flash Alerts -->
        @if(session('success'))
            <div class="bg-emerald-950/80 border border-emerald-500/30 text-emerald-200 px-4 py-3 rounded-xl flex items-center gap-3 text-sm">
                <span class="material-symbols-outlined text-emerald-400">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-950/80 border border-rose-500/30 text-rose-200 px-4 py-3 rounded-xl text-sm space-y-1">
                <div class="font-bold flex items-center gap-2 text-rose-400">
                    <span class="material-symbols-outlined text-base">error</span>
                    <span>{{ __('Please correct the errors below:') }}</span>
                </div>
                <ul class="list-disc list-inside text-xs text-rose-300 pr-4 rtl:pr-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-[#1e3557] py-6 text-center text-xs text-[#8B9EB7]">
        <p>{{ __('Shopping Streets Marketplace — Egypt Commercial Districts Layer') }} · {{ __('Pilot: Abdel Aziz Street, Cairo') }}</p>
    </footer>

    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    @stack('scripts')
</body>
</html>

