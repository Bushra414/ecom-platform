<!DOCTYPE html>
<html class="dark" lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>{{ __('admin.brand_name') }} — {{ __('admin.brand_subtitle') }} | {{ __('Admin Console Login') }}</title>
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
                            lime: '#C2E88F',
                            limeHover: '#b2de7a',
                            darkGreen: '#1a2916',
                            bg: '#111512',
                            card: '#181e19',
                            border: '#242d25',
                            muted: '#7a8c7e',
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
<body class="bg-brand-bg text-slate-100 min-h-screen flex items-center justify-center p-4 selection:bg-brand-lime selection:text-brand-bg font-sans">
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
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-brand-lime/10 border border-brand-lime/30 text-brand-lime mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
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

            @php
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
            @endphp

            <form method="POST" action="{{ route($lp.'admin.login.submit') }}" class="space-y-4">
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
                        class="w-full bg-[#111512] border border-brand-border focus:border-brand-lime focus:ring-1 focus:ring-brand-lime rounded-xl px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 transition-colors"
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
                        class="w-full bg-[#111512] border border-brand-border focus:border-brand-lime focus:ring-1 focus:ring-brand-lime rounded-xl px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 transition-colors"
                    >
                    @error('password')
                        <p class="text-xs text-rose-400 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-400 hover:text-slate-200">
                        <input type="checkbox" name="remember" class="rounded bg-[#111512] border-brand-border text-brand-lime focus:ring-brand-lime">
                        <span>{{ __('auth.remember_me') }}</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full bg-brand-lime hover:bg-brand-limeHover text-[#111512] font-black text-sm py-3 px-4 rounded-xl transition-all shadow-lg shadow-brand-lime/10 hover:shadow-brand-lime/20 mt-2 flex items-center justify-center gap-2"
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
</body>
</html>
