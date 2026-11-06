<!-- SECTION 9: Informational Content & Marketplace Guide -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="bg-white rounded-xl p-5 sm:p-6 border border-slate-200/80 shadow-sm">
        <div class="max-w-4xl">
            <h2 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">
                {{ __('Why Shaabyati is Built for Egyptian Shoppers & Local Merchants') }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
                {{ __('Shaabyati connects Egyptian consumers with genuine products across comprehensive retail categories, including smartphones, smart TVs, home appliances, modern furniture, local apparel, and authentic beauty products. All orders are backed by official distributor warranties, clear return policies, and nationwide delivery across Cairo, Giza, Alexandria, Delta, and Upper Egypt.') }}
            </p>

            <!-- Trust Badges List -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 my-5 pt-4 border-t border-slate-100">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                        <span class="material-symbols-outlined text-lg">local_shipping</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-900">{{ __('Nationwide Delivery') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Reliable shipping to all 27 Egyptian governorates.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                        <span class="material-symbols-outlined text-lg">payments</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-900">{{ __('Cash & Digital Payment') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Pay at your doorstep, with cards, or via mobile wallets.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                        <span class="material-symbols-outlined text-lg">published_with_changes</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-900">{{ __('14-Day Free Returns') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Effortless doorstep pickup with full buyer protection.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 shrink-0">
                        <span class="material-symbols-outlined text-lg">verified</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-900">{{ __('Authentic Warranties') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Official authorized agent guarantees on all tech items.') }}</p>
                    </div>
                </div>
            </div>

            <!-- Expandable Content Box -->
            <div id="seo-accordion-content" class="hidden text-xs sm:text-sm text-slate-600 space-y-3 pt-4 border-t border-slate-100">
                <div>
                    <h3 class="text-xs font-semibold text-slate-900 mb-1">
                        {{ __('Flexible Installments & Local Payment Options') }}
                    </h3>
                    <p class="leading-relaxed">
                        {{ __('We support flexible installment arrangements including ValU, Souhoola, Sympl, and 0% interest programs with National Bank of Egypt (NBE), Banque Misr, Commercial International Bank (CIB), and Banque du Caire. Customers can also pay instantly using Meeza debit cards, Vodafone Cash, and authorized Fawry retail terminals.') }}
                    </p>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-slate-900 mb-1">
                        {{ __('Supporting Egyptian Manufacturers & Regional Artisans') }}
                    </h3>
                    <p class="leading-relaxed">
                        {{ __("Through our Made in Egypt initiative, Shaabyati highlights local manufacturers in Egyptian cotton textiles, leather goods, cookware, and pantry staples. Every order directly supports regional artisans, factories, and workshops across Egypt.") }}
                    </p>
                </div>
            </div>

            <!-- Interactive Toggle Button -->
            <button type="button" id="seo-accordion-btn"
                class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-secondary hover:text-on-secondary-container transition-colors py-1 cursor-pointer">
                <span id="seo-accordion-btn-text">{{ __('Read full marketplace guide & Egyptian overview') }}</span>
                <span class="material-symbols-outlined text-sm transition-transform duration-200" id="seo-accordion-icon">expand_more</span>
            </button>
        </div>
    </div>
</section>
