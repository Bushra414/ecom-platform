@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $currency = $currentLocale === 'ar' ? 'ج.م' : 'EGP';
    $user = auth()->user();
@endphp

<div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-6 shadow-xl">
    <!-- 1. Customer Identity Card -->
    <div class="flex items-center gap-3.5 pb-5 border-b border-[#1e3557]">
        <div class="w-13 h-13 rounded-2xl bg-[#0a1424] border-2 border-[#E89725] flex items-center justify-center text-[#E89725] font-mono font-bold text-xl shrink-0 shadow-inner">
            {{ strtoupper(substr($user->name ?? 'C', 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-bold text-white truncate">
                    {{ $user->name ?? __('customer.shaabyati_customer') }}
                </h3>
                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono text-[#8B9EB7] bg-[#0a1424] border border-[#1e3557]">
                    {{ __('Shaabyati Customer') }}
                </span>
            </div>
            <p class="text-xs text-[#8B9EB7] font-mono truncate mt-0.5">
                {{ $user->phone ?? $user->email ?? '' }}
            </p>
            <div class="flex items-center gap-1.5 mt-1.5">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#102d24] text-[#34d399] border border-[#1b4d3e]">
                    <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ __('customer.verified_account') }}</span>
                </span>
            </div>
        </div>
    </div>

    <!-- 2. NilePay Credit Quick Strip -->
    <div class="space-y-2.5">
        <!-- Wallet Credit -->
        <div class="p-3.5 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#182a45] text-[#E89725] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                </div>
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block leading-none">{{ __('customer.wallet_credit') }}</span>
                    <span class="text-sm font-bold font-mono text-[#E89725] mt-1 block">
                        {{ number_format($walletBalance ?? 250, 2) }} <span class="text-[10px] font-normal text-[#8B9EB7]">{{ $currency }}</span>
                    </span>
                </div>
            </div>
            <span class="text-[10px] px-2 py-0.5 rounded bg-[#2b2216] text-[#E89725] border border-[#3d2f1c] font-mono">
                Active
            </span>
        </div>
    </div>

    <!-- 3. Navigation Links -->
    <nav class="space-y-1 text-xs">
        <span class="text-[10px] uppercase font-mono tracking-wider text-[#5D7290] px-3 block mb-2 font-semibold">
            {{ __('customer.nav.account_hub') }}
        </span>

        <!-- Dashboard / Overview -->
        <a href="{{ route($lp.'customer.dashboard') }}"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all group {{ request()->routeIs('*customer.dashboard*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-md' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
            <svg class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110 {{ request()->routeIs('*customer.dashboard*') ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
            </svg>
            <span class="flex-1">{{ __('customer.nav.dashboard') }}</span>
        </a>

        <!-- My Orders & Pickups -->
        <a href="{{ route($lp.'customer.orders.index') }}"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all group {{ request()->routeIs('*customer.orders*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-md' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
            <svg class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110 {{ request()->routeIs('*customer.orders*') ? 'text-[#0E1B2E]' : 'text-[#8B9EB7] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <span class="flex-1">{{ __('customer.nav.orders') }}</span>
            @if(isset($ordersCount) && $ordersCount > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono {{ request()->routeIs('*customer.orders*') ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#0a1424] text-[#8B9EB7]' }}">
                    {{ $ordersCount }}
                </span>
            @endif
        </a>

        <!-- Saved Delivery Addresses -->
        <a href="{{ route($lp.'customer.dashboard') }}#addresses"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-[#8B9EB7] hover:text-white hover:bg-[#182a45] transition-all group">
            <svg class="w-4 h-4 shrink-0 text-[#8B9EB7] group-hover:text-white transition-transform group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <span class="flex-1">{{ __('customer.nav.addresses') }}</span>
            @if(isset($addressesCount) && $addressesCount > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-[#0a1424] text-[#8B9EB7]">
                    {{ $addressesCount }}
                </span>
            @endif
        </a>

        <!-- Account Settings & Preferences -->
        <div class="pt-3">
            <a href="{{ route($lp.'customer.settings.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-all group {{ request()->routeIs('*customer.settings*') ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-md' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                <svg class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110 {{ request()->routeIs('*customer.settings*') ? 'text-[#0E1B2E]' : 'text-[#E89725]' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span class="flex-1">{{ __('customer.nav.settings') }}</span>
                <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#1e3557] text-[#E89725]">
                    3
                </span>
            </a>

            <!-- Settings Sub-links (visible on settings page) -->
            @if(request()->routeIs('*customer.settings*'))
                <div class="mt-2 pl-7 rtl:pl-0 rtl:pr-7 space-y-1 text-[11px] border-l-2 rtl:border-l-0 rtl:border-r-2 border-[#1e3557] my-2">
                    <a href="#profile" class="block py-1 text-[#8B9EB7] hover:text-[#E89725] transition-colors">
                        • {{ __('customer.settings_tabs.profile') }}
                    </a>
                    <a href="#security" class="block py-1 text-[#8B9EB7] hover:text-[#E89725] transition-colors">
                        • {{ __('customer.settings_tabs.security') }}
                    </a>
                    <a href="#delete-account" class="block py-1 text-[#8B9EB7] hover:text-red-400 transition-colors">
                        • {{ __('customer.settings_tabs.delete_account') }}
                    </a>
                </div>
            @endif
        </div>
    </nav>

    <!-- 4. Support & Egyptian Consumer Protection Policy -->
    <div class="p-3.5 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-1.5">
        <div class="flex items-center gap-2 text-xs font-semibold text-white">
            <svg class="w-4 h-4 text-[#34d399]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
            <span>{{ __('customer.privacy.data_rights_title') }}</span>
        </div>
        <p class="text-[11px] text-[#8B9EB7] leading-relaxed">
            {{ __('customer.nav.support') }}
        </p>
    </div>

    <!-- 5. Footer Quick Actions (Storefront & Sign Out) -->
    <div class="pt-4 border-t border-[#1e3557] flex flex-col gap-2">
        <a href="{{ route($lp.'store.index') }}"
            class="flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-[#182a45] hover:bg-[#203658] text-xs font-semibold text-white border border-[#1e3557] transition-colors">
            <svg class="w-3.5 h-3.5 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span>{{ __('customer.nav.browse_store') }}</span>
        </a>

        <form action="{{ route($lp.'logout') }}" method="POST" class="w-full">
            @csrf
            <button type="submit"
                class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-transparent hover:bg-red-500/10 text-xs font-medium text-[#8B9EB7] hover:text-red-400 border border-transparent hover:border-red-500/20 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>{{ __('customer.nav.sign_out') }}</span>
            </button>
        </form>
    </div>
</div>

