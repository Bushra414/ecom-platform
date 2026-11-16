<!DOCTYPE html>
<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>{{ __('admin.brand_name') }} — {{ __('admin.brand_subtitle') }} | {{ __('Admin Console Login') }}</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
    <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            lime: '#E89725',
                            limeHover: '#d48518',
                            orange: '#E89725',
                            darkGreen: '#182a45',
                            bg: '#0E1B2E',
                            card: '#132238',
                            border: '#1e3557',
                            muted: '#8B9EB7',
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-brand-bg text-slate-100 min-h-screen flex items-center justify-center p-4 selection:bg-brand-lime selection:text-[#0E1B2E] font-sans">
    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    <div class="w-full max-w-md">
        <!-- Top bar language switcher -->
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-2">
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-brand-lime animate-pulse"></span>
                <span class="text-xs uppercase tracking-widest text-brand-muted font-bold">{{ __('Admin Gateway') }}</span>
            </div>
            <div>
                @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                       class="text-xs font-semibold px-2 py-1 rounded {{ app()->getLocale() === $localeCode ? 'text-brand-lime bg-brand-card border border-brand-border' : 'text-slate-400 hover:text-slate-200' }}">
                        {{ $localeCode === 'ar' ? 'العربية' : 'EN' }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Glassmorphism Admin Card -->
        <div class="bg-brand-card/90 backdrop-blur-xl border border-brand-border rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
            <!-- Subtle gradient orb -->
            <div class="absolute -top-16 -right-16 w-36 h-36 bg-brand-lime/10 rounded-full blur-2xl pointer-events-none"></div>

            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center mb-3">
                    <x-brand-logo size="56" variant="mark" />
                </div>
                <h1 class="text-2xl font-black text-white tracking-tight">{{ __('admin.brand_name') }}</h1>
                <p class="text-xs text-brand-muted mt-1">{{ __('Platform Operations & Core Administration') }}</p>
                <div class="mt-2 inline-block">
                    <span class="text-[10px] font-bold uppercase tracking-wider bg-rose-500/10 border border-rose-500/30 text-rose-400 px-2.5 py-0.5 rounded-full">
                        {{ __('Restricted Access') }}
                    </span>
                </div>
            </div>

            @if(session('status'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
                    {{ session('status') }}
                </div>
            @endif

            <x-auth-error-alert id="admin-error-alert" variant="admin" />

            @php
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
            @endphp

            <form method="POST" action="{{ route($lp.'admin.login.submit') }}" id="login-form" class="space-y-4">
                @csrf

                <div>
                    <label for="identifier" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        {{ __('Admin Identifier') }}
                    </label>
                    <input
                        type="text"
                        name="identifier"
                        id="identifier"
                        required
                        autofocus
                        value="{{ old('identifier') }}"
                        placeholder="admin@shoppingstreets.eg"
                        class="w-full bg-[#0a1424] border {{ $errors->has('identifier') ? 'border-rose-500/70' : 'border-brand-border' }} focus:border-brand-lime focus:ring-1 focus:ring-brand-lime rounded-xl px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 transition-colors"
                    >
                    @error('identifier')
                        <p class="text-xs text-rose-400 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        {{ __('Password') }}
                    </label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        required
                        placeholder="••••••••••••"
                        class="w-full bg-[#0a1424] border {{ $errors->has('password') ? 'border-rose-500/70' : 'border-brand-border' }} focus:border-brand-lime focus:ring-1 focus:ring-brand-lime rounded-xl px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 transition-colors"
                    >
                    @error('password')
                        <p class="text-xs text-rose-400 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-400 hover:text-slate-200">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} class="rounded bg-[#0a1424] border-brand-border text-brand-lime focus:ring-brand-lime">
                        <span>{{ __('auth.remember_me') }}</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full bg-brand-lime hover:bg-brand-limeHover text-[#0E1B2E] font-black text-sm py-3 px-4 rounded-xl transition-all shadow-lg shadow-brand-lime/10 hover:shadow-brand-lime/20 mt-2 flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>{{ __('Sign In to Operations Console') }}</span>
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-brand-border text-center">
                <p class="text-[11px] text-slate-500">
                    {{ __('Unpermitted access attempts are strictly monitored and logged.') }}
                </p>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
</body>
</html>
