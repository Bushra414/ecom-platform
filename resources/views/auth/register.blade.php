@extends('layouts.app')

@section('title', __('auth.register_meta_title'))

@section('content')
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

    <div class="auth-card-wide">
        <!-- Brand Header -->
        <div class="auth-header">
            <div class="auth-header-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="8.5" cy="7" r="4"/>
                    <line x1="20" y1="8" x2="20" y2="14"/>
                    <line x1="23" y1="11" x2="17" y2="11"/>
                </svg>
            </div>
            <h1 class="auth-title font-cairo">{{ __('auth.register_heading') }}</h1>
            <p class="auth-subtitle">{{ __('auth.register_subheading') }}</p>
        </div>

        <!-- Glassmorphism Card -->
        <div class="card-glass">
            <form method="POST" action="{{ LaravelLocalization::localizeURL(route('register')) }}" id="register-form">
                @csrf

                <!-- Name Input -->
                <div class="form-group">
                    <label for="name" class="form-label">
                        {{ __('auth.full_name_label') }} <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-input @error('name') is-invalid @enderror"
                        placeholder="{{ __('auth.full_name_placeholder') }}"
                        value="{{ old('name') }}"
                        required
                        autofocus
                    >
                    @error('name')
                        <div class="form-error">
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <!-- Email & Phone Grid -->
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="email" class="form-label">
                            {{ __('auth.email_label') }} <span style="font-size: 0.7rem; color: var(--text-dim);">{{ __('auth.email_or_phone_hint') }}</span>
                        </label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-input @error('email') is-invalid @enderror"
                            placeholder="name@example.com"
                            value="{{ old('email') }}"
                        >
                        @error('email')
                            <div class="form-error">
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">
                            {{ __('auth.phone_label') }} <span style="font-size: 0.7rem; color: var(--text-dim);">{{ __('auth.phone_format_hint') }}</span>
                        </label>
                        <input
                            type="tel"
                            name="phone"
                            id="phone"
                            class="form-input @error('phone') is-invalid @enderror"
                            placeholder="{{ __('auth.phone_placeholder') }}"
                            value="{{ old('phone') }}"
                        >
                        @error('phone')
                            <div class="form-error">
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>
                </div>

                <div style="padding: 0.75rem 1rem; border-radius: 0.75rem; background: var(--brand-gold-muted); border: 1px solid rgba(245, 158, 11, 0.2); font-size: 0.75rem; color: #fde68a; margin-bottom: 1.25rem;">
                    {{ __('auth.contact_requirement_note') }}
                </div>

                <!-- Password & Confirmation Grid -->
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password" class="form-label">
                            {{ __('auth.password_label') }} <span class="required">*</span>
                        </label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="••••••••"
                            required
                            autocomplete="new-password"
                        >
                        @error('password')
                            <div class="form-error">
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">
                            {{ __('auth.confirm_password_label') }} <span class="required">*</span>
                        </label>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-input"
                            placeholder="••••••••"
                            required
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="register-submit-button" class="btn btn-primary" data-processing-text="{{ __('auth.processing') }}" style="margin-top: 0.5rem;">
                    {{ __('auth.register_button') }}
                </button>
            </form>

            <!-- Login Link -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.8125rem; color: var(--text-muted);">
                <span>{{ __('auth.already_have_account') }}</span>
                <a href="{{ LaravelLocalization::localizeURL(route('login')) }}" id="navigate-to-login-link" style="font-weight: 700; margin-inline-start: 0.35rem;">
                    {{ __('auth.sign_in_link') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
