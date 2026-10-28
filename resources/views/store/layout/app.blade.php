<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NileMart — Enterprise Marketplace & Shopping Hub')</title>

    <!-- Google Fonts: Plus Jakarta Sans & Cairo & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    <!-- Storefront Core Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">

    @if (app()->getLocale() === 'ar' && file_exists(public_path('css/rtl.css')))
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <!-- Tailwind Play CDN & Custom Extended Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/store-tailwind.js') }}"></script>

    @stack('styles')
</head>

<body class="bg-background font-body-md text-on-surface antialiased flex flex-col min-h-screen">
    <!-- Header Navigation -->
    @include('store.layout.header')

    <!-- Main Content Slot -->
    <main class="w-full pt-28 bg-surface flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    @include('store.layout.footer')

    <!-- Core Scripts -->
    <script src="{{ asset('js/store.js') }}"></script>
    @stack('scripts')
</body>

</html>
