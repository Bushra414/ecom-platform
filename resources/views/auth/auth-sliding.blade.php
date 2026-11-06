<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ LaravelLocalization::getCurrentLocaleDirection() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <title>{{ $openRegister ?? false ? __('auth.register_meta_title') : __('auth.meta_title') }}</title>

    <!-- Google Fonts: Cairo (Arabic) & Poppins (Latin) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    @if (LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <style>
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-accent: #E89725;
            --accent-hover: #d98516;
            --bg-dark: #0E1B2E;
            --card-dark: #132238;
            --input-bg: #0a1424;
            --border-color: #1e3557;
            --text-muted: #8B9EB7;
            --text-secondary: #cbd5e1;
            --danger: #ef4444;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html,
        body {
            height: 100%;
            overflow: hidden;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: var(--bg-dark);
            color: #fff;
            padding: 0.75rem 1rem;
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Comprehensive RTL Typography and Natural Flow */
        [dir="rtl"],
        [dir="rtl"] body,
        [dir="rtl"] input,
        [dir="rtl"] button,
        [dir="rtl"] label,
        [dir="rtl"] h1,
        [dir="rtl"] h2,
        [dir="rtl"] h3,
        [dir="rtl"] p,
        [dir="rtl"] span,
        [dir="rtl"] a {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, sans-serif !important;
            letter-spacing: normal !important;
        }

        /* Top Bar: Back Link & Language Switcher */
        .auth-top-bar {
            width: 100%;
            max-width: 860px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            z-index: 10;
        }

        .auth-top-link {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.35rem 0.875rem;
            background: var(--card-dark);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            color: var(--text-muted);
            font-size: 0.75rem;
            text-decoration: none;
            transition: color 150ms var(--ease-out), border-color 150ms var(--ease-out);
        }

        .auth-top-link:hover {
            color: #fff;
            border-color: var(--primary-accent);
        }

        [dir="rtl"] .auth-top-link svg {
            transform: rotate(180deg);
        }

        .lang-switcher-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            background: var(--card-dark);
            border: 1px solid var(--border-color);
            padding: 0.2rem 0.35rem;
            border-radius: 0.5rem;
        }

        .lang-switcher-link {
            padding: 0.25rem 0.65rem;
            border-radius: 0.375rem;
            font-size: 0.72rem;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: color 150ms var(--ease-out), background-color 150ms var(--ease-out);
        }

        .lang-switcher-link:hover {
            color: #fff;
        }

        .lang-switcher-link.is-active {
            color: #0E1B2E;
            background: var(--primary-accent);
            font-weight: 700;
        }

        /* Main Sliding Container (Compact 500px height - No scroll) */
        .container {
            position: relative;
            width: 860px;
            max-width: 100%;
            height: 500px;
            background: var(--card-dark);
            border: 1px solid var(--border-color);
            box-shadow: 0 16px 36px -10px rgba(0, 0, 0, 0.6);
            border-radius: 1.25rem;
            overflow: hidden;
        }

        /* Curved Shapes Wrapper for Sliding Transition */
        .curved-shapes-wrapper {
            position: absolute;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
        }

        [dir="rtl"] .curved-shapes-wrapper {
            transform: scaleX(-1);
            transform-origin: center center;
        }

        /* Sliding Background Layer 1 */
        .container .curved-shape {
            position: absolute;
            right: 0;
            top: -20px;
            height: 680px;
            width: 900px;
            background: linear-gradient(135deg, #0a1424 0%, #102138 60%, #193358 100%);
            border-left: 1px solid var(--border-color);
            transform: rotate(10deg) skewY(40deg);
            transform-origin: bottom right;
            transition: transform 0.65s var(--ease-out);
            pointer-events: none;
        }

        .container.active .curved-shape {
            transform: rotate(0deg) skewY(0deg);
        }

        /* Sliding Background Layer 2 */
        .container .curved-shape2 {
            position: absolute;
            left: 260px;
            top: 100%;
            height: 700px;
            width: 900px;
            background: var(--card-dark);
            border-top: 1px solid var(--primary-accent);
            transform: rotate(0deg) skewY(0deg);
            transform-origin: bottom left;
            transition: transform 0.65s var(--ease-out);
            pointer-events: none;
        }

        .container.active .curved-shape2 {
            transform: rotate(-11deg) skewY(-41deg);
        }

        /* Form Boxes */
        .container .form-box {
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            display: flex;
            justify-content: center;
            flex-direction: column;
            z-index: 2;
            overflow: hidden;
        }

        /* LTR Login Form Position */
        .form-box.Login {
            left: 0;
            padding: 1.5rem 2.25rem;
        }

        .form-box.Login .animation {
            transform: translateX(0%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 1;
        }

        .container.active .form-box.Login .animation {
            transform: translateX(-120%);
            opacity: 0;
            pointer-events: none;
        }

        /* LTR Register Form Position */
        .form-box.Register {
            right: 0;
            padding: 1.25rem 2.25rem;
        }

        .form-box.Register .animation {
            transform: translateX(120%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 0;
            pointer-events: none;
        }

        .container.active .form-box.Register .animation {
            transform: translateX(0%);
            opacity: 1;
            pointer-events: auto;
        }

        /* ========================================= */
        /* OPTIMIZED RTL Form & Slide Transformations */
        /* ========================================= */
        [dir="rtl"] .form-box.Login {
            left: auto;
            right: 0;
            direction: rtl;
            text-align: right;
            padding: 1.5rem 2.25rem;
        }

        [dir="rtl"] .form-box.Login .animation {
            transform: translateX(0%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 1;
        }

        [dir="rtl"] .container.active .form-box.Login .animation {
            transform: translateX(120%);
            opacity: 0;
            pointer-events: none;
        }

        [dir="rtl"] .form-box.Register {
            right: auto;
            left: 0;
            direction: rtl;
            text-align: right;
            padding: 1.25rem 2.25rem;
        }

        [dir="rtl"] .form-box.Register .animation {
            transform: translateX(-120%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 0;
            pointer-events: none;
        }

        [dir="rtl"] .container.active .form-box.Register .animation {
            transform: translateX(0%);
            opacity: 1;
            pointer-events: auto;
        }

        /* Clean Minimal Form Header */
        .form-header {
            margin-bottom: 0.875rem;
        }

        .form-header h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.3;
        }

        /* Enclosed Compact Input Fields */
        .compact-field {
            margin-bottom: 0.625rem;
        }

        .compact-field label {
            display: block;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        [dir="rtl"] .compact-field label {
            text-align: right;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input {
            width: 100%;
            height: 38px;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 0 0.75rem;
            padding-inline-start: 2.125rem;
            font-size: 0.78rem;
            color: #fff;
            outline: none;
            transition: border-color 150ms var(--ease-out), box-shadow 150ms var(--ease-out);
        }

        .input-wrap input:focus {
            border-color: var(--primary-accent);
            box-shadow: 0 0 0 1px var(--primary-accent);
        }

        .input-wrap svg {
            position: absolute;
            inset-inline-start: 0.65rem;
            width: 15px;
            height: 15px;
            color: var(--text-muted);
            pointer-events: none;
        }

        /* Explicit RTL Input Alignment & Icon Placement */
        [dir="rtl"] .input-wrap input {
            text-align: right;
            padding-right: 2.125rem;
            padding-left: 0.75rem;
            direction: rtl;
            unicode-bidi: plaintext;
        }

        [dir="rtl"] .input-wrap svg {
            left: auto;
            right: 0.65rem;
        }

        .field-error-msg {
            font-size: 0.6875rem;
            color: var(--danger);
            margin-top: 0.2rem;
        }

        [dir="rtl"] .field-error-msg {
            text-align: right;
        }

        /* 2-Column Compact Row for Register */
        .compact-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            margin-bottom: 0.625rem;
        }

        .compact-grid-2 .compact-field {
            margin-bottom: 0;
        }

        /* Remember Me Row */
        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 0.5rem 0 0.875rem;
            font-size: 0.72rem;
            color: var(--text-muted);
        }

        .remember-row label {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            cursor: pointer;
            color: var(--text-secondary);
        }

        .remember-row input {
            accent-color: var(--primary-accent);
            width: 14px;
            height: 14px;
            cursor: pointer;
        }

        [dir="rtl"] .remember-row {
            direction: rtl;
        }

        /* Action Buttons */
        .btn-action {
            width: 100%;
            height: 38px;
            background: var(--primary-accent);
            color: #0E1B2E;
            font-size: 0.8125rem;
            font-weight: 700;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            transition: background-color 150ms var(--ease-out);
        }

        .btn-action:hover {
            background: var(--accent-hover);
        }

        .step-arrow-icon {
            transition: transform 150ms var(--ease-out);
        }

        [dir="rtl"] .step-arrow-icon {
            transform: rotate(180deg);
        }

        /* Switch Link */
        .switch-link {
            font-size: 0.72rem;
            text-align: center;
            margin-top: 0.625rem;
            color: var(--text-muted);
        }

        .switch-link a {
            color: var(--primary-accent);
            font-weight: 600;
            text-decoration: none;
            margin-inline-start: 0.25rem;
            cursor: pointer;
        }

        .switch-link a:hover {
            text-decoration: underline;
        }

        [dir="rtl"] .switch-link {
            direction: rtl;
        }

        /* Demo helper credentials */
        .demo-bar {
            margin-top: 0.75rem;
            padding-top: 0.625rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: center;
            gap: 0.375rem;
            flex-wrap: wrap;
        }

        .demo-pill-btn {
            font-size: 0.65rem;
            font-family: monospace;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            cursor: pointer;
            transition: color 150ms var(--ease-out), border-color 150ms var(--ease-out);
        }

        .demo-pill-btn:hover {
            color: var(--primary-accent);
            border-color: var(--primary-accent);
        }

        /* Register Portal Selector (Customer / Merchant) */
        .portal-toggle {
            display: flex;
            gap: 0.25rem;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 0.2rem;
            margin-bottom: 0.625rem;
        }

        .portal-pill {
            flex: 1;
            padding: 0.35rem 0.625rem;
            border-radius: 0.375rem;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.72rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            transition: color 150ms var(--ease-out), background-color 150ms var(--ease-out);
        }

        .portal-pill svg {
            width: 13px;
            height: 13px;
        }

        .portal-pill:hover {
            color: #fff;
        }

        .portal-pill.active {
            background: var(--primary-accent);
            color: #0E1B2E;
            font-weight: 700;
        }

        [dir="rtl"] .portal-toggle {
            direction: rtl;
        }

        /* Step Transitions inside Register Form */
        .reg-step {
            display: none;
            opacity: 0;
            transform: translateX(12px);
            transition: opacity 280ms var(--ease-out), transform 280ms var(--ease-out);
        }

        .reg-step.is-active {
            display: block;
            opacity: 1;
            transform: translateX(0);
        }

        [dir="rtl"] .reg-step {
            transform: translateX(-12px);
        }

        [dir="rtl"] .reg-step.is-active {
            transform: translateX(0);
        }

        /* Communication Channels Step 2 Options */
        .notif-option-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.625rem;
            padding: 0.625rem 0.75rem;
            border-radius: 0.5rem;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: border-color 150ms var(--ease-out);
        }

        [dir="rtl"] .notif-option-card {
            direction: rtl;
            text-align: right;
        }

        .notif-option-card:hover {
            border-color: rgba(232, 151, 37, 0.5);
        }

        .notif-option-card input {
            accent-color: var(--primary-accent);
            cursor: pointer;
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }

        .notif-text-primary {
            font-size: 0.72rem;
            font-weight: 600;
            color: #fff;
            display: block;
        }

        .notif-text-secondary {
            font-size: 0.65rem;
            color: var(--text-muted);
            display: block;
            margin-top: 1px;
        }

        /* Info Content Side Panels - Positioned on Outer Container Edge (5-10px margin) */
        .info-content {
            position: absolute;
            top: 0;
            height: 100%;
            width: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            z-index: 2;
            pointer-events: none;
            padding: 10px;
        }

        /* LTR Layout */
        .info-content.Login {
            right: 0;
            align-items: flex-end;
            text-align: right;
        }

        .info-content.Login .animation {
            transform: translateX(0);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 1;
        }

        .container.active .info-content.Login .animation {
            transform: translateX(120%);
            opacity: 0;
        }

        .info-content.Register {
            left: 0;
            align-items: flex-start;
            text-align: left;
        }

        .info-content.Register .animation {
            transform: translateX(-120%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 0;
        }

        .container.active .info-content.Register .animation {
            transform: translateX(0%);
            opacity: 1;
        }

        /* ================================================= */
        /* OPTIMIZED RTL Info Content on Outer Container Edge */
        /* ================================================= */
        [dir="rtl"] .info-content.Login {
            right: auto;
            left: 0;
            direction: rtl;
            align-items: flex-end;
            text-align: left;
            padding: 10px;
        }

        [dir="rtl"] .info-content.Login .animation {
            transform: translateX(0%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 1;
        }

        [dir="rtl"] .container.active .info-content.Login .animation {
            transform: translateX(-120%);
            opacity: 0;
        }

        [dir="rtl"] .info-content.Register {
            left: auto;
            right: 0;
            direction: rtl;
            align-items: flex-start;
            text-align: right;
            padding: 10px;
        }

        [dir="rtl"] .info-content.Register .animation {
            transform: translateX(120%);
            transition: transform 0.55s var(--ease-out), opacity 0.55s var(--ease-out);
            opacity: 0;
        }

        [dir="rtl"] .container.active .info-content.Register .animation {
            transform: translateX(0%);
            opacity: 1;
        }

        .info-content .logo-badge {
            width: auto;
            height: 48px;
            max-width: 120px;
            object-fit: contain;
            margin-bottom: 0.5rem;
            filter: drop-shadow(0 4px 12px rgba(0, 0, 0, 0.45));
        }

        .info-content p {
            font-size: 0.72rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
            line-height: 1.5;
            max-width: 240px;
        }

        /* Responsive Mobile Layout */
        @media (max-width: 768px) {

            html,
            body {
                height: auto;
                overflow-y: auto;
            }

            .container {
                height: auto;
                min-height: 460px;
            }

            .curved-shapes-wrapper,
            .info-content {
                display: none;
            }

            .container .form-box {
                position: static !important;
                width: 100% !important;
                padding: 1.5rem !important;
                transform: none !important;
                opacity: 1 !important;
            }

            .container:not(.active) .form-box.Register {
                display: none !important;
            }

            .container.active .form-box.Login {
                display: none !important;
            }

            .container.active .form-box.Register {
                display: flex !important;
            }

            .compact-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <x-shaabyati-loader variant="fullscreen" id="shaabyati-loader" />

    <!-- Top Navigation Bar: Back & Language Switcher -->
    <div class="auth-top-bar">
        <a href="{{ LaravelLocalization::localizeURL(route('store.index')) }}" class="auth-top-link">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"
                viewBox="0 0 24 24">
                <path d="M19 12H5M12 5l-7 7 7 7" />
            </svg>
            <span>{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Back to store' }}</span>
        </a>

        <div class="lang-switcher-pill">
            @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                    class="lang-switcher-link {{ app()->getLocale() === $localeCode ? 'is-active' : '' }}">
                    {{ $localeCode === 'ar' ? 'العربية' : 'English' }}
                </a>
            @endforeach
        </div>
    </div>

    @php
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

    <!-- Sliding Container -->
    <div class="container {{ $isRegisterMode ? 'active' : '' }}" id="auth-main-container">
        <!-- Mirrored cleanly in RTL via .curved-shapes-wrapper -->
        <div class="curved-shapes-wrapper">
            <div class="curved-shape"></div>
            <div class="curved-shape2"></div>
        </div>

        <!-- 1. LOGIN FORM BOX -->
        <div class="form-box Login">
            <div class="form-header animation">
                <h2>{{ __('auth.sign_in_heading') }}</h2>
            </div>

            @if (session('status'))
                <div style="font-size: 0.72rem; color: #34d399; margin-bottom: 0.5rem;">
                    {{ session('status') }}
                </div>
            @endif

            <form action="{{ LaravelLocalization::localizeURL(route('login')) }}" method="POST" id="login-form">
                @csrf
                <input type="hidden" name="portal" id="portal-hidden-input"
                    value="{{ request('portal', 'customer') }}">

                <!-- Identifier Input (Email or Phone) -->
                <div class="compact-field animation">
                    <label for="identifier">{{ __('auth.identifier_label') }}</label>
                    <div class="input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}"
                            required autofocus placeholder="{{ __('auth.identifier_placeholder') }}">
                    </div>
                    @error('identifier')
                        <div class="field-error-msg">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Password Input -->
                <div class="compact-field animation">
                    <label for="password">{{ __('auth.password_label') }}</label>
                    <div class="input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" name="password" id="password" required
                            autocomplete="current-password" placeholder="{{ __('auth.password_placeholder') }}">
                    </div>
                    @error('password')
                        <div class="field-error-msg">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Remember Me Checkbox -->
                <div class="remember-row animation">
                    <label for="remember">
                        <input type="checkbox" name="remember" id="remember"
                            {{ old('remember') ? 'checked' : '' }}>
                        <span>{{ __('auth.remember_me') }}</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <div class="animation">
                    <button class="btn-action" type="submit" data-processing-text="{{ __('auth.processing') }}">
                        <span>{{ __('auth.sign_in_button') }}</span>
                    </button>
                </div>

                <!-- Switch to Register Link -->
                <div class="switch-link animation">
                    <span>{{ __('auth.no_account') }}</span>
                    <a href="#" class="SignUpLink">{{ __('auth.register_heading') }}</a>
                </div>

                <!-- Demo helper credentials -->
                <div class="demo-bar animation">
                    <button type="button" class="demo-pill-btn"
                        onclick="fillDemo('customer@shoppingstreets.eg', 'Customer123!')">
                        customer@shoppingstreets.eg
                    </button>
                    <button type="button" class="demo-pill-btn"
                        onclick="fillDemo('merchant@shoppingstreets.eg', 'Merchant123!')">
                        merchant@shoppingstreets.eg
                    </button>
                </div>
            </form>
        </div>

        <!-- 2. LOGIN INFO CONTENT (Right side in LTR, Left in RTL) -->
        <div class="info-content Login">
            <x-brand-logo variant="badge" size="48" class="logo-badge animation" />
            <p class="animation">{{ __('auth.customer_subheading') }}</p>
        </div>

        <!-- 3. REGISTER FORM BOX -->
        <div class="form-box Register">
            <form action="{{ LaravelLocalization::localizeURL(route('register')) }}" method="POST"
                id="register-form">
                @csrf
                <input type="hidden" name="_panel" value="register">
                <input type="hidden" name="role" id="reg_role_input" value="{{ $initialRole }}">
                <input type="hidden" name="is_merchant" id="reg_is_merchant_input"
                    value="{{ $initialRole === 'merchant' ? '1' : '0' }}">

                <!-- STEP 1: Account Credentials -->
                <div class="reg-step is-active" id="reg-step-1">
                    <div class="form-header animation">
                        <h2>{{ __('auth.register_heading') }}</h2>
                    </div>

                    <!-- Role Selector (Customer / Merchant) -->
                    <div class="portal-toggle animation">
                        <button type="button"
                            class="portal-pill reg-portal-pill {{ $initialRole === 'customer' ? 'active' : '' }}"
                            id="reg-portal-btn-customer" data-role="customer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                            </svg>
                            <span>{{ __('auth.portal_customer') }}</span>
                        </button>
                        <button type="button"
                            class="portal-pill reg-portal-pill {{ $initialRole === 'merchant' ? 'active' : '' }}"
                            id="reg-portal-btn-merchant" data-role="merchant">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span>{{ __('auth.portal_merchant') }}</span>
                        </button>
                    </div>

                    <!-- Row 1: Full Name & Phone in 2 Columns -->
                    <div class="compact-grid-2 animation">
                        <div class="compact-field">
                            <label for="reg_name">{{ __('auth.full_name_label') }}</label>
                            <div class="input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <input type="text" name="name" id="reg_name" value="{{ old('name') }}"
                                    required placeholder="{{ __('auth.full_name_placeholder') }}">
                            </div>
                            @error('name')
                                <div class="field-error-msg">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="compact-field">
                            <label for="reg_phone">{{ __('auth.phone_label') }}</label>
                            <div class="input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z">
                                    </path>
                                </svg>
                                <input type="tel" name="phone" id="reg_phone" value="{{ old('phone') }}"
                                    placeholder="{{ __('auth.phone_placeholder') }}">
                            </div>
                            @error('phone')
                                <div class="field-error-msg">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Row 2: Email Address -->
                    <div class="compact-field animation">
                        <label for="reg_email">{{ __('auth.email_label') }}</label>
                        <div class="input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z">
                                </path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <input type="email" name="email" id="reg_email" value="{{ old('email') }}"
                                required placeholder="name@example.com">
                        </div>
                        @error('email')
                            <div class="field-error-msg">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Row 3: Password -->
                    <div class="compact-field animation">
                        <label for="reg_password">{{ __('auth.password_label') }}</label>
                        <div class="input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2">
                                </rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <input type="password" name="password" id="reg_password" required
                                autocomplete="new-password" placeholder="{{ __('auth.password_placeholder') }}">
                        </div>
                        @error('password')
                            <div class="field-error-msg">{{ $message }}</div>
                        @enderror
                    </div>

                    <input type="hidden" name="password_confirmation" id="reg_password_confirmation">

                    <!-- Step 1 Button (Next for Customer, Submit for Merchant) -->
                    <div class="animation mt-2">
                        <button type="button" class="btn-action" id="reg-step1-btn">
                            <span>{{ $initialRole === 'merchant' ? (app()->getLocale() === 'ar' ? 'تسجيل كتاجر والبدء' : 'Register as Merchant & Start') : (app()->getLocale() === 'ar' ? 'المتابعة' : 'Continue') }}</span>
                            <svg class="step-arrow-icon" width="13" height="13" fill="none"
                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

                    <!-- Switch to Login Link -->
                    <div class="switch-link animation">
                        <span>{{ __('auth.already_have_account') }}</span>
                        <a href="#" class="SignInLink">{{ __('auth.sign_in_link') }}</a>
                    </div>
                </div>

                <!-- STEP 2: Communication Channels (Customer Onboarding) -->
                <div class="reg-step" id="reg-step-2">
                    <div class="form-header"
                        style="display: flex; align-items: center; justify-content: space-between;">
                        <h2>{{ app()->getLocale() === 'ar' ? 'قنوات التواصل' : 'Communication Channels' }}</h2>
                        <span
                            style="font-size: 0.625rem; font-family: monospace; padding: 0.15rem 0.4rem; border-radius: 0.25rem; background: var(--input-bg); color: var(--primary-accent); border: 1px solid var(--border-color);">
                            {{ app()->getLocale() === 'ar' ? 'خطوة 2 من 2' : 'Step 2 of 2' }}
                        </span>
                    </div>

                    <div style="margin: 0.875rem 0;">
                        <!-- WhatsApp Option -->
                        <label class="notif-option-card">
                            <div>
                                <span
                                    class="notif-text-primary">{{ app()->getLocale() === 'ar' ? 'إشعارات واتساب لحالة الطلب واستلام الفرع' : 'WhatsApp Order & Pickup Updates' }}</span>
                                <span
                                    class="notif-text-secondary">{{ app()->getLocale() === 'ar' ? 'كود OTP للاستلام الفوري ومتابعة تجهيز الطلب' : 'Shop pickup OTP code & order confirmation' }}</span>
                            </div>
                            <input type="checkbox" name="whatsapp_orders" value="1" checked>
                        </label>

                        <!-- SMS Delivery Option -->
                        <label class="notif-option-card">
                            <div>
                                <span
                                    class="notif-text-primary">{{ app()->getLocale() === 'ar' ? 'رسائل SMS لتتبع مندوب الشحن' : 'SMS Courier Delivery Tracking' }}</span>
                                <span
                                    class="notif-text-secondary">{{ app()->getLocale() === 'ar' ? 'رابط تتبع مباشر وتنبيه اتصال المندوب' : 'Courier dispatch alerts & live tracking link' }}</span>
                            </div>
                            <input type="checkbox" name="sms_delivery" value="1" checked>
                        </label>

                        <!-- Street Deals Option -->
                        <label class="notif-option-card">
                            <div>
                                <span
                                    class="notif-text-primary">{{ app()->getLocale() === 'ar' ? 'عروض وتخفيضات محلات الشارع التجاري' : 'Exclusive Street Deals & Drops' }}</span>
                                <span
                                    class="notif-text-secondary">{{ app()->getLocale() === 'ar' ? 'أقوى تصفيات محلات شارع عبد العزيز والبستان' : 'Deals & clearance drops from local shops' }}</span>
                            </div>
                            <input type="checkbox" name="whatsapp_deals" value="1">
                        </label>
                    </div>

                    <!-- Step 2 Actions: Back and Submit -->
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="button" id="reg-step2-back-btn"
                            style="padding: 0 0.875rem; height: 38px; border-radius: 0.5rem; background: var(--input-bg); border: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.75rem; cursor: pointer;">
                            {{ app()->getLocale() === 'ar' ? 'رجوع' : 'Back' }}
                        </button>
                        <button class="btn-action" type="submit" id="reg-submit-btn" style="flex: 1;"
                            data-processing-text="{{ __('auth.processing') }}">
                            <span>{{ __('auth.register_button') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- 4. REGISTER INFO CONTENT (Left side in LTR, Right in RTL) -->
        <div class="info-content Register">
            <x-brand-logo variant="badge" size="48" class="logo-badge animation" />
            <p class="animation" id="reg-info-desc">{{ __('auth.merchant_subheading') }}</p>
        </div>
    </div>

    <!-- Interactivity Script -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('auth-main-container');
            const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';

            // Sliding panel triggers
            document.querySelectorAll('.SignUpLink').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    container.classList.add('active');
                });
            });

            document.querySelectorAll('.SignInLink').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    container.classList.remove('active');
                });
            });

            // Multi-step Registration Navigation
            const step1 = document.getElementById('reg-step-1');
            const step2 = document.getElementById('reg-step-2');
            const step1Btn = document.getElementById('reg-step1-btn');
            const step2BackBtn = document.getElementById('reg-step2-back-btn');
            const regRoleInput = document.getElementById('reg_role_input');
            const regForm = document.getElementById('register-form');

            function showStep(stepNum) {
                if (stepNum === 2) {
                    step1.classList.remove('is-active');
                    step1.style.display = 'none';
                    step2.style.display = 'block';
                    void step2.offsetWidth;
                    step2.classList.add('is-active');
                } else {
                    step2.classList.remove('is-active');
                    step2.style.display = 'none';
                    step1.style.display = 'block';
                    void step1.offsetWidth;
                    step1.classList.add('is-active');
                }
            }

            if (step1Btn) {
                step1Btn.addEventListener('click', () => {
                    const nameInput = document.getElementById('reg_name');
                    const emailInput = document.getElementById('reg_email');
                    const passInput = document.getElementById('reg_password');

                    // Standard HTML5 validation check
                    if (!nameInput.checkValidity()) {
                        nameInput.reportValidity();
                        return;
                    }
                    if (!emailInput.checkValidity()) {
                        emailInput.reportValidity();
                        return;
                    }
                    if (!passInput.checkValidity()) {
                        passInput.reportValidity();
                        return;
                    }

                    if (regRoleInput && regRoleInput.value === 'merchant') {
                        regForm.submit();
                    } else {
                        showStep(2);
                    }
                });
            }

            if (step2BackBtn) {
                step2BackBtn.addEventListener('click', () => {
                    showStep(1);
                });
            }

            // Register Role Selector Handler
            function setRegisterRole(role) {
                const regRoleInput = document.getElementById('reg_role_input');
                const regIsMerchantInput = document.getElementById('reg_is_merchant_input');
                const step1BtnSpan = step1Btn ? step1Btn.querySelector('span') : null;

                document.querySelectorAll('.reg-portal-pill').forEach(btn => {
                    if (btn.dataset.role === role) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                });

                if (regRoleInput) regRoleInput.value = role;
                if (regIsMerchantInput) regIsMerchantInput.value = role === 'merchant' ? '1' : '0';

                if (role === 'merchant') {
                    if (step1BtnSpan) {
                        step1BtnSpan.textContent = isAr ? 'تسجيل كتاجر والبدء' : 'Register as Merchant & Start';
                    }
                } else {
                    if (step1BtnSpan) {
                        step1BtnSpan.textContent = isAr ? 'المتابعة' : 'Continue';
                    }
                }
            }

            document.querySelectorAll('.reg-portal-pill').forEach(btn => {
                btn.addEventListener('click', () => {
                    setRegisterRole(btn.dataset.role);
                });
            });

            // Synchronize password confirmation automatically
            const regPass = document.getElementById('reg_password');
            const regPassConf = document.getElementById('reg_password_confirmation');
            if (regPass && regPassConf) {
                regPass.addEventListener('input', () => {
                    regPassConf.value = regPass.value;
                });
            }

            // Demo Credentials Filler
            window.fillDemo = function(identifier, password) {
                const idInput = document.getElementById('identifier');
                const passInput = document.getElementById('password');
                if (idInput) idInput.value = identifier;
                if (passInput) passInput.value = password;
            };

            // Loader trigger on form submit
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', () => {
                    if (window.ShaabyatiLoader) window.ShaabyatiLoader.show();
                });
            });
        });
    </script>
    <script src="{{ asset('js/shaabyati-loader.js') }}"></script>
</body>

</html>
