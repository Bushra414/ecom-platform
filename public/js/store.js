// Storefront Core JavaScript
document.addEventListener('DOMContentLoaded', function () {
    // 1. Hero Countdown Timer
    initHeroCountdown();

    // 2. Shopping Controls & Filter Interactivity
    initShoppingControls();

    // 3. One-Click Coupon Code Copy
    initCouponCopy();

    // 4. FAQ / SEO Content Accordion
    initFaqAccordion();

    // 5. Hero Carousel Indicators
    initHeroIndicators();

    // 6. Secondary Navbar Mega-Menus
    initNavbarMegaMenus();
});

function initHeroCountdown() {
    const countdownEl = document.getElementById('hero-countdown');
    if (!countdownEl) return;

    let totalSeconds = 14 * 3600 + 20 * 60 + 2;

    const timer = setInterval(function () {
        if (totalSeconds <= 0) {
            clearInterval(timer);
            countdownEl.textContent = '00h : 00m : 00s';
            return;
        }

        totalSeconds--;
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        countdownEl.textContent = 
            String(hours).padStart(2, '0') + 'h : ' +
            String(minutes).padStart(2, '0') + 'm : ' +
            String(seconds).padStart(2, '0') + 's';
    }, 1000);
}

function initShoppingControls() {
    // Grid vs List view switcher
    const gridBtn = document.getElementById('view-grid-btn');
    const listBtn = document.getElementById('view-list-btn');
    const productsContainer = document.getElementById('products-container');

    if (gridBtn && listBtn && productsContainer) {
        gridBtn.addEventListener('click', function () {
            productsContainer.classList.remove('grid-cols-1');
            productsContainer.classList.add('grid-cols-1', 'sm:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4');
            
            // Toggle active styles on buttons
            gridBtn.classList.add('bg-primary', 'text-on-primary');
            gridBtn.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
            listBtn.classList.remove('bg-primary', 'text-on-primary');
            listBtn.classList.add('bg-surface-container-low', 'text-on-surface-variant');

            // Toggle card inner classes
            document.querySelectorAll('.store-product-card').forEach(function (card) {
                card.classList.remove('store-card-list');
                card.classList.add('store-card-grid');
            });
        });

        listBtn.addEventListener('click', function () {
            productsContainer.classList.remove('sm:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4');
            productsContainer.classList.add('grid-cols-1');

            // Toggle active styles on buttons
            listBtn.classList.add('bg-primary', 'text-on-primary');
            listBtn.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
            gridBtn.classList.remove('bg-primary', 'text-on-primary');
            gridBtn.classList.add('bg-surface-container-low', 'text-on-surface-variant');

            // Toggle card inner classes
            document.querySelectorAll('.store-product-card').forEach(function (card) {
                card.classList.remove('store-card-grid');
                card.classList.add('store-card-list');
            });
        });
    }

    // Price input synchronization
    const minPriceInput = document.getElementById('filter-min-price');
    const maxPriceInput = document.getElementById('filter-max-price');
    const priceSlider = document.getElementById('filter-price-slider');

    if (priceSlider && maxPriceInput) {
        priceSlider.addEventListener('input', function () {
            maxPriceInput.value = this.value;
        });
        maxPriceInput.addEventListener('change', function () {
            priceSlider.value = this.value;
        });
    }

    // Mobile filter drawer toggle
    const openFiltersBtn = document.getElementById('open-filters-btn');
    const closeFiltersBtn = document.getElementById('close-filters-btn');
    const filtersDrawer = document.getElementById('mobile-filters-drawer');
    const filtersBackdrop = document.getElementById('mobile-filters-backdrop');

    if (openFiltersBtn && filtersDrawer) {
        openFiltersBtn.addEventListener('click', function () {
            filtersDrawer.classList.remove('hidden');
            if (filtersBackdrop) filtersBackdrop.classList.remove('hidden');
        });
    }

    if (closeFiltersBtn && filtersDrawer) {
        closeFiltersBtn.addEventListener('click', function () {
            filtersDrawer.classList.add('hidden');
            if (filtersBackdrop) filtersBackdrop.classList.add('hidden');
        });
    }

    if (filtersBackdrop && filtersDrawer) {
        filtersBackdrop.addEventListener('click', function () {
            filtersDrawer.classList.add('hidden');
            filtersBackdrop.classList.add('hidden');
        });
    }
}

function initCouponCopy() {
    document.querySelectorAll('.copy-coupon-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const code = this.getAttribute('data-copy-coupon');
            if (!code) return;

            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(() => {
                    flashCopied(btn, code);
                });
            } else {
                flashCopied(btn, code);
            }
        });
    });

    function flashCopied(btn, originalCode) {
        const textSpan = btn.querySelector('.coupon-code-text') || btn.querySelector('span:last-child');
        if (!textSpan) return;

        const originalText = textSpan.innerHTML;
        textSpan.innerHTML = '<span class="text-emerald-600 font-bold">✓ Copied!</span>';
        setTimeout(() => {
            textSpan.innerHTML = originalText;
        }, 2000);
    }
}

function initFaqAccordion() {
    const btn = document.getElementById('seo-accordion-btn');
    const content = document.getElementById('seo-accordion-content');
    const icon = document.getElementById('seo-accordion-icon');
    const text = document.getElementById('seo-accordion-btn-text');

    if (btn && content) {
        btn.addEventListener('click', function () {
            const isHidden = content.classList.contains('hidden');
            if (isHidden) {
                content.classList.remove('hidden');
                if (icon) icon.classList.add('rotate-180');
                if (text) text.textContent = 'Show Less';
            } else {
                content.classList.add('hidden');
                if (icon) icon.classList.remove('rotate-180');
                if (text) text.textContent = 'Read Full Shopping Guide & Egyptian Market Overview';
            }
        });
    }
}

function initHeroIndicators() {
    const indicators = document.querySelectorAll('#hero-slide-indicators > span');
    if (indicators.length === 0) return;

    indicators.forEach(function (dot, idx) {
        dot.addEventListener('click', function () {
            indicators.forEach(function (d) {
                d.className = 'h-2 w-2 bg-on-primary/40 rounded-full hover:bg-on-primary cursor-pointer transition-all';
            });
            dot.className = 'h-2 w-8 bg-secondary-container rounded-full transition-all cursor-pointer';
        });
    });
}

function initNavbarMegaMenus() {
    const menuItems = document.querySelectorAll('.mega-menu-item');
    if (!menuItems.length) return;

    // Handle touch interactions for mobile/tablet users
    menuItems.forEach(item => {
        const trigger = item.querySelector('a[aria-haspopup="true"]');
        if (!trigger) return;

        trigger.addEventListener('click', function (e) {
            // Check if device lacks fine pointer (touch screen or small viewport)
            const isTouch = window.matchMedia('(hover: none)').matches || window.innerWidth < 1024;
            if (isTouch) {
                const isActive = item.classList.contains('is-active');
                // Close all other menus
                menuItems.forEach(other => {
                    if (other !== item) other.classList.remove('is-active');
                });
                if (!isActive) {
                    e.preventDefault();
                    item.classList.add('is-active');
                }
            }
        });
    });

    // Close any active mega-menu when clicking outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.mega-menu-item')) {
            menuItems.forEach(item => item.classList.remove('is-active'));
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            menuItems.forEach(item => item.classList.remove('is-active'));
        }
    });
}

