@extends('layouts.app')

@section('title', __('dashboard.site_title'))

@section('content')
<div class="container" style="padding-top: 2.5rem; padding-bottom: 3.5rem;">
    <!-- Hero Banner -->
    <div class="dashboard-hero">
        <div style="position: relative; z-index: 2; max-width: 700px;">
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <span class="badge badge-emerald">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981; margin-inline-end: 0.35rem;"></span>
                    {{ __('dashboard.session_active') }}
                </span>
            </div>
            <h1 style="font-size: 2rem; color: #ffffff; margin-bottom: 0.5rem;" class="font-cairo">
                {{ __('dashboard.welcome', ['name' => $user->name]) }}
            </h1>
            <p style="font-size: 0.9375rem; color: var(--text-secondary); line-height: 1.6;">
                {{ __('dashboard.welcome_subtext') }}
            </p>
        </div>
    </div>

    <!-- Identity Specs Grid -->
    <div class="dashboard-grid">
        <!-- Public ID Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">{{ __('dashboard.public_id') }}</div>
                <div class="metric-value" id="user-public-id" style="color: var(--brand-gold); background: rgba(2, 6, 23, 0.6); padding: 0.65rem; border-radius: 0.65rem; border: 1px solid var(--border-subtle); font-size: 0.9rem;">
                    {{ $user->public_id }}
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                {{ __('dashboard.public_id_desc') }}
            </div>
        </div>

        <!-- Assigned Roles Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">{{ __('dashboard.assigned_roles') }}</div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem;">
                    @forelse($user->getRoleNames() as $role)
                        <span class="badge badge-gold" style="font-size: 0.8125rem; padding: 0.35rem 0.75rem;">
                            {{ $role }}
                        </span>
                    @empty
                        <span style="font-size: 0.8125rem; color: var(--text-dim);">{{ __('dashboard.no_roles') }}</span>
                    @endforelse
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                {{ __('dashboard.roles_desc') }}
            </div>
        </div>

        <!-- Session Status Card -->
        <div class="metric-card">
            <div>
                <div class="metric-label">{{ __('dashboard.session_status') }}</div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem;">
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px var(--emerald-glow);"></span>
                    <span style="font-size: 1rem; font-weight: 700; color: #ffffff;">{{ __('dashboard.session_val') }}</span>
                </div>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 1rem;">
                {{ __('dashboard.session_desc') }}
            </div>
        </div>
    </div>

    <!-- API Reference Cards for Flutter Apps -->
    <div class="card-glass" style="margin-top: 2rem;">
        <h2 style="font-size: 1.15rem; color: #ffffff; margin-bottom: 0.35rem;" class="font-cairo">
            {{ __('dashboard.api_title') }}
        </h2>
        <p style="font-size: 0.8125rem; color: var(--text-muted);">
            {{ __('dashboard.api_desc') }}
        </p>

        <div class="api-grid">
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/register</span>
                <span class="api-desc">{{ __('dashboard.api_register') }}</span>
            </div>
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/login</span>
                <span class="api-desc">{{ __('dashboard.api_login') }}</span>
            </div>
            <div class="api-card">
                <span class="api-method get">GET</span>
                <span class="api-path">/api/v1/me</span>
                <span class="api-desc">{{ __('dashboard.api_me') }}</span>
            </div>
            <div class="api-card">
                <span class="api-method post">POST</span>
                <span class="api-path">/api/v1/auth/logout</span>
                <span class="api-desc">{{ __('dashboard.api_logout') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
