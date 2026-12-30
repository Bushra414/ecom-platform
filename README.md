# Shaabyati (شعبياتي) — Shopping Streets Marketplace Platform

**Shaabyati** is a multi-merchant digital marketplace and Open Delivery Operations backend organizing Egypt's physical shopping districts (pilot focus: **Abdel Aziz Street** and **El Bustan Mall**, Cairo) into searchable commercial storefronts with a shared canonical product catalog, merchant-specific offers, store-level fulfillment, and proximity-based delivery configuration.

---

## Current Project Status (Verified Dec 2026)

- **Codebase State:** Laravel 13 Backend + Flutter Customer App (`Flutter/`) + Flutter Merchant App (`FlutterMerchant/`) + Flutter Driver App (`FlutterDriver/`)
- **Framework Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4), MySQL 8 (prod) & SQLite `:memory:` (tests), Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS, Laravel Sanctum `^4.3`, Laravel Reverb WebSockets, Spatie Permission `^8.3`, Mcamara LaravelLocalization `^2.4`, Flutter (`flutter_riverpod`, `go_router`, `dio`, `firebase_messaging`)
- **Database Schema:** `27` migration files (`97` tables across Identity/OTP/Devices, Commercial Districts, Taxonomy/Attributes, Canonical Catalog, Barcode/GTIN & Bulk Product Imports, Multi-Store, Orders/Negotiations, Double-Entry Financial Ledger, Weekly Settlements/Payouts, and Unified Parent-Order Delivery Operations)
- **Routing Surface:** `189` REST API v1 endpoints + bilingual web/portal routes (EN default & `/ar` mirrors)
- **Latest Verified Tests:** Checkout, Unified Parent-Order, Storefront/Taxonomy, Address & Batch Listing Approval suites passing (`CartAndCheckoutTest` `5/5`, `UnifiedParentOrderWorkflowTest` `2/2`, `ShoppingModeTest` `13/13`, `AddressBookTest` `5/5`, `AdminBatchListingApprovalTest` `5/5`, `AdminProductApprovalTest` `11/11`, `CustomerGoogleAuthApiTest` `2/2`); `Flutter/`, `FlutterMerchant/` & `FlutterDriver/` `flutter analyze` `0` issues on updated files; `FlutterMerchant` `24/24` passed; `FlutterDriver` `13/13` passed

### Portal Maturity at a Glance

| Portal / Domain | Status | Summary |
|---|---|---|
| **Identity & Bilingual Auth** | **Implemented** | Sliding EN/AR auth (`/login`, `/register`, `/merchant/register`), Sanctum v1 API auth, Google OAuth, split `first_name`/`last_name` + profile fields, Spatie RBAC (`super_admin`, `admin`, `merchant`, `customer`). `OtpService` uses `LogSmsProvider` (needs real SMS gateway before production). |
| **Admin Console (`/admin`)** | **Implemented** | Live DB workflows for Work Queue overview, Unified Driver+Vehicle Verification, Merchant KYC Verification, Listing Offer Moderation & Batch Listing Approval (web + API, product preview thumbnails, bulk import batch view), Catalog Proposals, Barcode Conflicts & Canonical Merge, Centralized Taxonomy Hub, Commercial Districts & Requests, Orders, Refunds, Open Delivery Operations, Double-Entry Ledger & Discrepancies (`/admin/finance/ledger`), One-Click Merchant Cash Handout (`POST /admin/settlements/{settlement}/cash-handout`), Separate Driver Compensation Payouts (`POST /admin/drivers/{driver}/pay-compensation`), CSV exports (formula-escaped), Settings, and Audit Logs. |
| **Merchant Workspace (`/merchant`)** | **Core Implemented** | Onboarding milestone wizard, Multi-Store branch switcher, Claim Canonical vs Create+Propose product CRUD, Bulk CSV/XLSX Product Import & GTIN/Barcode lookup, Copy-on-Write product edits, Duplicate Offer (`/duplicate`), bilingual Color Engine, Dynamic Category Attributes, Order fulfillment with **Courier Pickup Handoff Code** card (`/merchant/orders/{order}`), Dispute response, and `MerchantFinancialLedger` (`10.00%` global default commission). |
| **Customer Portal & Storefront (`/`, `/customer`)** | **Implemented** | Unslopped `/shops` directory (real store image slots with monogram fallback) & `/shops/{slug}` storefront with bilingual header fallback and live store-scoped taxonomy rail (categories, brands, price range, availability, condition); header "More Categories" dropdown; unified `/checkout` delivery method selector (`delivery.max_customer_fee` default `30 EGP`, `delivery.cod_fee` default `12 EGP`, `delivery.free_shipping_threshold` default `2,000 EGP`, no Gross Delivery Cost shown to customers); compact confirmation breakdown; redesigned animated `/customer/orders/{order}` tracking page; compact Google Maps address modal with standardized phone validation and Nominatim reverse-geocode fallback; deduplicated flash/error alerts across 29 child views. |
| **Customer Mobile App (`Flutter/`)** | **Implemented** | `shaabyati_customer` bilingual AR/EN app with 5-tab `CustomerNavShell`, double-back-to-exit, Google Sign-In/Sign-Up (`google_sign_in`, `POST /api/v1/auth/google`), Markets/Stores/Categories/Search/Product Details, Cart & Checkout, Orders (with fixed price-negotiation dialog disposal), Notifications Center (`/api/v1/customer/notifications`), and FCM order alerts (`SuborderStatusUpdated`). |
| **Merchant Mobile App (`FlutterMerchant/`)** | **Phases 1–7 Implemented** | `shaabyati_merchant` bilingual AR/EN app: Auth, double-back-to-exit, Onboarding & KYC, Multi-Store + Google Maps, Canonical Catalog/Listings/Barcode Scanner/Bulk Import/Inventory/Promos, Orders & Fulfillment, Negotiations + Reverb WebSockets, Notifications + FCM, Read-only Finance/Ledger/Settlements, Refunds & Disputes, Analytics, Team (`owner` + `staff` via phone OTP), Account Settings & Support (`24/24` widget/model tests passing). |
| **Driver Mobile App (`FlutterDriver/`)** | **Phases 1–6 Implemented** | `shaabyati_driver` bilingual AR/EN app: Phone OTP auth, double-back-to-exit, Onboarding & Vehicle registration (onboarding-required dashboard handling), Online/Paused/Offline + live GPS location sync, Uber-style fixed-rate dispatch, 6-stage delivery with **selectable multi-merchant pickup stops**, **Google Maps driving directions** per stop and full multi-stop route, human-readable 422 error handling, customer OTP handover, Earnings & `HND-*` cash handoff reconciliation, Notifications & Support (`13/13` tests passing). |
| **REST API (`/api/v1`)** | **189 Endpoints Active** | Mobile home, markets, catalog search/suggestions, product details, customer cart/checkout/orders/addresses/wishlist/reviews/notifications, Google Sign-In (`/auth/google`), FCM device tokens, merchant operations (including `barcode-lookup`, `bulk-imports`, `handout_code`, and encrypted `payout-preferences`), driver operations (`36` endpoints, including receipts & holding-limit alerts), and admin moderation endpoints (including `batch-decisions`). |

For the full audited breakdown and exhaustive feature matrix, see **[docs/PRODUCT_REQUIREMENTS.md](docs/PRODUCT_REQUIREMENTS.md)** and **[docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md)**.

---

## Documentation Index (`docs/`)

All project documentation is organized into **14 canonical files** in **`docs/`**:

- **[docs/README.md](docs/README.md)** — Project overview and navigation
- **[docs/PRODUCT_REQUIREMENTS.md](docs/PRODUCT_REQUIREMENTS.md)** — Approved business requirements and decisions
- **[docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md)** — Verified current implementation only
- **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)** — Actual backend architecture and module boundaries
- **[docs/DATABASE.md](docs/DATABASE.md)** — Actual migrated database schema
- **[docs/API.md](docs/API.md)** — Actual implemented REST API contract
- **[docs/WORKFLOWS.md](docs/WORKFLOWS.md)** — Approved order, payment, delivery, and settlement state machines
- **[docs/SECURITY.md](docs/SECURITY.md)** — Security requirements and verified implementation
- **[docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md)** — Authoritative web and mobile design tokens
- **[docs/CUSTOMER_APP.md](docs/CUSTOMER_APP.md)** — Customer Flutter application
- **[docs/MERCHANT.md](docs/MERCHANT.md)** — Merchant web and future mobile capabilities
- **[docs/ADMIN.md](docs/ADMIN.md)** — Actual administration capabilities
- **[docs/DELIVERY.md](docs/DELIVERY.md)** — Driver, pricing, dispatch, and delivery operations
- **[docs/ROADMAP.md](docs/ROADMAP.md)** — Outstanding work and implementation milestones

---

## Quick Start (Local Development & Tests)

```bash
# Install PHP & JS dependencies
composer install
npm install

# Configure environment & database
cp .env.example .env
php artisan key:generate
php artisan migrate --seed

# Run full test suite (SQLite :memory:)
php artisan test --compact

# Build frontend assets
npm run build
```
