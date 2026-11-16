# Shaabyati (شعبياتي) — Complete Implementation Status & Codebase Inventory

**Last Audited:** 2026-11-11 (Head commit `6fba5cc`)  
**Platform:** Shopping Streets Marketplace · Egypt (Pilot focus: Abdel Aziz Street & El Bustan Mall, Cairo)  
**Technology Stack:** Laravel `^13.17` (PHP `^8.3` / PHP 8.4 target), MySQL 8 (production target) & SQLite `:memory:` (test suite), Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS, Laravel Sanctum `^4.3`, Spatie Permission `^8.3`, Mcamara LaravelLocalization `^2.4`  
**Test Suite Status:** **220 tests passing** (`1,064` assertions across `34` test files: 2 Unit, 32 Feature — 0 failures, 0 errors)  
**Registered Routes:** **342 total routes** (`337` application routes excluding framework/vendor routes; `187` unique route definitions across localized `/en` default and `/ar` prefixes)

---

## 1. Honest Project Maturity Matrix

Not every route or page in the repository has the same level of backend completion. The table below separates **live database-backed workflows** from **index-only views**, **static UI prototypes**, and **unbuilt specs**.

| Area / Module | Current State | Verification & Caveats |
|---|---|---|
| **Auth, Sliding UI & Bilingual EN/AR Routing** | **Implemented & Tested** | `AuthController` (Web & API), sliding EN/AR `/login`, `/register`, `/merchant/register`, `/admin/login`. OtpService uses **`LogSmsProvider`** stub — real SMS gateway required before production launch. |
| **RBAC & Tenant Isolation** | **Implemented & Tested** | Spatie roles (`super_admin`, `admin`, `merchant`, `customer`), `EnsureAdminAccess` (404 stealth protection on `/admin`), `RedirectIfMerchantVerified`, policies & cross-merchant tenant checks. |
| **Merchant Onboarding & KYC** | **Implemented & Tested** | 4-step milestone hub (`business`, `store`, `listing`, `verification`), document uploads (private storage with authorized preview/download), `OnboardingProgressResource`. |
| **Admin Merchant & Listing Moderation** | **Implemented & Tested** | `/admin/merchants/verification/*` and `/admin/products/approval/*` with full decide workflows, transactional status updates, audit history, and notifications. |
| **Centralized Taxonomy & Attributes** | **Implemented & Tested** | `/admin/taxonomy/*` full CRUD for `StoreType`, hierarchical `Category`, and `CategoryAttribute` (8 input types + dynamic filter config). Zero-grocery cleanup migration applied. |
| **Commercial Districts (Phase 1)** | **Implemented & Tested** | `/admin/markets/*` and `/admin/markets/requests/*` full CRUD, `market_categories` pivot, activation toggles, banner uploads, request approval conversion (`CreateMarketFromRequest`). Completely decoupled from delivery eligibility. |
| **Open Delivery Ops (Phases 2 & 3)** | **Implemented & Tested** | `/admin/delivery/*`, `/admin/drivers/*`, `/admin/driver-vehicles/*`, `/admin/vehicle-types/*`. Full driver/vehicle KYC, pricing engine (`PricingCalculatorService`), Haversine distance (`RouteDistanceService`), and proximity matching (`ProximityMatchingService`) with preview simulators. Matching uses synthetic/override coordinates until mobile GPS exists. |
| **Merchant Product CRUD & Offer Engine** | **Implemented & Tested** | `/merchant/products/*`: Method A (Create + Propose), Method B (Claim Canonical), Copy-on-Write product edits, **Duplicate Offer** (`/duplicate`), bilingual Color Engine, dynamic category attributes, image uploads. |
| **Merchant Multi-Store & Inventory Read** | **Implemented & Tested** | `/merchant/stores/*` full CRUD + active branch switcher. `/merchant/inventory/*` is read-only stock listing & `InventoryMovement` audit history; stock quantities are edited via Product/Offer update or API. |
| **Merchant Orders, 6-Digit OTP & Ledger** | **Implemented & Tested** | `/merchant/orders/*` (`index`, `show`, `updateStatus`, `verifyDeliveryOtp`, `respondToDispute`) & `/merchant/finance` (`MerchantFinancialLedger` tracking COD `CommissionObligation` vs Online `OrderCredit`, `PlatformCommissionConfig` 5% default). |
| **Admin Orders, Refunds, Settlements, Proposals** | **Index-Only UI** | Controllers (`AdminOrderController`, `AdminRefundController`, `AdminSettlementController`, `CatalogProposalController`) serve paginated/tabbed DB views (`index()` only). `catalog-proposals/index.blade.php` action buttons (`Approve as Canonical`, `Merge Duplicate`) are `type="button"` placeholders with no backend action routes yet. |
| **Admin Settings** | **Static Display UI** | `AdminSettingsController@index` renders hardcoded input fields (`14 days`, `20%`, `50 EGP`) with a non-submitting `type="button"` save button. |
| **Customer Portal (`/customer/*`)** | **Implemented (Streamlined)** | `DashboardController` (real orders & `customer_addresses`, **hardcoded `walletBalance = 250.00`**), `CustomerOrderController` (`index`, `show`), `CustomerSettingsController` (3 cards: Profile, Security, Delete Account). |
| **Storefront (`/`, `/categories`, `/markets`, `/stores`, `/products`)** | **Hybrid (Live DB + Curated Demo Data)** | `/markets`, `/markets/{slug}`, `/stores/{slug}`, `/products/{slug}` query Eloquent DB models. Homepage (`store/sections/*`) and `/categories*` catalog grids rely on `StoreCatalogService` curated static arrays enriched dynamically with DB `CategoryAttribute` filter definitions. |
| **Cart, Checkout & Confirmation (`/cart`, `/checkout`)** | **Static UI Prototype** | `CheckoutController` returns hardcoded demo Blade views (`ORD-SHB-9841`, `PK-8402`). No DB cart, atomic stock reservation, payment gateway integration (Paymob/Fawry/etc.), or live delivery fee wiring in checkout yet. |
| **Mobile Apps & Live Driver Execution** | **Not Started (Out of Scope)** | No Flutter Customer/Merchant/Driver apps, live driver GPS telemetry, push dispatch, driver bidding, or driver cash/wallet settlement engine yet. |

---

## 2. Route Inventory Breakdown (342 Total / 337 Application Routes)

Every web portal runs under `mcamara/laravel-localization` supporting default English (`/`) and Arabic (`/ar/*`, named `ar.*`).

| Portal / Layer | Total Routes (EN + AR) | Prefix | Middleware / Boundary |
|---|---|---|---|
| **Admin Console** | `176` | `/admin/*` | `auth` + `EnsureAdminAccess` (returns `404` for non-admin users) |
| **Merchant Workspace** | `72` | `/merchant/*` | `auth` (+ `RedirectIfMerchantVerified` on `/merchant/onboarding/*`) |
| **Customer Portal** | `16` | `/customer/*` | `auth` |
| **Storefront & Auth Web** | `36` app (`41` w/ framework) | `/`, `/login`, `/register`, `/categories`, `/markets`, `/stores`, `/products`, `/cart`, `/checkout` | `web`, `guest` / `auth` |
| **REST API v1** | `37` | `/api/v1/*` | `api`, `auth:sanctum`, `role:admin\|super_admin` (for moderation API) |
| **Total** | **337 app (`342` w/ vendor)** | — | `187` unique non-`ar.` route endpoints |

---

## 3. Implemented Controllers & Services

### Admin Console (`app/Http/Controllers/Admin/`)
- `AdminAuthController` — `/admin/login`, `/admin/logout`
- `DashboardController` — `/admin/dashboard` (KPIs & operational counts)
- `WorkQueueController` — `/admin/work-queue` (`index` SLA tabs for KYC, Listings, Proposals, Refunds)
- `MerchantVerificationController` & `MerchantDocumentAccessController` — `/admin/merchants/verification/*` (`index`, `show`, `decide`, private `preview`/`download`)
- `ProductApprovalController` — `/admin/products/approval/*` (`index`, `show`, `decide`)
- `CatalogProposalController` — `/admin/catalog-proposals` (**`index` only** — UI buttons not wired yet)
- `TaxonomyController` — `/admin/taxonomy/*` (full CRUD for `store-types`, `categories`, `attributes`)
- `MarketDistrictController` — `/admin/markets/*` & `/admin/markets/requests/*` (full CRUD, banner upload, `toggle-status`, request `approve`/`reject` + conversion)
- `DeliveryOverviewController` — `/admin/delivery` (central operational metrics)
- `DriverController` — `/admin/drivers/*` (full CRUD + `verify`, `reject`, `suspend`, `reactivate`)
- `DriverVehicleController` — `/admin/drivers/{driver}/vehicles` (`store`) + `/admin/driver-vehicles/{vehicle}` (`show`, `verify`, `reject`, `suspend`)
- `VehicleTypeController` — `/admin/vehicle-types/*` (`index`, `create`, `store`, `show` [controller method exists; Blade view not created yet — routes list `create`/`edit`/`index` in views], `edit`, `update`, `toggle-active`)
- `DeliveryPricingController` — `/admin/delivery/pricing/*` (`index`, `create`, `store`, `edit`, `update`, `set-active`, `preview` interactive simulator)
- `DeliveryMatchingController` — `/admin/delivery/matching/*` (`index`, `create`, `store`, `edit`, `update`, `set-active`, `preview` interactive simulator)
- `AdminOrderController`, `AdminRefundController`, `AdminSettlementController` — **`index()` only**
- `AdminSettingsController` — **`index()` only** (static form UI)

### Merchant Workspace (`app/Http/Controllers/Merchant/`)
- `DashboardController` — `/merchant/dashboard` (store-scoped KPIs, suborder metrics, `MerchantFinancialLedger` totals)
- `OnboardingWebController` — `/merchant/onboarding/*` (`index`, `business`, `store`, `listing`, `verification`)
- `StoreController` — `/merchant/stores/*` (`index`, `create`, `store`, `edit`, `update`, `switch` active store in session)
- `ProductController` — `/merchant/products/*`:
  - `index`, `create`, `storeNewProduct`, `claim`, `edit`, `update`, `duplicate`
  - JSON/AJAX helpers: `catalogSearch`, `subcategories`, `categoryAttributes`
  - Implements **Copy-on-Write** canonical isolation (edits affecting product/variant specs clone into merchant-scoped canonical record when shared) and **bilingual Color Swatch Engine** (`colors` JSON + variant `color`/`hex`).
- `InventoryController` — `/merchant/inventory` (`index`) and `/merchant/inventory/{listing}/history` (`history`)
- `OrderController` — `/merchant/orders/*` (`index`, `show`, `updateStatus`, `verifyDeliveryOtp`, `respondToDispute`) backed by `App\Modules\Orders\Services\OrderFulfillmentService`
- `FinanceController` — `/merchant/finance` (`index` showing `MerchantFinancialLedger`, COD Debt vs Online Credit, commission rules)

### Customer Portal & Storefront (`app/Http/Controllers/Customer/` & `Store/`)
- `Customer\DashboardController` — `/customer/dashboard`
- `Customer\CustomerOrderController` — `/customer/orders`, `/customer/orders/{order}`
- `Customer\CustomerSettingsController` — `/customer/settings` (`updateProfile`, `updateSecurity`, `destroy`) — deliberately streamlined to 3 security/profile cards (commercial preferences/notifications/GDPR export were removed per feature refactor)
- `Store\StorefrontController` — `/`, `/store`, `/categories`, `/categories/{category}`, `/categories/{category}/{subcategory}`, `/products/{slug}`, `/stores/{slug}`
- `Store\MarketController` — `/markets`, `/markets/{slug}`
- `Store\CheckoutController` — `/cart`, `/checkout`, `/checkout/confirmation/{order}` (static prototype views)

### Domain Services (`app/Services/` & `app/Modules/*/Services/`)
- `App\Services\Delivery\RouteDistanceService` — Great-circle Haversine calculation (`6371.0 km` earth radius) & urban speed (`25 km/h` + `5 min` buffer)
- `App\Services\Delivery\PricingCalculatorService` — Fuel + maintenance + operating cost + time compensation + max(`configBase`, `vehicleBase`) + handling, clamped between `min_suggested_price` and `max_suggested_price` (excludes driver-to-merchant distance)
- `App\Services\Delivery\ProximityMatchingService` — Filters verified active drivers with verified active vehicles matching optional `max_weight_kg`, expands rings (`initial_radius_km` -> `radius_expansion_km` -> `max_radius_km`), ranks by proximity
- `App\Services\Store\StoreCatalogService` — Curated demo catalog + dynamic DB `CategoryAttribute` filter resolution
- `App\Modules\Orders\Services\OrderFulfillmentService` — Suborder state transitions, 6-digit hashed Delivery OTP generation/verification, immutable `MerchantFinancialLedger` entries (5% default commission), dispute response
- `App\Modules\Merchants\Services\EvaluateMerchantSellingEligibility`
- `App\Modules\Stores\Services\EvaluateStorePublicationEligibility`

---

## 4. Database Architecture Summary (35 Migrations / 64 Tables)

All schema changes reside in `database/migrations/` (run via `RefreshDatabase` on SQLite `:memory:` in CI/tests):
1. **Core Laravel, Auth, OTP & RBAC (16):** `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `personal_access_tokens`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `otp_challenges`.
2. **Geography & Commercial Districts (5):** `governorates`, `cities`, `markets`, `market_categories`, `market_addition_requests`.
3. **Taxonomy & Canonical Catalog (10):** `store_types`, `store_type_categories`, `categories`, `brands`, `category_attributes`, `products`, `product_categories`, `product_variants`, `product_attribute_values`, `catalog_proposals`.
4. **Merchants & Onboarding (6):** `merchants`, `merchant_members`, `merchant_categories`, `merchant_documents`, `merchant_verification_reviews`, `onboarding_progress`.
5. **Stores (6):** `stores`, `store_locations`, `store_hours`, `store_categories`, `store_media`, `store_verification_reviews`.
6. **Listings & Inventory (6):** `listings`, `listing_media`, `listing_warranties`, `listing_status_history`, `product_match_requests`, `inventory_movements`.
7. **Orders, Fraud/OTP, Finance & Commissions (9):** `customer_addresses`, `orders`, `suborders`, `suborder_status_history`, `order_items`, `refund_requests`, `settlements`, `platform_commission_configs`, `merchant_financial_ledgers`.
8. **Open Delivery Operations (6):** `drivers`, `vehicle_types`, `driver_vehicles`, `delivery_pricing_configs`, `delivery_matching_configs`, `delivery_price_estimates`.

---

## 5. Git Milestone Timeline

- `7a9b178` — Initial Laravel project scaffold, Identity auth (Web & API), RBAC roles
- `a47bb7b` — Core domain modules (Markets, Stores, Merchants Onboarding, Catalog, Listings, Moderation API + OTP)
- `a541097` — Multi-portal UI (`Storefront`, `Customer`, `Merchant`, `Admin` views & Midnight Navy / Shaabi Orange design)
- `e472689` — Merchant Product CRUD & Offer Duplication, Bilingual Color Engine, Taxonomy & Dynamic Category Attributes, Copy-on-Write Editing, Multi-Store Management, 6-Digit Delivery OTP & Financial Ledger, Sliding Animated Auth UI, Streamlined Customer Settings
- `6fba5cc` — **Commercial Districts Separation (Phase 1) + Open Delivery Operations Admin Module (Phases 2 & 3)**: Drivers, Vehicle Types, Driver Vehicles, Delivery Pricing Config + Simulator, Proximity Matching Config + Simulator (`+65 files`)

---

## 6. Verification & Commands Reference

```bash
# Run the complete PHPUnit test suite (220 tests, 1,064 assertions)
php artisan test --compact

# Verify route map (342 total / 337 application routes)
php artisan route:list --except-vendor

# Format modified PHP files with Laravel Pint
vendor/bin/pint --dirty --format agent
```
