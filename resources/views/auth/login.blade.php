@extends('layouts.app')

@section('title', 'تسجيل الدخول')

@section('content')
<div class="auth-page-wrapper">
    <div class="auth-card">
        <!-- Brand Header -->
        <div class="auth-header">
            <div class="auth-header-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h1 class="auth-title font-cairo">أسواق مصر</h1>
            <p class="auth-subtitle">بوابة التجارة والمحلات — شارع عبد العزيز، القاهرة</p>
            <div style="margin-top: 0.5rem;">
                <span class="badge badge-gold">Shopping Streets Marketplace</span>
            </div>
        </div>

        <!-- Glassmorphism Card -->
        <div class="card-glass">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-subtle);">
                <div>
                    <h2 style="font-size: 1.15rem; color: #ffffff;" class="font-cairo">تسجيل الدخول</h2>
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">أدخل بريدك الإلكتروني أو رقم هاتفك</p>
                </div>
                <span class="badge badge-slate">حساب موثق</span>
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

            <form method="POST" action="{{ route('login') }}" id="login-form">
                @csrf

                <!-- Identifier Input (Email or Phone) -->
                <div class="form-group">
                    <label for="identifier" class="form-label">
                        البريد الإلكتروني أو رقم الهاتف <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="text"
                            name="identifier"
                            id="identifier"
                            class="form-input @error('identifier') is-invalid @enderror"
                            placeholder="name@example.com أو +2010..."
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
                        كلمة المرور <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="input-toggle-btn" data-target="password" aria-label="Toggle password visibility">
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
                        <span>تذكر تسجيل الدخول</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="login-submit-button" class="btn btn-primary">
                    دخول إلى الحساب
                </button>
            </form>

            <!-- Registration Footer Link -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.8125rem; color: var(--text-muted);">
                <span>ليس لديك حساب بعد؟</span>
                <a href="{{ route('register') }}" id="navigate-to-register-link" style="font-weight: 700; margin-inline-start: 0.35rem;">
                    إنشاء حساب جديد
                </a>
            </div>
        </div>

        <!-- Demo Accounts Box with Clickable Auto-fill -->
        <div class="demo-box">
            <div class="demo-box-title">⚡ اضغط للملء التلقائي (Demo Accounts):</div>
            <div class="demo-pills">
                <div class="demo-pill" data-identifier="admin@shoppingstreets.eg" data-password="AdminSecret123!" title="اضغط للملء">
                    Admin: <span>admin@shoppingstreets.eg</span>
                </div>
                <div class="demo-pill" data-identifier="customer@shoppingstreets.eg" data-password="Customer123!" title="اضغط للملء">
                    Customer: <span>customer@shoppingstreets.eg</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
