<!-- SECTION 9: Informational Shopping Content (Accordion & Guides) -->
<section class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    <div class="bg-surface-container-lowest rounded-2xl p-space-lg sm:p-space-xl border border-outline-variant/30 shadow-sm">
        <div class="max-w-4xl">
            <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">
                {{ __("Why Shaabyati is Egypt's Favorite Online Shopping Destination") }}
            </h2>
            <p class="font-body-lg text-body-lg text-on-surface-variant mt-space-sm leading-relaxed text-pretty">
                {{ __('Shaabyati connects Egyptian consumers to over 2,000,000 genuine products across 15+ comprehensive retail categories. From the latest smartphones, 4K Smart TVs, and kitchen appliances to everyday grocery staples, trendy Egyptian fashion, and authentic international fragrances, we deliver convenience and peace of mind to millions of homes across Cairo, Giza, Alexandria, the Delta, Upper Egypt, and the Red Sea.') }}
            </p>

            <!-- Trust Badges List -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-space-md my-space-lg pt-space-md border-t border-surface-container">
                <div class="flex items-start gap-space-sm">
                    <div class="w-10 h-10 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary shrink-0">
                        <span class="material-symbols-outlined text-xl">local_shipping</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ __('Nationwide Delivery') }}</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ __('Reaching every Egyptian governorate reliably.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center text-primary shrink-0">
                        <span class="material-symbols-outlined text-xl">payments</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ __('Cash on Delivery') }}</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ __('Pay safely at your doorstep or with cards.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="w-10 h-10 rounded-xl bg-secondary-container/20 flex items-center justify-center text-secondary-container shrink-0">
                        <span class="material-symbols-outlined text-xl">assignment_return</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ __('15-Day Free Returns') }}</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ __('Effortless pickup with full buyer protection.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="w-10 h-10 rounded-xl bg-emerald-container flex items-center justify-center text-emerald-accent shrink-0">
                        <span class="material-symbols-outlined text-xl">verified</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ __('Authentic Warranties') }}</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ __('Authorized agent guarantees on all tech items.') }}</p>
                    </div>
                </div>
            </div>

            <!-- Expandable Content Box -->
            <div id="seo-accordion-content" class="hidden font-body-md text-body-md text-on-surface-variant space-y-space-md pt-space-md border-t border-surface-container">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-1">
                        {{ __('Smart Installments & Local Payment Options') }}
                    </h3>
                    <p class="leading-relaxed">
                        {{ __('We empower Egyptian shoppers with flexible payment options including ValU Buy Now Pay Later, Souhoola, Sympl, and 0% interest installment agreements with National Bank of Egypt (NBE), Banque Misr, Commercial International Bank (CIB), and Banque du Caire. You can also settle transactions instantly via Meeza national debit cards, Vodafone Cash, and over 150,000 Fawry retail terminals.') }}
                    </p>
                </div>
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-1">
                        {{ __('Empowering Egyptian Manufacturers & Local Artisans') }}
                    </h3>
                    <p class="leading-relaxed">
                        {{ __("Through our 'Made in Egypt' initiative, Shaabyati proudly showcases thousands of local Egyptian brands in apparel, home textiles, leather goods, and organic pantry items. Every purchase supports local factories, designers, and artisans creating high quality products made right along the Nile.") }}
                    </p>
                </div>
            </div>

            <!-- Modern Interactive Toggle Button -->
            <button type="button" id="seo-accordion-btn"
                class="mt-space-md inline-flex items-center gap-1.5 font-label-button text-label-button text-secondary hover:text-on-secondary-container transition-colors py-1 cursor-pointer font-bold">
                <span id="seo-accordion-btn-text">{{ __('Read Full Shopping Guide & Egyptian Market Overview') }}</span>
                <span class="material-symbols-outlined text-base transition-transform duration-200" id="seo-accordion-icon">expand_more</span>
            </button>
        </div>
    </div>
</section>