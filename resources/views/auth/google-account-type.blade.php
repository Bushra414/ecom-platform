<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full bg-[#051424] text-[#E2EAF4]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('auth.verify_account_type_meta_title') }}</title>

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
</head>
<body class="min-h-full flex flex-col justify-between antialiased bg-[#051424] text-[#E2EAF4] selection:bg-[#FEA619] selection:text-[#051424]">
    @php
        $currentLocale = app()->getLocale();
        $targetLang = $currentLocale === 'ar' ? 'en' : 'ar';
        $targetLabel = $currentLocale === 'ar' ? 'English' : 'العربية';
        $lp = $currentLocale === 'ar' ? 'ar.' : '';
        $selectedRole = old('account_type', $suggestedRole ?? 'customer');
    @endphp

    <!-- Top Minimal Navigation -->
    <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
        <a href="{{ route($lp.'store.index') }}" class="flex items-center gap-2.5 transition-opacity hover:opacity-90">
            <x-brand-logo size="32" variant="mark" />
            <span class="font-bold text-base sm:text-lg tracking-tight text-white leading-tight">
                شعبياتي <span class="text-[#FEA619] font-bold">Shaabyati</span>
            </span>
        </a>

        <!-- Language Switcher -->
        <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
           class="text-xs text-[#E2EAF4] hover:text-white flex items-center gap-1.5 transition-colors px-3 py-1.5 rounded-lg border border-[#1A304E] bg-[#0B1B30] hover:bg-[#10243E]">
            <span class="material-symbols-outlined text-sm text-[#FEA619]">language</span>
            <span class="font-semibold">{{ $targetLabel }}</span>
        </a>
    </header>

    <!-- Main Container -->
    <main class="flex-1 flex items-center justify-center px-4 py-8 sm:py-12">
        <div class="w-full max-w-2xl bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-8 shadow-2xl space-y-6">

            <!-- Verified Google Identity Badge -->
            <div class="p-3.5 rounded-xl bg-[#0B1B30] border border-[#1A304E] flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    @if(!empty($pending['avatar']))
                        <img src="{{ $pending['avatar'] }}" alt="{{ $pending['name'] }}" class="w-10 h-10 rounded-full border border-[#1A304E] object-cover">
                    @else
                        <div class="w-10 h-10 rounded-full bg-[#10243E] border border-[#1A304E] flex items-center justify-center text-sm font-bold text-[#FEA619]">
                            {{ mb_substr($pending['name'] ?: $pending['email'], 0, 1) }}
                        </div>
                    @endif
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-white">{{ $pending['name'] ?: 'Google User' }}</span>
                            <span class="material-symbols-outlined text-xs text-emerald-400" title="{{ __('auth.verified_google_identity') }}">verified</span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-latin">{{ $pending['email'] }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-1 text-[11px] text-slate-300 font-medium px-2.5 py-1 rounded-md bg-[#051424] border border-[#1A304E]">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>{{ __('auth.verified_google_identity') }}</span>
                </div>
            </div>

            <!-- Header Titles -->
            <div class="space-y-1.5 text-center sm:text-start">
                <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                    {{ __('auth.verify_account_type_heading') }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    {{ __('auth.verify_account_type_subheading') }}
                </p>
            </div>

            <!-- Error Alerts -->
            @if($errors->any())
                <div class="bg-rose-950/80 border border-rose-500/40 text-rose-200 px-4 py-3 rounded-xl text-xs space-y-1">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Account Type Form -->
            <form action="{{ route($lp.'auth.google.complete') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Bento Selection Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <!-- Customer / Shopper Card -->
                    <label class="relative flex flex-col justify-between p-4 sm:p-5 rounded-xl border border-[#1A304E] bg-[#0B1B30] hover:border-[#FEA619]/60 cursor-pointer transition-all has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#10243E] shadow-sm select-none">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-xl">shopping_bag</span>
                                </div>
                                <input type="radio" name="account_type" value="customer" {{ $selectedRole === 'customer' ? 'checked' : '' }} class="accent-[#FEA619] w-4 h-4">
                            </div>

                            <div>
                                <span class="text-[10px] px-2 py-0.5 rounded bg-[#081628] text-slate-300 border border-[#1A304E] font-medium block w-fit mb-1.5">
                                    {{ __('auth.role_customer_badge') }}
                                </span>
                                <h3 class="text-sm font-bold text-white">{{ __('auth.role_customer_title') }}</h3>
                                <p class="text-[11px] text-slate-400 mt-1 leading-snug">
                                    {{ __('auth.role_customer_desc') }}
                                </p>
                            </div>

                            <ul class="space-y-1.5 pt-2 border-t border-[#1A304E] text-[11px] text-slate-300">
                                <li class="flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-xs text-emerald-400 mt-0.5 flex-shrink-0">check</span>
                                    <span>{{ __('auth.role_customer_perk_1') }}</span>
                                </li>
                                <li class="flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-xs text-emerald-400 mt-0.5 flex-shrink-0">check</span>
                                    <span>{{ __('auth.role_customer_perk_2') }}</span>
                                </li>
                            </ul>
                        </div>
                    </label>

                    <!-- Merchant / Store Owner Card -->
                    <label class="relative flex flex-col justify-between p-4 sm:p-5 rounded-xl border border-[#1A304E] bg-[#0B1B30] hover:border-[#FEA619]/60 cursor-pointer transition-all has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#10243E] shadow-sm select-none">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619]">
                                    <span class="material-symbols-outlined text-xl">storefront</span>
                                </div>
                                <input type="radio" name="account_type" value="merchant" {{ $selectedRole === 'merchant' ? 'checked' : '' }} class="accent-[#FEA619] w-4 h-4">
                            </div>

                            <div>
                                <span class="text-[10px] px-2 py-0.5 rounded bg-[#081628] text-[#FEA619] border border-[#FEA619]/30 font-medium block w-fit mb-1.5">
                                    {{ __('auth.role_merchant_badge') }}
                                </span>
                                <h3 class="text-sm font-bold text-white">{{ __('auth.role_merchant_title') }}</h3>
                                <p class="text-[11px] text-slate-400 mt-1 leading-snug">
                                    {{ __('auth.role_merchant_desc') }}
                                </p>
                            </div>

                            <ul class="space-y-1.5 pt-2 border-t border-[#1A304E] text-[11px] text-slate-300">
                                <li class="flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-xs text-[#FEA619] mt-0.5 flex-shrink-0">check</span>
                                    <span>{{ __('auth.role_merchant_perk_1') }}</span>
                                </li>
                                <li class="flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-xs text-[#FEA619] mt-0.5 flex-shrink-0">check</span>
                                    <span>{{ __('auth.role_merchant_perk_2') }}</span>
                                </li>
                            </ul>
                        </div>
                    </label>

                </div>

                <!-- Action Buttons -->
                <div class="pt-3 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-[#1A304E]">
                    <a href="{{ route($lp.'auth.google.cancel') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1 order-2 sm:order-1">
                        <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                        <span>{{ __('auth.cancel_and_return_to_login') }}</span>
                    </a>

                    <button type="submit"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-xs sm:text-sm transition-all shadow-md flex items-center justify-center gap-2 order-1 sm:order-2">
                        <span>{{ __('auth.confirm_and_create_account') }}</span>
                        <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                    </button>
                </div>
            </form>

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center text-xs text-slate-500">
        <p>{{ __('منصة شعبياتي — سوق شوارع مصر التجارية') }}</p>
    </footer>
</body>
</html>
