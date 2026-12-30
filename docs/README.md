# Shaabyati (شعبياتي) — Shopping Streets Marketplace Documentation

**Pilot Focus:** Abdel Aziz Street & El Bustan Mall, Cairo, Egypt  
**Stack:** Laravel 13 (PHP 8.4) Modular Monolith · Blade + Tailwind CSS v4 · Sanctum REST API v1 (`189` endpoints) · Flutter Customer App (`Flutter/`) · Flutter Merchant App (`FlutterMerchant/`) · Flutter Driver App (`FlutterDriver/`)  
**Database:** `27` migrations (`97` tables) · **Latest Verification:** Batch Listing Approval `5/5`, Product Approval `11/11`, Google Auth API `2/2`, Weekly Settlement/Finance PHPUnit `13/14` (`134` assertions; 1 unrelated pre-existing failure) · `Flutter/`, `FlutterMerchant/` & `FlutterDriver/` `0` analyze issues on updated files · `FlutterMerchant` `24/24` · `FlutterDriver` `13/13`

---

## Documentation Index (14 Canonical Guides)

| File | Purpose |
|---|---|
| [README.md](README.md) | Project overview and documentation navigation |
| [PRODUCT_REQUIREMENTS.md](PRODUCT_REQUIREMENTS.md) | Approved business requirements, domain rules, and product decisions |
| [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md) | Verified current implementation status, routes, and test coverage |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Actual backend modular monolith architecture, stack, and module boundaries |
| [DATABASE.md](DATABASE.md) | Actual migrated database schema (`27` migrations, `97` tables) |
| [API.md](API.md) | Actual implemented REST API v1 contract (`189` endpoints) |
| [WORKFLOWS.md](WORKFLOWS.md) | Approved order, payment, delivery, and settlement state machines |
| [SECURITY.md](SECURITY.md) | Security requirements, RBAC, tenant isolation, and verified controls |
| [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | Authoritative web and mobile design tokens, typography, and RTL standards |
| [CUSTOMER_APP.md](CUSTOMER_APP.md) | Customer Flutter mobile application (`Flutter/`) architecture, features, and status |
| [MERCHANT.md](MERCHANT.md) | Merchant web workspace, category governance, and Merchant Mobile App (`FlutterMerchant/`) |
| [ADMIN.md](ADMIN.md) | Actual administration console (`/admin`) capabilities and moderation queues |
| [DELIVERY.md](DELIVERY.md) | Independent drivers, vehicle types, pricing engine, and proximity matching |
| [ROADMAP.md](ROADMAP.md) | Outstanding work, known gaps, and implementation milestones |

---

## Quick Start

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan test --compact
npm run build
```

For the Flutter Customer, Merchant, or Driver App:
```bash
cd Flutter   # or: cd FlutterMerchant  or: cd FlutterDriver
flutter pub get
flutter test
flutter run --dart-define=API_URL=http://127.0.0.1:8000/api/v1
```
