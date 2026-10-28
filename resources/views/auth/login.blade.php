@extends('layouts.app')

@section('title', __('auth.meta_title'))

@section('content')
<!-- S Ribbon Loading Animation Overlay -->
<div id="s-ribbon-loader" role="status" aria-label="{{ __('auth.loading') }}" aria-live="polite">
    <div class="s-loader-logo">
        <svg viewBox="0 0 1024 1024" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <!-- Glow Filters -->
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

                <!-- Specular Sheen Gradient -->
                <linearGradient id="sload-sheen-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0" />
                    <stop offset="35%" stop-color="#FFFFFF" stop-opacity="0.4" />
                    <stop offset="50%" stop-color="#FFFFFF" stop-opacity="0.8" />
                    <stop offset="65%" stop-color="#FFFFFF" stop-opacity="0.4" />
                    <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                </linearGradient>

                <!-- Orange Facets Reveal Mask -->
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

                <!-- Navy Ribbon Body Reveal Mask -->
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

            <!-- 1. Navy Ribbon Layer -->
            <image class="s-loader-navy-img"
                   href="{{ asset('images/loader/s_navy_only.png') }}"
                   x="0" y="0" width="1024" height="1024"
                   mask="url(#sload-navy-mask)"
                   preserveAspectRatio="xMidYMid meet"
                   style="opacity: 0;" />

            <!-- 2. Orange Facets Layer -->
            <image class="s-loader-orange-img"
                   href="{{ asset('images/loader/s_orange_only.png') }}"
                   x="0" y="0" width="1024" height="1024"
                   mask="url(#sload-orange-mask)"
                   preserveAspectRatio="xMidYMid meet"
                   style="opacity: 0;" />

            <!-- 3. Outline Luminous Glow -->
            <path class="s-outline-path"
                  d="M 802.745 241.500 C 801.871 222.967, 793.929 206.794, 780.500 196.198 C 769.194 187.277, 723.210 166.893, 685.001 153.865 C 652.157 142.666, 618.292 134.922, 582.500 130.425 C 570.239 128.885, 511.342 127.548, 502 128.598 C 500.075 128.814, 494.225 129.474, 489 130.064 C 452.954 134.135, 417.032 147.202, 391.500 165.532 C 385.971 169.501, 381.921 171.758, 381 171.385 C 377.695 170.046, 361.088 169.778, 355.875 170.980 C 338.438 174.999, 306.526 197.188, 280.485 223.400 C 244.655 259.464, 222.312 302.100, 214.338 349.622 C 211.776 364.893, 211.757 401.999, 214.303 417.156 C 222.198 464.144, 244.728 507.111, 277.598 537.864 C 287.828 547.435, 305.432 560.165, 320.283 568.731 C 336.954 578.345, 391.561 605.108, 424 619.562 C 462.519 636.724, 461.211 636.122, 460.815 636.518 C 460.042 637.291, 436.613 632.729, 422.500 629.057 C 409.396 625.647, 392.497 619.924, 379.500 614.494 C 377.300 613.574, 366.725 608.638, 356 603.524 C 345.275 598.410, 334.388 593.725, 331.807 593.113 C 329.226 592.501, 323.230 592, 318.483 592 C 299.618 592, 283.994 600.858, 272.837 617.878 C 270.176 621.936, 268 625.642, 268 626.114 C 268 627.217, 248.710 672.593, 219.112 741.114 C 209.733 762.825, 209.057 765.308, 209.024 778.145 C 208.984 794.285, 213.850 806.422, 225.251 818.609 C 233.196 827.102, 241.559 832.136, 265.504 842.836 C 340.910 876.533, 413.894 893.633, 491 895.669 C 574.510 897.874, 656.698 875.342, 720.214 832.829 C 736.564 821.886, 756.882 803.195, 768.945 788 C 783.241 769.993, 797.138 744.352, 804.011 723.302 C 812.218 698.166, 815.182 680.044, 815.262 654.500 C 815.376 618.352, 808.205 586.353, 793.076 555.500 C 781.491 531.873, 769.114 515.036, 749.333 495.994 C 731.208 478.546, 714.315 467.559, 676.500 448.624 C 656.085 438.402, 643.407 432.542, 587.500 407.486 C 557.393 393.992, 557.190 393.828, 574 396.542 C 597.236 400.294, 623.853 408.355, 658.324 422.080 C 679.730 430.603, 688.356 432.663, 697.886 431.528 C 711.971 429.850, 722.017 425.006, 732.109 415.025 C 740.711 406.519, 742.148 403.875, 756.313 370.479 C 804.825 256.103, 803.595 259.518, 802.745 241.500 Z"
                  fill="none" stroke="#FFFFFF" stroke-width="28"
                  stroke-linecap="round" stroke-linejoin="round"
                  stroke-dasharray="3001" stroke-dashoffset="3001"
                  opacity="0.35" filter="url(#sload-glow)" />

            <!-- 4. Crisp Outline Stroke -->
            <path class="s-outline-path"
                  d="M 802.745 241.500 C 801.871 222.967, 793.929 206.794, 780.500 196.198 C 769.194 187.277, 723.210 166.893, 685.001 153.865 C 652.157 142.666, 618.292 134.922, 582.500 130.425 C 570.239 128.885, 511.342 127.548, 502 128.598 C 500.075 128.814, 494.225 129.474, 489 130.064 C 452.954 134.135, 417.032 147.202, 391.500 165.532 C 385.971 169.501, 381.921 171.758, 381 171.385 C 377.695 170.046, 361.088 169.778, 355.875 170.980 C 338.438 174.999, 306.526 197.188, 280.485 223.400 C 244.655 259.464, 222.312 302.100, 214.338 349.622 C 211.776 364.893, 211.757 401.999, 214.303 417.156 C 222.198 464.144, 244.728 507.111, 277.598 537.864 C 287.828 547.435, 305.432 560.165, 320.283 568.731 C 336.954 578.345, 391.561 605.108, 424 619.562 C 462.519 636.724, 461.211 636.122, 460.815 636.518 C 460.042 637.291, 436.613 632.729, 422.500 629.057 C 409.396 625.647, 392.497 619.924, 379.500 614.494 C 377.300 613.574, 366.725 608.638, 356 603.524 C 345.275 598.410, 334.388 593.725, 331.807 593.113 C 329.226 592.501, 323.230 592, 318.483 592 C 299.618 592, 283.994 600.858, 272.837 617.878 C 270.176 621.936, 268 625.642, 268 626.114 C 268 627.217, 248.710 672.593, 219.112 741.114 C 209.733 762.825, 209.057 765.308, 209.024 778.145 C 208.984 794.285, 213.850 806.422, 225.251 818.609 C 233.196 827.102, 241.559 832.136, 265.504 842.836 C 340.910 876.533, 413.894 893.633, 491 895.669 C 574.510 897.874, 656.698 875.342, 720.214 832.829 C 736.564 821.886, 756.882 803.195, 768.945 788 C 783.241 769.993, 797.138 744.352, 804.011 723.302 C 812.218 698.166, 815.182 680.044, 815.262 654.500 C 815.376 618.352, 808.205 586.353, 793.076 555.500 C 781.491 531.873, 769.114 515.036, 749.333 495.994 C 731.208 478.546, 714.315 467.559, 676.500 448.624 C 656.085 438.402, 643.407 432.542, 587.500 407.486 C 557.393 393.992, 557.190 393.828, 574 396.542 C 597.236 400.294, 623.853 408.355, 658.324 422.080 C 679.730 430.603, 688.356 432.663, 697.886 431.528 C 711.971 429.850, 722.017 425.006, 732.109 415.025 C 740.711 406.519, 742.148 403.875, 756.313 370.479 C 804.825 256.103, 803.595 259.518, 802.745 241.500 Z"
                  fill="none" stroke="#FFFFFF" stroke-width="14"
                  stroke-linecap="round" stroke-linejoin="round"
                  stroke-dasharray="3001" stroke-dashoffset="3001" />

            <!-- 5. Final Crisp Emblem (Fades in at p >= 0.84) -->
            <image class="s-loader-final"
                   href="{{ asset('images/loader/s_transparent.png') }}"
                   x="0" y="0" width="1024" height="1024"
                   preserveAspectRatio="xMidYMid meet"
                   style="opacity: 0;" />

            <!-- 6. Specular Highlight Sheen -->
            <rect class="s-loader-sheen-rect"
                  x="-280" y="100" width="180" height="820"
                  fill="url(#sload-sheen-grad)"
                  opacity="0" pointer-events="none" />

            <!-- 7. Lead Pen Spark (Right Shoulder) -->
            <g class="s-loader-spark" style="display: none;" pointer-events="none">
                <circle cx="802.745" cy="241.5" r="25.2" fill="#FFFFFF" opacity="0.4" filter="url(#sload-spark-glow)" />
                <circle cx="802.745" cy="241.5" r="10.5" fill="#FFFFFF" />
            </g>
        </svg>
    </div>
</div>

<div class="auth-page-wrapper">
    <!-- Language Switcher Pill -->
    <div class="auth-top-bar">
        <div class="lang-switcher-pill">
            @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current()) }}"
                   class="lang-switcher-link {{ app()->getLocale() === $localeCode ? 'is-active' : '' }}">
                   {{ $localeCode === 'ar' ? 'العربية' : 'English' }}
                </a>
                @if(!$loop->last)
                    <span class="lang-switcher-divider">|</span>
                @endif
            @endforeach
        </div>
    </div>

    <div class="auth-card">
        <!-- Brand Header -->
        <div class="auth-header">
            <div class="auth-header-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h1 class="auth-title font-cairo">{{ __('auth.brand_name') }}</h1>
            <p class="auth-subtitle">{{ __('auth.brand_tagline') }}</p>
            <div style="margin-top: 0.5rem;">
                <span class="badge badge-gold">{{ __('auth.marketplace_badge') }}</span>
            </div>
        </div>

        <!-- Portal Selection Toggle (Customer vs Merchant) -->
        <div class="portal-selector" id="portal-selector-bar">
            <button type="button"
                    class="portal-pill-btn {{ request('portal') === 'merchant' ? '' : 'is-active' }}"
                    id="portal-btn-customer"
                    data-portal="customer">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span>{{ __('auth.portal_customer') }}</span>
            </button>
            <button type="button"
                    class="portal-pill-btn {{ request('portal') === 'merchant' ? 'is-active' : '' }}"
                    id="portal-btn-merchant"
                    data-portal="merchant">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span>{{ __('auth.portal_merchant') }}</span>
            </button>
        </div>

        <!-- Glassmorphism Card -->
        <div class="card-glass">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <h2 style="font-size: 1.15rem; color: #ffffff;" class="font-cairo">{{ __('auth.sign_in_heading') }}</h2>
                    <p id="portal-subheading" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                        {{ request('portal') === 'merchant' ? __('auth.merchant_subheading') : __('auth.customer_subheading') }}
                    </p>
                </div>
                <span id="portal-badge" class="badge {{ request('portal') === 'merchant' ? 'badge-gold' : 'badge-slate' }}">
                    {{ request('portal') === 'merchant' ? __('auth.portal_merchant') : __('auth.portal_customer') }}
                </span>
            </div>

            <!-- Flash Session Alerts -->
            @if(session('status'))
                <div class="alert alert-success alert-auto-dismiss">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ LaravelLocalization::localizeURL(route('login')) }}" id="login-form">
                @csrf
                <input type="hidden" name="portal" id="portal-hidden-input" value="{{ request('portal', 'customer') }}">

                <!-- Identifier Input (Email or Phone) -->
                <div class="form-group">
                    <label for="identifier" class="form-label">
                        {{ __('auth.identifier_label') }} <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="text"
                            name="identifier"
                            id="identifier"
                            class="form-input @error('identifier') is-invalid @enderror"
                            placeholder="{{ __('auth.identifier_placeholder') }}"
                            value="{{ old('identifier') }}"
                            required
                            autofocus
                        >
                    </div>
                    @error('identifier')
                        <div class="form-error">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <!-- Password Input -->
                <div class="form-group">
                    <label for="password" class="form-label">
                        {{ __('auth.password_label') }} <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="{{ __('auth.password_placeholder') }}"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="input-toggle-btn" data-target="password" aria-label="{{ __('auth.toggle_password') }}">
                            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-eye-off" style="display: none;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="form-error">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" id="remember" class="checkbox-custom" {{ old('remember') ? 'checked' : '' }}>
                        <span>{{ __('auth.remember_me') }}</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="login-submit-button" class="btn btn-primary" data-processing-text="{{ __('auth.processing') }}">
                    {{ __('auth.sign_in_button') }}
                </button>
            </form>

            <!-- Registration Footer Link -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.8125rem; color: var(--text-muted);">
                <span>{{ __('auth.no_account') }}</span>
                <a href="{{ request('portal') === 'merchant' ? LaravelLocalization::localizeURL(route('merchant.register')) : LaravelLocalization::localizeURL(route('register')) }}"
                   id="navigate-to-register-link"
                   data-customer-href="{{ LaravelLocalization::localizeURL(route('register')) }}"
                   data-merchant-href="{{ LaravelLocalization::localizeURL(route('merchant.register')) }}"
                   data-customer-text="{{ __('auth.create_customer_account_link') }}"
                   data-merchant-text="{{ __('auth.create_merchant_account_link') }}"
                   style="font-weight: 700; margin-inline-start: 0.35rem;">
                    {{ request('portal') === 'merchant' ? __('auth.create_merchant_account_link') : __('auth.create_customer_account_link') }}
                </a>
            </div>
        </div>

        <!-- Demo Accounts Box with Clickable Auto-fill -->
        <div class="demo-box">
            <div class="demo-box-title">{{ __('auth.demo_box_title') }}</div>
            <div class="demo-pills">
                <div class="demo-pill" data-identifier="customer@shoppingstreets.eg" data-password="Customer123!" title="{{ __('auth.demo_pill_click') }}">
                    🛍️ {{ __('auth.portal_customer') }}: <span>customer@shoppingstreets.eg</span>
                </div>
                <div class="demo-pill" data-identifier="merchant@shoppingstreets.eg" data-password="Merchant123!" title="{{ __('auth.demo_pill_click') }}">
                    🏪 {{ __('auth.portal_merchant') }}: <span>merchant@shoppingstreets.eg</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnCustomer = document.getElementById('portal-btn-customer');
    const btnMerchant = document.getElementById('portal-btn-merchant');
    const portalHidden = document.getElementById('portal-hidden-input');
    const portalSubheading = document.getElementById('portal-subheading');
    const portalBadge = document.getElementById('portal-badge');
    const registerLink = document.getElementById('navigate-to-register-link');

    const customerSubheadingText = @json(__('auth.customer_subheading'));
    const merchantSubheadingText = @json(__('auth.merchant_subheading'));
    const customerBadgeText = @json(__('auth.portal_customer'));
    const merchantBadgeText = @json(__('auth.portal_merchant'));

    function setPortal(portal) {
        if (portal === 'merchant') {
            btnCustomer?.classList.remove('is-active');
            btnMerchant?.classList.add('is-active');
            if (portalHidden) portalHidden.value = 'merchant';
            if (portalSubheading) portalSubheading.textContent = merchantSubheadingText;
            if (portalBadge) {
                portalBadge.textContent = merchantBadgeText;
                portalBadge.className = 'badge badge-gold';
            }
            if (registerLink) {
                registerLink.href = registerLink.getAttribute('data-merchant-href');
                registerLink.textContent = registerLink.getAttribute('data-merchant-text');
            }
        } else {
            btnMerchant?.classList.remove('is-active');
            btnCustomer?.classList.add('is-active');
            if (portalHidden) portalHidden.value = 'customer';
            if (portalSubheading) portalSubheading.textContent = customerSubheadingText;
            if (portalBadge) {
                portalBadge.textContent = customerBadgeText;
                portalBadge.className = 'badge badge-slate';
            }
            if (registerLink) {
                registerLink.href = registerLink.getAttribute('data-customer-href');
                registerLink.textContent = registerLink.getAttribute('data-customer-text');
            }
        }

        // Update URL query string without page reload
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('portal', portal);
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}
    }

    btnCustomer?.addEventListener('click', () => setPortal('customer'));
    btnMerchant?.addEventListener('click', () => setPortal('merchant'));
});
</script>
@endsection
