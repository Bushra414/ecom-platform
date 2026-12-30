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

    // 7. Horizontal Product Carousels
    initHorizontalCarousels();

    // 8. High-Volume Header Search Autocomplete
    initHeaderSearchAutocomplete();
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



// Progressive Storefront Cart, Wishlist, Location Modal & Checkout Enhancements
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isArabic = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';

    function showToast(message, isError) {
        let toast = document.getElementById('shaabyati-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'shaabyati-toast';
            toast.className = 'fixed bottom-5 end-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-xl text-sm font-semibold transition-all duration-300 translate-y-2 opacity-0 pointer-events-none flex items-center gap-2';
            document.body.appendChild(toast);
        }

        toast.className = 'fixed bottom-5 end-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-xl text-sm font-semibold transition-all duration-300 flex items-center gap-2 ' +
            (isError ? 'bg-rose-600 text-white' : 'bg-[#0E1B2E] text-white border border-[#E89725]/40');
        toast.textContent = message;

        requestAnimationFrame(function () {
            toast.classList.remove('translate-y-2', 'opacity-0');
        });

        clearTimeout(toast._hideTimer);
        toast._hideTimer = setTimeout(function () {
            toast.classList.add('translate-y-2', 'opacity-0');
        }, 3200);
    }

    function updateHeaderCart(data) {
        if (!data) {
            return;
        }
        const countEl = document.getElementById('header-cart-count');
        const subtotalEl = document.getElementById('header-cart-subtotal');
        if (countEl && typeof data.count !== 'undefined') {
            countEl.textContent = String(data.count);
        }
        if (subtotalEl && typeof data.subtotal !== 'undefined') {
            const formatted = Number(data.subtotal).toLocaleString(isArabic ? 'ar-EG' : 'en-US', {
                maximumFractionDigits: 0,
            });
            subtotalEl.textContent = (isArabic ? 'ج.م ' : 'EGP ') + formatted;
        }
    }

    // 1. Progressive AJAX Add-to-Cart forms
    document.querySelectorAll('form[data-ajax-cart-form]').forEach(function (form) {
        if (form.dataset.redirectOnBuyNow === 'true') {
            return;
        }
        form.addEventListener('submit', async function (event) {
            const redirectInput = form.querySelector('input[name="redirect_to_checkout"][value="1"]');
            if (redirectInput && !redirectInput.disabled) {
                return;
            }
            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const payload = await response.json().catch(function () { return {}; });

                if (!response.ok) {
                    const firstError = payload.errors
                        ? Object.values(payload.errors).flat()[0]
                        : (payload.message || (isArabic ? 'تعذرت إضافة المنتج للسلة.' : 'Could not add item to cart.'));
                    showToast(firstError, true);
                    return;
                }

                updateHeaderCart(payload.data);
                showToast(payload.message || (isArabic ? 'تمت الإضافة للسلة.' : 'Added to cart.'), false);
            } catch (e) {
                form.submit();
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    });

    // 2. Progressive AJAX Wishlist Toggle forms
    document.querySelectorAll('form[data-ajax-wishlist-form]').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                if (response.status === 401 || response.status === 419 || response.redirected) {
                    const loginUrl = form.dataset.loginUrl;
                    if (loginUrl) {
                        window.location.href = loginUrl;
                        return;
                    }
                    window.location.reload();
                    return;
                }

                const payload = await response.json().catch(function () { return {}; });
                if (!response.ok) {
                    showToast(payload.message || (isArabic ? 'حدث خطأ.' : 'Action failed.'), true);
                    return;
                }

                const saved = Boolean(payload.data && payload.data.saved);
                const count = payload.data ? payload.data.count : null;
                const badge = document.getElementById('header-wishlist-count');
                if (badge && count !== null) {
                    badge.textContent = String(count);
                    badge.classList.toggle('opacity-70', Number(count) === 0);
                }

                const btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
                    btn.classList.toggle('text-error', saved);
                    btn.classList.toggle('text-on-surface', !saved);
                    const icon = btn.querySelector('.material-symbols-outlined');
                    if (icon) {
                        icon.style.fontVariationSettings = saved ? "'FILL' 1" : "'FILL' 0";
                    }
                }

                showToast(payload.message || '', false);
            } catch (e) {
                form.submit();
            }
        });
    });

    // 3. Deliver-To Modal & Dependent City Select
    const deliverTrigger = document.getElementById('deliver-to-trigger');
    const deliverModal = document.getElementById('deliver-to-modal');
    const deliverClose = document.getElementById('deliver-to-close');
    const deliverCancel = document.getElementById('deliver-to-cancel');

    function closeDeliverModal() {
        if (deliverModal) {
            deliverModal.classList.add('hidden');
            deliverModal.classList.remove('flex');
        }
    }

    if (deliverTrigger && deliverModal) {
        deliverTrigger.addEventListener('click', function () {
            deliverModal.classList.remove('hidden');
            deliverModal.classList.add('flex');
        });
        deliverClose?.addEventListener('click', closeDeliverModal);
        deliverCancel?.addEventListener('click', closeDeliverModal);
        deliverModal.addEventListener('click', function (e) {
            if (e.target === deliverModal) {
                closeDeliverModal();
            }
        });
    }

    document.querySelectorAll('[data-governorate-cities]').forEach(function (container) {
        let citiesMap = {};
        try {
            citiesMap = JSON.parse(container.getAttribute('data-governorate-cities') || '{}');
        } catch (e) {
            citiesMap = {};
        }

        const govSelect = container.querySelector('select[name$="governorate_id"]');
        const citySelect = container.querySelector('select[name$="city_id"]');
        if (!govSelect || !citySelect) {
            return;
        }

        const initialCity = citySelect.dataset.selectedCity || '';
        const placeholder = citySelect.options[0]?.textContent || (isArabic ? 'اختر المدينة...' : 'Select City...');

        function populateCities(govId, selectedCityId) {
            const cities = citiesMap[String(govId)] || [];
            citySelect.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = placeholder;
            citySelect.appendChild(defaultOpt);

            cities.forEach(function (city) {
                const opt = document.createElement('option');
                opt.value = String(city.id);
                opt.textContent = city.name;
                if (String(city.id) === String(selectedCityId)) {
                    opt.selected = true;
                }
                citySelect.appendChild(opt);
            });
        }

        if (govSelect.value) {
            populateCities(govSelect.value, initialCity);
        }

        govSelect.addEventListener('change', function () {
            populateCities(govSelect.value, '');
            const parentForm = govSelect.closest('form');
            if (parentForm) {
                parentForm.querySelectorAll('input[type="radio"][name="address_id"]').forEach(function (r) {
                    r.checked = false;
                });
            }
        });
    });

    // 4. Multi-Store Checkout Live Address Toggle & Shipping Quote Sync
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        const quoteUrl = checkoutForm.dataset.quoteUrl;
        const newAddressPanel = document.getElementById('new-address-panel');
        const newAddressInputs = newAddressPanel ? newAddressPanel.querySelectorAll('input, select, textarea') : [];
        const useNewAddressToggle = document.getElementById('use-new-address-radio');
        const addressRadios = checkoutForm.querySelectorAll('input[name="address_id"]');

        function syncNewAddressMode() {
            const hasCheckedSaved = Array.from(addressRadios).some(function (r) {
                return r.checked && r.value !== '';
            });
            const showNew = !hasCheckedSaved;

            if (newAddressPanel) {
                newAddressPanel.classList.toggle('hidden', !showNew);
            }
            newAddressInputs.forEach(function (el) {
                el.disabled = !showNew;
            });
        }

        addressRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (useNewAddressToggle && radio.value !== '') {
                    useNewAddressToggle.checked = false;
                }
                syncNewAddressMode();
                refreshCheckoutQuote();
            });
        });

        useNewAddressToggle?.addEventListener('change', function () {
            if (useNewAddressToggle.checked) {
                addressRadios.forEach(function (r) { r.checked = false; });
            }
            syncNewAddressMode();
            refreshCheckoutQuote();
        });

        checkoutForm.querySelectorAll('.checkout-unified-fulfillment').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const chosen = this.value;
                checkoutForm.querySelectorAll('input[type="hidden"].checkout-store-fulfillment').forEach(function (hidden) {
                    hidden.value = chosen;
                });
                checkoutForm.querySelectorAll('[data-unified-card]').forEach(function (card) {
                    const active = card.dataset.unifiedCard === chosen;
                    card.classList.toggle('border-[#E89725]', active);
                    card.classList.toggle('bg-[#E89725]/5', active);
                    card.classList.toggle('border-outline-variant/40', !active);
                });
                refreshCheckoutQuote();
            });
        });

        checkoutForm.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const codRow = document.getElementById('checkout-cod-row');
                const totalEl = document.getElementById('checkout-total');
                const formatCurrency = function (v) {
                    return (isArabic ? 'ج.م ' : 'EGP ') + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                };
                const codAmount = codRow ? Number(codRow.dataset.codFee || 12) : 0;
                const isCod = this.value === 'cash_on_delivery' && this.checked;
                if (codRow) { codRow.classList.toggle('hidden', !isCod); }
                if (totalEl) {
                    const baseTotal = Number(totalEl.dataset.baseTotal || 0);
                    totalEl.textContent = formatCurrency(baseTotal + (isCod ? codAmount : 0));
                }
            });
        });

        checkoutForm.querySelectorAll('input[type="radio"].checkout-store-fulfillment').forEach(function (radio) {
            radio.addEventListener('change', refreshCheckoutQuote);
        });

        async function refreshCheckoutQuote() {
            if (!quoteUrl) {
                return;
            }

            const selectedAddress = Array.from(addressRadios).find(function (r) { return r.checked && r.value !== ''; })?.value || null;
            const fulfillments = {};
            checkoutForm.querySelectorAll('.checkout-store-fulfillment:checked, input[type="hidden"].checkout-store-fulfillment').forEach(function (r) {
                const storeId = r.dataset.storeId;
                if (storeId) {
                    fulfillments[storeId] = r.value;
                }
            });

            try {
                const res = await fetch(quoteUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        address_id: selectedAddress ? Number(selectedAddress) : null,
                        fulfillments: fulfillments,
                    }),
                });

                const payload = await res.json().catch(function () { return null; });
                if (!res.ok || !payload || !payload.data) {
                    return;
                }

                const q = payload.data;
                const formatCurrency = function (v) {
                    return (isArabic ? 'ج.م ' : 'EGP ') + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                };

                const subtotalEl = document.getElementById('checkout-subtotal');
                const shippingEl = document.getElementById('checkout-shipping');
                const totalEl = document.getElementById('checkout-total');
                const weightEl = document.getElementById('checkout-weight');
                const weightWarningEl = document.getElementById('checkout-weight-warning');
                const placeOrderBtn = document.getElementById('place-order-btn');
                const subsidyRow = document.getElementById('checkout-subsidy-row');
                const subsidyEl = document.getElementById('checkout-subsidy');
                const subsidyTierEl = document.getElementById('checkout-subsidy-tier');
                const grossRow = document.getElementById('checkout-gross-row');
                const grossEl = document.getElementById('checkout-gross-delivery');
                const distanceRow = document.getElementById('checkout-distance-row');
                const distanceEl = document.getElementById('checkout-distance');
                const rateRow = document.getElementById('checkout-rate-row');
                const rateEl = document.getElementById('checkout-rate');
                const quoteTokenEl = document.getElementById('checkout-quote-token');

                const codRow = document.getElementById('checkout-cod-row');
                const codAmount = Number(q.cod_fee !== undefined ? q.cod_fee : (codRow ? codRow.dataset.codFee : 12));
                const activePayment = checkoutForm.querySelector('input[name="payment_method"]:checked')?.value || 'cash_on_delivery';
                const isCod = activePayment === 'cash_on_delivery';
                if (codRow) {
                    codRow.dataset.codFee = String(codAmount);
                    codRow.classList.toggle('hidden', !isCod);
                }
                if (quoteTokenEl && q.quote_token) { quoteTokenEl.value = q.quote_token; }
                if (subtotalEl) { subtotalEl.textContent = formatCurrency(q.subtotal); }
                if (shippingEl) {
                    const isFree = Number(q.shipping_fee) === 0;
                    shippingEl.classList.toggle('text-emerald-700', isFree);
                    shippingEl.classList.toggle('text-[#0E1B2E]', !isFree);
                    shippingEl.textContent = isFree
                        ? (q.free_shipping_applied ? (isArabic ? 'مجاني' : 'FREE') : (isArabic ? 'مجاني (استلام من المتجر)' : 'FREE (Store Pickup)'))
                        : formatCurrency(q.shipping_fee);
                }
                if (totalEl) {
                    totalEl.dataset.baseTotal = String(q.total_amount);
                    totalEl.textContent = formatCurrency(Number(q.total_amount) + (isCod ? codAmount : 0));
                }
                if (distanceEl && q.delivery_distance_km !== null && q.delivery_distance_km !== undefined) {
                    distanceEl.textContent = Number(q.delivery_distance_km).toFixed(2) + ' km';
                    if (distanceRow) { distanceRow.classList.remove('hidden'); }
                    if (rateRow) { rateRow.classList.remove('hidden'); }
                    if (rateEl) { rateEl.textContent = Number(q.rate_per_km || 11).toFixed(2) + ' EGP/km'; }
                } else {
                    if (distanceRow) { distanceRow.classList.add('hidden'); }
                    if (rateRow) { rateRow.classList.add('hidden'); }
                }
                if (weightEl && q.total_weight_kg !== undefined) {
                    weightEl.textContent = Number(q.total_weight_kg).toFixed(2) + ' / ' + Number(q.max_weight_kg || 20).toFixed(0) + ' kg';
                    weightEl.classList.toggle('text-rose-600', q.weight_eligible === false);
                }
                if (weightWarningEl) {
                    weightWarningEl.classList.toggle('hidden', q.weight_eligible !== false);
                    if (q.weight_violation_message) {
                        weightWarningEl.textContent = q.weight_violation_message;
                    }
                }
                if (placeOrderBtn) {
                    placeOrderBtn.disabled = q.weight_eligible === false;
                }
                if (subsidyRow && subsidyEl) {
                    const hasSubsidy = Number(q.platform_subsidy || 0) > 0;
                    subsidyRow.classList.toggle('hidden', !hasSubsidy);
                    subsidyEl.textContent = '-' + formatCurrency(q.platform_subsidy || 0);
                    if (subsidyTierEl) {
                        if (q.subsidy_tier && hasSubsidy) {
                            const tName = isArabic ? (q.subsidy_tier.name_ar || q.subsidy_tier.name_en) : (q.subsidy_tier.name_en || '');
                            subsidyTierEl.textContent = ' (' + tName + ' · ' + Number(q.subsidy_percentage || 0).toFixed(0) + '%)';
                        } else {
                            subsidyTierEl.textContent = '';
                        }
                    }
                }

                (q.stores || []).forEach(function (s) {
                    const shipEl = document.querySelector('[data-store-shipping="' + s.store_id + '"]');
                    if (shipEl) {
                        if (s.fulfillment_type === 'store_pickup') {
                            shipEl.textContent = isArabic ? 'مجاني (استلام من المتجر)' : 'FREE (Store Pickup)';
                        } else {
                            const dist = s.distance_km ? ' (' + Number(s.distance_km).toFixed(1) + ' km)' : '';
                            shipEl.textContent = formatCurrency(s.shipping_fee) + dist;
                        }
                    }
                });

                const cashInStoreInput = checkoutForm.querySelector('input[name="payment_method"][value="cash_in_store"]');
                const cashOnDeliveryInput = checkoutForm.querySelector('input[name="payment_method"][value="cash_on_delivery"]');
                const allowed = (q.allowed_payment_methods || []).map(function (m) { return m.value; });

                if (cashInStoreInput) {
                    const canCashInStore = allowed.includes('cash_in_store');
                    cashInStoreInput.disabled = !canCashInStore;
                    const card = cashInStoreInput.closest('label');
                    if (card) {
                        card.classList.toggle('opacity-50', !canCashInStore);
                        card.classList.toggle('cursor-not-allowed', !canCashInStore);
                    }
                    if (!canCashInStore && cashInStoreInput.checked && cashOnDeliveryInput) {
                        cashOnDeliveryInput.checked = true;
                    }
                }
            } catch (e) {
                // Keep server-rendered initial quote on transient error
            }
        }

        syncNewAddressMode();
    }
});

function initHorizontalCarousels() {
    document.querySelectorAll('[data-carousel-wrapper]').forEach(function (wrapper) {
        const track = wrapper.querySelector('[data-carousel-track]');
        const prevBtn = wrapper.querySelector('[data-carousel-prev]');
        const nextBtn = wrapper.querySelector('[data-carousel-next]');
        if (!track) return;

        const scrollAmount = function () {
            return Math.max(260, Math.round(track.clientWidth * 0.75));
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                const dir = document.documentElement.dir === 'rtl' ? 1 : -1;
                track.scrollBy({ left: dir * scrollAmount(), behavior: 'smooth' });
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                const dir = document.documentElement.dir === 'rtl' ? -1 : 1;
                track.scrollBy({ left: dir * scrollAmount(), behavior: 'smooth' });
            });
        }
    });
}

function initHeaderSearchAutocomplete() {
    const wrappers = document.querySelectorAll('[data-search-wrapper]');
    if (!wrappers.length) return;

    const clientCache = new Map();
    const MAX_CACHE_ENTRIES = 50;
    const RECENT_KEY = 'shaabyati_recent_searches';
    const MAX_RECENT = 5;

    function getRecentSearches() {
        try {
            const raw = localStorage.getItem(RECENT_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed.filter(function (s) { return typeof s === 'string' && s.trim() !== ''; }).slice(0, MAX_RECENT) : [];
        } catch (e) {
            return [];
        }
    }

    function saveRecentSearch(term) {
        const clean = (term || '').trim();
        if (!clean) return;
        try {
            const list = getRecentSearches().filter(function (s) { return s.toLowerCase() !== clean.toLowerCase(); });
            list.unshift(clean);
            localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, MAX_RECENT)));
        } catch (e) { /* ignore storage errors */ }
    }

    function clearRecentSearches() {
        try { localStorage.removeItem(RECENT_KEY); } catch (e) { /* ignore */ }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function cacheSet(key, val) {
        if (clientCache.size >= MAX_CACHE_ENTRIES) {
            const oldestKey = clientCache.keys().next().value;
            clientCache.delete(oldestKey);
        }
        clientCache.set(key, val);
    }

    // Global `/` shortcut to focus desktop search input
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable)) return;
        const desktopInput = document.querySelector('.md\\:block[data-search-wrapper] input[data-suggestions-url]');
        if (desktopInput) {
            e.preventDefault();
            desktopInput.focus();
            desktopInput.select();
        }
    });

    wrappers.forEach(function (wrapper) {
        const input = wrapper.querySelector('input[data-suggestions-url]');
        const dropdown = wrapper.querySelector('[data-search-dropdown]');
        const loader = wrapper.querySelector('[data-search-loader]');
        const clearBtn = wrapper.querySelector('[data-search-clear]');
        const kbdHint = wrapper.querySelector('[data-search-kbd]');
        const scopeSelect = wrapper.querySelector('[data-search-scope]');
        const form = wrapper.querySelector('form');
        if (!input || !dropdown || !form) return;

        const suggestionsUrl = input.getAttribute('data-suggestions-url');
        const searchBaseUrl = input.getAttribute('data-search-url') || form.getAttribute('action') || '/search';
        const labels = {
            recent: dropdown.getAttribute('data-label-recent') || 'Recent searches',
            clearRecent: dropdown.getAttribute('data-label-clear-recent') || 'Clear',
            brands: dropdown.getAttribute('data-label-brands') || 'Brands',
            categories: dropdown.getAttribute('data-label-categories') || 'Categories',
            stores: dropdown.getAttribute('data-label-stores') || 'Stores',
            products: dropdown.getAttribute('data-label-products') || 'Products',
            popular: dropdown.getAttribute('data-label-popular') || 'Popular searches',
            viewAll: dropdown.getAttribute('data-label-view-all') || 'View all results for',
            currency: dropdown.getAttribute('data-label-currency') || 'EGP',
        };

        let debounceTimer = null;
        let activeAbort = null;
        let activeIndex = -1;

        function setLoading(isLoading) {
            if (!loader) return;
            loader.classList.toggle('hidden', !isLoading);
            loader.classList.toggle('flex', isLoading);
        }

        function syncInputAffordances() {
            const hasValue = input.value.trim().length > 0;
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', !hasValue);
                clearBtn.classList.toggle('inline-flex', hasValue);
            }
            if (kbdHint) {
                kbdHint.classList.toggle('!hidden', hasValue || document.activeElement === input);
            }
        }

        function closeDropdown() {
            dropdown.classList.add('hidden');
            activeIndex = -1;
        }

        function updateHighlight(items) {
            items.forEach(function (el, idx) {
                el.classList.toggle('bg-slate-100', idx === activeIndex);
            });
        }

        function activeCategory() {
            return scopeSelect ? scopeSelect.value.trim() : '';
        }

        function buildViewAllUrl(query) {
            const sep = searchBaseUrl.indexOf('?') === -1 ? '?' : '&';
            const cat = activeCategory();
            return searchBaseUrl + sep + 'q=' + encodeURIComponent(query) + (cat ? '&category=' + encodeURIComponent(cat) : '');
        }

        function renderSuggestions(data, query) {
            const products = Array.isArray(data.products) ? data.products : [];
            const categories = Array.isArray(data.categories) ? data.categories : [];
            const brands = Array.isArray(data.brands) ? data.brands : [];
            const stores = Array.isArray(data.stores) ? data.stores : [];
            const popular = Array.isArray(data.popular) ? data.popular : [];
            const recent = !query ? getRecentSearches() : [];

            if (!query && !popular.length && !recent.length) {
                closeDropdown();
                return;
            }

            const html = [];

            // 1. Recent Searches (when input is empty)
            if (!query && recent.length) {
                html.push('<div class="px-3.5 py-2.5 border-b border-slate-100">');
                html.push('<div class="flex items-center justify-between mb-1.5">');
                html.push('<span class="text-[11px] font-medium text-slate-400 flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">history</span><span>' + escapeHtml(labels.recent) + '</span></span>');
                html.push('<button type="button" data-clear-recent class="text-[11px] font-medium text-slate-400 hover:text-[#0E1B2E] cursor-pointer">' + escapeHtml(labels.clearRecent) + '</button>');
                html.push('</div><div class="flex flex-wrap gap-1.5">');
                recent.forEach(function (term) {
                    html.push(
                        '<a data-suggestion-item href="' + escapeHtml(buildViewAllUrl(term)) + '" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#0E1B2E] text-xs font-medium text-[#0E1B2E] hover:text-white transition-colors">' +
                        '<span>' + escapeHtml(term) + '</span></a>'
                    );
                });
                html.push('</div></div>');
            }

            // 2. Popular Searches
            if (popular.length) {
                html.push('<div class="px-3.5 py-2.5 border-b border-slate-100">');
                html.push('<div class="text-[11px] font-medium text-slate-400 mb-1.5 flex items-center gap-1"><span class="material-symbols-outlined text-[14px] text-[#E89725]">trending_up</span><span>' + escapeHtml(labels.popular) + '</span></div>');
                html.push('<div class="flex flex-wrap gap-1.5">');
                popular.forEach(function (item) {
                    html.push(
                        '<a data-suggestion-item href="' + escapeHtml(item.url) + '" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#0E1B2E] text-xs font-medium text-[#0E1B2E] hover:text-white transition-colors">' +
                        '<span class="material-symbols-outlined text-[13px]">search</span>' +
                        '<span>' + escapeHtml(item.term) + '</span></a>'
                    );
                });
                html.push('</div></div>');
            }

            // 3. Matching Categories & Brands
            if (categories.length || brands.length) {
                html.push('<div class="px-3.5 py-2.5 border-b border-slate-100 space-y-2">');
                if (categories.length) {
                    html.push('<div class="flex flex-wrap items-center gap-1.5"><span class="text-[11px] font-medium text-slate-400 me-1">' + escapeHtml(labels.categories) + '</span>');
                    categories.forEach(function (c) {
                        html.push('<a data-suggestion-item href="' + escapeHtml(c.url) + '" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-[#E89725] text-xs font-medium text-[#0E1B2E] transition-colors">' + escapeHtml(c.name) + '</a>');
                    });
                    html.push('</div>');
                }
                if (brands.length) {
                    html.push('<div class="flex flex-wrap items-center gap-1.5"><span class="text-[11px] font-medium text-slate-400 me-1">' + escapeHtml(labels.brands) + '</span>');
                    brands.forEach(function (b) {
                        html.push('<a data-suggestion-item href="' + escapeHtml(b.url) + '" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#0E1B2E] text-xs font-medium text-[#0E1B2E] hover:text-white transition-colors">' + escapeHtml(b.name) + '</a>');
                    });
                    html.push('</div>');
                }
                html.push('</div>');
            }

            // 4. Matching Verified Stores
            if (stores.length) {
                html.push('<div class="py-1.5 border-b border-slate-100">');
                html.push('<div class="px-3.5 py-1 text-[11px] font-medium text-slate-400">' + escapeHtml(labels.stores) + '</div>');
                stores.forEach(function (s) {
                    html.push(
                        '<a data-suggestion-item href="' + escapeHtml(s.url) + '" class="flex items-center justify-between gap-3 px-3.5 py-2 hover:bg-slate-50 transition-colors">' +
                        '<div class="flex items-center gap-2.5 min-w-0">' +
                        '<span class="w-8 h-8 rounded-lg bg-[#0E1B2E] text-[#E89725] flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[16px]">storefront</span></span>' +
                        '<div class="min-w-0">' +
                        '<div class="text-xs font-semibold text-[#0E1B2E] truncate">' + escapeHtml(s.name) + '</div>' +
                        (s.district ? '<div class="text-[11px] text-slate-500 truncate">' + escapeHtml(s.district) + '</div>' : '') +
                        '</div></div>' +
                        '<span class="material-symbols-outlined text-[16px] text-slate-400 rtl-flip shrink-0">arrow_forward</span></a>'
                    );
                });
                html.push('</div>');
            }

            // 5. Products
            if (products.length) {
                html.push('<div class="py-1.5 border-b border-slate-100">');
                html.push('<div class="px-3.5 py-1 text-[11px] font-medium text-slate-400">' + escapeHtml(labels.products) + '</div>');
                products.forEach(function (p) {
                    const priceText = p.price > 0 ? Number(p.price).toLocaleString() + ' ' + escapeHtml(labels.currency) : '';
                    html.push(
                        '<a data-suggestion-item href="' + escapeHtml(p.url) + '" class="flex items-center justify-between gap-3 px-3.5 py-2 hover:bg-slate-50 transition-colors">' +
                        '<div class="flex items-center gap-3 min-w-0">' +
                        '<img src="' + escapeHtml(p.thumbnail) + '" alt="' + escapeHtml(p.title) + '" class="w-10 h-10 rounded-lg object-contain bg-slate-50 border border-slate-100 p-0.5 shrink-0">' +
                        '<div class="min-w-0">' +
                        '<div class="text-xs font-medium text-[#0E1B2E] truncate">' + escapeHtml(p.title) + '</div>' +
                        '<div class="text-[11px] text-slate-500 truncate">' + escapeHtml(p.brand) + '</div>' +
                        '</div></div>' +
                        (priceText ? '<span class="text-xs font-semibold font-mono text-[#0E1B2E] tabular-nums shrink-0">' + priceText + '</span>' : '') +
                        '</a>'
                    );
                });
                html.push('</div>');
            }

            // Footer: View all search results
            if (query) {
                html.push(
                    '<a data-suggestion-item href="' + escapeHtml(buildViewAllUrl(query)) + '" class="flex items-center justify-between px-3.5 py-2.5 bg-slate-50 hover:bg-[#E89725]/15 text-xs font-semibold text-[#0E1B2E] transition-colors">' +
                    '<span>' + escapeHtml(labels.viewAll) + ' “' + escapeHtml(query) + '”</span>' +
                    '<span class="material-symbols-outlined text-[16px] rtl-flip">arrow_forward</span></a>'
                );
            }

            dropdown.innerHTML = html.join('');
            const clearRecentBtn = dropdown.querySelector('[data-clear-recent]');
            if (clearRecentBtn) {
                clearRecentBtn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    clearRecentSearches();
                    renderSuggestions(data, query);
                });
            }
            dropdown.classList.remove('hidden');
            activeIndex = -1;
        }

        function fetchSuggestions(rawQuery) {
            const q = rawQuery.trim();
            const cat = activeCategory();
            const cacheKey = (cat || 'all') + '::' + (q.length > 0 ? q.toLowerCase() : '__popular__');

            if (clientCache.has(cacheKey)) {
                setLoading(false);
                renderSuggestions(clientCache.get(cacheKey), q);
                return;
            }

            if (activeAbort) activeAbort.abort();
            const currentAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
            activeAbort = currentAbort;
            setLoading(true);

            const url = suggestionsUrl + '?q=' + encodeURIComponent(q) + (cat ? '&category=' + encodeURIComponent(cat) : '');
            fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: currentAbort ? currentAbort.signal : undefined,
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    cacheSet(cacheKey, data);
                    const currentVal = input.value.trim();
                    const currentKey = (activeCategory() || 'all') + '::' + (currentVal.length > 0 ? currentVal.toLowerCase() : '__popular__');
                    if (currentKey === cacheKey) {
                        renderSuggestions(data, q);
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    closeDropdown();
                })
                .finally(function () {
                    if (activeAbort === currentAbort) setLoading(false);
                });
        }

        form.addEventListener('submit', function () {
            saveRecentSearch(input.value);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                syncInputAffordances();
                input.focus();
                fetchSuggestions('');
            });
        }

        if (scopeSelect) {
            scopeSelect.addEventListener('change', function () {
                if (!dropdown.classList.contains('hidden')) {
                    fetchSuggestions(input.value);
                }
            });
        }

        input.addEventListener('input', function () {
            syncInputAffordances();
            clearTimeout(debounceTimer);
            const val = input.value.trim();
            if (val.length < 1) {
                if (activeAbort) {
                    activeAbort.abort();
                    activeAbort = null;
                }
                fetchSuggestions('');
                return;
            }
            debounceTimer = setTimeout(function () {
                fetchSuggestions(val);
            }, 220);
        });

        input.addEventListener('focus', function () {
            syncInputAffordances();
            fetchSuggestions(input.value);
        });

        input.addEventListener('blur', function () {
            setTimeout(syncInputAffordances, 120);
        });

        input.addEventListener('keydown', function (e) {
            if (dropdown.classList.contains('hidden')) return;
            const items = Array.from(dropdown.querySelectorAll('[data-suggestion-item]'));
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = (activeIndex + 1) % items.length;
                updateHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = (activeIndex - 1 + items.length) % items.length;
                updateHighlight(items);
            } else if (e.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                e.preventDefault();
                saveRecentSearch(input.value);
                window.location.href = items[activeIndex].getAttribute('href');
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                closeDropdown();
            }
        });

        syncInputAffordances();
    });
}
