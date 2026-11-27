# Shaabyati (شعبياتي) — Shopping Streets Marketplace Platform

**Shaabyati** is a multi-merchant digital marketplace and Open Delivery Operations backend organizing Egypt's physical shopping districts (pilot focus: **Abdel Aziz Street** and **El Bustan Mall**, Cairo) into searchable commercial storefronts with a shared canonical product catalog, merchant-specific offers, store-level fulfillment, and proximity-based delivery configuration.

---

## Current Project Status (Verified Nov 2026)

- **Codebase State:** Commit `6fba5cc` · Clean working tree
- **Framework Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4), MySQL 8 (prod) & SQLite `:memory:` (tests), Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS, Laravel Sanctum `^4.3`, Spatie Permission `^8.3`, Mcamara LaravelLocalization `^2.4`
- **Database Schema:** `35` migration files (`64` tables across Identity/OTP, Commercial Districts, Taxonomy/Attributes, Canonical Catalog, Multi-Store, Orders/Commission Ledger, and Open Delivery Operations)
- **Routing Surface:** `342` total registered routes (`337` app routes across EN default & `/ar` mirrors; `187` unique route definitions)
- **Automated Test Suite:** **220 tests passing** (`1,064` assertions across `34` test files: `2` Unit, `32` Feature)

### Portal Maturity at a Glance

| Portal / Domain | Status | Summary |
|---|---|---|
| **Identity & Bilingual Auth** | **Implemented** | Sliding EN/AR auth (`/login`, `/register`, `/merchant/register`), Sanctum v1 API auth, Spatie RBAC (`super_admin`, `admin`, `merchant`, `customer`). `OtpService` currently uses `LogSmsProvider` (needs real SMS gateway before production). |
| **Admin Console (`/admin`)** | **Mostly Implemented** | Live DB workflows for Work Queue overview, Merchant KYC Verification, Listing Offer Moderation, Centralized Taxonomy Hub (`StoreType`, `Category`, `CategoryAttribute`), Commercial Districts & Requests (`Phase 1`), and Open Delivery Operations (`Phases 2–3`: Drivers, Vehicles, Vehicle Types, Pricing & Matching Simulators). Orders, Refunds, Settlements, and Catalog Proposals are **index-only** views; Settings is static display UI. |
| **Merchant Workspace (`/merchant`)** | **Core Implemented** | Onboarding milestone wizard, Multi-Store branch switcher, Claim Canonical vs Create+Propose product CRUD, Copy-on-Write product edits, Duplicate Offer (`/duplicate`), bilingual Color Engine, Dynamic Category Attributes, Order fulfillment with **6-digit Delivery OTP**, Dispute response, and `MerchantFinancialLedger` (`5%` default commission). Promotions, Analytics, Team Invites, and Bulk Import are not yet built. |
| **Customer Portal (`/customer`)** | **Implemented (Streamlined)** | Dashboard (orders + saved addresses; `walletBalance` `250.00` is currently hardcoded), Order details, and 3-card Security/Profile/Delete Account settings. |
| **Storefront & Checkout (`/`)** | **Hybrid / Prototype** | `/markets`, `/markets/{slug}`, `/stores/{slug}`, and `/products/{slug}` read live DB models; Homepage sections (`store/sections/*`) and `/categories` grids use `StoreCatalogService` curated data; `/cart`, `/checkout`, and `/checkout/confirmation/{order}` are static UI prototypes without DB cart/payment integration yet. |
| **REST API (`/api/v1`)** | **37 Endpoints Active** | Auth, profile, catalog search/proposals, markets, merchant onboarding/stores/listings, and admin moderation endpoints. Customer cart/checkout and driver mobile APIs are not built yet. |

For the full audited breakdown and exhaustive feature matrix, see **[PROJECT_FEATURES.md](PROJECT_FEATURES.md)** and **[MD/CURRENT_IMPLEMENTATION.md](MD/CURRENT_IMPLEMENTATION.md)**.

---

## Documentation Index (`MD/` & Root)

- **[PROJECT_FEATURES.md](PROJECT_FEATURES.md)** — Master specification of all current platform features and functionalities (audited Nov 2026)
- **[MD/README.md](MD/README.md)** — Full documentation map and reading order
- **[MD/CURRENT_IMPLEMENTATION.md](MD/CURRENT_IMPLEMENTATION.md)** — Audited reality matrix, controllers, services, tables, and routes
- **[MD/ARCHITECTURE.md](MD/ARCHITECTURE.md)** & **[MD/SYSTEM_DESIGN.md](MD/SYSTEM_DESIGN.md)** — Modular domain architecture and boundaries
- **[MD/DATABASE.md](MD/DATABASE.md)** — Original data blueprint + reconciled 64-table migration schema
- **[MD/ADMIN.md](MD/ADMIN.md)**, **[MD/MERCHANT.md](MD/MERCHANT.md)**, **[MD/CUSTOMER.md](MD/CUSTOMER.md)** — Portal specs & current screen/route status
- **[MD/API.md](MD/API.md)** — REST API v1 contract & implemented endpoints
- **[MD/DESIGN_SYSTEM.md](MD/DESIGN_SYSTEM.md)** — Active Midnight Navy (`#0E1B2E`) & Shaabi Orange (`#E89725`) design system
- **[MERCHANT_GUIDE.md](MERCHANT_GUIDE.md)** — Merchant onboarding, listing workflows, and API v1 guide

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
