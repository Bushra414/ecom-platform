<!-- SECTION 7: Payment & Banking Promotions -->
<section id="banking" class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Promo 1: CIB -->
        <div class="bg-white rounded-xl p-4 shadow-xs border border-slate-200/80 flex items-start gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                <span class="material-symbols-outlined text-xl">account_balance</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block truncate">
                    {{ __('CIB Bank Exclusive') }}
                </span>
                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                    {{ __('20% Extra Cashback') }}
                </h3>
                <div class="flex items-center justify-between gap-1 mt-2 pt-2 border-t border-slate-100">
                    <span class="text-xs text-slate-600">
                        Code: <strong class="font-semibold text-slate-900">CIB20</strong>
                    </span>
                    <button type="button" data-copy-coupon="CIB20"
                        class="copy-coupon-btn text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded transition-colors flex items-center gap-1 cursor-pointer"
                        title="{{ __('Click to copy code') }}">
                        <span class="material-symbols-outlined text-xs">content_copy</span>
                        <span>{{ __('Copy') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Promo 2: Banque Misr -->
        <div class="bg-white rounded-xl p-4 shadow-xs border border-slate-200/80 flex items-start gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                <span class="material-symbols-outlined text-xl">credit_score</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block">
                    {{ __('Banque Misr') }}
                </span>
                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                    {{ __('0% Interest up to 12 Months') }}
                </h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ __('Zero administrative and purchase processing fees.') }}
                </p>
            </div>
        </div>

        <!-- Promo 3: ValU -->
        <div class="bg-white rounded-xl p-4 shadow-xs border border-slate-200/80 flex items-start gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                <span class="material-symbols-outlined text-xl">shopping_cart_checkout</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block">
                    {{ __('ValU Buy Now Pay Later') }}
                </span>
                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                    {{ __('Zero Down Payment') }}
                </h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ __('Instant digital approval up to 60 flexible installments.') }}
                </p>
            </div>
        </div>

        <!-- Promo 4: Meeza & Fawry -->
        <div class="bg-white rounded-xl p-4 shadow-xs border border-slate-200/80 flex items-start gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                <span class="material-symbols-outlined text-xl">point_of_sale</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block">
                    {{ __('Meeza & Fawry Pay') }}
                </span>
                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                    {{ __('Local Payment Support') }}
                </h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ __('Pay securely via Meeza cards, Fawry kiosks, or mobile wallets.') }}
                </p>
            </div>
        </div>
    </div>
</section>
