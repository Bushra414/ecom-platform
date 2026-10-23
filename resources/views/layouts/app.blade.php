<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'أسواق مصر — منصة التجارة والمحلات') | Shopping Streets</title>

    <!-- Google Fonts: Cairo for Arabic & Plus Jakarta Sans for Latin -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Public Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    @stack('styles')
</head>
<body>
    @if(auth()->check())
    <!-- Navigation Bar for Authenticated Users -->
    <nav class="navbar">
        <div class="container navbar-inner">
            <a href="{{ route('dashboard') }}" class="brand-badge">
                <div class="brand-icon">ع</div>
                <div>
                    <span class="brand-title">أسواق مصر</span>
                    <span class="brand-subtitle">شارع عبد العزيز، القاهرة</span>
                </div>
            </a>

            <div style="display: flex; align-items: center; gap: 1.25rem;">
                <div style="text-align: {{ app()->getLocale() === 'en' ? 'left' : 'right' }};">
                    <div style="font-size: 0.875rem; font-weight: 700; color: #ffffff;">{{ auth()->user()->name }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-dim);">{{ auth()->user()->email ?? auth()->user()->phone }}</div>
                </div>

                <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="submit" id="logout-button" class="btn btn-danger-outline" data-no-disable="true">
                        تسجيل الخروج
                    </button>
                </form>
            </div>
        </div>
    </nav>
    @endif

    <!-- Main Content -->
    @yield('content')

    <!-- Public Scripts -->
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
