# PAGES.md — Complete Page & Functional Specification
## Shopping Streets Marketplace · Egypt (Shaabyati / شعبياتي)

**Status:** Implementation baseline · **Pilot:** Abdel Aziz Street, Cairo · **Platforms:** Customer Web & Mobile, Merchant Web & Mobile, Unified Admin Console · **Locales:** Arabic RTL and English LTR · **Design reference:** `DESIGN_SYSTEM.md` (Midnight Navy `#0E1B2E` & Shaabi Orange `#E89725`)

> This document defines the full screen inventory, user journeys, functionality, data, access, and edge cases. It is a functional contract, not a set of static mockups. Read alongside `SYSTEM_DESIGN.md`, `DATABASE.md`, `API.md`, `WORKFLOWS.md`, `SECURITY.md`, and the dedicated portal specifications:
> - **[ADMIN.md](ADMIN.md):** Unified Admin Console (`/admin`) for platform operations, queues, catalog/merchant moderation, settlements, and governance.
> - **[MERCHANT.md](MERCHANT.md):** Merchant Workspace (`/merchant`) for store branches, listings, atomic inventory, orders, and finances.
> - **[CUSTOMER.md](CUSTOMER.md):** Customer Storefront (`/`, `/markets`, `/categories`, `/products`, `/cart`, `/checkout`, `/account`).
> - **[ACCESS_CONTROL.md](ACCESS_CONTROL.md):** Roles, permissions, and security boundaries across the 3 portals.
> - **[DESIGN_SYSTEM.md](DESIGN_SYSTEM.md):** Brand tokens, Shaabyati animated SVG loader, and responsive standards.

## 1. Scope, rules and notation

### 1.1 Confirmed decisions
- Launch includes real online checkout and payment, not just store discovery.
- Physical product sellers first; service booking is outside the initial scope.
- Merchants self-register, create stores, and draft/publish eligible listings before verification; **accepting online payments requires completed verification and payment onboarding**.
- Shared canonical products and variants are distinct from merchant-specific listings/offers, prices, inventory, warranties and conditions.
- Customer orders can include multiple merchants in the domain model. Cross-merchant checkout is a **feature-gated launch decision** pending supported payment, delivery, refund and settlement operations; the UI must not promise it until enabled.
- One user may be a customer and belong to one or more merchant organizations.
- Market-first discovery: markets are real geographical commercial districts; merchants operate stores within them.
- **Unified Administrative Model:** The platform operates a single executive administrative portal under `/admin` powered by `super_admin`, eliminating the fragmented sub-admin tier for streamlined operations.

### 1.2 Priority definitions
- **P0 / launch:** required for the initial paid-commerce release.
- **P1 / near-term:** planned after core flows are stable or activated conditionally.
- **P2 / future:** later expansion; do not silently implement as a launch promise.
- **Shared:** reusable across platforms, but native Flutter and web navigation/interaction differ.

### 1.3 Screen specification fields
Every screen below states **Purpose**, **Content**, **Actions**, **Data/authorization**, and **States**. Named routes are recommended route patterns, not immutable contracts. API routes are specified separately in `API.md`.

### 1.4 Global behavior on every application
- Locale switch (Arabic/English) persists; all navigation, alignment, icon direction, currency and number formatting respect locale. Arabic is a complete RTL layout, not a translated LTR screenshot.
- Light/dark theme persists independently from language; follow Electric Lime tokens and contrast rules in `UI.md`.
- Explicit skeleton/loading, empty, retryable error, forbidden, expired session, offline and no-network states. Never show fake inventory, payment confirmations, or stale prices as current.
- Navigation preserves filter/search context and scroll where sensible; deep links to markets, stores, products, listings and orders are supported.
- Destructive actions use confirmations; forms show inline validation and preserve entered data on failure.
- All monetary amounts originate from the server in a currency-aware format; no client-side authoritative pricing or commissions.
- Sensitive information is permission-scoped; merchant identity is enforced server-side, not merely by hidden controls.
- Media has optimized sizes, useful alt text, fallback placeholders, upload validation and accessible zoom.
- Analytics must respect privacy and never expose one merchant's private data to another.

## 2. Navigation and route map

### 2.1 Customer website navigation
Primary: **Markets · Categories · Search · Deals (when enabled) · Favorites · Cart · Account**. Persistent search on desktop; compact search on mobile. Market context shown when browsing a market. Breadcrumbs on detail pages. Footer: About, Help, Terms, Privacy, returns, merchant onboarding and contact.

### 2.2 Customer Flutter navigation
Bottom navigation: **Explore · Markets · Saved · Cart · Account**. Search is accessible from Explore and Markets. Product, listing, store, checkout, order and support screens open as nested routes. Use native-safe back navigation and preserved tab state.

### 2.3 Merchant Flutter navigation
Bottom navigation: **Home · Products · Orders · Store · More**. Business/store switcher in header. Urgent paid orders and verification blockers are visible without navigating to reports.

### 2.4 Merchant web navigation
Sidebar: **Overview · Orders · Products · Inventory · Promotions · Storefront · Customers (limited) · Finance · Analytics · Team · Settings · Support**. Merchant/store selector, notifications, locale and theme in global header. Menu visibility is permission-scoped.

### 2.5 Admin navigation
Sidebar: **Overview · Markets · Merchants · Stores · Catalog · Listings · Orders · Payments · Refunds · Settlements · Moderation · Reviews · Users · Reports · Settings · Audit**. Sensitive finance controls require explicit privileges and confirmation.

## 3. Shared public, authentication and system pages

### SH-01 — Welcome / entry (`/` for customer web)
- **Purpose:** Orient first-time users around real shopping districts and local store offers.
- **Content:** Location/market discovery, search, featured markets, top categories, recently added eligible offers, trust information, merchant signup link.
- **Actions:** Search, open market, category, store, product; choose locale; sign in; register merchant.
- **Data/authorization:** Public approved markets and visible eligible listings; no login required.
- **States:** No featured markets, loading cards, unavailable location permission, network error; no false claims of store verification.

### SH-02 — Sign in (`/login`)
- **Purpose:** Authenticate customers and merchant staff using the supported identifier and method.
- **Content:** Login fields, password recovery, signup link, optional phone verification/OTP only if configured.
- **Actions:** Submit, show password, recover account, return to intended destination.
- **Data/authorization:** Rate-limited auth; session on web, secure token lifecycle on Flutter; no account enumeration.
- **States:** Invalid credentials, unverified contact, locked/disabled account, MFA challenge if enabled.

### SH-03 — Customer signup (`/register`)
- **Purpose:** Create shopper account.
- **Content:** Name, contact, password/verification fields, policy consent, locale.
- **Actions:** Register, verify contact, resume checkout after signup.
- **Data/authorization:** Public; duplicate identity checks and consent logging.
- **States:** Already registered, invalid phone/email, verification resend cooldown, signup unavailable.

### SH-04 — Contact verification (`/verify-contact`)
- **Purpose:** Confirm email/phone ownership.
- **Content:** Masked destination, code input, resend timer, edit destination.
- **Actions:** Verify, resend, change contact.
- **Data/authorization:** Short-lived scoped challenge; throttled retries.
- **States:** Incorrect, expired, too many attempts, verified.

### SH-05 — Forgot/reset password (`/forgot-password`, `/reset-password`)
- **Purpose:** Secure credential recovery.
- **Content:** Identifier input, generic confirmation, reset token/code and new password.
- **Actions:** Request reset, set password, return to login.
- **Data/authorization:** Expiring single-use tokens; revoke affected sessions according to policy.
- **States:** Expired token, invalid code, weak password, success.

### SH-06 — Access, not found and maintenance (`/403`, `/404`, `/maintenance`)
- **Purpose:** Explain unavailable resources without leaking private existence.
- **Content:** Plain-language reason, retry or safe navigation.
- **Actions:** Return, go home, sign in if appropriate.
- **Data/authorization:** Unauthorized private resources may return 404 rather than expose tenant data.
- **States:** Network/maintenance variants and localized copy.

### SH-07 — Help center (`/help`)
- **Purpose:** Self-service support for shopping, payments, refunds, merchant operations.
- **Content:** Searchable articles, FAQs, contact channels, dispute instructions.
- **Actions:** Search article, open guide, create support case where supported.
- **Data/authorization:** Public articles; account-specific cases require authentication.
- **States:** No article matches, service unavailable.

### SH-08 — Legal and policy pages (`/terms`, `/privacy`, `/returns-policy`, `/seller-policy`)
- **Purpose:** Explain binding platform policies and transaction terms.
- **Content:** Versioned locale-specific policy text, effective date, seller/buyer responsibilities.
- **Actions:** Read, download/print, contact support.
- **Data/authorization:** Public; acceptance version recorded when necessary.
- **States:** Updated terms requiring consent, unavailable translation fallback explicitly indicated.

## 4. Customer website — full page inventory

### CW-01 — Home (`/`) · P0
- **Purpose:** Lead with market-first discovery and actionable product search.
- **Content:** Prominent search, market cards, category entry points, curated store/offer modules, location context, trust guidance.
- **Actions:** Select market, search product/store, compare offers, open merchant, add eligible listing to cart.
- **Data/authorization:** Public approved markets, visible product catalog, purchasable listing state and pricing.
- **States:** Empty curated feed, region unavailable, stale availability warning, skeletons.

### CW-02 — All markets (`/markets`) · P0
- **Purpose:** Browse real commercial districts across supported cities.
- **Content:** Market grid/list, city/governorate filter, category specialties, store counts where accurate, map toggle.
- **Actions:** Filter, search markets, open district, locate on map.
- **Data/authorization:** Public active markets and safe aggregate counts.
- **States:** No results, map permission denied, markets not yet launched.

### CW-03 — Market landing (`/markets/{market}`) · P0
- **Purpose:** Digital entry to a specific shopping street.
- **Content:** Market identity, address/boundary/map, category specialties, merchant directory, relevant offers, search scoped to market.
- **Actions:** Browse stores, browse category, compare products within market, get directions, share market.
- **Data/authorization:** Active market, approved/visible stores, listing availability scoped to stores in market.
- **States:** Market suspended, no stores, temporary merchant closure, invalid map data.

### CW-04 — Market stores (`/markets/{market}/stores`) · P0
- **Purpose:** Discover merchants in one district.
- **Content:** Store cards, category filter, verification indicators, open-hours information, location and fulfillment filters.
- **Actions:** Filter/sort, view storefront, directions, save store.
- **Data/authorization:** Store visibility, merchant verification state, actual opening schedule.
- **States:** No matches, hours unknown, temporarily unavailable stores.

### CW-05 — Categories directory (`/categories`) · P0
- **Purpose:** Browse platform-wide product categories independent of market.
- **Content:** Category hierarchy, representative imagery, subcategory counts where accurate.
- **Actions:** Expand category, choose market context, open product results.
- **Data/authorization:** Active localized taxonomy.
- **States:** Missing imagery, no listings in category.

### CW-06 — Category listing (`/categories/{category}`) · P0
- **Purpose:** Browse products in category, optionally constrained to a market.
- **Content:** Product cards, filters for brand/price/specs/market/condition/availability, sort and results count.
- **Actions:** Filter, clear, sort, compare products/offers, open product.
- **Data/authorization:** Search index with authoritative listing visibility; URL-encoded filters.
- **States:** Zero results, unsupported filters, search index lag with price revalidation on detail/checkout.

### CW-07 — Search results (`/search?q=...`) · P0
- **Purpose:** Unified discovery of products, stores and markets.
- **Content:** Search suggestions, tabs/types, filters, spelling assistance, recent queries locally where permitted.
- **Actions:** Search, refine, switch result type, navigate to result, clear history.
- **Data/authorization:** Public indexed data only; Arabic normalization and bilingual aliases.
- **States:** No matches, query too short, partial index outage, empty query.

### CW-08 — Product detail (`/products/{product}`) · P0
- **Purpose:** Describe a canonical product once and surface merchant offers.
- **Content:** Shared images/specifications, brand/model, variant selector, merchant offer summary, price range, availability caveat, related products.
- **Actions:** Select variant, compare merchant offers, open listing, save product, share.
- **Data/authorization:** Canonical product/variant plus currently visible offers; do not imply one universal stock/price.
- **States:** Variant unavailable, no active offers, product merged/retired, missing specification.

### CW-09 — Compare offers (`/products/{product}/offers`) · P0
- **Purpose:** Compare stores selling the same canonical variant.
- **Content:** Merchant, total item price, condition, warranty, stock, market, pickup/delivery eligibility, verification and store link.
- **Actions:** Filter/sort offers, select merchant, add chosen offer to cart, view directions.
- **Data/authorization:** Listing-specific prices and inventory; same exact variant and condition clearly labeled.
- **States:** One offer only, out-of-stock offers, non-purchasable merchant due to verification.

### CW-10 — Merchant listing detail (`/listings/{listing}`) · P0
- **Purpose:** Present the exact purchasable merchant offer.
- **Content:** Merchant photos/description, selected variant, current price, compare-at price when valid, condition, warranty, stock, delivery/pickup, merchant identity.
- **Actions:** Choose quantity, add to cart, buy now, open store, save/share, report listing.
- **Data/authorization:** Merchant/listing status, sale eligibility, inventory and price; no client-trusted totals.
- **States:** Merchant not payment-enabled, sold out, listing suspended, quantity limit, price changed.

### CW-11 — Storefront (`/stores/{store}`) · P0
- **Purpose:** Showcase one physical store and its digital catalog.
- **Content:** Store name, verified status, physical address/map, opening hours, categories, listing grid, contact options, delivery/pickup methods, policies.
- **Actions:** Search within store, filter, follow/save, directions, contact via permitted channels, open listing.
- **Data/authorization:** Public store profile and approved listings; avoid exposing private merchant team data.
- **States:** Store closed, store temporarily paused, no published listings, unverified merchant disclosure.

### CW-12 — Deals and promotions (`/deals`) · P1
- **Purpose:** Discover valid merchant promotions.
- **Content:** Active promotions, end time, eligible listings, market/store/category filters, truthful original prices.
- **Actions:** Filter, open listing, apply eligible coupon during checkout.
- **Data/authorization:** Promotion validity rules and eligibility checked server-side.
- **States:** Expired deal, redemption cap reached, no active promotions.

### CW-13 — Favorites (`/favorites`) · P0
- **Purpose:** Revisit saved stores, products and offers.
- **Content:** Saved item tabs, current availability and updated price, empty-state discovery links.
- **Actions:** Remove, open, move eligible listing to cart.
- **Data/authorization:** Authenticated user's own favorites; guest sign-in prompt or optional local temporary saves.
- **States:** Deleted listing, merchant paused, login expired.

### CW-14 — Cart (`/cart`) · P0
- **Purpose:** Review exact merchant offers before checkout.
- **Content:** Items grouped by store, variant, quantity, current price, estimated fees, per-store eligibility, subtotal.
- **Actions:** Update quantity, remove, save for later, proceed to checkout.
- **Data/authorization:** Authenticated or temporary guest cart; server validation on update and checkout.
- **States:** Changed price, insufficient stock, merchant unavailable, cross-merchant checkout disabled (prompt separate checkouts).

### CW-15 — Checkout: contact and delivery (`/checkout/{session}/details`) · P0
- **Purpose:** Capture delivery/pickup choice and valid recipient information.
- **Content:** Store-grouped items, saved/new address, location pin + text address, phone, delivery coverage, pickup details, order notes.
- **Actions:** Select delivery/pickup per merchant, add address, confirm details, continue.
- **Data/authorization:** Signed-in customer; server-validated delivery zones and fees; session expiry.
- **States:** Out-of-zone, missing map coordinates, unsupported fulfillment method, changed shipping fee.

### CW-16 — Checkout: review and payment (`/checkout/{session}/payment`) · P0
- **Purpose:** Show authoritative totals and initiate supported payment.
- **Content:** Merchant groups, items, shipping, discounts, taxes if applicable, final total, supported payment methods, policy acknowledgement.
- **Actions:** Select payment method, enter eligible coupon, confirm purchase, redirect/launch provider flow.
- **Data/authorization:** Revalidate stock, prices, merchant payment eligibility, session ownership; idempotent confirm.
- **States:** Payment provider unavailable, cart changed, reservation expired, payment pending, retry without duplicate order.

### CW-17 — Payment return / processing (`/checkout/payment-result`) · P0
- **Purpose:** Explain provider redirect result while awaiting trusted verification.
- **Content:** Processing indicator, reference, next steps, link to order details.
- **Actions:** Refresh verified status, open order, contact support.
- **Data/authorization:** Never treat redirect parameters alone as successful payment.
- **States:** Pending, verified paid, failed, unknown requiring reconciliation, timed out.

### CW-18 — Order confirmation (`/orders/{order}/confirmation`) · P0
- **Purpose:** Confirm a verified order with accurate status.
- **Content:** Order number, payment status, per-merchant fulfillment details, totals, delivery/pickup summary.
- **Actions:** View order, download receipt if available, continue shopping.
- **Data/authorization:** Order owner only; only show paid when backend confirms payment.
- **States:** Paid but awaiting merchant acceptance, partial merchant exception, pending payment.

### CW-19 — Orders list (`/account/orders`) · P0
- **Purpose:** View purchase history.
- **Content:** Order number/date/amount, payment status, merchant fulfillment summary, filters and pagination.
- **Actions:** Filter, open order, initiate eligible return/cancellation.
- **Data/authorization:** Customer-owned orders only.
- **States:** No orders, older order with retired listings, pending provider status.

### CW-20 — Order details / tracking (`/account/orders/{order}`) · P0
- **Purpose:** Track payment and each merchant's fulfillment independently.
- **Content:** Status timeline, item snapshots, shipping/pickup, payment record, merchant contacts, receipt, refund/return history.
- **Actions:** Request cancellation/return, open support case, download receipt, reorder eligible items.
- **Data/authorization:** Owner-only order and permitted related resources.
- **States:** Split merchant statuses, failed delivery, pending refund, canceled item.

### CW-21 — Cancellation and return request (`/account/orders/{order}/returns/new`) · P0
- **Purpose:** Request an eligible cancellation or item-level return.
- **Content:** Eligible items/quantities, reason, evidence uploads, policy, expected review steps.
- **Actions:** Submit request, upload evidence, track case.
- **Data/authorization:** Policy and captured/refundable amount validated server-side; user owns order.
- **States:** Return window expired, partial quantity previously refunded, ineligible category, upload failure.

### CW-22 — Profile (`/account/profile`) · P0
- **Purpose:** Manage customer identity and preferences.
- **Content:** Name, contact, locale, password/security, optional profile photo.
- **Actions:** Update profile, verify new contact, change password, sign out.
- **Data/authorization:** Current user; sensitive changes require reauthentication as policy dictates.
- **States:** Pending contact verification, duplicate contact, concurrent update.

### CW-23 — Saved addresses (`/account/addresses`) · P0
- **Purpose:** Manage delivery destinations.
- **Content:** Address cards, governorate/city, text description, map coordinates, default flag.
- **Actions:** Create, edit, delete, set default, place pin.
- **Data/authorization:** User-owned addresses; provider geocoding is advisory, not sole truth.
- **States:** Address outside active delivery zone, missing geolocation, maps unavailable.

### CW-24 — Notifications (`/account/notifications`) · P0
- **Purpose:** Read transactional and account updates.
- **Content:** Order, payment, merchant and security notifications with timestamps.
- **Actions:** Open related entity, mark read, configure preferences.
- **Data/authorization:** Current user only; no sensitive data in push previews.
- **States:** Empty inbox, revoked deep link, delivery delay.

### CW-25 — Reviews (`/account/reviews`, `/orders/{order}/review`) · P1
- **Purpose:** Capture verified purchase feedback.
- **Content:** Eligible purchases, star ratings, written review, optional media, moderation status.
- **Actions:** Submit/edit within policy, report abuse.
- **Data/authorization:** Verified order eligibility; prohibit self-review and cross-user access.
- **States:** Not yet eligible, moderated, duplicate review.

### CW-26 — Support cases (`/account/support`) · P0
- **Purpose:** Resolve order/payment issues.
- **Content:** Cases, category, linked order, conversation/status, attachments.
- **Actions:** Open case, reply, attach evidence, view resolution.
- **Data/authorization:** Customer-owned cases; platform agents see authorized cases.
- **States:** Closed case, duplicate report, attachment rejected.

## 5. Flutter customer app — screen inventory

**Rule:** Reuse backend capabilities and product terminology from customer web. Flutter screens are native mobile experiences, not web views. Mobile app checkout may use an approved gateway SDK or secure hosted payment flow.

### FC-01 — Splash / bootstrap · P0
- **Purpose:** Load persisted locale/theme/auth and app configuration.
- **Content:** Brand mark and unobtrusive loading state.
- **Actions:** Route to Explore or auth recovery when needed.
- **Data/authorization:** Secure token validation, feature flags, app version.
- **States:** Offline cached browsing, expired token, mandatory upgrade.

### FC-02 — Onboarding / first-run introduction · P1
- **Purpose:** Explain market discovery and purchase benefits without blocking use.
- **Content:** Short market-first introduction and optional location permission explanation.
- **Actions:** Skip, continue, choose language.
- **Data/authorization:** Local completion flag.
- **States:** Location denied; browsing remains possible.

### FC-03 — Explore home · P0
- **Purpose:** Fast entry into markets, search and offers.
- **Content:** Search, nearby/featured markets, categories, recent products and selected merchant offers.
- **Actions:** Search, open market/store/product, save, add to cart.
- **Data/authorization:** Public content; cached data marked appropriately.
- **States:** Offline, loading, empty location results.

### FC-04 — Markets tab and market details · P0
- **Purpose:** Browse commercial districts and their stores.
- **Content:** Market list/map, district identity, specialties, store cards and scoped search.
- **Actions:** Filter city/category, open store, directions, share.
- **Data/authorization:** Active market/store data.
- **States:** Maps unavailable, empty market, no permission.

### FC-05 — Search and filters · P0
- **Purpose:** Search across products, merchants and districts.
- **Content:** Suggestions, recent searches, result tabs, filter bottom sheets, sort controls.
- **Actions:** Enter query, filter, clear, open result.
- **Data/authorization:** Search API, locale-aware matching.
- **States:** No result, timeout, offline cached recent searches.

### FC-06 — Product details and variant selection · P0
- **Purpose:** Present canonical specifications and merchant options.
- **Content:** Image gallery, brand/model, variant chips, specifications, offers preview.
- **Actions:** Select variant, compare offers, save/share.
- **Data/authorization:** Canonical product and eligible listings.
- **States:** Missing variant, retired product, no offers.

### FC-07 — Offer comparison · P0
- **Purpose:** Compare exact-variant seller listings.
- **Content:** Price, merchant, warranty, condition, stock, market and delivery/pickup eligibility.
- **Actions:** Sort/filter, open offer/store, add selected listing.
- **Data/authorization:** Current listing data; revalidated at checkout.
- **States:** One seller, out of stock, merchant cannot take payment.

### FC-08 — Listing and store details · P0
- **Purpose:** Show purchasable offer and physical merchant trust context.
- **Content:** Listing details, stock, price, warranty, store address, hours, directions.
- **Actions:** Add to cart, buy now, save, report, directions.
- **Data/authorization:** Public eligible listing and store.
- **States:** Paused listing, stale cached price, temporarily closed store.

### FC-09 — Saved tab · P0
- **Purpose:** Manage favorite stores/products/listings.
- **Content:** Saved tabs, latest availability and price.
- **Actions:** Open, remove, move to cart.
- **Data/authorization:** User-specific favorites or explicit guest-local saves.
- **States:** Login required for sync, removed product.

### FC-10 — Cart tab · P0
- **Purpose:** Edit cart grouped by merchant.
- **Content:** Line items, quantities, availability, subtotals and checkout eligibility.
- **Actions:** Edit quantity, remove, checkout.
- **Data/authorization:** Customer cart; current listing validation.
- **States:** Insufficient stock, cross-merchant checkout disabled, changed price.

### FC-11 — Checkout address and fulfillment · P0
- **Purpose:** Capture recipient, pin, text address, delivery/pickup choice.
- **Content:** Saved addresses, map picker, delivery zone, per-store fulfillment.
- **Actions:** Add/select address, change method, continue.
- **Data/authorization:** Authenticated customer and checkout session.
- **States:** Outside zone, provider maps failure, expired session.

### FC-12 — Checkout review and payment · P0
- **Purpose:** Display server-calculated totals and initiate payment.
- **Content:** Order summary, fees, discounts, supported gateway method and consent.
- **Actions:** Confirm payment, handle secure gateway return.
- **Data/authorization:** Idempotent order confirmation and verified provider result.
- **States:** Pending, failed, timed out, success after backend verification.

### FC-13 — Payment status and order success · P0
- **Purpose:** Clearly communicate verified result.
- **Content:** Payment/order status, reference, merchant groups, next actions.
- **Actions:** Refresh, view order, return to Explore.
- **Data/authorization:** Order owner; never infer success from SDK/browser callback alone.
- **States:** Unknown provider result, delayed webhook, reconciliation in progress.

### FC-14 — Orders and tracking · P0
- **Purpose:** Follow merchant fulfillment and payment status.
- **Content:** Order history, detail timeline, merchant suborders, shipment/pickup information.
- **Actions:** Open, cancel/return where eligible, support, reorder.
- **Data/authorization:** Customer-owned orders.
- **States:** Partial fulfillment, return pending, failed delivery.

### FC-15 — Account and profile · P0
- **Purpose:** Manage account and app preferences.
- **Content:** Personal details, contact, addresses, language, theme, security, sign out.
- **Actions:** Edit, verify, change password, manage addresses.
- **Data/authorization:** Current user only.
- **States:** Session expired, unverified contact.

### FC-16 — Notifications center · P0
- **Purpose:** Show transaction and account alerts.
- **Content:** Categorized inbox, unread count, order/payment updates.
- **Actions:** Open deep link, mark read, preferences.
- **Data/authorization:** User-scoped notifications and device token.
- **States:** Push permission denied, stale deep link.

### FC-17 — Reviews, returns and support · P0/P1
- **Purpose:** Post-purchase issue resolution and feedback.
- **Content:** Return form and status, support threads; verified reviews P1.
- **Actions:** Request return, upload proof, contact support, rate eligible purchase.
- **Data/authorization:** Order ownership and policy eligibility.
- **States:** Closed window, partial refund, attachment failure.

### FC-18 — Authentication and system screens · P0
- **Purpose:** Native signup, login, recovery, verification, no-network and forced-update handling.
- **Content:** Equivalent SH-02 through SH-06 features.
- **Actions:** Sign in/up, recover, retry, update app.
- **Data/authorization:** Secure mobile tokens and device session lifecycle.
- **States:** Expired tokens, rate limit, offline.

## 6. Flutter merchant app — screen inventory

**Rule:** The merchant app prioritizes quick store operations, not complex finance administration. Every mutation must use the active merchant/store context with server-side authorization.

### FM-01 — Merchant login and organization selection · P0
- **Purpose:** Authenticate merchant team member and choose accessible business/store.
- **Content:** Login, merchant memberships, active store, role and status.
- **Actions:** Sign in, switch business/store, request access where supported.
- **Data/authorization:** Membership- and permission-scoped choices.
- **States:** No membership, suspended merchant, expired session.

### FM-02 — Merchant registration wizard · P0
- **Purpose:** Create merchant business without prior admin approval.
- **Content:** Business name/type, owner/contact, initial category, terms, store creation entry.
- **Actions:** Save draft, submit business, continue setup.
- **Data/authorization:** Authenticated owner; duplicate detection and validation.
- **States:** Incomplete registration, duplicate business, rejected input.

### FM-03 — Store creation and market assignment · P0
- **Purpose:** Register physical store in a shopping district.
- **Content:** Store name, market selector, location pin + text address, opening hours, categories, images.
- **Actions:** Create/edit store, preview public profile.
- **Data/authorization:** Merchant owner/manager; market assignment validated.
- **States:** Address outside market boundary, market unavailable, missing mandatory fields.

### FM-04 — Activation and verification checklist · P0
- **Purpose:** Show what is required to accept online payments.
- **Content:** Profile completion, documents, review status, payment-provider onboarding and payout readiness.
- **Actions:** Upload documents securely, correct rejected fields, start provider onboarding.
- **Data/authorization:** Merchant-specific verification and provider status.
- **States:** Submitted, needs correction, rejected, approved, provider pending; never imply verification equals payout activation.

### FM-05 — Home dashboard · P0
- **Purpose:** Surface immediate operational priorities.
- **Content:** New paid orders, awaiting action, low-stock listings, store status, payment activation banner, concise sales summary.
- **Actions:** Accept order, open products, quick stock edit, navigate to verification.
- **Data/authorization:** Active merchant/store-scoped data.
- **States:** No orders, no store, merchant restricted, network error.

### FM-06 — Products list · P0
- **Purpose:** Manage store offers efficiently.
- **Content:** Listing thumbnail, title/variant, seller SKU, price, available stock, publication state, search/filter.
- **Actions:** Add, edit, pause, duplicate eligible listing, filter low stock.
- **Data/authorization:** Listings for authorized stores.
- **States:** Empty catalog, suspended listing, search unavailable.

### FM-07 — Add product: catalog search · P0
- **Purpose:** Reuse canonical product/variant where possible.
- **Content:** Search by name, brand, model, barcode; matching products and variants.
- **Actions:** Select existing variant or propose new product.
- **Data/authorization:** Shared catalog search; product proposal policy.
- **States:** No match, duplicate candidate, offline.

### FM-08 — Add product: proposal · P0
- **Purpose:** Create provisional canonical product candidate.
- **Content:** Category, brand, names in supported languages, model, variant attributes, specifications and media.
- **Actions:** Submit proposal, save draft, continue to offer setup if allowed.
- **Data/authorization:** Merchant proposal record; moderation rules.
- **States:** Required category attributes missing, pending matching, proposal rejected.

### FM-09 — Listing editor · P0
- **Purpose:** Set merchant-specific offer data.
- **Content:** Selected variant, seller SKU, price, valid compare-at price, condition, warranty, images, stock, delivery/pickup flags.
- **Actions:** Save draft, publish if eligible, pause, edit.
- **Data/authorization:** Store ownership; canonical specs not arbitrarily overwritten.
- **States:** Validation errors, store suspended, listing moderation pending, duplicate offer policy.

### FM-10 — Quick stock and price adjustment · P0
- **Purpose:** Update critical offer information in seconds.
- **Content:** Current on-hand/reserved/available, adjustment reason, current price, recent movement history.
- **Actions:** Adjust quantity, set price, confirm.
- **Data/authorization:** Inventory movement audit; optimistic concurrency/version checks.
- **States:** Concurrent edit, invalid negative stock, reserved inventory conflict.

### FM-11 — Orders queue · P0
- **Purpose:** Prioritize actionable merchant orders.
- **Content:** New/accepted/preparing/ready/completed tabs, payment status, age, customer fulfillment summary.
- **Actions:** Filter, open order, accept/reject under policy.
- **Data/authorization:** Only orders for active merchant/store.
- **States:** No orders, canceled before acceptance, notification arrives before data sync.

### FM-12 — Merchant order details · P0
- **Purpose:** Fulfill a paid merchant suborder.
- **Content:** Items, snapshots, quantity, recipient delivery data as authorized, method, notes, timeline, financial summary where permitted.
- **Actions:** Accept, prepare, mark ready, hand off/complete, report issue, contact support.
- **Data/authorization:** Fulfillment state machine and payment status enforced server-side.
- **States:** Payment pending (no fulfillment), insufficient stock, canceled, partial refund, stale transition.

### FM-13 — Order issue / cancellation handling · P0
- **Purpose:** Escalate stock, fulfillment or customer issues safely.
- **Content:** Issue reason, affected items, status, customer communication options.
- **Actions:** Submit issue, request cancellation/adjustment, attach evidence.
- **Data/authorization:** Authorized merchant order; financial reversal remains in payment/finance workflow.
- **States:** Already fulfilled, dispute open, action disallowed.

### FM-14 — Store profile and hours · P0
- **Purpose:** Maintain accurate public storefront details.
- **Content:** Name, contact, logo/photos, categories, address/map, hours, delivery/pickup options.
- **Actions:** Edit, preview, temporarily pause store.
- **Data/authorization:** Merchant role with store management permission.
- **States:** Pending review of sensitive changes, invalid location, store suspended.

### FM-15 — Promotions · P1
- **Purpose:** Create simple valid discounts.
- **Content:** Promotion type, eligible listings, schedule, budget/limits, preview.
- **Actions:** Create, schedule, pause, end.
- **Data/authorization:** Merchant-scoped rules and price-history checks.
- **States:** Invalid discount, expired promotion, overlap conflict.

### FM-16 — Earnings snapshot · P0
- **Purpose:** Explain sales, pending merchant balances and payouts.
- **Content:** Gross sales, commissions, refunds, pending settlements, paid payouts.
- **Actions:** Filter period, open transaction details.
- **Data/authorization:** Authorized merchant financial summary; immutable ledger source.
- **States:** Payout onboarding incomplete, pending reconciliation, no sales.

### FM-17 — Notifications · P0
- **Purpose:** Surface paid orders, returns, verification and payout events.
- **Content:** Inbox with unread and actionable events.
- **Actions:** Open target, mark read, configure push.
- **Data/authorization:** Merchant/member-scoped notification visibility.
- **States:** Push disabled, old deep link, delayed event.

### FM-18 — Team, settings and help · P1
- **Purpose:** Manage personal preferences and limited team tasks.
- **Content:** Profile, locale/theme, device sessions, merchant/store selector, help, support.
- **Actions:** Update settings, sign out, invite member if authorized.
- **Data/authorization:** Role-specific team controls.
- **States:** Invitation expired, member removed, support unavailable.

## 7. Merchant web dashboard — full page inventory

**Rule:** The merchant web dashboard supports deeper bulk management, reporting and team operations than the Flutter app. It uses the same Laravel domain services and authorization rules.

### MW-01 — Overview (`/merchant`) · P0
- **Purpose:** Monitor business health and urgent tasks.
- **Content:** Sales, paid orders needing action, low stock, pending payouts, onboarding blockers, performance trends.
- **Actions:** Date/store filter, open task, export permitted summaries.
- **Data/authorization:** Active merchant and allowed stores.
- **States:** New merchant, no activity, financial reconciliation pending.

### MW-02 — Business/store switcher (`/merchant/select`) · P0
- **Purpose:** Select working context for multi-business users.
- **Content:** Accessible organizations/stores, role and activation state.
- **Actions:** Switch context, create permitted store.
- **Data/authorization:** Server-validated memberships; no arbitrary merchant ID trust.
- **States:** Revoked access, archived store, no merchant membership.

### MW-03 — Onboarding (`/merchant/onboarding`) · P0
- **Purpose:** Complete business, store and payment activation.
- **Content:** Progress checklist, verification documents, payment account onboarding, correction requests.
- **Actions:** Submit/edit, upload, retry failed steps.
- **Data/authorization:** Owner/authorized admin only for sensitive business documents.
- **States:** Pending review, rejected, provider activation pending.

### MW-04 — Store management (`/merchant/stores`) · P0
- **Purpose:** Manage multiple physical outlets.
- **Content:** Store table, market, address, status, categories, opening hours.
- **Actions:** Create, edit, pause, preview, assign staff where authorized.
- **Data/authorization:** Merchant-owned stores only.
- **States:** No stores, location outside selected market, pending moderation.

### MW-05 — Storefront editor (`/merchant/stores/{store}/edit`) · P0
- **Purpose:** Edit public store presence.
- **Content:** Branding, bilingual content, photos, contacts, hours, location, delivery/pickup policies, preview.
- **Actions:** Save, publish eligible changes, preview mobile/desktop.
- **Data/authorization:** Store management permission; audit sensitive edits.
- **States:** Missing locale content, rejected media, review pending.

### MW-06 — Product/listing table (`/merchant/listings`) · P0
- **Purpose:** High-density inventory of all merchant offers.
- **Content:** Searchable sortable table with store, canonical variant, SKU, price, stock, status, updated time.
- **Actions:** Filter, bulk select, edit, pause, export; bulk actions permission-checked.
- **Data/authorization:** Merchant-scoped listings and inventory.
- **States:** Partial bulk failure, empty table, stale filter, pagination.

### MW-07 — Catalog matching and product proposal (`/merchant/products/new`) · P0
- **Purpose:** Select canonical products or create proposals.
- **Content:** Search matches, brand/model/GTIN, variants, category attributes, proposal form.
- **Actions:** Match, propose, save draft, proceed to listing.
- **Data/authorization:** Catalog read and merchant proposal rights.
- **States:** Duplicate detected, missing attribute, pending moderation.

### MW-08 — Listing create/edit (`/merchant/listings/{listing}/edit`) · P0
- **Purpose:** Configure merchant offer comprehensively.
- **Content:** Variant identity, price, condition, warranty, images, seller SKU, inventory, fulfillment, SEO-friendly copy.
- **Actions:** Save draft, publish, preview, pause, archive when permitted.
- **Data/authorization:** Store ownership; price history and moderation.
- **States:** Concurrent edit, invalid discount, variant unavailable.

### MW-09 — Bulk import/export (`/merchant/listings/import`) · P1
- **Purpose:** Onboard large merchant catalogs efficiently.
- **Content:** Template download, upload, column mapping, validation preview, per-row results.
- **Actions:** Import, retry rejected rows, export errors.
- **Data/authorization:** Merchant-scoped background job; uploads scanned and rate-limited.
- **States:** Partial success, duplicate SKUs, invalid variants, job timeout.

### MW-10 — Inventory management (`/merchant/inventory`) · P0
- **Purpose:** Control on-hand stock and reservations.
- **Content:** Stock by store/listing, available/reserved, movement history, low-stock filters.
- **Actions:** Adjust, transfer between stores only through supported workflow, export.
- **Data/authorization:** Inventory movement audit and concurrency safeguards.
- **States:** Reservation conflict, oversell prevention, stale adjustment.

### MW-11 — Orders (`/merchant/orders`) · P0
- **Purpose:** Process merchant-specific fulfillment pipeline.
- **Content:** Status filters, order number, payment state, fulfillment method, deadlines, items, totals.
- **Actions:** Open, accept, print permitted packing details, export, filter.
- **Data/authorization:** Merchant-order scoped; no unrelated merchants' order details.
- **States:** New orders, payment pending, failed delivery, cancellation requested.

### MW-12 — Order details (`/merchant/orders/{order}`) · P0
- **Purpose:** Handle fulfillment and exceptions.
- **Content:** Item snapshots, recipient details as necessary, status timeline, shipping/pickup, issue and return links.
- **Actions:** Allowed state transitions, shipment info, issue report, support.
- **Data/authorization:** Role- and state-scoped actions; immutable payment totals.
- **States:** Race with cancellation, refund pending, merchant rejection.

### MW-13 — Returns and disputes (`/merchant/returns`) · P0
- **Purpose:** Review returns and coordinate resolutions.
- **Content:** Cases, items, reason, evidence, deadline, status, refund linkage.
- **Actions:** Acknowledge, submit evidence, approve permitted operational steps, escalate.
- **Data/authorization:** Merchant's own orders; refund execution controlled by finance policy.
- **States:** Policy-ineligible, partial refund, escalated dispute.

### MW-14 — Promotions (`/merchant/promotions`) · P1
- **Purpose:** Manage campaigns across merchant listings.
- **Content:** Promotion list, eligible products, rules, schedule, usage and results.
- **Actions:** Create, edit, pause, duplicate, analyze.
- **Data/authorization:** Merchant-scoped; server applies eligibility and limits.
- **States:** Expired, invalid overlap, price comparison rules.

### MW-15 — Finance overview (`/merchant/finance`) · P0
- **Purpose:** Explain merchant financial position.
- **Content:** Paid orders, gross sales, commissions, adjustments, refunds, pending/paid balances.
- **Actions:** Filter, drill down, download authorized statement.
- **Data/authorization:** Finance permission; ledger-backed data.
- **States:** Provider pending, settlement hold, reconciliation discrepancy.

### MW-16 — Settlements and payouts (`/merchant/settlements`) · P0
- **Purpose:** Track merchant remittances.
- **Content:** Settlement periods, eligible/pending amounts, payout status, bank/provider masked details.
- **Actions:** View settlement lines, download statement, update payout onboarding via secure flow.
- **Data/authorization:** Finance permission and merchant account ownership.
- **States:** Onboarding incomplete, payout failed, refund adjustment after payout.

### MW-17 — Analytics (`/merchant/analytics`) · P1
- **Purpose:** Understand store sales and catalog performance.
- **Content:** Trends, conversion where measurable, top products, market/store breakdown, low-stock impact.
- **Actions:** Filter date/store/category, export permitted aggregates.
- **Data/authorization:** Merchant-only aggregates; analytics lag labeled.
- **States:** Sparse data, attribution unavailable, background processing delay.

### MW-18 — Team and roles (`/merchant/team`) · P1
- **Purpose:** Delegate store work securely.
- **Content:** Members, invitations, store assignments, role/permission summaries.
- **Actions:** Invite, revoke, change role, assign store.
- **Data/authorization:** Owner/team-admin privileges; prevent removing final owner without transfer.
- **States:** Pending invite, expired invite, last-owner safeguard.

### MW-19 — Business settings (`/merchant/settings`) · P0
- **Purpose:** Maintain legal/business details and operational policies.
- **Content:** Business profile, verification, notification preferences, locale, account security, policies.
- **Actions:** Update permitted fields, reverify sensitive changes, manage sessions.
- **Data/authorization:** Fine-grained owner/admin permissions.
- **States:** Change triggers re-review, suspended business, provider restrictions.

### MW-20 — Notifications and support (`/merchant/notifications`, `/merchant/support`) · P0
- **Purpose:** Track actionable events and resolve platform issues.
- **Content:** Order/payment/verification notifications, support tickets, response threads.
- **Actions:** Open action, mark read, create/reply to case.
- **Data/authorization:** Merchant-scoped content with staff permission checks.
- **States:** Unread queue, case closed, event target no longer accessible.

## 8. Admin dashboard — full page inventory

**Rule:** Admin screens are operational and auditable. Use dense data tables, filters, explicit permissions, and confirmation dialogs. Do not invent platform financial figures or imply payment settlement is complete before provider reconciliation.

### AD-01 — Platform overview (`/admin`) · P0
- **Purpose:** Monitor launch health and operational risks.
- **Content:** Orders/payments, active markets, pending verifications, moderation backlog, reconciliation alerts, refunds, queue health.
- **Actions:** Filter date/market, drill down, open incident.
- **Data/authorization:** Admin role; financial widgets restricted by permission.
- **States:** Delayed data, provider outage, no launch activity.

### AD-02 — Markets directory (`/admin/markets`) · P0
- **Purpose:** Configure supported shopping districts.
- **Content:** Market table, city, status, categories, stores, boundary/location metadata.
- **Actions:** Create/edit, activate/pause, open detail.
- **Data/authorization:** Market management permission; audited status changes.
- **States:** Duplicate slug, invalid boundary, market with active stores.

### AD-03 — Market editor (`/admin/markets/{market}/edit`) · P0
- **Purpose:** Manage district identity and coverage.
- **Content:** Arabic/English names, descriptions, images, city, address, map polygon, category specialties.
- **Actions:** Save, preview, validate polygon, publish.
- **Data/authorization:** Admin-only; boundary validation.
- **States:** Invalid geometry, conflicting geography, translation missing.

### AD-04 — Merchant directory (`/admin/merchants`) · P0
- **Purpose:** Search, inspect and manage businesses.
- **Content:** Verification, payment onboarding, store count, status, risk flags, created date.
- **Actions:** Filter, inspect, suspend with reason and authorization.
- **Data/authorization:** Merchant moderation privileges; PII minimization.
- **States:** Suspended, documents pending, disputed verification.

### AD-05 — Merchant detail and verification (`/admin/merchants/{merchant}`) · P0
- **Purpose:** Decide verification and handle merchant restrictions.
- **Content:** Business details, documents in secure viewer, ownership, store list, decision history, provider readiness.
- **Actions:** Approve, reject with reason, request corrections, restrict account, view audit.
- **Data/authorization:** Explicit verification permission; reviewer identity and timestamp recorded.
- **States:** Document expired, duplicate business, provider still pending after approval.

### AD-06 — Stores moderation (`/admin/stores`) · P0
- **Purpose:** Review physical store records and public visibility.
- **Content:** Store/market/merchant, coordinates, photos, hours, flags and status.
- **Actions:** Inspect, request correction, pause/unpause with reason.
- **Data/authorization:** Admin store moderation rights.
- **States:** Misassigned market, invalid location, merchant suspended.

### AD-07 — Categories and attributes (`/admin/catalog/categories`) · P0
- **Purpose:** Maintain cross-industry taxonomy and filters.
- **Content:** Category tree, localized labels, required/filterable attributes, category status.
- **Actions:** Add/edit/reorder, configure attributes, retire safely.
- **Data/authorization:** Catalog admin; preserve references and avoid destructive changes to ordered items.
- **States:** Cyclic parent, attribute used by active variants, category merge.

### AD-08 — Brands and canonical products (`/admin/catalog/products`) · P0
- **Purpose:** Govern shared product identity.
- **Content:** Brand/model/GTIN, variants, specs, duplicate suggestions, status, attached merchant offers.
- **Actions:** Create/edit, approve, merge safely, retire.
- **Data/authorization:** Catalog permissions; product merge audited and preserves historical snapshots.
- **States:** Duplicate GTIN, conflicting variants, referenced retired product.

### AD-09 — Product proposals / matching (`/admin/catalog/proposals`) · P0
- **Purpose:** Review merchant-submitted products.
- **Content:** Proposal details, candidate canonical matches, differences, linked provisional listings.
- **Actions:** Approve as new, match existing, request changes, reject.
- **Data/authorization:** Catalog moderator; never overwrite merchant price/stock during match.
- **States:** Concurrent match, proposal withdrawn, incompatible variants.

### AD-10 — Listings moderation (`/admin/listings`) · P0
- **Purpose:** Detect prohibited, misleading or invalid merchant offers.
- **Content:** Listing table, merchant, product, price, condition, images, reports, publication status.
- **Actions:** Inspect, approve/flag/pause, request correction, view history.
- **Data/authorization:** Listing moderation permission; all actions audited.
- **States:** Listing purchased while under review, merchant restricted, duplicate report.

### AD-11 — Orders operations (`/admin/orders`) · P0
- **Purpose:** Resolve order fulfillment incidents.
- **Content:** Parent and merchant order statuses, payment verification, delivery/pickup, risk flags.
- **Actions:** Inspect, escalate, issue policy-controlled administrative action.
- **Data/authorization:** Orders access; merchant/customer PII need-to-know.
- **States:** Split merchant outcomes, stuck state, disputed fulfillment.

### AD-12 — Payment monitoring (`/admin/payments`) · P0
- **Purpose:** Track payment intents, attempts and provider callbacks.
- **Content:** Provider references, verified state, webhook history, failure codes, reconciliation flags.
- **Actions:** Inspect, retry safe reconciliation, escalate; never manually fake capture.
- **Data/authorization:** Finance operations privilege; secrets/redacted payloads.
- **States:** Delayed webhook, duplicate event, provider outage, ambiguous payment.

### AD-13 — Refunds and disputes (`/admin/refunds`) · P0
- **Purpose:** Manage refunds and customer disputes.
- **Content:** Eligibility, order item allocation, amount, reason, provider status, prior refunds.
- **Actions:** Approve/reject per policy, request provider refund, investigate.
- **Data/authorization:** Refund permission; maker/checker approval for high-risk actions where configured.
- **States:** Already refunded, partial capture, provider refund pending/failed.

### AD-14 — Commissions (`/admin/finance/commissions`) · P0
- **Purpose:** Configure marketplace fees safely.
- **Content:** Effective-dated rules, merchant/category overrides, example calculations, historical rule snapshots.
- **Actions:** Create/schedule/retire rule, preview effect.
- **Data/authorization:** Finance configuration permission; changes must not rewrite existing order financials.
- **States:** Overlapping rules, invalid effective date, missing applicable rule.

### AD-15 — Settlements and payouts (`/admin/finance/settlements`) · P0
- **Purpose:** Manage merchant payable balances and transfers.
- **Content:** Ledger-derived eligible balances, settlement batches, payout requests, provider confirmations, holds.
- **Actions:** Review, approve if policy allows, request payout, reconcile, export statement.
- **Data/authorization:** Restricted finance permission; immutable entries and approval trail.
- **States:** Negative adjustment, provider payout failed, disputed order, incomplete KYC.

### AD-16 — Reconciliation (`/admin/finance/reconciliation`) · P0
- **Purpose:** Compare internal records against gateway/settlement data.
- **Content:** Runs, unmatched transactions, duplicate callbacks, payout discrepancies, resolution log.
- **Actions:** Start/retry controlled run, investigate, record resolution.
- **Data/authorization:** Finance operations and audit permissions.
- **States:** Provider file missing, partial import, unresolved mismatch.

### AD-17 — Moderation queue (`/admin/moderation`) · P0
- **Purpose:** Triage reports on listings, stores, merchants and reviews.
- **Content:** Priority, reason, evidence, linked entity, previous actions, assignee.
- **Actions:** Assign, investigate, resolve, escalate, suspend when authorized.
- **Data/authorization:** Moderator permissions and audit history.
- **States:** Duplicate report, appeal, stale entity, emergency removal.

### AD-18 — Reviews and trust (`/admin/reviews`) · P1
- **Purpose:** Moderate abusive or fraudulent feedback.
- **Content:** Review text/media, verified purchase evidence, reports, moderation history.
- **Actions:** Keep, hide, request edit, escalate.
- **Data/authorization:** Review moderation permission; no fabricated ratings.
- **States:** Appeal, deleted purchase association, duplicate report.

### AD-19 — Users and permissions (`/admin/users`) · P0
- **Purpose:** Manage platform accounts and admin access.
- **Content:** User directory, roles, account status, last activity where appropriate, security flags.
- **Actions:** Search, restrict, invite authorized admin, change role with elevated approval.
- **Data/authorization:** Sensitive permission; prohibit self-escalation.
- **States:** Last super-admin safeguard, suspended account, account merge request.

### AD-20 — Reports and analytics (`/admin/reports`) · P1
- **Purpose:** Understand platform performance by market/category/store.
- **Content:** GMV, net commissions, orders, active merchants, conversion where measurable, disputes, operational SLAs.
- **Actions:** Filter, compare, export authorized aggregates.
- **Data/authorization:** Analytics permissions and documented metric definitions.
- **States:** Delayed aggregates, low-volume data, refund-adjusted metrics.

### AD-21 — Notifications and content (`/admin/content`) · P1
- **Purpose:** Manage platform announcements, help articles and notification templates.
- **Content:** Localized content, template preview, audience/trigger, version history.
- **Actions:** Draft, review, publish, schedule, test send where allowed.
- **Data/authorization:** Content permissions; bulk sends audited and rate-limited.
- **States:** Missing Arabic translation, failed delivery, rollback.

### AD-22 — Platform settings and feature flags (`/admin/settings`) · P0
- **Purpose:** Control rollout and operational defaults.
- **Content:** Market activation, payment gateway status, multi-merchant checkout flag, order/return policies, maintenance controls.
- **Actions:** Change guarded configuration, preview impact, audit.
- **Data/authorization:** Super-admin/operations privileges; secrets never displayed in plaintext.
- **States:** Unsafe combination blocked, staged rollout, dependency unavailable.

### AD-23 — Audit log (`/admin/audit`) · P0
- **Purpose:** Investigate sensitive actions.
- **Content:** Actor, action, target, time, source, before/after safe diff, correlation ID.
- **Actions:** Filter, inspect, export when authorized.
- **Data/authorization:** Read-only tamper-resistant records; secrets redacted.
- **States:** Retention window, redacted fields, high-volume pagination.

### AD-24 — Support desk (`/admin/support`) · P0
- **Purpose:** Resolve buyer and merchant support cases.
- **Content:** Ticket queue, linked order/merchant, priority, messages, internal notes, SLA.
- **Actions:** Assign, respond, escalate to payments/moderation, close.
- **Data/authorization:** Case-scoped PII and support privileges.
- **States:** Duplicate case, escalated payment issue, missing attachment.

## 9. Cross-page flows and navigation contracts

### 9.1 Market discovery to purchase
`Home → Markets → Market Detail → Store or Category → Canonical Product → Compare Offers → Listing → Cart → Checkout Details → Checkout Payment → Processing → Verified Confirmation → Order Tracking`

### 9.2 Merchant onboarding to first paid order
`Merchant Signup → Business Profile → Store Creation → Product Catalog Match/Proposal → Listing Setup → Verification → Payment Account Activation → Paid Order Queue → Order Details → Fulfillment → Settlement`

### 9.3 Customer return and refund
`Orders → Order Detail → Eligible Item Return → Case Status → Merchant/Admin Review → Provider Refund Processing → Verified Refund Status → Financial Adjustment`

### 9.4 Shared navigation contracts
- Every market/store/product/listing has a stable shareable public URL and Flutter deep link.
- A listing is always associated with a merchant store; a product may have zero or many active merchant offers.
- Selecting a product variant refreshes the eligible offers, not merely the displayed photo.
- Checkout always shows seller-by-seller grouping; shipping/fees and fulfillment are not implied to be uniform across stores.
- Merchant order status and customer parent order status are distinct and should not be conflated.
- Back navigation after a gateway redirect must not repeat payment or order creation.
- A suspended merchant may retain historical order access as required for support/settlement, while new paid checkout is blocked.

## 10. Permission and data-access matrix

| Area | Guest | Customer | Merchant Staff | Merchant Owner | Moderator/Admin | Finance Admin |
|---|---|---|---|---|---|---|
| Browse public markets/stores/products | Yes | Yes | Yes | Yes | Yes | Yes |
| Save favorites / cart | Limited/local | Own | Own customer account | Own customer account | Own customer account | Own customer account |
| Pay for order | No, authenticate | Own checkout | Own customer account | Own customer account | Own customer account | Own customer account |
| View customer orders | No | Own | Only necessary merchant suborder | Only own merchant suborders | Authorized case/order scope | Authorized financial scope |
| Edit merchant listings | No | No | Assigned store permission | Owned merchant | Moderation only, unless explicitly permitted | No |
| Merchant verification documents | No | No | No by default | Own business, permission-scoped | Authorized verifier | Provider onboarding metadata only as needed |
| Adjust stock | No | No | Assigned store permission | Owned stores | Operational override only if policy permits | No |
| Merchant settlements | No | No | No by default | Own merchant finance permission | No by default | Authorized scope |
| Platform refunds/payouts | No | No | No | No | Only if specifically granted | Authorized with controls |
| Platform settings and roles | No | No | No | No | Restricted | Restricted |

**Enforcement:** This matrix is a UI guide; backend policies and resource scopes are authoritative. Customer/merchant/admin roles may coexist on one identity, but privilege context must remain explicit.

## 11. Page state and validation checklist

For **every** P0 screen, implement and test:
1. Initial load, cached reload where relevant, empty state, server error, offline state, session expiration.
2. Arabic RTL and English LTR, light/dark, keyboard focus and screen reader semantics.
3. Mobile narrow width, tablet, desktop as applicable; safe areas on Flutter.
4. Permission denied and resource no longer available.
5. Slow network, duplicate submit, cancellation, and safe retry.
6. Price or inventory changed between browsing and purchase.
7. Suspended store/merchant, expired promotion, invalid address or out-of-zone delivery when relevant.
8. Payment pending, failure, provider redirect interruption and eventual success reconciliation on transactional pages.
9. Analytics events with privacy-safe properties and no sensitive payload logging.
10. Loading and empty-state copy that tells users what they can do next.

## 12. Cross-cutting functional components

| Component | Where used | Functional requirements |
|---|---|---|
| Market selector | Customer, merchant onboarding, admin | Localized search, selected context, valid market IDs |
| Product/variant picker | Customer and merchant | Exact variant identity, dynamic offer/attribute changes |
| Merchant offer card | Product detail, search, compare | Merchant name, condition, price, warranty, stock, payment eligibility |
| Store identity badge | Store and listing pages | Accurate verification distinction; no implied endorsement |
| Address/map picker | Checkout, profile, merchant setup | Pin coordinates plus text address, editable fallback, permissions |
| Price summary | Cart, checkout, orders, finance | Server-calculated money, currency, fees, discounts, refunds |
| Status timeline | Orders, verification, refunds, payouts | Event-derived timestamps, explicit pending/failed/complete states |
| Media uploader | Merchant and admin | Type/size checks, progress, reorder, retries, accessible alt text |
| Dense data table | Merchant/admin web | Pagination, search, filters, bulk actions, exports, column visibility |
| Permission gate | All restricted interfaces | Hide unauthorized actions plus enforce backend authorization |
| Confirmation dialog | Destructive/financial actions | Clear impact, cancel option, reason and second approval where required |
| Notification deep link | All signed-in apps | Scope check on open, graceful handling of removed resource |

## 13. Delivery scope by milestone

### Milestone A — Foundation and discovery (P0 subsets)
Public home, markets, market detail, categories, search, product detail, offer comparison, listing detail, storefront, authentication, merchant registration, store creation, listing editor, admin market/catalog/merchant review.

### Milestone B — Paid commerce (mandatory before launch)
Cart, checkout details, checkout review/payment, payment processing, verified confirmation, orders, merchant order queue/details, stock reservation, refunds/support, finance/settlement operations, reconciliation, payment activation safeguards.

### Milestone C — Native apps and operational completeness
Flutter customer and merchant P0 screens, push notifications, deep links, store switching, offline/error handling, performance/accessibility hardening and real-device payment tests.

### Milestone D — Post-launch enhancements
Promotions, bulk imports, advanced analytics, verified reviews, richer teams, marketing content, wholesale tiers and later service bookings.

**Launch gate:** No public real-money checkout until gateway capabilities, merchant onboarding, legal/tax/return policies, settlement and reconciliation, refunds, concurrency, and operational support are validated end-to-end.

## 14. Definition of done for a page

A page is complete only when:
- Its stated user goal and all P0 actions work against real Laravel services (not placeholder state).
- The correct merchant/store/customer/admin ownership and permissions are enforced server-side.
- API errors, pending states, empty states, offline and retry behavior are implemented.
- Arabic/English, RTL/LTR, light/dark and responsive/native navigation pass QA.
- Monetary and inventory data are server-authoritative and show clear freshness/eligibility.
- Relevant navigation, deep links, analytics, accessibility and tests are included.
- The page does not contradict `SYSTEM_DESIGN.md`, `WORKFLOWS.md`, `API.md`, `DATABASE.md`, `SECURITY.md` or `UI.md`.

## 15. Future pages intentionally out of initial scope (P2)
- Service business directory, repair/installation booking calendar, provider availability, service quotes, technician assignment and service payment workflows.
- Wholesale RFQ marketplace, negotiated quotes, buyer company accounts, volume-tier price contracts and purchase-order approval.
- Advanced cross-market logistics aggregation and platform-managed last-mile dispatch.
- Loyalty points, subscriptions, advertisements marketplace and complex marketing automation.
- Merchant POS synchronization, offline inventory sync and ERP connectors.

These are extension points, not hidden dependencies of the first paid-commerce release.

---

**Document precedence:** `SYSTEM_DESIGN.md` owns finalized product decisions; `DATABASE.md` owns schema; `API.md` owns endpoint contracts; `WORKFLOWS.md` owns state transitions; `SECURITY.md` owns authorization and financial controls; `UI.md` owns visual system and interaction patterns; **this `PAGES.md` owns the page inventory and per-page functional requirements**. If documents conflict, resolve the conflict before implementation rather than guessing.
