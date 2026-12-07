<!DOCTYPE html>
<html class="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content="web_blank" name="shell-type">

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#051424">

    <title>{{ ($openRegister ?? false) ? __('auth.register_meta_title') : __('auth.meta_title') }}</title>

    <!-- Fonts: Cairo (Arabic), Plus Jakarta Sans & Material Symbols (Local/Offline) -->
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">

    @if (LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
        }
        ::-webkit-scrollbar { display: none; }

        /* Typography & Direction */
        [dir="rtl"],
        [dir="rtl"] body,
        [dir="rtl"] input,
        [dir="rtl"] button,
        [dir="rtl"] label,
        [dir="rtl"] h1,
        [dir="rtl"] h2,
        [dir="rtl"] p,
        [dir="rtl"] span {
            font-family: 'Cairo', 'Plus Jakarta Sans', sans-serif !important;
        }

        :root {
            --ease-spring: cubic-bezier(0.16, 1, 0.3, 1);
            --beam-pos: 54%;
            --beam-angle: 24deg;
        }

        [dir="rtl"] {
            --beam-angle: -24deg;
        }

        .mode-signin {
            --beam-pos: 54%;
        }
        .mode-register {
            --beam-pos: 46%;
        }

        [dir="rtl"] .mode-signin {
            --beam-pos: 46%;
        }
        [dir="rtl"] .mode-register {
            --beam-pos: 54%;
        }

        /* Bisecting Diagonal Divider Geometry & GPU Transitions */
        .bisect-container {
            perspective: 1200px;
        }

        .diagonal-beam {
            position: absolute;
            top: -20%;
            height: 140%;
            width: 2px;
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.05) 0%, rgba(245, 158, 11, 0.8) 45%, rgba(255, 193, 116, 0.95) 55%, rgba(245, 158, 11, 0.1) 100%);
            box-shadow: 0 0 18px 2px rgba(245, 158, 11, 0.45);
            transform: rotate(var(--beam-angle));
            transform-origin: center center;
            left: var(--beam-pos);
            transition: left 0.65s var(--ease-spring), opacity 0.4s ease;
            z-index: 25;
            pointer-events: none;
            will-change: left;
        }

        .diagonal-backdrop {
            position: absolute;
            inset: 0;
            pointer-events: none;
            transition: clip-path 0.65s var(--ease-spring);
            background: linear-gradient(135deg, rgba(13, 28, 45, 0.45) 0%, rgba(8, 20, 34, 0.88) 100%);
            will-change: clip-path;
        }

        /* LTR Backdrop Clip-paths */
        .mode-signin .diagonal-backdrop {
            clip-path: polygon(54% 0, 100% 0, 100% 100%, 34% 100%);
        }
        .mode-register .diagonal-backdrop {
            clip-path: polygon(0 0, 46% 0, 26% 100%, 0 100%);
        }

        /* RTL Backdrop Clip-paths */
        [dir="rtl"] .mode-signin .diagonal-backdrop {
            clip-path: polygon(0 0, 46% 0, 66% 100%, 0 100%);
        }
        [dir="rtl"] .mode-register .diagonal-backdrop {
            clip-path: polygon(54% 0, 100% 0, 100% 100%, 74% 100%);
        }

        /* Smooth Hardware-Accelerated Panel Transitions */
        .panel-motion {
            transition: transform 0.6s var(--ease-spring), opacity 0.45s ease;
            will-change: transform, opacity;
        }

        @media (max-width: 767px) {
            .diagonal-beam,
            .diagonal-backdrop {
                display: none !important;
            }
        }
    </style>

    <!-- Tailwind CSS (Local/Offline) -->
    <script src="{{ asset('js/vendor/tailwindcss.js') }}"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "error": "#ffb4ab",
                        "surface-tint": "#ffb95f",
                        "on-surface": "#d4e4fa",
                        "on-primary-fixed-variant": "#653e00",
                        "outline": "#a08e7a",
                        "on-error": "#690005",
                        "error-container": "#93000a",
                        "secondary-fixed": "#d8e2ff",
                        "surface-container-highest": "#273647",
                        "on-error-container": "#ffdad6",
                        "secondary-fixed-dim": "#b7c6ed",
                        "surface-container-low": "#0d1c2d",
                        "inverse-on-surface": "#233143",
                        "tertiary-fixed-dim": "#bcc7df",
                        "primary-fixed": "#ffddb8",
                        "on-tertiary-fixed": "#111c2e",
                        "surface-variant": "#273647",
                        "on-surface-variant": "#d8c3ad",
                        "surface-container-high": "#1c2b3c",
                        "surface-container-lowest": "#010f1f",
                        "inverse-surface": "#d4e4fa",
                        "primary-container": "#f59e0b",
                        "on-primary": "#472a00",
                        "surface": "#051424",
                        "secondary": "#b7c6ed",
                        "surface-bright": "#2c3a4c",
                        "on-tertiary": "#263144",
                        "surface-dim": "#051424",
                        "on-tertiary-container": "#3a4458",
                        "inverse-primary": "#855300",
                        "on-secondary-fixed": "#091b38",
                        "on-background": "#d4e4fa",
                        "on-secondary-fixed-variant": "#374766",
                        "secondary-container": "#3a4969",
                        "on-tertiary-fixed-variant": "#3d475b",
                        "tertiary-fixed": "#d8e2fc",
                        "on-primary-fixed": "#2a1700",
                        "outline-variant": "#534434",
                        "tertiary": "#c2cce5",
                        "on-primary-container": "#613b00",
                        "on-secondary": "#21304f",
                        "primary-fixed-dim": "#ffb95f",
                        "on-secondary-container": "#a9b8de",
                        "primary": "#ffc174",
                        "tertiary-container": "#a7b1c9",
                        "background": "#051424",
                        "surface-container": "#122131"
                    },
                    borderRadius: {
                        DEFAULT: "0.25rem",
                        lg: "0.5rem",
                        xl: "0.75rem",
                        full: "9999px"
                    },
                    spacing: {
                        "space-xs": "0.25rem",
                        "space-xl": "2rem",
                        "gutter": "1rem",
                        "space-md": "1rem",
                        "margin": "1.5rem",
                        "space-sm": "0.5rem",
                        "space-lg": "1.5rem"
                    },
                    fontFamily: {
                        "display-lg": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "headline-md": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "headline-sm": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "body-md": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "label-md": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "body-lg": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                        "label-sm": ["Plus Jakarta Sans", "Cairo", "sans-serif"]
                    },
                    fontSize: {
                        "display-lg": ["30px", { lineHeight: "38px", fontWeight: "700" }],
                        "headline-md": ["22px", { lineHeight: "30px", fontWeight: "600" }],
                        "headline-sm": ["18px", { lineHeight: "26px", fontWeight: "600" }],
                        "body-md": ["14px", { lineHeight: "20px", fontWeight: "400" }],
                        "label-md": ["13px", { lineHeight: "18px", fontWeight: "500" }],
                        "body-lg": ["16px", { lineHeight: "24px", fontWeight: "400" }],
                        "label-sm": ["12px", { lineHeight: "16px", fontWeight: "500" }]
                    }
                }
            }
        };
    </script>
</head>

<body class="bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-primary-container selection:text-on-primary-container">

    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    <!-- Top Navigation Bar -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-[#051424]/90 backdrop-blur-md border-b border-surface-container-highest/40">
        <div class="max-w-7xl mx-auto h-14 px-gutter flex items-center justify-between">
            <div class="flex items-center gap-space-md">
                <a class="inline-flex items-center gap-2 text-on-surface-variant hover:text-primary transition-colors font-label-md text-label-md px-3 py-1.5 rounded-lg hover:bg-surface-container-low" 
                   href="{{ LaravelLocalization::localizeURL(route('store.index')) }}">
                    <span class="material-symbols-outlined text-[18px] {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}">arrow_back</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Back to store' }}</span>
                </a>
            </div>

            <!-- Center Logo (White Shaabyati emblem) -->
            <a class="flex items-center gap-2 group" href="{{ LaravelLocalization::localizeURL(route('store.index')) }}">
                <x-brand-logo variant="horizontal" theme="dark" size="36" class="h-9 w-auto object-contain transition-transform group-hover:scale-105" />
            </a>

            <!-- Right Language Switcher -->
            <div class="lang-switcher-pill flex items-center gap-1 bg-[#091522] border border-surface-container-highest/60 p-1 rounded-lg">
                @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    @php
                        $isActive = app()->getLocale() === $localeCode;
                        $btnId = $localeCode === 'ar' ? 'langArBtn' : 'langEnBtn';
                    @endphp
                    <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                       id="{{ $btnId }}"
                       class="px-3 py-1 rounded-md font-label-sm text-label-sm font-semibold transition-all shadow-sm {{ $isActive ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface font-medium' }}">
                        {{ $localeCode === 'ar' ? 'العربية' : 'English' }}
                    </a>
                @endforeach
            </div>
        </div>
    </header>

    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
        $isRegisterMode =
            ($openRegister ?? false) ||
            old('_panel') === 'register' ||
            ($errors->any() && (old('name') || old('phone')));
        $initialRole =
            ($isMerchant ?? false) ||
            request('portal') === 'merchant' ||
            old('role') === 'merchant' ||
            old('is_merchant')
                ? 'merchant'
                : 'customer';
    @endphp

    <!-- Main Viewport Area (Zero-scroll fit on desktop/laptop) -->
    <main class="w-full pt-14 min-h-screen md:h-screen md:overflow-hidden bg-background flex flex-col items-center justify-center px-4 py-3 sm:px-6 relative overflow-x-hidden">
        <!-- Disciplined Ambient Vignette -->
        <div class="absolute inset-0 pointer-events-none opacity-40 bg-[radial-gradient(circle_at_50%_15%,rgba(245,158,11,0.08)_0%,transparent_60%),radial-gradient(circle_at_80%_85%,rgba(27,46,75,0.3)_0%,transparent_65%)]"></div>

        <!-- Master Bisecting Interactive Card Container -->
        <div class="bisect-container relative w-full max-w-[980px] min-h-[480px] lg:min-h-[500px] rounded-2xl shadow-[0_24px_60px_-12px_rgba(0,0,0,0.7),0_0_0_1px_rgba(255,255,255,0.04)] border border-surface-container-highest/60 bg-[#0e1d2d] overflow-hidden container {{ $isRegisterMode ? 'active mode-register' : 'mode-signin' }}" id="authCard">
            <!-- Luminous Bisecting Beam & Ambient Mask Layer -->
            <div class="diagonal-beam" id="diagonalBeam"></div>
            <div class="diagonal-backdrop" id="diagonalBackdrop"></div>

            <!-- Mobile Viewport Segmented Switcher (Visible on < 768px only) -->
            <div class="md:hidden relative z-30 p-4 pb-0">
                <div class="flex items-center bg-[#071321] border border-surface-container-highest/70 p-1 rounded-xl">
                    <button type="button" 
                            onclick="toggleMode('signin')" 
                            id="mobileTabSignin"
                            class="flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center {{ !$isRegisterMode ? 'bg-primary-container text-[#051424] shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}">
                        {{ __('auth.sign_in_heading') }}
                    </button>
                    <button type="button" 
                            onclick="toggleMode('register')" 
                            id="mobileTabRegister"
                            class="flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center {{ $isRegisterMode ? 'bg-primary-container text-[#051424] shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}">
                        {{ __('auth.register_heading') }}
                    </button>
                </div>
            </div>

            <!-- Inner Content Grid (Stable 50% / 50% split with ZERO column class swapping) -->
            <div class="relative z-20 w-full min-h-[480px] lg:min-h-[500px] grid grid-cols-1 md:grid-cols-2">

                <!-- ==================== LEFT COLUMN CONTAINER ==================== -->
                <div class="flex flex-col justify-center p-5 sm:p-7 lg:px-10 lg:py-7 relative order-1" id="leftSection">

                    <!-- STATE 1: SIGN IN FORM (Visible in Sign-in mode) -->
                    <div class="panel-motion w-full max-w-[400px] mx-auto {{ $isRegisterMode ? 'hidden opacity-0 -translate-x-6 pointer-events-none' : 'opacity-100 translate-x-0' }}" id="signInFormPanel">
                        <div class="mb-3.5">
                            <h1 class="font-display-lg text-[26px] leading-tight text-on-surface tracking-tight font-bold">{{ __('auth.sign_in_heading') }}</h1>
                            <p class="font-body-md text-xs text-on-surface-variant mt-0.5">{{ __('auth.sign_in_subheading') }}</p>
                        </div>

                        @if (session('status'))
                            <div class="mb-3 p-2.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-xs font-medium">
                                {{ session('status') }}
                            </div>
                        @endif

                        <x-auth-error-alert id="signin-error-alert" variant="store" :active="! $isRegisterMode" spacing="mb-3" />

                        <form class="space-y-3" id="signinForm" action="{{ LaravelLocalization::localizeURL(route('login')) }}" method="POST">
                            @csrf
                            <input type="hidden" name="portal" id="portal-hidden-input" value="{{ request('portal', 'customer') }}">

                            <!-- Email / Phone Identifier -->
                            <div class="space-y-1">
                                <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="signinIdentifier">{{ __('auth.identifier_label') }}</label>
                                <div class="relative flex items-center bg-[#071321] border {{ $errors->has('identifier') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                    <span class="material-symbols-outlined text-outline absolute start-3.5 pointer-events-none text-[18px]">person</span>
                                    <input class="w-full bg-transparent py-2 ps-10 pe-4 text-on-surface font-body-md text-sm placeholder:text-outline/60 focus:outline-none" 
                                           id="signinIdentifier" 
                                           name="identifier" 
                                           placeholder="{{ __('auth.identifier_placeholder') }}" 
                                           required 
                                           type="text" 
                                           value="{{ old('identifier', app()->environment('local', 'testing') ? 'merchant@shoppingstreets.eg' : '') }}">
                                </div>
                                @error('identifier')
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Password -->
                            <div class="space-y-1">
                                <div class="flex justify-between items-center">
                                    <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="signinPassword">{{ __('auth.password_label') }}</label>
                                    @if (Route::has('password.request'))
                                        <a class="font-label-sm text-xs text-primary hover:text-primary-fixed-dim hover:underline transition-colors" href="{{ route('password.request') }}">
                                            {{ app()->getLocale() === 'ar' ? 'نسيت كلمة المرور؟' : 'Forgot password?' }}
                                        </a>
                                    @endif
                                </div>
                                <div class="relative flex items-center bg-[#071321] border {{ $errors->has('password') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                    <span class="material-symbols-outlined text-outline absolute start-3.5 pointer-events-none text-[18px]">lock</span>
                                    <input class="w-full bg-transparent py-2 ps-10 pe-10 text-on-surface font-body-md text-sm placeholder:text-outline/60 focus:outline-none" 
                                           id="signinPassword" 
                                           name="password" 
                                           placeholder="••••••••••••" 
                                           required 
                                           type="password" 
                                           value="{{ app()->environment('local', 'testing') ? 'Merchant123!' : '' }}">
                                    <button class="absolute end-3 text-outline hover:text-on-surface transition-colors p-1" onclick="togglePasswordVisibility('signinPassword', this)" type="button">
                                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Remember Me -->
                            <div class="flex items-center justify-between">
                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input class="w-4 h-4 rounded border-surface-container-highest bg-[#071321] accent-[#f59e0b] text-[#f59e0b] cursor-pointer focus:ring-0" 
                                           id="remember" 
                                           name="remember" 
                                           type="checkbox" 
                                           value="1"
                                           {{ ($errors->any() || old('identifier') !== null) ? (old('remember') ? 'checked' : '') : 'checked' }}>
                                    <span class="font-label-md text-xs text-on-surface-variant">{{ __('auth.remember_me') }}</span>
                                </label>
                            </div>

                            <!-- Primary Submit Button -->
                            <button class="w-full py-2.5 px-6 rounded-lg bg-primary-container hover:bg-[#d97706] active:scale-[0.98] text-on-primary-container font-headline-sm text-sm font-semibold transition-all duration-200 flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(245,158,11,0.25)] hover:shadow-[0_6px_20px_rgba(245,158,11,0.35)] cursor-pointer" type="submit">
                                <span>{{ __('auth.sign_in_button') }}</span>
                                <span class="material-symbols-outlined text-[18px] {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}">arrow_forward</span>
                            </button>
                        </form>

                        <x-google-auth-button
                            :href="route($lp.'auth.google.redirect', ['mode' => 'login'])"
                            :label="__('auth.continue_with_google')"
                            id="googleSignInBtn"
                        />

                        <!-- Toggle to Sign Up Link -->
                        <div class="mt-3 text-center">
                            <span class="font-body-md text-xs text-on-surface-variant">{{ __('auth.no_account') }} </span>
                            <button class="font-label-md text-xs font-semibold text-primary hover:text-primary-fixed-dim hover:underline transition-all cursor-pointer" onclick="toggleMode('register')" type="button">
                                {{ __('auth.register_heading') }}
                            </button>
                        </div>

                        @if(app()->environment('local', 'testing'))
                        <!-- Quick Demo Credentials (Compact Single-Row Grid) -->
                        <div class="mt-3.5 pt-2.5 border-t border-surface-container-highest/40 flex flex-col gap-1.5">
                            <span class="font-label-sm text-[11px] text-outline font-medium">{{ app()->getLocale() === 'ar' ? 'دخول تجريبي سريع:' : 'Quick Demo Sign-In:' }}</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button class="px-2.5 py-1.5 rounded-md bg-[#071321] hover:bg-surface-container-high border border-surface-container-highest/70 text-secondary font-label-sm text-[11px] transition-colors flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 truncate" onclick="fillCredentials('customer@shoppingstreets.eg', 'Customer123!')" type="button" title="customer@shoppingstreets.eg">
                                    <span class="material-symbols-outlined text-[14px] text-primary shrink-0">person</span>
                                    <span class="truncate">{{ app()->getLocale() === 'ar' ? 'حساب عميل' : 'Customer Demo' }}</span>
                                </button>
                                <button class="px-2.5 py-1.5 rounded-md bg-[#071321] hover:bg-surface-container-high border border-surface-container-highest/70 text-secondary font-label-sm text-[11px] transition-colors flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 truncate" onclick="fillCredentials('merchant@shoppingstreets.eg', 'Merchant123!')" type="button" title="merchant@shoppingstreets.eg">
                                    <span class="material-symbols-outlined text-[14px] text-primary shrink-0">storefront</span>
                                    <span class="truncate">{{ app()->getLocale() === 'ar' ? 'حساب تاجر' : 'Merchant Demo' }}</span>
                                </button>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- STATE 2: BRAND SHOWCASE (When in Register Mode, rendered in left column) -->
                    <div class="panel-motion w-full max-w-[360px] mx-auto flex-col items-center justify-center text-center py-4 {{ $isRegisterMode ? 'flex opacity-100 translate-x-0' : 'hidden opacity-0 -translate-x-6 pointer-events-none' }}" id="leftBrandPanel">
                        <div class="mb-4 select-none">
                            <img alt="{{ app()->getLocale() === 'ar' ? 'شعبياتي' : 'Shaabyati' }}" 
                                 class="h-16 w-auto object-contain mx-auto" 
                                 src="{{ asset('images/shaabyati-badge.svg') }}">
                        </div>

                        <!-- Title & Egyptian Market Subtitle -->
                        <h2 class="font-headline-sm text-base text-on-surface font-bold tracking-tight">
                            {{ app()->getLocale() === 'ar' ? 'منظومة التجارة المتكاملة' : 'Unified Egyptian Street Commerce' }}
                        </h2>
                        <p class="font-body-md text-xs text-on-surface-variant leading-relaxed mt-1 max-w-[280px]" id="regSideText">
                            {{ $initialRole === 'merchant' ? __('auth.merchant_subheading') : __('auth.customer_subheading') }}
                        </p>

                        <!-- Contextual Marketplace Micro-Badges -->
                        <div class="mt-5 flex flex-col gap-2 w-full max-w-[300px] text-start">
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-[#071321]/70 border border-surface-container-highest/40 text-on-surface text-xs">
                                <span class="material-symbols-outlined text-[16px] text-primary shrink-0">storefront</span>
                                <span class="text-xs font-medium">{{ app()->getLocale() === 'ar' ? 'فرع إلكتروني لمتجرك في أكبر شوارع مصر' : 'Digital storefront in Cairo commercial hubs' }}</span>
                            </div>
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-[#071321]/70 border border-surface-container-highest/40 text-on-surface text-xs">
                                <span class="material-symbols-outlined text-[16px] text-primary shrink-0">account_balance_wallet</span>
                                <span class="text-xs font-medium">{{ app()->getLocale() === 'ar' ? 'تسوية مالية فورية وبدون رسوم مخفية' : 'Zero hidden commission on COD orders' }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ==================== RIGHT COLUMN CONTAINER ==================== -->
                <div class="flex flex-col justify-center p-5 sm:p-7 lg:px-10 lg:py-7 relative order-2" id="rightSection">

                    <!-- STATE 1: BRAND SHOWCASE (When in Sign In Mode, rendered in right column) -->
                    <div class="panel-motion w-full max-w-[360px] mx-auto flex-col items-center justify-center text-center py-4 {{ $isRegisterMode ? 'hidden opacity-0 translate-x-6 pointer-events-none' : 'flex opacity-100 translate-x-0' }}" id="rightBrandPanel">
                        <div class="mb-4 select-none">
                            <img alt="{{ app()->getLocale() === 'ar' ? 'شعبياتي' : 'Shaabyati' }}" 
                                 class="h-16 w-auto object-contain mx-auto" 
                                 src="{{ asset('images/shaabyati-badge.svg') }}">
                        </div>

                        <!-- Title & Egyptian Market Subtitle -->
                        <h2 class="font-headline-sm text-base text-on-surface font-bold tracking-tight">
                            {{ app()->getLocale() === 'ar' ? 'شعبياتي — سوق شوارع مصر' : 'Shaabyati — Egypt Street Market' }}
                        </h2>
                        <p class="font-body-md text-xs text-on-surface-variant leading-relaxed mt-1 max-w-[280px]" id="signInSideText">
                            {{ __('auth.customer_subheading') }}
                        </p>

                        <!-- Contextual Marketplace Micro-Badges -->
                        <div class="mt-5 flex flex-col gap-2 w-full max-w-[300px] text-start">
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-[#071321]/70 border border-surface-container-highest/40 text-on-surface text-xs">
                                <span class="material-symbols-outlined text-[16px] text-primary shrink-0">verified</span>
                                <span class="text-xs font-medium">{{ app()->getLocale() === 'ar' ? 'ضمان حقيقي معتمد من محلات الشارع' : '100% Genuine in-store warranties' }}</span>
                            </div>
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-[#071321]/70 border border-surface-container-highest/40 text-on-surface text-xs">
                                <span class="material-symbols-outlined text-[16px] text-primary shrink-0">pin_drop</span>
                                <span class="text-xs font-medium">{{ app()->getLocale() === 'ar' ? 'استلام فوري بكود OTP أو شحن سريع' : 'Instant shop pickup (OTP) or fast delivery' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- STATE 2: REGISTER / JOIN FORM (When in Register Mode, rendered in right column) -->
                    <div class="panel-motion w-full max-w-[420px] mx-auto flex-col {{ $isRegisterMode ? 'flex opacity-100 translate-x-0' : 'hidden opacity-0 translate-x-6 pointer-events-none' }}" id="registerFormPanel">
                        <div class="mb-4">
                            <h1 class="font-display-lg text-display-lg text-on-surface tracking-tight font-bold">{{ __('auth.register_heading') }}</h1>
                            <p class="font-body-md text-xs text-on-surface-variant mt-1">{{ __('auth.register_subheading') }}</p>
                        </div>

                        <x-auth-error-alert id="register-error-alert" variant="store" :active="$isRegisterMode" spacing="mb-3" />

                        <!-- Role Selector Toggle -->
                        <div class="mb-4 bg-[#071321] border border-surface-container-highest/70 p-1 rounded-xl flex items-center">
                            <button class="flex-1 py-2 px-3 rounded-lg font-label-md text-xs font-bold transition-all flex items-center justify-center gap-2 {{ $initialRole === 'customer' ? 'bg-primary-container text-[#051424] shadow-sm' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low font-medium' }} select-none cursor-pointer" 
                                    id="reg-portal-btn-customer" 
                                    onclick="setRole('customer')" 
                                    type="button">
                                <span class="material-symbols-outlined text-[17px] {{ $initialRole === 'customer' ? 'text-[#051424]' : 'text-outline' }}">shopping_bag</span>
                                <span>{{ __('auth.portal_customer') }}</span>
                            </button>
                            <button class="reg-portal-btn-merchant flex-1 py-2 px-3 rounded-lg font-label-md text-xs transition-all flex items-center justify-center gap-2 {{ $initialRole === 'merchant' ? 'bg-primary-container text-[#051424] shadow-sm font-bold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low font-medium' }} select-none cursor-pointer" 
                                    id="reg-portal-btn-merchant" 
                                    onclick="setRole('merchant')" 
                                    type="button">
                                <span class="material-symbols-outlined text-[17px] {{ $initialRole === 'merchant' ? 'text-[#051424]' : 'text-outline' }}">store</span>
                                <span>{{ __('auth.portal_merchant') }}</span>
                            </button>
                        </div>

                        <!-- Register Form Inputs -->
                        <form class="space-y-3" id="registerForm" action="{{ LaravelLocalization::localizeURL(route('register')) }}" method="POST">
                            @csrf
                            <input type="hidden" name="_panel" value="register">
                            <input type="hidden" name="role" id="reg_role_input" value="{{ $initialRole }}">
                            <input type="hidden" name="is_merchant" id="reg_is_merchant_input" value="{{ $initialRole === 'merchant' ? '1' : '0' }}">
                            <input type="hidden" name="password_confirmation" id="regPasswordConfirmation">

                            <!-- STEP 1: Account Credentials -->
                            <div class="space-y-3 transition-all duration-300" id="regStep1">
                                <span class="sr-only">{{ __('auth.full_name_label') }}</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div class="space-y-1">
                                        <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="regFirstName">{{ app()->getLocale() === 'ar' ? 'الاسم الأول' : 'First Name' }}</label>
                                        <div class="relative flex items-center bg-[#071321] border {{ ($errors->has('first_name') || $errors->has('name')) ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                            <span class="material-symbols-outlined text-outline absolute start-3 pointer-events-none text-[17px]">person</span>
                                            <input class="w-full bg-transparent py-2.5 ps-9 pe-3 text-on-surface font-body-md text-xs placeholder:text-outline/60 focus:outline-none" 
                                                   id="regFirstName" 
                                                   name="first_name" 
                                                   placeholder="{{ app()->getLocale() === 'ar' ? 'أحمد' : 'Ahmed' }}" 
                                                   required 
                                                   type="text" 
                                                   value="{{ old('first_name') }}">
                                        </div>
                                        @error('first_name')
                                            <p class="text-[11px] text-error mt-0.5">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="space-y-1">
                                        <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="regLastName">{{ app()->getLocale() === 'ar' ? 'اسم العائلة' : 'Last Name' }}</label>
                                        <div class="relative flex items-center bg-[#071321] border {{ $errors->has('last_name') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                            <span class="material-symbols-outlined text-outline absolute start-3 pointer-events-none text-[17px]">badge</span>
                                            <input class="w-full bg-transparent py-2.5 ps-9 pe-3 text-on-surface font-body-md text-xs placeholder:text-outline/60 focus:outline-none" 
                                                   id="regLastName" 
                                                   name="last_name" 
                                                   placeholder="{{ app()->getLocale() === 'ar' ? 'محمد' : 'Mohamed' }}" 
                                                   type="text" 
                                                   value="{{ old('last_name') }}">
                                        </div>
                                        @error('last_name')
                                            <p class="text-[11px] text-error mt-0.5">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="space-y-1">
                                    <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="regPhone">{{ __('auth.phone_label') }}</label>
                                    <div class="relative flex items-center bg-[#071321] border {{ $errors->has('phone') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                        <span class="material-symbols-outlined text-outline absolute start-3 pointer-events-none text-[17px]">call</span>
                                        <input class="w-full bg-transparent py-2.5 ps-9 pe-3 text-on-surface font-body-md text-xs placeholder:text-outline/60 focus:outline-none" 
                                               id="regPhone" 
                                               name="phone" 
                                               placeholder="{{ __('auth.phone_placeholder') }}" 
                                               type="tel" 
                                               value="{{ old('phone') }}">
                                    </div>
                                    @error('phone')
                                        <p class="text-[11px] text-error mt-0.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Email -->
                                <div class="space-y-1">
                                    <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="regEmail">{{ __('auth.email_label') }}</label>
                                    <div class="relative flex items-center bg-[#071321] border {{ $errors->has('email') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                        <span class="material-symbols-outlined text-outline absolute start-3 pointer-events-none text-[17px]">mail</span>
                                        <input class="w-full bg-transparent py-2.5 ps-9 pe-3 text-on-surface font-body-md text-xs placeholder:text-outline/60 focus:outline-none" 
                                               id="regEmail" 
                                               name="email" 
                                               placeholder="name@example.com" 
                                               required 
                                               type="email" 
                                               value="{{ old('email') }}">
                                    </div>
                                    @error('email')
                                        <p class="text-[11px] text-error mt-0.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Password -->
                                <div class="space-y-1">
                                    <label class="block font-label-md text-xs text-on-surface-variant font-medium" for="regPassword">{{ __('auth.password_label') }}</label>
                                    <div class="relative flex items-center bg-[#071321] border {{ $errors->has('password') ? 'border-error' : 'border-surface-container-highest/70' }} rounded-lg transition-all focus-within:border-primary-container focus-within:ring-2 focus-within:ring-primary-container/20">
                                        <span class="material-symbols-outlined text-outline absolute start-3 pointer-events-none text-[17px]">lock</span>
                                        <input class="w-full bg-transparent py-2.5 ps-9 pe-10 text-on-surface font-body-md text-xs placeholder:text-outline/60 focus:outline-none" 
                                               id="regPassword" 
                                               name="password" 
                                               placeholder="••••••••••••" 
                                               required 
                                               type="password">
                                        <button class="absolute end-3 text-outline hover:text-on-surface transition-colors p-1" onclick="togglePasswordVisibility('regPassword', this)" type="button">
                                            <span class="material-symbols-outlined text-[17px]">visibility</span>
                                        </button>
                                    </div>
                                    @error('password')
                                        <p class="text-[11px] text-error mt-0.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Advance to Step 2 or Submit Merchant -->
                                <button class="w-full py-2.5 px-6 rounded-lg bg-primary-container hover:bg-[#d97706] active:scale-[0.98] text-on-primary-container font-headline-sm text-xs font-semibold transition-all duration-200 flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(245,158,11,0.25)] mt-2 cursor-pointer" 
                                        id="regStep1Btn" 
                                        type="button">
                                    <span id="regStep1BtnText">{{ $initialRole === 'merchant' ? (app()->getLocale() === 'ar' ? 'تسجيل كتاجر والبدء' : 'Register as Merchant & Start') : (app()->getLocale() === 'ar' ? 'المتابعة' : 'Continue') }}</span>
                                    <span class="material-symbols-outlined text-[17px] {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}">arrow_forward</span>
                                </button>

                                <x-google-auth-button
                                    :href="route($lp.'auth.google.redirect', ['mode' => 'register', 'role' => $initialRole])"
                                    :label="__('auth.signup_with_google')"
                                    id="googleSignUpBtn"
                                    data-base-url="{{ route($lp.'auth.google.redirect') }}"
                                    class="!text-xs"
                                />
                            </div>

                            <!-- STEP 2: Communication Preferences (For Shoppers) -->
                            <div class="space-y-3 hidden transition-all duration-300" id="regStep2">
                                <div class="flex items-center justify-between pb-1.5 border-b border-surface-container-highest/40">
                                    <h3 class="font-headline-sm text-xs text-on-surface font-semibold">{{ app()->getLocale() === 'ar' ? 'قنوات التواصل والإشعارات' : 'Communication Channels' }}</h3>
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-[#071321] text-primary border border-surface-container-highest/60 font-semibold">
                                        {{ app()->getLocale() === 'ar' ? 'خطوة 2 من 2' : 'Step 2 of 2' }}
                                    </span>
                                </div>

                                <div class="space-y-2">
                                    <!-- In-App Notifications Option -->
                                    <label class="flex items-center justify-between p-2.5 rounded-lg bg-[#071321] border border-surface-container-highest/60 hover:border-primary-container/40 transition-all cursor-pointer select-none">
                                        <div class="pe-2">
                                            <span class="block text-xs font-semibold text-on-surface">{{ app()->getLocale() === 'ar' ? 'إشعارات التطبيق لحالة الطلب والاستلام' : 'In-App & Push Order Updates' }}</span>
                                            <span class="block text-[11px] text-on-surface-variant mt-0.5">{{ app()->getLocale() === 'ar' ? 'تنبيهات تأكيد وتجهيز الطلب ورمز الاستلام (OTP)' : 'Order confirmation, pickup codes & handover OTP alerts' }}</span>
                                        </div>
                                        <input type="checkbox" name="in_app_orders" value="1" checked class="w-4 h-4 rounded border-surface-container-highest bg-[#091522] accent-[#f59e0b] text-[#f59e0b] cursor-pointer">
                                    </label>

                                    <!-- Email Updates Option -->
                                    <label class="flex items-center justify-between p-2.5 rounded-lg bg-[#071321] border border-surface-container-highest/60 hover:border-primary-container/40 transition-all cursor-pointer select-none">
                                        <div class="pe-2">
                                            <span class="block text-xs font-semibold text-on-surface">{{ app()->getLocale() === 'ar' ? 'تنبيهات البريد الإلكتروني للطلبات والحساب' : 'Email Order & Account Updates' }}</span>
                                            <span class="block text-[11px] text-on-surface-variant mt-0.5">{{ app()->getLocale() === 'ar' ? 'ملخصات الطلبات وتنبيهات استعادة كلمة المرور' : 'Order summaries and password recovery notices' }}</span>
                                        </div>
                                        <input type="checkbox" name="email_updates" value="1" checked class="w-4 h-4 rounded border-surface-container-highest bg-[#091522] accent-[#f59e0b] text-[#f59e0b] cursor-pointer">
                                    </label>

                                    <!-- Street Deals Option -->
                                    <label class="flex items-center justify-between p-2.5 rounded-lg bg-[#071321] border border-surface-container-highest/60 hover:border-primary-container/40 transition-all cursor-pointer select-none">
                                        <div class="pe-2">
                                            <span class="block text-xs font-semibold text-on-surface">{{ app()->getLocale() === 'ar' ? 'عروض وتخفيضات محلات الشارع التجاري' : 'Exclusive Street Deals & Drops' }}</span>
                                            <span class="block text-[11px] text-on-surface-variant mt-0.5">{{ app()->getLocale() === 'ar' ? 'أقوى تصفيات محلات شارع عبد العزيز والبستان' : 'Deals & clearance drops from local shops' }}</span>
                                        </div>
                                        <input type="checkbox" name="in_app_deals" value="1" class="w-4 h-4 rounded border-surface-container-highest bg-[#091522] accent-[#f59e0b] text-[#f59e0b] cursor-pointer">
                                    </label>
                                </div>

                                <div class="flex items-center gap-2 pt-1">
                                    <button type="button" 
                                            id="regStep2BackBtn" 
                                            class="px-3 py-2 rounded-lg bg-[#071321] border border-surface-container-highest/70 text-on-surface-variant hover:text-on-surface font-label-md text-xs font-medium transition-colors cursor-pointer active:scale-95">
                                        {{ app()->getLocale() === 'ar' ? 'رجوع' : 'Back' }}
                                    </button>
                                    <button type="submit" 
                                            id="regSubmitBtn" 
                                            class="flex-1 py-2 px-4 rounded-lg bg-primary-container hover:bg-[#d97706] active:scale-[0.98] text-on-primary-container font-headline-sm text-xs font-semibold transition-all flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(245,158,11,0.25)] cursor-pointer">
                                        <span>{{ __('auth.register_button') }}</span>
                                        <span class="material-symbols-outlined text-[16px] {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}">arrow_forward</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Toggle to Sign In Link -->
                        <div class="mt-3.5 text-center">
                            <span class="font-body-md text-xs text-on-surface-variant">{{ __('auth.already_have_account') }} </span>
                            <button class="font-label-md text-xs font-semibold text-primary hover:text-primary-fixed-dim hover:underline transition-all cursor-pointer" onclick="toggleMode('signin')" type="button">
                                {{ __('auth.sign_in_link') }}
                            </button>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </main>

    <script>
        let currentMode = '{{ $isRegisterMode ? "register" : "signin" }}';
        let isAnimating = false;

        function toggleMode(targetMode) {
            if (isAnimating || currentMode === targetMode) return;
            isAnimating = true;

            const card = document.getElementById('authCard');
            const signInFormPanel = document.getElementById('signInFormPanel');
            const leftBrandPanel = document.getElementById('leftBrandPanel');
            const rightBrandPanel = document.getElementById('rightBrandPanel');
            const registerFormPanel = document.getElementById('registerFormPanel');

            const mobileTabSignin = document.getElementById('mobileTabSignin');
            const mobileTabRegister = document.getElementById('mobileTabRegister');

            // Update mobile segmented tab UI if visible
            if (mobileTabSignin && mobileTabRegister) {
                if (targetMode === 'register') {
                    mobileTabRegister.className = "flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center bg-primary-container text-[#051424] shadow-sm";
                    mobileTabSignin.className = "flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center text-on-surface-variant hover:text-on-surface";
                } else {
                    mobileTabSignin.className = "flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center bg-primary-container text-[#051424] shadow-sm";
                    mobileTabRegister.className = "flex-1 py-2 px-3 rounded-lg text-xs font-semibold transition-all text-center text-on-surface-variant hover:text-on-surface";
                }
            }

            if (targetMode === 'register') {
                // Fade & slide out current active items smoothly
                signInFormPanel.classList.add('opacity-0', '-translate-x-6');
                rightBrandPanel.classList.add('opacity-0', 'translate-x-6');

                // Animate diagonal bisecting beam via CSS class & CSS variable
                card.classList.remove('mode-signin');
                card.classList.add('mode-register', 'active');

                setTimeout(() => {
                    signInFormPanel.classList.add('hidden', 'pointer-events-none');
                    rightBrandPanel.classList.add('hidden', 'pointer-events-none');
                    rightBrandPanel.classList.remove('flex');

                    leftBrandPanel.classList.remove('hidden', 'pointer-events-none');
                    leftBrandPanel.classList.add('flex', 'opacity-0', '-translate-x-6');

                    registerFormPanel.classList.remove('hidden', 'pointer-events-none');
                    registerFormPanel.classList.add('flex', 'opacity-0', 'translate-x-6');

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            leftBrandPanel.classList.remove('opacity-0', '-translate-x-6');
                            registerFormPanel.classList.remove('opacity-0', 'translate-x-6');
                        });
                    });

                    currentMode = 'register';
                    setTimeout(() => { isAnimating = false; }, 380);
                }, 220);

            } else {
                // Transition: Register -> Sign In
                leftBrandPanel.classList.add('opacity-0', '-translate-x-6');
                registerFormPanel.classList.add('opacity-0', 'translate-x-6');

                card.classList.remove('mode-register', 'active');
                card.classList.add('mode-signin');

                setTimeout(() => {
                    leftBrandPanel.classList.add('hidden', 'pointer-events-none');
                    leftBrandPanel.classList.remove('flex');

                    registerFormPanel.classList.add('hidden', 'pointer-events-none');
                    registerFormPanel.classList.remove('flex');

                    signInFormPanel.classList.remove('hidden', 'pointer-events-none');
                    signInFormPanel.classList.add('opacity-0', '-translate-x-6');

                    rightBrandPanel.classList.remove('hidden', 'pointer-events-none');
                    rightBrandPanel.classList.add('flex', 'opacity-0', 'translate-x-6');

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            signInFormPanel.classList.remove('opacity-0', '-translate-x-6');
                            rightBrandPanel.classList.remove('opacity-0', 'translate-x-6');
                        });
                    });

                    currentMode = 'signin';
                    setTimeout(() => { isAnimating = false; }, 380);
                }, 220);
            }
        }

        function setRole(role) {
            const custBtn = document.getElementById('reg-portal-btn-customer');
            const merchBtn = document.getElementById('reg-portal-btn-merchant');
            const sideText = document.getElementById('regSideText');
            const roleInput = document.getElementById('reg_role_input');
            const isMerchantInput = document.getElementById('reg_is_merchant_input');
            const step1BtnSpan = document.getElementById('regStep1BtnText');
            const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';

            if (role === 'customer') {
                if (custBtn) {
                    custBtn.className = "flex-1 py-2 px-3 rounded-lg font-label-md text-xs font-bold transition-all flex items-center justify-center gap-2 bg-primary-container text-[#051424] shadow-sm select-none cursor-pointer";
                    const icon = custBtn.querySelector('.material-symbols-outlined');
                    if (icon) icon.className = "material-symbols-outlined text-[17px] text-[#051424]";
                }
                if (merchBtn) {
                    merchBtn.className = "reg-portal-btn-merchant flex-1 py-2 px-3 rounded-lg font-label-md text-xs font-medium transition-all flex items-center justify-center gap-2 text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low select-none cursor-pointer";
                    const icon = merchBtn.querySelector('.material-symbols-outlined');
                    if (icon) icon.className = "material-symbols-outlined text-[17px] text-outline";
                }
                if (roleInput) roleInput.value = 'customer';
                if (isMerchantInput) isMerchantInput.value = '0';
                if (sideText) sideText.textContent = isAr ? 'سجّل لمتابعة شحناتك، قائمة الرغبات ورصيد محفظتك' : 'Sign in to track orders, saved items and wallet balance';
                if (step1BtnSpan) step1BtnSpan.textContent = isAr ? 'المتابعة' : 'Continue';
            } else {
                if (merchBtn) {
                    merchBtn.className = "reg-portal-btn-merchant flex-1 py-2 px-3 rounded-lg font-label-md text-xs font-bold transition-all flex items-center justify-center gap-2 bg-primary-container text-[#051424] shadow-sm select-none cursor-pointer";
                    const icon = merchBtn.querySelector('.material-symbols-outlined');
                    if (icon) icon.className = "material-symbols-outlined text-[17px] text-[#051424]";
                }
                if (custBtn) {
                    custBtn.className = "flex-1 py-2 px-3 rounded-lg font-label-md text-xs font-medium transition-all flex items-center justify-center gap-2 text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low select-none cursor-pointer";
                    const icon = custBtn.querySelector('.material-symbols-outlined');
                    if (icon) icon.className = "material-symbols-outlined text-[17px] text-outline";
                }
                if (roleInput) roleInput.value = 'merchant';
                if (isMerchantInput) isMerchantInput.value = '1';
                if (sideText) sideText.textContent = isAr ? 'سجّل للوصول إلى لوحة تحكم المتجر، المنتجات والمبيعات' : 'Sign in to manage your store, inventory, orders and sales';
                if (step1BtnSpan) step1BtnSpan.textContent = isAr ? 'تسجيل كتاجر والبدء' : 'Register as Merchant & Start';
            }

            const googleSignUpBtn = document.getElementById('googleSignUpBtn');
            if (googleSignUpBtn && googleSignUpBtn.dataset.baseUrl) {
                googleSignUpBtn.href = `${googleSignUpBtn.dataset.baseUrl}?mode=register&role=${role}`;
            }
        }

        function fillCredentials(email, pass) {
            const emailInput = document.getElementById('signinIdentifier');
            const passInput = document.getElementById('signinPassword');
            if (emailInput && passInput) {
                emailInput.value = email;
                passInput.value = pass;
                emailInput.classList.add('ring-2', 'ring-primary-container');
                setTimeout(() => emailInput.classList.remove('ring-2', 'ring-primary-container'), 600);
            }
        }
        window.fillDemo = fillCredentials;

        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('span');
            if (input) {
                if (input.type === 'password') {
                    input.type = 'text';
                    if (icon) icon.textContent = 'visibility_off';
                } else {
                    input.type = 'password';
                    if (icon) icon.textContent = 'visibility';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            // Synchronize password confirmation automatically
            const regPass = document.getElementById('regPassword');
            const regPassConf = document.getElementById('regPasswordConfirmation');
            if (regPass && regPassConf) {
                regPassConf.value = regPass.value;
                regPass.addEventListener('input', () => {
                    regPassConf.value = regPass.value;
                });
            }

            // Step navigation for registration
            const regStep1 = document.getElementById('regStep1');
            const regStep2 = document.getElementById('regStep2');
            const regStep1Btn = document.getElementById('regStep1Btn');
            const regStep2BackBtn = document.getElementById('regStep2BackBtn');
            const regForm = document.getElementById('registerForm');

            function showStep(stepNum) {
                if (stepNum === 2) {
                    if (regStep1) regStep1.classList.add('hidden');
                    if (regStep2) regStep2.classList.remove('hidden');
                } else {
                    if (regStep2) regStep2.classList.add('hidden');
                    if (regStep1) regStep1.classList.remove('hidden');
                }
            }

            if (regStep1Btn) {
                regStep1Btn.addEventListener('click', () => {
                    const roleInput = document.getElementById('reg_role_input');
                    const nameInput = document.getElementById('regFirstName');
                    const emailInput = document.getElementById('regEmail');
                    const passInput = document.getElementById('regPassword');

                    if (nameInput && !nameInput.checkValidity()) {
                        nameInput.reportValidity();
                        return;
                    }
                    if (emailInput && !emailInput.checkValidity()) {
                        emailInput.reportValidity();
                        return;
                    }
                    if (passInput && !passInput.checkValidity()) {
                        passInput.reportValidity();
                        return;
                    }

                    if (roleInput && roleInput.value === 'merchant') {
                        if (window.ShaabyatiLoader) window.ShaabyatiLoader.show();
                        regForm.submit();
                    } else {
                        showStep(2);
                    }
                });
            }

            if (regStep2BackBtn) {
                regStep2BackBtn.addEventListener('click', () => {
                    showStep(1);
                });
            }

            // Loader trigger on form submit and OAuth redirects
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', () => {
                    if (window.ShaabyatiLoader) window.ShaabyatiLoader.show();
                });
            });

            document.querySelectorAll('#googleSignInBtn, #googleSignUpBtn').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.ShaabyatiLoader) window.ShaabyatiLoader.show();
                });
            });
        });
    </script>
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
</body>
</html>
