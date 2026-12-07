@php
    $currentLocale = app()->getLocale();
    $isAr = $currentLocale === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $isAr ? 'ج.م' : 'EGP';
    $user = auth()->user();
@endphp

<div class="flex flex-col gap-4">
    <!-- 1. Customer Identity Card (Stitch Saffron Ring) -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-4 flex flex-col gap-3 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full bg-[#051424] border-2 border-[#fea619] text-[#fea619] flex items-center justify-center font-bold text-lg flex-shrink-0 shadow-inner">
                {{ strtoupper(substr($user->name ?? 'C', 0, 1)) }}
            </div>
            <div class="flex flex-col min-w-0">
                <span class="font-bold text-white text-sm truncate">
                    {{ $user->name ?? __('customer.shaabyati_customer') }}
                </span>
                <span class="text-xs text-slate-400 truncate mt-0.5">
                    {{ $user->email ?? $user->phone ?? '' }}
                </span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-[#1c2d42] text-[11px]">
            <span class="inline-flex items-center gap-1 text-[#22c55e] font-medium">
                <span class="material-symbols-outlined text-sm">verified</span>
                <span>{{ __('customer.verified_account') }}</span>
            </span>
            <span class="text-slate-400 font-mono text-[10px]">
                {{ $user->phone ? (Str::startsWith($user->phone, '+20') ? $user->phone : '+20 '.$user->phone) : '' }}
            </span>
        </div>
    </div>

    <!-- 2. Sidebar Navigation Menu (Stitch Active Saffron Pill with Chevron) -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-2 flex flex-col gap-1 shadow-sm">
        <div class="px-3 py-1.5">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                {{ __('customer.nav.account_hub') }}
            </span>
        </div>

        <!-- Account Overview -->
        @php $isDashboard = request()->routeIs('*customer.dashboard*'); @endphp
        <a href="{{ route($lp.'customer.dashboard') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isDashboard ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isDashboard ? 'text-[#091426]' : 'text-slate-400' }}" @if($isDashboard) style="font-variation-settings: 'FILL' 1;" @endif>dashboard</span>
                <span>{{ __('customer.nav.dashboard') }}</span>
            </div>
            @if($isDashboard)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @endif
        </a>

        <!-- Profile Settings -->
        @php $isProfile = request()->routeIs('*customer.settings*'); @endphp
        <a href="{{ route($lp.'customer.settings.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isProfile ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isProfile ? 'text-[#091426]' : 'text-slate-400' }}" @if($isProfile) style="font-variation-settings: 'FILL' 1;" @endif>person</span>
                <span>{{ __('customer.settings_tabs.profile') }}</span>
            </div>
            @if($isProfile)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @endif
        </a>

        <!-- My Orders & Pickups -->
        @php $isOrders = request()->routeIs('*customer.orders*'); @endphp
        <a href="{{ route($lp.'customer.orders.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isOrders ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isOrders ? 'text-[#091426]' : 'text-slate-400' }}" @if($isOrders) style="font-variation-settings: 'FILL' 1;" @endif>package_2</span>
                <span>{{ __('customer.nav.orders') }}</span>
            </div>
            @if($isOrders)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @elseif(isset($ordersCount) && $ordersCount > 0)
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#162638] text-slate-400 font-mono">{{ $ordersCount }}</span>
            @endif
        </a>

        <!-- Saved Delivery Addresses -->
        @php $isAddresses = request()->routeIs('*customer.addresses*'); @endphp
        <a href="{{ route($lp.'customer.addresses.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isAddresses ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isAddresses ? 'text-[#091426]' : 'text-slate-400' }}" @if($isAddresses) style="font-variation-settings: 'FILL' 1;" @endif>pin_drop</span>
                <span>{{ __('customer.nav.addresses') }}</span>
            </div>
            @if($isAddresses)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @elseif(isset($addressesCount) && $addressesCount > 0)
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#162638] text-slate-400 font-mono">{{ $addressesCount }}</span>
            @endif
        </a>

        <!-- Wishlist -->
        @php $isWishlist = request()->routeIs('*customer.wishlist*'); @endphp
        <a href="{{ route($lp.'customer.wishlist.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isWishlist ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isWishlist ? 'text-[#091426]' : 'text-slate-400' }}" @if($isWishlist) style="font-variation-settings: 'FILL' 1;" @endif>favorite</span>
                <span>{{ __('customer.nav.wishlist') }}</span>
            </div>
            @if($isWishlist)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @elseif(isset($wishlistCount) && $wishlistCount > 0)
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#162638] text-slate-400 font-mono">{{ $wishlistCount }} {{ $isAr ? 'عنصر' : 'items' }}</span>
            @endif
        </a>

        <!-- My Reviews -->
        @php $isReviews = request()->routeIs('*customer.reviews*'); @endphp
        <a href="{{ route($lp.'customer.reviews.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isReviews ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isReviews ? 'text-[#091426]' : 'text-slate-400' }}" @if($isReviews) style="font-variation-settings: 'FILL' 1;" @endif>rate_review</span>
                <span>{{ __('customer.nav.reviews') }}</span>
            </div>
            @if($isReviews)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @elseif(isset($reviewsCount) && $reviewsCount > 0)
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#162638] text-slate-400 font-mono">{{ $reviewsCount }}</span>
            @endif
        </a>

        <!-- Negotiations & Chat -->
        @php $isNegotiations = request()->routeIs('*customer.negotiations*'); @endphp
        <a href="{{ route($lp.'customer.negotiations.index') }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all {{ $isNegotiations ? 'bg-[#fea619] text-[#091426] font-bold shadow-sm' : 'text-slate-300 hover:bg-[#162638] hover:text-white font-medium' }}">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg {{ $isNegotiations ? 'text-[#091426]' : 'text-slate-400' }}" @if($isNegotiations) style="font-variation-settings: 'FILL' 1;" @endif>forum</span>
                <span>{{ $isAr ? 'المحادثات والتفاوض' : 'Negotiations & Chat' }}</span>
            </div>
            @if($isNegotiations)
                <span class="material-symbols-outlined text-base rtl:rotate-180">chevron_right</span>
            @endif
        </a>

        <!-- Security & Preferences Sub-link (anchored) -->
        <a href="{{ route($lp.'customer.settings.index').'#security' }}"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-xs text-slate-300 hover:bg-[#162638] hover:text-white transition-colors font-medium">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg text-slate-400">lock_reset</span>
                <span>{{ __('customer.security.title') }}</span>
            </div>
        </a>
    </div>

    <!-- 3. Storefront Link & Sign Out Card (Stitch Footer Actions) -->
    <div class="bg-[#0d1c2d] border border-[#1c2d42] rounded-xl p-3 flex flex-col gap-2 shadow-sm">
        <a href="{{ route($lp.'store.index') }}"
            class="flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-[#162638] hover:bg-[#20364d] text-xs font-semibold text-white border border-[#1c2d42] transition-colors">
            <span class="material-symbols-outlined text-base text-[#fea619]">storefront</span>
            <span>{{ __('customer.nav.browse_store') }}</span>
        </a>

        <form action="{{ route($lp.'logout') }}" method="POST" class="w-full">
            @csrf
            <button type="submit"
                class="w-full flex items-center justify-center gap-1.5 py-1.5 text-xs text-red-400 hover:text-red-300 hover:bg-red-950/30 rounded-lg transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-base">logout</span>
                <span>{{ __('customer.nav.sign_out') }}</span>
            </button>
        </form>
    </div>
</div>
