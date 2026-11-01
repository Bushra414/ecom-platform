@extends('store.layout.app')

@section('title', __('My Account') . ' — Shaabyati')

@section('content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-lg">
    <!-- Top Account Welcome Banner -->
    <div class="bg-primary text-on-primary rounded-2xl p-space-lg sm:p-space-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md shadow-md mb-space-lg">
        <div class="flex items-center gap-space-md">
            <div class="w-16 h-16 rounded-full bg-secondary-container/20 border-2 border-secondary-container flex items-center justify-center text-secondary-container font-extrabold text-2xl">
                {{ strtoupper(substr($user->name ?? 'C', 0, 1)) }}
            </div>
            <div>
                <span class="text-xs uppercase tracking-wider text-secondary-container font-bold">{{ __('Shaabyati Customer') }}</span>
                <h1 class="text-2xl font-bold mt-0.5">{{ __('Hello, :name', ['name' => $user->name ?? 'Shopper']) }}</h1>
                <p class="text-xs text-on-primary-container mt-1">{{ $user->email ?? '' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-space-sm flex-wrap">
            <a href="{{ route($lp.'store.index') }}" class="bg-surface-container-low hover:bg-surface-container text-primary font-bold text-xs px-space-md py-2.5 rounded-xl transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-base">shopping_bag</span>
                <span>{{ __('Browse Store') }}</span>
            </a>
            <form action="{{ route($lp.'logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-error/20 hover:bg-error/30 text-error font-bold text-xs px-space-md py-2.5 rounded-xl transition-colors flex items-center gap-1">
                    <span class="material-symbols-outlined text-base">logout</span>
                    <span>{{ __('Sign Out') }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Main Grid: 3 Pillars -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md mb-space-lg">
        <!-- 1. Orders Card -->
        <div class="bg-surface-container-lowest p-space-lg rounded-2xl border border-outline-variant/30 shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="material-symbols-outlined text-secondary-container text-3xl">local_shipping</span>
                    <h2 class="font-bold text-base text-on-surface mt-2">{{ __('Your Orders') }}</h2>
                    <p class="text-xs text-on-surface-variant mt-1">{{ __('Track live packages, check delivery history, or reorder favorite essentials.') }}</p>
                </div>
                <span class="text-xs bg-surface-container px-2 py-1 rounded font-bold">3 {{ __('Total') }}</span>
            </div>
            <div class="mt-space-md pt-space-xs border-t border-surface-container">
                <span class="text-xs text-secondary font-bold flex items-center gap-1">
                    {{ __('View all shipments') }}
                    <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                </span>
            </div>
        </div>

        <!-- 2. NilePay & Wallet Card -->
        <div class="bg-surface-container-lowest p-space-lg rounded-2xl border border-outline-variant/30 shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="material-symbols-outlined text-emerald-accent text-3xl">account_balance_wallet</span>
                    <h2 class="font-bold text-base text-on-surface mt-2">{{ __('Wallet & Installments') }}</h2>
                    <p class="text-xs text-on-surface-variant mt-1">{{ __('Manage 0% bank installment eligibility, cashback balances, and cards.') }}</p>
                </div>
                <span class="text-xs bg-emerald-container text-emerald-accent px-2 py-1 rounded font-bold">EGP 250</span>
            </div>
            <div class="mt-space-md pt-space-xs border-t border-surface-container">
                <span class="text-xs text-secondary font-bold flex items-center gap-1">
                    {{ __('Manage payments') }}
                    <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                </span>
            </div>
        </div>

        <!-- 3. Delivery Addresses -->
        <div class="bg-surface-container-lowest p-space-lg rounded-2xl border border-outline-variant/30 shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="material-symbols-outlined text-primary text-3xl">location_on</span>
                    <h2 class="font-bold text-base text-on-surface mt-2">{{ __('Saved Addresses') }}</h2>
                    <p class="text-xs text-on-surface-variant mt-1">{{ __('Primary: Cairo, Tagamoa 5, District 1. 2-hour Cairo Blitz ready.') }}</p>
                </div>
                <span class="text-xs bg-surface-container px-2 py-1 rounded font-bold">2 {{ __('Saved') }}</span>
            </div>
            <div class="mt-space-md pt-space-xs border-t border-surface-container">
                <span class="text-xs text-secondary font-bold flex items-center gap-1">
                    {{ __('Edit addresses') }}
                    <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Become a Partner Banner -->
    <div class="bg-gradient-to-r from-primary-container to-primary text-on-primary rounded-2xl p-space-lg flex flex-col sm:flex-row items-center justify-between gap-space-md shadow-md border border-outline-variant/20">
        <div class="flex items-center gap-space-md">
            <div class="w-12 h-12 rounded-xl bg-secondary-container/20 flex items-center justify-center text-secondary-container shrink-0">
                <span class="material-symbols-outlined text-2xl">storefront</span>
            </div>
            <div>
                <h3 class="font-bold text-base">{{ __('Want to sell on Shaabyati?') }}</h3>
                <p class="text-xs text-on-primary-container mt-0.5">{{ __('Open your store today and start reaching millions of shoppers across Egypt.') }}</p>
            </div>
        </div>
        <a href="{{ route($lp.'merchant.register') }}" class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container text-xs font-bold px-space-lg py-2.5 rounded-xl transition-all shadow shrink-0 flex items-center gap-1">
            <span>{{ __('Become a Seller') }}</span>
            <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
        </a>
    </div>
</div>
@endsection
