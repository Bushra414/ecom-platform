# Shaabyati (شعبياتي) — Complete Implementation Status & Codebase Inventory

**Last Audited:** 2026-11-17 (Updated following comprehensive feature expansion)  
**Platform:** Shopping Streets Marketplace · Egypt (Pilot focus: Abdel Aziz Street & El Bustan Mall, Cairo)  
**Technology Stack:** Laravel `^13.17` (PHP `^8.3` / PHP 8.4 target), MySQL 8 (production target) & SQLite `:memory:` (test suite), Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS, Laravel Sanctum `^4.3`, Spatie Permission `^8.3`, Mcamara LaravelLocalization `^2.4`  
**Test Suite Status:** **299 tests registered** (292 passing, 1,718 assertions)  
**Registered Routes:** **415 total routes** (411 application routes + 4 framework; **239 unique non-localized endpoints** across default English and `/ar` prefix)  
**Database Schema:** **20 consolidated migration files** (`68` tables)  
**Detailed Features Reference:** See **[PROJECT_FEATURES.md](../PROJECT_FEATURES.md)** for exhaustive specification.

---

## 1. Honest Project Maturity Matrix

Not every route or page in the repository has the same level of backend completion. The table below separates **live database-backed workflows** from **index-only views**, **static UI prototypes**, and **unbuilt specs**.

| Area / Module | Current State | Verification & Caveats |
|---|---|---|
| **Auth, Sliding UI & Google OAuth** | **Implemented & Tested** | `AuthController` (Web & API), sliding EN/AR `/login`, `/register`, `/merchant/register`, `/admin/login`, Google OAuth with Account Type Selection (Customer vs Merchant). OtpService uses **`LogSmsProvider`** stub — real SMS gateway required before production launch. |
| **RBAC & Tenant Isolation** | **Implemented & Tested** | Spatie roles (`super_admin`, `admin`, `merchant`, `customer`), `EnsureAdminAccess` (404 stealth protection on `/admin`), `RedirectIfMerchantVerified`, policies & cross-merchant tenant checks. |
| **Customer Address Book & Google Maps** | **Implemented & Tested** | `/customer/addresses/*`: Full CRUD, interactive Google Maps pin dropper, reverse geocoding, Plus Code resolution, default address toggling, cascading cities. |
| **Customer Orders, Tracking & Disputes** | **Implemented & Tested** | `/customer/orders/*`: Real-time suborder timeline, delivery OTP guidance, self-service suborder cancellation, and refund claims with photo evidence. |
| **Customer Wishlist & Product Reviews** | **Implemented & Tested** | `/customer/wishlist/*` & `/customer/reviews/*`: Web and API endpoints for wishlist toggling, 1-5 star ratings, verified purchase flags, and review moderation. |
| **Merchant Onboarding & KYC Stages** | **Implemented & Tested** | 4-step milestone hub (`business`, `store`, `listing`, `verification`), stage-by-stage verification review, document uploads (private storage with authorized preview/download), `OnboardingProgressResource`. |
| **Admin Merchant & Listing Moderation** | **Implemented & Tested** | `/admin/merchants/verification/*` with stage-based reviews (`stage-review`, `document-review`) and `/admin/products/approval/*` with full decide workflows, transactional status updates, audit history, and notifications. |
| **Centralized Taxonomy & Attributes** | **Implemented & Tested** | `/admin/taxonomy/*` full CRUD for `StoreType`, hierarchical `Category`, and `CategoryAttribute` (8 input types + dynamic filter config). Category restrictions by store type and hybrid brand auto-deduplication. |
| **Commercial Districts (Phase 1)** | **Implemented & Tested** | `/admin/markets/*` and `/admin/markets/requests/*` full CRUD, `market_categories` pivot, activation toggles, banner uploads, request approval conversion (`CreateMarketFromRequest`). Completely decoupled from delivery eligibility. |
| **Open Delivery Ops (Phases 2 & 3)** | **Implemented & Tested** | `/admin/delivery/*`, `/admin/drivers/*`, `/admin/driver-vehicles/*`, `/admin/vehicle-types/*`. Full driver/vehicle KYC, pricing engine (`PricingCalculatorService`), Haversine distance (`RouteDistanceService`), and proximity matching (`ProximityMatchingService`) with preview simulators. |
| **Merchant Product CRUD & Offer Engine** | **Implemented & Tested** | `/merchant/products/*`: Method A (Create + Propose), Method B (Claim Canonical), Copy-on-Write product edits, **Duplicate Offer** (`/duplicate`), bilingual Color Engine, dynamic category attributes, mobile store type restrictions, hybrid brand creation. |
| **Merchant Multi-Store & Inventory Read** | **Implemented & Tested** | `/merchant/stores/*` full CRUD + active branch switcher. `/merchant/inventory/*` is read-only stock listing & `InventoryMovement` audit history; stock quantities are edited via Product/Offer update or API. |
| **Merchant Orders, 6-Digit OTP & Ledger** | **Implemented & Tested** | `/merchant/orders/*` (`index`, `show`, `updateStatus`, `verifyDeliveryOtp`, `respondToDispute`) & `/merchant/finance` (`MerchantFinancialLedger` tracking COD `CommissionObligation` vs Online `OrderCredit`, `PlatformCommissionConfig` 5% default). |
| **Cart, Checkout & Suborder Creation** | **Implemented & Tested** | `/cart`, `/checkout`, `/delivery-location`: Live database/session cart, item quantity updates, suborder grouping, delivery address selection, cash on delivery processing, atomic order creation, and stock reservation. |
| **Storefront (`/`, `/categories`, `/markets`, `/stores`, `/products`)** | **Live & Enriched** | `/markets`, `/markets/{slug}`, `/stores/{slug}`, `/products/{slug}` query Eloquent DB models. Homepage and `/categories*` catalog grids enriched dynamically with DB `CategoryAttribute` filter definitions and dynamic color swatches. |
| **Admin Orders, Refunds, Settlements, Proposals** | **Index-Only UI** | Controllers (`AdminOrderController`, `AdminRefundController`, `AdminSettlementController`, `CatalogProposalController`) serve paginated/tabbed DB views (`index()` only). `catalog-proposals/index.blade.php` action buttons are `type="button"` placeholders awaiting automated canonical merging. |
| **Admin Settings** | **Static Display UI** | `AdminSettingsController@index` renders form UI with default values. |
| **Mobile Apps & Live Driver Execution** | **Not Started (Out of Scope)** | Flutter mobile apps and live GPS driver tracking are future roadmap items. REST API v1 (59 endpoints) is operational and ready for mobile client integration. |

---

## 2. Route Inventory Breakdown (415 Total / 411 Application Routes)

Every web portal runs under `mcamara/laravel-localization` supporting default English (`/`) and Arabic (`/ar/*`, named `ar.*`).

| Portal / Layer | Total Routes (EN + AR) | Unique Endpoints | Prefix | Middleware / Boundary |
|---|---|---|---|---|
| **Admin Console** | `180` | `90` | `/admin/*` | `auth` + `EnsureAdminAccess` (returns `404` for non-admin users) |
| **Merchant Workspace** | `72` | `36` | `/merchant/*` | `auth` (+ `RedirectIfMerchantVerified` on `/merchant/onboarding/*`) |
| **Customer Portal** | `44` | `22` | `/customer/*` | `auth` |
| **Storefront & Auth Web** | `60` app (`64` w/ framework) | `30` | `/`, `/login`, `/register`, `/categories`, `/markets`, `/stores`, `/products`, `/cart`, `/checkout` | `web`, `guest` / `auth` |
| **REST API v1** | `59` | `59` | `/api/v1/*` | `api`, `auth:sanctum`, `role:admin\|super_admin` (for moderation API) |
| **Total** | **411 app (`415` w/ vendor)** | **239** | — | `239` unique non-`ar.` route endpoints |

---

## 3. Implemented Controllers & Services

### Admin Console (`app/Http/Controllers/Admin/`)
- `AdminAuthController` — `/admin/login`, `/admin/logout`
- `DashboardController` — `/admin/dashboard` (KPIs & operational counts)
- `WorkQueueController` — `/admin/work-queue` (`index` SLA tabs for KYC, Listings, Proposals, Refunds)
- `MerchantVerificationController` & `MerchantDocumentAccessController` — `/admin/merchants/verification/*` (`index`, `show`, `decide`, `stageReview`, `reviewDocument`, private `preview`/`download`)
- `ProductApprovalController` — `/admin/products/approval/*` (`index`, `show`, `decide`)
- `CatalogProposalController` — `/admin/catalog-proposals` (**`index` only** — UI buttons not wired yet)
- `TaxonomyController` — `/admin/taxonomy/*` (full CRUD for `store-types`, `categories`, `attributes`)
- `MarketDistrictController` — `/admin/markets/*` & `/admin/markets/requests/*` (full CRUD, banner upload, `toggle-status`, request `approve`/`reject` + conversion)
- `DeliveryOverviewController` — `/admin/delivery` (central operational metrics)
- `DriverController` — `/admin/drivers/*` (full CRUD + `verify`, `reject`, `suspend`, `reactivate`)
- `DriverVehicleController` — `/admin/drivers/{driver}/vehicles` (`store`) + `/admin/driver-vehicles/{vehicle}` (`show`, `verify`, `reject`, `suspend`)
- `VehicleTypeController` — `/admin/vehicle-types/*` (`index`, `create`, `store`, `edit`, `update`, `toggle-active`)
- `DeliveryPricingController` — `/admin/delivery/pricing/*` (`index`, `create`, `store`, `edit`, `update`, `set-active`, `preview` interactive simulator)
- `DeliveryMatchingController` — `/admin/delivery/matching/*` (`index`, `create`, `store`, `edit`, `update`, `set-active`, `preview` interactive simulator)
- `AdminOrderController`, `AdminRefundController`, `AdminSettlementController` — **`index()` only**
- `AdminSettingsController` — **`index()` only** (static form UI)

### Merchant Workspace (`app/Http/Controllers/Merchant/`)
- `DashboardController` — `/merchant/dashboard` (store-scoped KPIs, suborder metrics, `MerchantFinancialLedger` totals)
- `OnboardingWebController` — `/merchant/onboarding/*` (`index`, `business`, `store`, `listing`, `verification`, plus stage-based review responses)
- `StoreController` — `/merchant/stores/*` (`index`, `create`, `store`, `edit`, `update`, `switch` active store in session)
- `ProductController` — `/merchant/products/*`:
  - `index`, `create`, `storeNewProduct`, `claim`, `edit`, `update`, `duplicate`
  - JSON/AJAX helpers: `catalogSearch`, `subcategories`, `categoryAttributes`
  - Implements **Copy-on-Write** canonical isolation, **bilingual Color Swatch Engine**, **Dynamic Category Attributes**, and store type category restriction.
- `InventoryController` — `/merchant/inventory` (`index`) and `/merchant/inventory/{listing}/history` (`history`)
- `OrderController` — `/merchant/orders/*` (`index`, `show`, `updateStatus`, `verifyDeliveryOtp`, `respondToDispute`) backed by `App\Modules\Orders\Services\OrderFulfillmentService`
- `FinanceController` — `/merchant/finance` (`index` showing `MerchantFinancialLedger`, COD Debt vs Online Credit, commission rules)

### Customer Portal & Storefront (`app/Http/Controllers/Customer/` & `Store/`)
- `Customer\DashboardController` — `/customer/dashboard`
- `Customer\AddressController` — `/customer/addresses/*` (Google Maps pin dropper, reverse geocoding, plus code, default address toggle)
- `Customer\CustomerOrderController` — `/customer/orders/*` (`index`, `show`, `cancelSuborder`, `storeRefund` dispute)
- `Customer\WishlistController` — `/customer/wishlist/*` (`index`, `toggle`, `destroy`)
- `Customer\ReviewController` — `/customer/reviews/*` (`index`, `store`, `destroy` verified buyer reviews)
- `Customer\CustomerSettingsController` — `/customer/settings` (`updateProfile`, `updateSecurity`, `destroy`)
- `Store\StorefrontController` — `/`, `/store`, `/categories/*`, `/products/{slug}`, `/stores/{slug}`
- `Store\MarketController` — `/markets`, `/markets/{slug}`
- `Store\DeliveryLocationController` — `POST /delivery-location` (session-persisted location picker modal)
- `Store\CartController` — `/cart/*` (live cart with add, update, remove, clear, line item totals)
- `Store\CheckoutController` — `/checkout/*` (address selection, suborders grouping, COD order persistence, stock reservation, confirmation view)
- `Web\GoogleAuthController` — `/auth/google/*` (Google OAuth redirect, callback, and Customer vs Merchant account type selector)

### Domain Services (`app/Services/` & `app/Modules/*/Services/`)
- `App\Services\Delivery\RouteDistanceService` — Great-circle Haversine calculation (`6371.0 km` earth radius) & urban speed (`25 km/h` + `5 min` buffer)
- `App\Services\Delivery\PricingCalculatorService` — Fuel + maintenance + operating cost + time compensation + max(`configBase`, `vehicleBase`) + handling, clamped between `min_suggested_price` and `max_suggested_price` (excludes driver-to-merchant distance)
- `App\Services\Delivery\ProximityMatchingService` — Filters verified active drivers with verified active vehicles matching optional `max_weight_kg`, expands rings (`initial_radius_km` -> `radius_expansion_km` -> `max_radius_km`), ranks by proximity
- `App\Services\Store\StoreCatalogService` — Curated demo catalog + dynamic DB `CategoryAttribute` filter resolution
- `App\Modules\Orders\Services\OrderFulfillmentService` — Suborder state transitions, 6-digit hashed Delivery OTP generation/verification, immutable `MerchantFinancialLedger` entries (5% default commission), dispute response
- `App\Modules\Merchants\Services\EvaluateMerchantSellingEligibility`
- `App\Modules\Stores\Services\EvaluateStorePublicationEligibility`

---

## 4. Database Architecture Summary (20 Consolidated Migrations / 68 Tables)

All schema changes reside in `database/migrations/` (tested via `RefreshDatabase` in CI/tests):
1. **Core Laravel, Auth, OTP & RBAC (16):** `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `personal_access_tokens`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `otp_challenges`.
2. **Geography & Commercial Districts (5):** `governorates`, `cities`, `markets`, `market_categories`, `market_addition_requests`.
3. **Taxonomy & Canonical Catalog (10):** `store_types`, `store_type_categories`, `categories`, `brands`, `category_attributes`, `products`, `product_categories`, `product_variants`, `product_attribute_values`, `catalog_proposals`.
4. **Merchants & Onboarding (6):** `merchants`, `merchant_members`, `merchant_categories`, `merchant_documents`, `merchant_verification_reviews`, `onboarding_progress`.
5. **Stores (6):** `stores`, `store_locations`, `store_hours`, `store_categories`, `store_media`, `store_verification_reviews`.
6. **Listings & Inventory (6):** `listings`, `listing_media`, `listing_warranties`, `listing_status_history`, `product_match_requests`, `inventory_movements`.
7. **Orders, Fraud/OTP, Finance & Commissions (9):** `customer_addresses`, `orders`, `suborders`, `suborder_status_history`, `order_items`, `refund_requests`, `settlements`, `platform_commission_configs`, `merchant_financial_ledgers`.
8. **Open Delivery Operations (6):** `drivers`, `vehicle_types`, `driver_vehicles`, `delivery_pricing_configs`, `delivery_matching_configs`, `delivery_price_estimates`.
9. **Cart, Wishlists & Product Reviews (4):** `carts`, `cart_items`, `wishlists`, `product_reviews`.

---

## 5. Git Milestone Timeline

- `7a9b178` — Initial Laravel project scaffold, Identity auth (Web & API), RBAC roles
- `a47bb7b` — Core domain modules (Markets, Stores, Merchants Onboarding, Catalog, Listings, Moderation API + OTP)
- `a541097` — Multi-portal UI (`Storefront`, `Customer`, `Merchant`, `Admin` views & Midnight Navy / Shaabi Orange design)
- `e472689` — Merchant Product CRUD & Offer Duplication, Bilingual Color Engine, Taxonomy & Dynamic Category Attributes, Copy-on-Write Editing, Multi-Store Management, 6-Digit Delivery OTP & Financial Ledger, Sliding Animated Auth UI, Streamlined Customer Settings
- `6fba5cc` — **Commercial Districts Separation (Phase 1) + Open Delivery Operations Admin Module (Phases 2 & 3)**: Drivers, Vehicle Types, Driver Vehicles, Delivery Pricing Config + Simulator, Proximity Matching Config + Simulator (`+65 files`)
- `a6f236a` — **Untangle Domain Services, Localize Routing Helpers, & Harden Tests**: Consolidated migrations (20 files, 68 tables), dynamic database cart & checkout, Google Maps address book with Plus Codes, suborders tracking, cancellation & dispute claims, wishlists & reviews, Google OAuth integration (`+17,833 lines`)
- `193d2f5` — Localization fix & onboarding progress Arabic/English alignment

---

## 6. Verification & Commands Reference

```bash
# Run the complete PHPUnit test suite (299 tests, 292 passing, 1,718 assertions)
php artisan test --compact

# Verify route map (415 total / 411 application routes)
php artisan route:list --except-vendor

# Format modified PHP files with Laravel Pint
vendor/bin/pint --dirty --format agent
```

# Format modified PHP files with Laravel Pint
vendor/bin/pint --dirty --format agent
```
