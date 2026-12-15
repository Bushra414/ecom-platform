# Shaabyati (شعبياتي) — Shopping Streets Marketplace Platform

**Shaabyati** is a multi-merchant digital marketplace and Open Delivery Operations backend organizing Egypt's physical shopping districts (pilot focus: **Abdel Aziz Street** and **El Bustan Mall**, Cairo) into searchable commercial storefronts with a shared canonical product catalog, merchant-specific offers, store-level fulfillment, and proximity-based delivery configuration.

---

## Current Project Status (Verified Dec 2026)

- **Codebase State:** Laravel 13 Backend + Flutter Customer App (`Flutter/`) + Flutter Merchant App (`FlutterMerchant/`)
- **Framework Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4), MySQL 8 (prod) & SQLite `:memory:` (tests), Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS, Laravel Sanctum `^4.3`, Laravel Reverb WebSockets, Spatie Permission `^8.3`, Mcamara LaravelLocalization `^2.4`, Flutter (`flutter_riverpod`, `go_router`, `dio`, `firebase_messaging`)
- **Database Schema:** `18` consolidated migration files (`73` tables across Identity/OTP/Devices, Commercial Districts, Taxonomy/Attributes, Canonical Catalog, Multi-Store, Orders/Commission Ledger, Cart/Wishlist/Reviews, and Open Delivery Operations)
- **Routing Surface:** `486` total registered routes (`418` web/portal routes across EN default & `/ar` mirrors + `68` REST API v1 endpoints)
- **Automated Test Suite:** `425` PHPUnit tests (`420` passing, `4` failing, `1` skipped across `68` test files) + `6` Flutter widget test files (`16` widget tests)

### Portal Maturity at a Glance

| Portal / Domain | Status | Summary |
|---|---|---|
| **Identity & Bilingual Auth** | **Implemented** | Sliding EN/AR auth (`/login`, `/register`, `/merchant/register`), Sanctum v1 API auth, Google OAuth, split `first_name`/`last_name` + profile fields, Spatie RBAC (`super_admin`, `admin`, `merchant`, `customer`). `OtpService` uses `LogSmsProvider` (needs real SMS gateway before production). |
| **Admin Console (`/admin`)** | **Implemented** | Live DB workflows for Work Queue overview, Merchant KYC Verification, Listing Offer Moderation, Centralized Taxonomy Hub (`StoreType`, `Category`, `CategoryAttribute`, audit & template clone), Commercial Districts & Requests (`Phase 1`), Orders (`show`, `cancelSuborder`), Refunds (`decide`), and Open Delivery Operations (`Phases 2–3`). Settlements and Catalog Proposals are **index-only** views; Settings is static display UI. |
| **Merchant Workspace (`/merchant`)** | **Core Implemented** | Onboarding milestone wizard, Multi-Store branch switcher, Claim Canonical vs Create+Propose product CRUD, Copy-on-Write product edits, Duplicate Offer (`/duplicate`), bilingual Color Engine, Dynamic Category Attributes, Order fulfillment with **6-digit Delivery OTP**, Dispute response, and `MerchantFinancialLedger` (`5%` default commission). |
| **Customer Portal & Storefront (`/`, `/customer`)** | **Implemented** | Live DB `/markets`, `/markets/{slug}`, `/stores/{slug}`, `/products/{slug}`, `/categories/*`, `/search` autocomplete, live `/cart` & `/checkout`, Google Maps addresses, Order tracking & disputes, Wishlist, Reviews, and streamlined Security/Profile settings. |
| **Customer Mobile App (`Flutter/`)** | **Implemented** | `shaabyati_customer` bilingual AR/EN app with 5-tab `CustomerNavShell`, Markets/Stores/Categories/Search/Product Details, Cart & Checkout, Orders, Notifications Center (`/api/v1/customer/notifications`), and FCM order alerts (`SuborderStatusUpdated`). |
| **Merchant Mobile App (`FlutterMerchant/`)** | **Phases 1–7 Implemented** | `shaabyati_merchant` bilingual AR/EN app: Auth, Onboarding & KYC, Multi-Store + Google Maps, Canonical Catalog/Listings/Inventory/Promos, Orders & Fulfillment, Negotiations + Reverb WebSockets, Notifications + FCM, Read-only Finance/Ledger/Settlements, Refunds & Disputes, Analytics, Team (`owner` + `staff` via phone OTP), Account Settings & Support (`24/24` widget/model tests passing). |
| **REST API (`/api/v1`)** | **135 Endpoints Active** | Mobile home, markets, catalog search/suggestions, product details, customer cart/checkout/orders/addresses/wishlist/reviews/notifications, FCM device tokens, merchant operations (`73` endpoints), and admin moderation endpoints. |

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
