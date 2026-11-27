<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Shaabyati Brand Icons & Manifest -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#0E1B2E">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <title>@yield('title', 'Shaabyati — Enterprise Marketplace & Shopping Hub')</title>

    <!-- Fonts: Plus Jakarta Sans & Cairo & Material Symbols (Local/Offline) -->
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">

    <!-- Storefront Core Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">

    @if (app()->getLocale() === 'ar' && file_exists(public_path('css/rtl.css')))
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <!-- Tailwind Standalone (Local/Offline) & Custom Extended Config -->
    <script src="{{ asset('js/vendor/tailwindcss.js') }}"></script>
    <script src="{{ asset('js/store-tailwind.js') }}"></script>

    @stack('styles')
</head>

<body class="bg-background font-body-md text-on-surface antialiased flex flex-col min-h-screen">
    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    <!-- Header Navigation -->
    @include('store.layout.header')

    <!-- Main Content Slot -->
    <main class="w-full pt-[152px] md:pt-28 bg-surface flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    @include('store.layout.footer')

    <!-- Core Scripts -->
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
    <script src="{{ asset('js/store.js') }}"></script>
    @stack('scripts')
</body>

</html>
