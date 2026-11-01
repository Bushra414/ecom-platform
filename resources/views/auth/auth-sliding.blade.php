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
    <title>{{ ($openRegister ?? false) ? __('auth.register_meta_title') : __('auth.meta_title') }}</title>

    <!-- Google Fonts: Cairo (Arabic) & Poppins (Latin) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Boxicons CDN -->
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>

    @if(LaravelLocalization::getCurrentLocaleDirection() === 'rtl')
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}">
    @endif

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            color: #fff;
        }

        :root {
            --primary-accent: #FEA619;
            --primary-glow: rgba(254, 166, 25, 0.45);
            --bg-dark: #070F1D;
            --card-dark: #0C182A;
            --input-bg: #15263F;
            --border-color: #1F3556;
            --text-muted: #7F93AF;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: var(--bg-dark);
            padding: 1.5rem 1rem;
            overflow-x: hidden;
            font-family: 'Poppins', sans-serif;
        }

        [dir="rtl"],
        [dir="rtl"] body,
        [dir="rtl"] input,
        [dir="rtl"] button,
        [dir="rtl"] label,
        [dir="rtl"] h2,
        [dir="rtl"] p,
        [dir="rtl"] span,
        [dir="rtl"] a {
            font-family: 'Cairo', 'Poppins', sans-serif !important;
        }

        /* Top Bar: Back Link & Language Switcher */
        .auth-top-bar {
            width: 100%;
            max-width: 820px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            z-index: 10;
        }

        .auth-top-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 9999px;
            color: var(--text-muted);
            font-size: 0.82rem;
            text-decoration: none;
            backdrop-filter: blur(8px);
            transition: all 0.2s ease;
        }
        .auth-top-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary-accent);
        }

        [dir="rtl"] .auth-top-link svg {
            transform: rotate(180deg);
        }

        .lang-switcher-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            backdrop-filter: blur(8px);
        }

        .lang-switcher-link {
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.78rem;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }
        .lang-switcher-link:hover {
            color: #fff;
        }
        .lang-switcher-link.is-active {
            color: #070F1D;
            background: var(--primary-accent);
            font-weight: 700;
        }

        /* Main Container */
        .container {
            position: relative;
            width: 820px;
            max-width: 100%;
            height: 560px;
            background: var(--card-dark);
            border: 2px solid var(--primary-accent);
            box-shadow: 0 0 30px var(--primary-glow);
            border-radius: 1.5rem;
            overflow: hidden;
        }

        /* Curved Shapes Wrapper (Handles RTL Mirroring cleanly) */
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

        /* Curved Shapes Background */
        .container .curved-shape {
            position: absolute;
            right: 0;
            top: -5px;
            height: 700px;
            width: 950px;
            background: linear-gradient(45deg, #070F1D, var(--primary-accent));
            transform: rotate(10deg) skewY(40deg);
            transform-origin: bottom right;
            transition: 1.5s ease;
            transition-delay: 1.6s;
            pointer-events: none;
        }

        .container.active .curved-shape {
            transform: rotate(0deg) skewY(0deg);
            transition-delay: .5s;
        }

        .container .curved-shape2 {
            position: absolute;
            left: 250px;
            top: 100%;
            height: 750px;
            width: 950px;
            background: var(--card-dark);
            border-top: 3px solid var(--primary-accent);
            transform: rotate(0deg) skewY(0deg);
            transform-origin: bottom left;
            transition: 1.5s ease;
            transition-delay: .5s;
            pointer-events: none;
        }

        .container.active .curved-shape2 {
            transform: rotate(-11deg) skewY(-41deg);
            transition-delay: 1.2s;
        }

        /* Form Box Base */
        .container .form-box {
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            display: flex;
            justify-content: center;
            flex-direction: column;
            overflow-y: auto;
            scrollbar-width: none;
            z-index: 2;
        }
        .container .form-box::-webkit-scrollbar {
            display: none;
        }

        /* Login Form Position */
        .form-box.Login {
            left: 0;
            padding: 20px 45px;
        }

        .form-box.Login .animation {
            transform: translateX(0%);
            transition: .7s;
            opacity: 1;
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .form-box.Login .animation {
            transform: translateX(-120%);
            opacity: 0;
            transition-delay: calc(.1s * var(--D));
        }

        /* Register Form Position */
        .form-box.Register {
            right: 0;
            padding: 20px 45px;
        }

        .form-box.Register .animation {
            transform: translateX(120%);
            transition: .7s ease;
            opacity: 0;
            filter: blur(10px);
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .form-box.Register .animation {
            transform: translateX(0%);
            opacity: 1;
            filter: blur(0px);
            transition-delay: calc(.1s * var(--li));
        }

        /* RTL Form Positioning & Sliding Direction */
        [dir="rtl"] .form-box.Login {
            left: auto;
            right: 0;
            direction: rtl;
            text-align: right;
        }

        [dir="rtl"] .form-box.Login .animation {
            transform: translateX(0%);
        }

        [dir="rtl"] .container.active .form-box.Login .animation {
            transform: translateX(120%);
        }

        [dir="rtl"] .form-box.Register {
            right: auto;
            left: 0;
            direction: rtl;
            text-align: right;
        }

        [dir="rtl"] .form-box.Register .animation {
            transform: translateX(-120%);
        }

        [dir="rtl"] .container.active .form-box.Register .animation {
            transform: translateX(0%);
        }

        .form-box h2 {
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 5px;
        }

        .portal-toggle {
            display: flex;
            justify-content: center;
            gap: 4px;
            margin: 10px 0 14px;
            background: rgba(12, 24, 42, 0.75);
            padding: 3px;
            border-radius: 9999px;
            border: 1px solid var(--border-color);
        }
        .portal-pill {
            flex: 1;
            padding: 6px 14px;
            border-radius: 9999px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .portal-pill:hover {
            color: #fff;
        }
        .portal-pill.active {
            background: var(--primary-accent);
            color: #070F1D;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(254, 166, 25, 0.35);
        }

        .form-box .input-box {
            position: relative;
            width: 100%;
            height: 46px;
            margin-top: 18px;
        }

        .input-box input {
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 15px;
            color: #fff;
            font-weight: 500;
            border-bottom: 2px solid #fff;
            padding-right: 28px;
            padding-left: 0;
            transition: .4s;
        }

        .input-box input:focus,
        .input-box input:valid,
        .input-box input.has-val {
            border-bottom: 2px solid var(--primary-accent);
        }

        .input-box label {
            position: absolute;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            font-size: 14px;
            color: #cbd5e1;
            pointer-events: none;
            transition: .4s;
        }

        .input-box input:focus ~ label,
        .input-box input:valid ~ label,
        .input-box input.has-val ~ label {
            top: -5px;
            font-size: 11px;
            color: var(--primary-accent);
            font-weight: 600;
        }

        .input-box box-icon,
        .input-box .fallback-icon {
            position: absolute;
            top: 50%;
            right: 0;
            width: 18px;
            height: 18px;
            transform: translateY(-50%);
            color: #fff;
            fill: #fff;
            pointer-events: none;
            transition: .4s;
        }

        .input-box input:focus ~ box-icon,
        .input-box input:valid ~ box-icon,
        .input-box input.has-val ~ box-icon,
        .input-box input:focus ~ .fallback-icon,
        .input-box input:valid ~ .fallback-icon,
        .input-box input.has-val ~ .fallback-icon {
            color: var(--primary-accent);
            fill: var(--primary-accent);
        }

        /* RTL Input Box Styling */
        [dir="rtl"] .input-box input {
            padding-right: 0;
            padding-left: 32px;
            text-align: right;
            direction: rtl;
        }

        [dir="rtl"] .input-box label {
            left: auto;
            right: 0;
            text-align: right;
        }

        [dir="rtl"] .input-box input:focus ~ label,
        [dir="rtl"] .input-box input:valid ~ label,
        [dir="rtl"] .input-box input.has-val ~ label {
            left: auto;
            right: 0;
        }

        [dir="rtl"] .input-box box-icon,
        [dir="rtl"] .input-box .fallback-icon {
            right: auto;
            left: 0;
        }

        .field-error-msg {
            font-size: 11px;
            color: #f87171;
            margin-top: 3px;
        }
        [dir="rtl"] .field-error-msg {
            text-align: right;
            direction: rtl;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 14px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .remember-row input {
            accent-color: var(--primary-accent);
            width: 14px;
            height: 14px;
            cursor: pointer;
        }
        .remember-row label {
            cursor: pointer;
        }

        [dir="rtl"] .remember-row {
            direction: rtl;
            justify-content: flex-start;
            text-align: right;
        }

        .btn {
            position: relative;
            width: 100%;
            height: 44px;
            background: transparent;
            border-radius: 40px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            border: 2px solid var(--primary-accent);
            overflow: hidden;
            z-index: 1;
            margin-top: 16px;
            color: #fff;
            transition: .4s;
        }

        .btn::before {
            content: "";
            position: absolute;
            height: 300%;
            width: 100%;
            background: linear-gradient(var(--card-dark), var(--primary-accent), var(--card-dark), var(--primary-accent));
            top: -100%;
            left: 0;
            z-index: -1;
            transition: .5s;
        }

        .btn:hover:before {
            top: 0;
        }

        .regi-link {
            font-size: 13px;
            text-align: center;
            margin: 14px 0 6px;
            color: var(--text-muted);
        }

        .regi-link a {
            text-decoration: none;
            color: var(--primary-accent);
            font-weight: 600;
            cursor: pointer;
        }

        .regi-link a:hover {
            text-decoration: underline;
        }

        /* Demo credentials auto-fill box */
        .demo-bar {
            margin-top: 10px;
            display: flex;
            justify-content: center;
            gap: 6px;
        }
        .demo-pill-btn {
            font-size: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px dashed rgba(254, 166, 25, 0.4);
            color: #fde68a;
            border-radius: 6px;
            padding: 3px 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .demo-pill-btn:hover {
            background: rgba(254, 166, 25, 0.15);
            border-color: var(--primary-accent);
        }

        /* Info Content Side Panels */
        .info-content {
            position: absolute;
            top: 0;
            height: 100%;
            width: 50%;
            display: flex;
            justify-content: center;
            flex-direction: column;
            z-index: 2;
            pointer-events: none;
        }

        .info-content .logo-badge {
            width: auto;
            max-width: 170px;
            height: 85px;
            object-fit: contain;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 14px rgba(0,0,0,0.5));
        }

        /* LTR Info Content */
        .info-content.Login {
            right: 0;
            text-align: right;
            padding: 0 40px 40px 120px;
            align-items: flex-end;
        }

        .info-content.Login .animation {
            transform: translateX(0);
            transition: .7s ease;
            transition-delay: calc(.1s * var(--S));
            opacity: 1;
            filter: blur(0px);
        }

        .container.active .info-content.Login .animation {
            transform: translateX(120%);
            opacity: 0;
            filter: blur(10px);
            transition-delay: calc(.1s * var(--D));
        }

        .info-content.Register {
            left: 0;
            text-align: left;
            padding: 0 120px 40px 40px;
            align-items: flex-start;
        }

        .info-content.Register .animation {
            transform: translateX(-120%);
            transition: .7s ease;
            opacity: 0;
            filter: blur(10px);
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .info-content.Register .animation {
            transform: translateX(0%);
            opacity: 1;
            filter: blur(0);
            transition-delay: calc(.1s * var(--li));
        }

        /* RTL Info Content Positioning & Sliding Direction */
        [dir="rtl"] .info-content.Login {
            right: auto;
            left: 0;
            text-align: right;
            direction: rtl;
            padding: 0 120px 40px 45px;
            align-items: flex-start;
        }

        [dir="rtl"] .info-content.Login .animation {
            transform: translateX(0);
        }

        [dir="rtl"] .container.active .info-content.Login .animation {
            transform: translateX(-120%);
        }

        [dir="rtl"] .info-content.Register {
            left: auto;
            right: 0;
            text-align: right;
            direction: rtl;
            padding: 0 45px 40px 120px;
            align-items: flex-end;
        }

        [dir="rtl"] .info-content.Register .animation {
            transform: translateX(120%);
        }

        [dir="rtl"] .container.active .info-content.Register .animation {
            transform: translateX(0%);
        }

        .info-content h2 {
            text-transform: uppercase;
            font-size: 26px;
            font-weight: 800;
            line-height: 1.25;
            color: #fff;
        }

        .info-content p {
            font-size: 13px;
            color: #cbd5e1;
            margin-top: 8px;
            line-height: 1.6;
        }

        /* S-Ribbon Loader Overlay */
        #s-ribbon-loader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(6, 13, 26, 0.96);
            backdrop-filter: blur(18px);
            opacity: 1;
            transition: opacity 0.45s ease-out;
        }
        #s-ribbon-loader.is-fading {
            opacity: 0;
            pointer-events: none;
        }
        #s-ribbon-loader.is-hidden {
            display: none !important;
        }

        .s-loader-logo {
            width: 260px;
            height: 260px;
            max-width: 80vw;
            max-height: 80vw;
        }
        .s-loader-logo svg {
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        @keyframes s-loader-settle {
            0% { transform: scale(1.015); }
            100% { transform: scale(1); }
        }
        .s-loader-logo.is-settled {
            animation: s-loader-settle 0.25s ease-out forwards;
        }

        /* Mobile Responsive */
        @media (max-width: 720px) {
            .container {
                height: auto;
                min-height: 580px;
            }
            .curved-shapes-wrapper, .curved-shape, .curved-shape2, .info-content {
                display: none;
            }
            .container .form-box {
                position: static !important;
                width: 100% !important;
                padding: 30px 24px !important;
                transform: none !important;
                opacity: 1 !important;
                filter: none !important;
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
            .container.active .form-box.Register .animation {
                transform: none !important;
                opacity: 1 !important;
                filter: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- S-Ribbon Loading Animation Overlay -->
    <div id="s-ribbon-loader" role="status" aria-label="{{ __('auth.loading') }}" aria-live="polite">
        <div class="s-loader-logo">
            <svg viewBox="0 0 1024 1024" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <filter id="sload-glow" x="-20%" y="-20%" width="140%" height="140%">
                        <feGaussianBlur stdDeviation="11.2" result="blur1" />
                        <feGaussianBlur stdDeviation="28" result="blur2" />
                        <feMerge>
                            <feMergeNode in="blur2" />
                            <feMergeNode in="blur1" />
                            <feMergeNode in="SourceGraphic" />
                        </feMerge>
                    </filter>
                    <filter id="sload-spark-glow" x="-50%" y="-50%" width="200%" height="200%">
                        <feGaussianBlur stdDeviation="14" result="blur" />
                        <feMerge>
                            <feMergeNode in="blur" />
                            <feMergeNode in="SourceGraphic" />
                        </feMerge>
                    </filter>
                    <linearGradient id="sload-sheen-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0" />
                        <stop offset="35%" stop-color="#FFFFFF" stop-opacity="0.4" />
                        <stop offset="50%" stop-color="#FFFFFF" stop-opacity="0.8" />
                        <stop offset="65%" stop-color="#FFFFFF" stop-opacity="0.4" />
                        <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                    </linearGradient>
                    <mask id="sload-orange-mask">
                        <rect x="0" y="0" width="1024" height="1024" fill="black" />
                        <path class="s-mask-upper-orange"
                              d="M 800 275 C 740 310, 630 285, 530 260 C 440 240, 380 255, 335 270"
                              fill="none" stroke="white" stroke-width="300" stroke-linecap="round"
                              stroke-dasharray="475" stroke-dashoffset="475" />
                        <path class="s-mask-lower-orange"
                              d="M 660 670 C 670 730, 640 790, 580 830"
                              fill="none" stroke="white" stroke-width="190" stroke-linecap="round"
                              stroke-dasharray="220" stroke-dashoffset="220" />
                        <rect class="s-mask-orange-full" x="0" y="0" width="1024" height="1024" fill="white" style="display:none;" />
                    </mask>
                    <mask id="sload-navy-mask">
                        <rect x="0" y="0" width="1024" height="1024" fill="black" />
                        <path class="s-mask-navy-1"
                              d="M 480 140 C 620 150, 740 200, 780 300 C 750 380, 660 420, 570 410"
                              fill="none" stroke="white" stroke-width="340" stroke-linecap="round"
                              stroke-dasharray="615" stroke-dashoffset="615" />
                        <path class="s-mask-navy-2"
                              d="M 380 180 C 230 260, 220 380, 250 460 C 340 520, 480 570, 640 610 C 700 630, 740 640, 760 650"
                              fill="none" stroke="white" stroke-width="340" stroke-linecap="round"
                              stroke-dasharray="890" stroke-dashoffset="890" />
                        <path class="s-mask-navy-3"
                              d="M 760 650 C 790 750, 690 840, 500 885 C 320 870, 220 800, 200 720"
                              fill="none" stroke="white" stroke-width="340" stroke-linecap="round"
                              stroke-dasharray="755" stroke-dashoffset="755" />
                        <rect class="s-mask-navy-full" x="0" y="0" width="1024" height="1024" fill="white" style="display:none;" />
                    </mask>
                </defs>

                <image class="s-loader-navy-img"
                       href="{{ asset('images/loader/s_navy_only.png') }}"
                       x="0" y="0" width="1024" height="1024"
                       mask="url(#sload-navy-mask)"
                       preserveAspectRatio="xMidYMid meet"
                       style="opacity: 0;" />
                <image class="s-loader-orange-img"
                       href="{{ asset('images/loader/s_orange_only.png') }}"
                       x="0" y="0" width="1024" height="1024"
                       mask="url(#sload-orange-mask)"
                       preserveAspectRatio="xMidYMid meet"
                       style="opacity: 0;" />
                <path class="s-outline-path"
                      d="M 802.745 241.500 C 801.871 222.967, 793.929 206.794, 780.500 196.198 C 769.194 187.277, 723.210 166.893, 685.001 153.865 C 652.157 142.666, 618.292 134.922, 582.500 130.425 C 570.239 128.885, 511.342 127.548, 502 128.598 C 500.075 128.814, 494.225 129.474, 489 130.064 C 452.954 134.135, 417.032 147.202, 391.500 165.532 C 385.971 169.501, 381.921 171.758, 381 171.385 C 377.695 170.046, 361.088 169.778, 355.875 170.980 C 338.438 174.999, 306.526 197.188, 280.485 223.400 C 244.655 259.464, 222.312 302.100, 214.338 349.622 C 211.776 364.893, 211.757 401.999, 214.303 417.156 C 222.198 464.144, 244.728 507.111, 277.598 537.864 C 287.828 547.435, 305.432 560.165, 320.283 568.731 C 336.954 578.345, 391.561 605.108, 424 619.562 C 462.519 636.724, 461.211 636.122, 460.815 636.518 C 460.042 637.291, 436.613 632.729, 422.500 629.057 C 409.396 625.647, 392.497 619.924, 379.500 614.494 C 377.300 613.574, 366.725 608.638, 356 603.524 C 345.275 598.410, 334.388 593.725, 331.807 593.113 C 329.226 592.501, 323.230 592, 318.483 592 C 299.618 592, 283.994 600.858, 272.837 617.878 C 270.176 621.936, 268 625.642, 268 626.114 C 268 627.217, 248.710 672.593, 219.112 741.114 C 209.733 762.825, 209.057 765.308, 209.024 778.145 C 208.984 794.285, 213.850 806.422, 225.251 818.609 C 233.196 827.102, 241.559 832.136, 265.504 842.836 C 340.910 876.533, 413.894 893.633, 491 895.669 C 574.510 897.874, 656.698 875.342, 720.214 832.829 C 736.564 821.886, 756.882 803.195, 768.945 788 C 783.241 769.993, 797.138 744.352, 804.011 723.302 C 812.218 698.166, 815.182 680.044, 815.262 654.500 C 815.376 618.352, 808.205 586.353, 793.076 555.500 C 781.491 531.873, 769.114 515.036, 749.333 495.994 C 731.208 478.546, 714.315 467.559, 676.500 448.624 C 656.085 438.402, 643.407 432.542, 587.500 407.486 C 557.393 393.992, 557.190 393.828, 574 396.542 C 597.236 400.294, 623.853 408.355, 658.324 422.080 C 679.730 430.603, 688.356 432.663, 697.886 431.528 C 711.971 429.850, 722.017 425.006, 732.109 415.025 C 740.711 406.519, 742.148 403.875, 756.313 370.479 C 804.825 256.103, 803.595 259.518, 802.745 241.500 Z"
                      fill="none" stroke="#FFFFFF" stroke-width="28"
                      stroke-linecap="round" stroke-linejoin="round"
                      stroke-dasharray="3001" stroke-dashoffset="3001"
                      opacity="0.35" filter="url(#sload-glow)" />
                <path class="s-outline-path"
                      d="M 802.745 241.500 C 801.871 222.967, 793.929 206.794, 780.500 196.198 C 769.194 187.277, 723.210 166.893, 685.001 153.865 C 652.157 142.666, 618.292 134.922, 582.500 130.425 C 570.239 128.885, 511.342 127.548, 502 128.598 C 500.075 128.814, 494.225 129.474, 489 130.064 C 452.954 134.135, 417.032 147.202, 391.500 165.532 C 385.971 169.501, 381.921 171.758, 381 171.385 C 377.695 170.046, 361.088 169.778, 355.875 170.980 C 338.438 174.999, 306.526 197.188, 280.485 223.400 C 244.655 259.464, 222.312 302.100, 214.338 349.622 C 211.776 364.893, 211.757 401.999, 214.303 417.156 C 222.198 464.144, 244.728 507.111, 277.598 537.864 C 287.828 547.435, 305.432 560.165, 320.283 568.731 C 336.954 578.345, 391.561 605.108, 424 619.562 C 462.519 636.724, 461.211 636.122, 460.815 636.518 C 460.042 637.291, 436.613 632.729, 422.500 629.057 C 409.396 625.647, 392.497 619.924, 379.500 614.494 C 377.300 613.574, 366.725 608.638, 356 603.524 C 345.275 598.410, 334.388 593.725, 331.807 593.113 C 329.226 592.501, 323.230 592, 318.483 592 C 299.618 592, 283.994 600.858, 272.837 617.878 C 270.176 621.936, 268 625.642, 268 626.114 C 268 627.217, 248.710 672.593, 219.112 741.114 C 209.733 762.825, 209.057 765.308, 209.024 778.145 C 208.984 794.285, 213.850 806.422, 225.251 818.609 C 233.196 827.102, 241.559 832.136, 265.504 842.836 C 340.910 876.533, 413.894 893.633, 491 895.669 C 574.510 897.874, 656.698 875.342, 720.214 832.829 C 736.564 821.886, 756.882 803.195, 768.945 788 C 783.241 769.993, 797.138 744.352, 804.011 723.302 C 812.218 698.166, 815.182 680.044, 815.262 654.500 C 815.376 618.352, 808.205 586.353, 793.076 555.500 C 781.491 531.873, 769.114 515.036, 749.333 495.994 C 731.208 478.546, 714.315 467.559, 676.500 448.624 C 656.085 438.402, 643.407 432.542, 587.500 407.486 C 557.393 393.992, 557.190 393.828, 574 396.542 C 597.236 400.294, 623.853 408.355, 658.324 422.080 C 679.730 430.603, 688.356 432.663, 697.886 431.528 C 711.971 429.850, 722.017 425.006, 732.109 415.025 C 740.711 406.519, 742.148 403.875, 756.313 370.479 C 804.825 256.103, 803.595 259.518, 802.745 241.500 Z"
                      fill="none" stroke="#FFFFFF" stroke-width="14"
                      stroke-linecap="round" stroke-linejoin="round"
                      stroke-dasharray="3001" stroke-dashoffset="3001" />
                <image class="s-loader-final"
                       href="{{ asset('images/loader/s_transparent.png') }}"
                       x="0" y="0" width="1024" height="1024"
                       preserveAspectRatio="xMidYMid meet"
                       style="opacity: 0;" />
                <rect class="s-loader-sheen-rect"
                      x="-280" y="100" width="180" height="820"
                      fill="url(#sload-sheen-grad)"
                      opacity="0" pointer-events="none" />
                <g class="s-loader-spark" style="display: none;" pointer-events="none">
                    <circle cx="802.745" cy="241.5" r="25.2" fill="#FFFFFF" opacity="0.4" filter="url(#sload-spark-glow)" />
                    <circle cx="802.745" cy="241.5" r="10.5" fill="#FFFFFF" />
                </g>
            </svg>
        </div>
    </div>

    <!-- Top Navigation Bar: Back & Language Switcher -->
    <div class="auth-top-bar">
        <a href="{{ LaravelLocalization::localizeURL(route('store.index')) }}" class="auth-top-link">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
            <span>{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Back to store' }}</span>
        </a>

        <div class="lang-switcher-pill">
            @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                   class="lang-switcher-link {{ app()->getLocale() === $localeCode ? 'is-active' : '' }}">
                    {{ $localeCode === 'ar' ? 'العربية' : 'English' }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Sliding Container -->
    <div class="container {{ (($openRegister ?? false) || old('_panel') === 'register' || ($errors->any() && (old('name') || old('first-name')))) ? 'active' : '' }}">
        <!-- Mirrored cleanly in RTL via .curved-shapes-wrapper -->
        <div class="curved-shapes-wrapper">
            <div class="curved-shape"></div>
            <div class="curved-shape2"></div>
        </div>

        <!-- 1. LOGIN FORM BOX -->
        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">{{ __('auth.sign_in_heading') }}</h2>

            <!-- Portal Selector (Customer / Merchant) -->
            <div class="portal-toggle animation" style="--D:1; --S:21">
                <button type="button" class="portal-pill {{ request('portal') === 'merchant' ? '' : 'active' }}" id="portal-btn-customer" data-portal="customer">
                    🛍️ {{ __('auth.portal_customer') }}
                </button>
                <button type="button" class="portal-pill {{ request('portal') === 'merchant' ? 'active' : '' }}" id="portal-btn-merchant" data-portal="merchant">
                    🏪 {{ __('auth.portal_merchant') }}
                </button>
            </div>

            @if(session('status'))
                <div style="font-size: 11px; color: #6ee7b7; text-align: center; margin-bottom: 6px;">{{ session('status') }}</div>
            @endif

            <form action="{{ LaravelLocalization::localizeURL(route('login')) }}" method="POST" id="login-form">
                @csrf
                <input type="hidden" name="portal" id="portal-hidden-input" value="{{ request('portal', 'customer') }}">

                <!-- Identifier Input -->
                <div class="input-box animation" style="--D:1; --S:22">
                    <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}" required autofocus class="{{ old('identifier') ? 'has-val' : '' }}">
                    <label for="identifier">{{ __('auth.identifier_label') }}</label>
                    <box-icon type='solid' name='user'></box-icon>
                    <!-- Fallback SVG icon in case CDN is blocked -->
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                </div>
                @error('identifier')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <!-- Password Input -->
                <div class="input-box animation" style="--D:2; --S:23">
                    <input type="password" name="password" id="password" required autocomplete="current-password">
                    <label for="password">{{ __('auth.password_label') }}</label>
                    <box-icon name='lock-alt' type='solid'></box-icon>
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.8-2.2-5-5-5S7 3.2 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.7 1.4-3.1 3.1-3.1 1.7 0 3.1 1.4 3.1 3.1v2z"/></svg>
                </div>
                @error('password')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <!-- Remember Me Checkbox -->
                <div class="remember-row animation" style="--D:3; --S:23">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label for="remember">{{ __('auth.remember_me') }}</label>
                </div>

                <!-- Submit Button -->
                <div class="animation" style="--D:3; --S:24">
                    <button class="btn" type="submit" data-processing-text="{{ __('auth.processing') }}">
                        {{ __('auth.sign_in_button') }}
                    </button>
                </div>

                <!-- Toggle link to Register -->
                <div class="regi-link animation" style="--D:4; --S:25">
                    <p>
                        {{ __('auth.no_account') }}
                        <a href="#" class="SignUpLink" style="font-weight: 700;">{{ __('auth.register_heading') }}</a>
                    </p>
                </div>

                <!-- Demo helper credentials -->
                <div class="demo-bar animation" style="--D:5; --S:26">
                    <button type="button" class="demo-pill-btn" onclick="document.getElementById('identifier').value='customer@shoppingstreets.eg'; document.getElementById('password').value='Customer123!'; document.querySelectorAll('.input-box input').forEach(i=>i.dispatchEvent(new Event('input')));">
                        🛍️ customer@shoppingstreets.eg
                    </button>
                    <button type="button" class="demo-pill-btn" onclick="document.getElementById('identifier').value='merchant@shoppingstreets.eg'; document.getElementById('password').value='Merchant123!'; document.querySelectorAll('.input-box input').forEach(i=>i.dispatchEvent(new Event('input')));">
                        🏪 merchant@shoppingstreets.eg
                    </button>
                </div>
            </form>
        </div>

        <!-- 2. LOGIN INFO CONTENT -->
        <div class="info-content Login">
            <x-brand-logo variant="badge" size="85" class="logo-badge animation" style="--D:0; --S:20" />
            <h2 class="animation" style="--D:0; --S:20">{{ app()->getLocale() === 'ar' ? 'أهلاً بك مجدداً!' : 'WELCOME BACK!' }}</h2>
            <p class="animation" style="--D:1; --S:21">{{ app()->getLocale() === 'ar' ? 'منصة رقمنة الأسواق والشوارع التجارية في مصر.' : 'Digitizing Egypt’s iconic commercial districts.' }}</p>
        </div>

        <!-- 3. REGISTER FORM BOX -->
        <div class="form-box Register">
            <h2 class="animation" style="--li:17; --S:0">{{ __('auth.register_heading') }}</h2>

            @php
                $initialRole = (($isMerchant ?? false) || request('portal') === 'merchant' || old('role') === 'merchant' || old('is_merchant')) ? 'merchant' : 'customer';
            @endphp

            <!-- Account Role Selector (Customer / Merchant) -->
            <div class="portal-toggle animation" style="--li:17; --S:1">
                <button type="button" class="portal-pill reg-portal-pill {{ $initialRole === 'customer' ? 'active' : '' }}" id="reg-portal-btn-customer" data-role="customer">
                    🛍️ {{ __('auth.portal_customer') }}
                </button>
                <button type="button" class="portal-pill reg-portal-pill {{ $initialRole === 'merchant' ? 'active' : '' }}" id="reg-portal-btn-merchant" data-role="merchant">
                    🏪 {{ __('auth.portal_merchant') }}
                </button>
            </div>

            <form action="{{ LaravelLocalization::localizeURL(route('register')) }}" method="POST" id="register-form">
                @csrf
                <input type="hidden" name="_panel" value="register">
                <input type="hidden" name="role" id="reg_role_input" value="{{ $initialRole }}">
                <input type="hidden" name="is_merchant" id="reg_is_merchant_input" value="{{ $initialRole === 'merchant' ? '1' : '0' }}">

                <!-- Full Name / Username Input -->
                <div class="input-box animation" style="--li:18; --S:1">
                    <input type="text" name="name" id="reg_name" value="{{ old('name') }}" required class="{{ old('name') ? 'has-val' : '' }}">
                    <label for="reg_name">{{ __('auth.full_name_label') }}</label>
                    <box-icon type='solid' name='user'></box-icon>
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                </div>
                @error('name')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <!-- Email Input -->
                <div class="input-box animation" style="--li:19; --S:2">
                    <input type="email" name="email" id="reg_email" value="{{ old('email') }}" required class="{{ old('email') ? 'has-val' : '' }}">
                    <label for="reg_email">{{ __('auth.email_label') }}</label>
                    <box-icon name='envelope' type='solid'></box-icon>
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                </div>
                @error('email')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <!-- Phone Input (Optional) -->
                <div class="input-box animation" style="--li:20; --S:3">
                    <input type="tel" name="phone" id="reg_phone" value="{{ old('phone') }}" class="{{ old('phone') ? 'has-val' : '' }}">
                    <label for="reg_phone">{{ __('auth.phone_label') }}</label>
                    <box-icon name='phone' type='solid'></box-icon>
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                </div>
                @error('phone')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <!-- Password Input -->
                <div class="input-box animation" style="--li:21; --S:4">
                    <input type="password" name="password" id="reg_password" required autocomplete="new-password">
                    <label for="reg_password">{{ __('auth.password_label') }}</label>
                    <box-icon name='lock-alt' type='solid'></box-icon>
                    <svg class="fallback-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.8-2.2-5-5-5S7 3.2 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.7 1.4-3.1 3.1-3.1 1.7 0 3.1 1.4 3.1 3.1v2z"/></svg>
                </div>
                @error('password')
                    <div class="field-error-msg">⚠ {{ $message }}</div>
                @enderror

                <input type="hidden" name="password_confirmation" id="reg_password_confirmation">

                <!-- Submit Button -->
                <div class="animation" style="--li:22; --S:5">
                    <button class="btn" type="submit" data-processing-text="{{ __('auth.processing') }}">
                        {{ __('auth.register_button') }}
                    </button>
                </div>

                <!-- Toggle link to Login -->
                <div class="regi-link animation" style="--li:23; --S:6">
                    <p>{{ __('auth.already_have_account') }} <a href="#" class="SignInLink" style="font-weight: 700;">{{ __('auth.sign_in_link') }}</a></p>
                </div>
            </form>
        </div>

        <!-- 4. REGISTER INFO CONTENT -->
        <div class="info-content Register">
            <x-brand-logo variant="badge" size="85" class="logo-badge animation" style="--li:17; --S:0" />
            <h2 class="animation" style="--li:17; --S:0" id="reg-info-title">{{ app()->getLocale() === 'ar' ? 'انضم إلى مجتمعنا' : 'JOIN THE PLATFORM' }}</h2>
            <p class="animation" style="--li:18; --S:1" id="reg-info-desc">{{ app()->getLocale() === 'ar' ? 'تسوق من أشهر المحلات أو افتح متجرك الرقمي اليوم.' : 'Shop authentic stores or launch your digital storefront.' }}</p>
        </div>
    </div>

    <!-- Interactivity Script -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.querySelector('.container');
            const LoginLink = document.querySelector('.SignInLink');
            const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';

            // Register role management
            function setRegisterRole(role) {
                const regRoleInput = document.getElementById('reg_role_input');
                const regIsMerchantInput = document.getElementById('reg_is_merchant_input');
                const regBtn = document.querySelector('#register-form .btn');
                const regInfoTitle = document.getElementById('reg-info-title');
                const regInfoDesc = document.getElementById('reg-info-desc');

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
                    if (regBtn) {
                        regBtn.textContent = isAr ? 'تسجيل كتاجر والبدء' : 'Register as Merchant & Start';
                    }
                    if (regInfoTitle) {
                        regInfoTitle.textContent = isAr ? 'افتح متجرك الرقمي' : 'OPEN YOUR STORE';
                    }
                    if (regInfoDesc) {
                        regInfoDesc.textContent = isAr 
                            ? 'انضم إلى تجار شارع عبد العزيز والمناطق التجارية الكبرى في مصر.' 
                            : 'Join merchants across Abdel Aziz Street and Egypt’s premier shopping districts.';
                    }
                } else {
                    if (regBtn) {
                        regBtn.textContent = isAr ? 'إنشاء حساب جديد' : 'Create Account';
                    }
                    if (regInfoTitle) {
                        regInfoTitle.textContent = isAr ? 'انضم إلى مجتمعنا' : 'JOIN THE PLATFORM';
                    }
                    if (regInfoDesc) {
                        regInfoDesc.textContent = isAr 
                            ? 'تسوق من أشهر المحلات أو افتح متجرك الرقمي اليوم.' 
                            : 'Shop authentic stores or launch your digital storefront.';
                    }
                }
            }

            // Register Portal Pills click
            document.querySelectorAll('.reg-portal-pill').forEach(btn => {
                btn.addEventListener('click', () => {
                    setRegisterRole(btn.dataset.role);
                });
            });

            // Sliding Panel Toggles
            document.querySelectorAll('.SignUpLink').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    container.classList.add('active');
                    if (link.dataset.role) {
                        setRegisterRole(link.dataset.role);
                    }
                });
            });

            if (LoginLink) {
                LoginLink.addEventListener('click', (e) => {
                    e.preventDefault();
                    container.classList.remove('active');
                });
            }

            // Sync input floating label state
            document.querySelectorAll('.input-box input').forEach(input => {
                const update = () => {
                    if (input.value && input.value.trim().length > 0) {
                        input.classList.add('has-val');
                    } else {
                        input.classList.remove('has-val');
                    }
                };
                input.addEventListener('input', update);
                input.addEventListener('change', update);
                update();
            });

            // Auto-sync password confirmation
            const regPass = document.getElementById('reg_password');
            const regPassConf = document.getElementById('reg_password_confirmation');
            if (regPass && regPassConf) {
                regPass.addEventListener('input', () => {
                    regPassConf.value = regPass.value;
                });
            }

            // Login portal selector
            const portalBtns = document.querySelectorAll('.portal-pill:not(.reg-portal-pill)');
            const portalHidden = document.getElementById('portal-hidden-input');
            portalBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    portalBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    if (portalHidden) {
                        portalHidden.value = btn.dataset.portal;
                    }
                    if (btn.dataset.portal === 'merchant') {
                        setRegisterRole('merchant');
                    } else {
                        setRegisterRole('customer');
                    }
                });
            });

            // S-Ribbon Loader RAF engine
            const loader = document.getElementById('s-ribbon-loader');
            if (loader) {
                const TOTAL = 3100;
                const PHASE1 = 0.34;
                const PHASE2S = 0.32;
                const PHASE2E = 0.54;
                const PHASE3S = 0.52;
                const PHASE3E = 0.84;
                const PHASE4S = 0.84;

                const outlinePaths = loader.querySelectorAll('.s-outline-path');
                const navyImg = loader.querySelector('.s-loader-navy-img');
                const orangeImg = loader.querySelector('.s-loader-orange-img');
                const finalImg = loader.querySelector('.s-loader-final');
                const sheenRect = loader.querySelector('.s-loader-sheen-rect');
                const spark = loader.querySelector('.s-loader-spark');
                const logoWrap = loader.querySelector('.s-loader-logo');

                const maskUpperOrange = loader.querySelector('.s-mask-upper-orange');
                const maskLowerOrange = loader.querySelector('.s-mask-lower-orange');
                const maskOrangeFull = loader.querySelector('.s-mask-orange-full');
                const maskNavy1 = loader.querySelector('.s-mask-navy-1');
                const maskNavy2 = loader.querySelector('.s-mask-navy-2');
                const maskNavy3 = loader.querySelector('.s-mask-navy-3');
                const maskNavyFull = loader.querySelector('.s-mask-navy-full');

                let startTs = null;
                const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
                const map01 = (v, lo, hi) => clamp((v - lo) / (hi - lo), 0, 1);

                function renderFrame(p) {
                    const strokeP = map01(p, 0, PHASE1);
                    const offset = TOTAL * (1 - strokeP);
                    outlinePaths.forEach(el => {
                        el.style.strokeDashoffset = offset;
                        el.style.opacity = 0.35 + 0.65 * strokeP;
                    });

                    if (spark) spark.style.display = strokeP < 0.05 ? 'block' : 'none';

                    const orangeP = map01(p, PHASE2S, PHASE2E);
                    if (orangeImg) {
                        orangeImg.style.opacity = clamp(orangeP * 3, 0, 1);
                        if (maskUpperOrange) maskUpperOrange.style.strokeDashoffset = 475 * (1 - clamp(orangeP * 2, 0, 1));
                        if (maskLowerOrange) maskLowerOrange.style.strokeDashoffset = 220 * (1 - clamp((orangeP - 0.5) * 2, 0, 1));
                        if (maskOrangeFull) maskOrangeFull.style.display = orangeP >= 1 ? 'block' : 'none';
                    }

                    const navyP = map01(p, PHASE3S, PHASE3E);
                    if (navyImg) {
                        navyImg.style.opacity = clamp(navyP * 3, 0, 1);
                        if (maskNavy1) maskNavy1.style.strokeDashoffset = 615 * (1 - clamp(navyP * 2, 0, 1));
                        if (maskNavy2) maskNavy2.style.strokeDashoffset = 890 * (1 - clamp((navyP - 0.25) * 2, 0, 1));
                        if (maskNavy3) maskNavy3.style.strokeDashoffset = 755 * (1 - clamp((navyP - 0.5) * 2, 0, 1));
                        if (maskNavyFull) maskNavyFull.style.display = navyP >= 1 ? 'block' : 'none';
                    }

                    const finalP = map01(p, PHASE4S, 1);
                    if (finalImg) finalImg.style.opacity = finalP;
                    if (sheenRect) {
                        sheenRect.style.opacity = finalP > 0.1 && finalP < 0.9 ? 0.45 : 0;
                        if (finalP > 0.1) sheenRect.setAttribute('x', -280 + finalP * 1480);
                    }

                    if (logoWrap && p >= 1 && !logoWrap.classList.contains('is-settled')) {
                        logoWrap.classList.add('is-settled');
                    }
                }

                function tick(ts) {
                    if (!startTs) startTs = ts;
                    const elapsed = ts - startTs;
                    const p = Math.min(elapsed / TOTAL, 1);
                    renderFrame(p);
                    if (p < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        setTimeout(() => {
                            loader.classList.add('is-fading');
                            loader.addEventListener('transitionend', () => loader.classList.add('is-hidden'), { once: true });
                        }, 200);
                    }
                }

                requestAnimationFrame(tick);
            }
        });
    </script>
</body>
</html>
