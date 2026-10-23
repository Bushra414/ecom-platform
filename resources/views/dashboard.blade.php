@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
<div class="container" style="padding-top: 2.5rem; padding-bottom: 3.5rem;">
    <!-- Hero Banner -->
    <div class="dashboard-hero">
        <div style="position: relative; z-index: 2; max-width: 700px;">
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <span class="badge badge-emerald">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981; margin-inline-end: 0.35rem;"></span>
                    جلسة تسجيل الدخول نشطة ومؤمّنة
                </span>
            </div>
            <h1 style="font-size: 2rem; color: #ffffff; margin-bottom: 0.5rem;" class="font-cairo">
                مرحباً بك، {{ $user->name }} 👋
            </h1>
            <p style="font-size: 0.9375rem; color: var(--text-secondary); line-height: 1.6;">
                تم التحقق من هويتك بنجاح عبر نظام المصادقة الموحّد لأسواق مصر. منصة السوق المركزي لشارع عبد العزيز بالقاهرة جاهزة لبدء المعاملات وإدارة المتاجر والعروض.
            </p>
        </div>
    </div>

    <!-- Identity Specs Grid -->
    <div class="dashboard-grid">
        <!-- Public ID Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">المعرف الخارجي العام (Public ULID)</div>
                <div class="metric-value" id="user-public-id" style="color: var(--brand-gold); background: rgba(2, 6, 23, 0.6); padding: 0.65rem; border-radius: 0.65rem; border: 1px solid var(--border-subtle); font-size: 0.9rem;">
                    {{ $user->public_id }}
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                معرّف ULID آمن لا يكشف الرقم التعريفي الداخلي لقاعدة البيانات.
            </div>
        </div>

        <!-- Assigned Roles Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">الأدوار والصلاحيات (Assigned Roles)</div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem;">
                    @forelse($user->getRoleNames() as $role)
                        <span class="badge badge-gold" style="font-size: 0.8125rem; padding: 0.35rem 0.75rem;">
                            {{ $role }}
                        </span>
                    @empty
                        <span style="font-size: 0.8125rem; color: var(--text-dim);">لا توجد أدوار مسندة</span>
                    @endforelse
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                مدار عبر مكتبة Spatie Laravel Permissions المعتمدة للمشروع.
            </div>
        </div>

        <!-- Session Status Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">حالة جلسة العمل (Session Guard)</div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem;">
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px var(--emerald-glow);"></span>
                    <span style="font-size: 1rem; font-weight: 700; color: #ffffff;">Web Session (CSRF Guarded)</span>
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                متوافق مع حماية ملفات تعريف الارتباط الآمنة HttpOnly و SameSite.
            </div>
        </div>
    </div>

    <!-- API Reference Cards for Flutter Apps -->
    <div class="card-glass" style="margin-top: 2rem;">
        <h2 style="font-size: 1.15rem; color: #ffffff; margin-bottom: 0.35rem;" class="font-cairo">
            نقاط النهاية لتطبيقات الموبايل (Flutter REST API v1)
        </h2>
        <p style="font-size: 0.8125rem; color: var(--text-muted);">
            تعتمد تطبيقات Flutter المخصصة للمشتري والتاجر على واجهات برمجة التطبيقات v1 عبر توكنات Sanctum القابلة للإلغاء:
        </p>

        <div class="api-grid">
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/register</span>
                <span class="api-desc">تسجيل مستخدم وإصدار توكن</span>
            </div>
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/login</span>
                <span class="api-desc">دخول بإيميل أو هاتف</span>
            </div>
            <div class="api-card">
                <span class="api-method get">GET</span>
                <span class="api-path">/api/v1/me</span>
                <span class="api-desc">ملف المستخدم والأدوار</span>
            </div>
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/logout</span>
                <span class="api-desc">إلغاء التوكن للجهاز</span>
            </div>
        </div>
    </div>
</div>
@endsection
