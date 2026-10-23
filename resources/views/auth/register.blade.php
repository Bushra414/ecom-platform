@extends('layouts.app')

@section('title', 'إنشاء حساب جديد')

@section('content')
<div class="auth-page-wrapper">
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
            <h1 class="auth-title font-cairo">انضم إلى أسواق مصر</h1>
            <p class="auth-subtitle">سجل حسابك للتسوق من محلات شارع عبد العزيز والمناطق التجارية</p>
        </div>

        <!-- Glassmorphism Card -->
        <div class="card-glass">
            <form method="POST" action="{{ route('register') }}" id="register-form">
                @csrf

                <!-- Name Input -->
                <div class="form-group">
                    <label for="name" class="form-label">
                        الاسم بالكامل <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-input @error('name') is-invalid @enderror"
                        placeholder="مثال: أحمد محمد علي"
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
                            البريد الإلكتروني <span style="font-size: 0.7rem; color: var(--text-dim);">(أو رقم الهاتف)</span>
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
                            رقم الهاتف <span style="font-size: 0.7rem; color: var(--text-dim);">(E.164)</span>
                        </label>
                        <input
                            type="tel"
                            name="phone"
                            id="phone"
                            class="form-input @error('phone') is-invalid @enderror"
                            placeholder="+201012345678"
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
                    💡 ملاحظة: يلزم توفير وسيلة تواصل واحدة على الأقل (البريد الإلكتروني أو رقم الهاتف).
                </div>

                <!-- Password & Confirmation Grid -->
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password" class="form-label">
                            كلمة المرور <span class="required">*</span>
                        </label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="8 أحرف على الأقل"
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
                            تأكيد كلمة المرور <span class="required">*</span>
                        </label>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-input"
                            placeholder="إعادة كتابة كلمة المرور"
                            required
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="register-submit-button" class="btn btn-primary" style="margin-top: 0.5rem;">
                    إنشاء الحساب الآن
                </button>
            </form>

            <!-- Login Link -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.8125rem; color: var(--text-muted);">
                <span>لديك حساب بالفعل؟</span>
                <a href="{{ route('login') }}" id="navigate-to-login-link" style="font-weight: 700; margin-inline-start: 0.35rem;">
                    تسجيل الدخول
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
