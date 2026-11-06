<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('dashboard.site_title'))</title>

    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">

    <!-- Google Fonts: Cairo for Arabic & Plus Jakarta Sans for Latin -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Public Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
    <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    @stack('styles')
</head>
<body dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">
    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    @if(auth()->check())
    <!-- Navigation Bar for Authenticated Users -->
    <nav class="navbar">
        <div class="container navbar-inner">
            <a href="{{ route('dashboard') }}" class="brand-badge" style="gap: 0.75rem;">
                <x-brand-logo size="36" variant="mark" />
                <div>
                    <span class="brand-title">{{ __('dashboard.brand_title') }}</span>
                    <span class="brand-subtitle">{{ __('dashboard.brand_subtitle') }}</span>
                </div>
            </a>

            <div style="display: flex; align-items: center; gap: 1.25rem;">
                <!-- Language Switcher -->
                <div style="display: flex; align-items: center; gap: 0.5rem; background: rgba(15, 23, 42, 0.7); padding: 0.35rem 0.65rem; border-radius: 0.5rem; border: 1px solid var(--border-subtle); font-size: 0.8125rem;">
                    @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                        <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                           style="color: {{ app()->getLocale() === $localeCode ? 'var(--brand-gold)' : 'var(--text-muted)' }}; font-weight: {{ app()->getLocale() === $localeCode ? '700' : '400' }}; text-decoration: none;">
                           {{ $localeCode === 'ar' ? 'العربية' : 'English' }}
                        </a>
                        @if(!$loop->last)
                            <span style="color: var(--text-dim);">|</span>
                        @endif
                    @endforeach
                </div>

                @if(auth()->user()->hasRole(['admin', 'super_admin']))
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary" style="font-size: 0.8125rem; padding: 0.4rem 0.85rem; background: var(--brand-gold); color: #020617; border-radius: 0.5rem; font-weight: 600; text-decoration: none;">
                        {{ __('dashboard.admin_dashboard_link') }}
                    </a>
                @endif

                <div style="text-align: {{ LaravelLocalization::getCurrentLocaleDirection() === 'rtl' ? 'right' : 'left' }};">
                    <div style="font-size: 0.875rem; font-weight: 700; color: #ffffff;">{{ auth()->user()->name }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-dim);">{{ auth()->user()->email ?? auth()->user()->phone }}</div>
                </div>

                <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="submit" id="logout-button" class="btn btn-danger-outline" data-no-disable="true">
                        {{ __('dashboard.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </nav>
    @endif

    <!-- Main Content -->
    @yield('content')

    <!-- Public Scripts -->
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
