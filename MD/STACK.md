# Egypt Markets — Technology Stack

**Status:** Proposed baseline (v1.0)  
**Last updated:** 2026-10-22  
**Scope:** Egyptian commercial-district marketplace; initial pilot: Abdel Aziz Street, Cairo.  
**Clients:** Customer Flutter app, Merchant Flutter app, public customer website, merchant web dashboard, administrative web dashboard.

> **Decision principle:** One Laravel backend owns business rules and transactional data. Web and mobile clients consume the same business capabilities. Avoid microservices until there is measurable need.

## 1. Technology decisions

| Layer | Technology | Purpose / notes |
|---|---|---|
| Backend | PHP 8.3+; Laravel 13 | Modular monolith, domain logic, jobs, payments, APIs and web controllers. Verify deployment/PHP extension compatibility before provisioning. |
| Customer mobile | Flutter + Dart (stable channels) | Dedicated Android and iOS customer app. |
| Merchant mobile | Flutter + Dart (stable channels) | Dedicated Android and iOS merchant app. |
| Mobile architecture | Feature-first MVVM-like presentation/data separation | Screens/widgets, Riverpod providers/view models, repositories, services; optional use cases for complex workflows. |
| Mobile state | Riverpod | Async state, dependency injection and testability. |
| Mobile navigation | go_router | Deep links, auth guards and nested routes. |
| Mobile HTTP | Dio | Interceptors, retries under strict idempotency rules, request cancellation. |
| Mobile models | Freezed + json_serializable | Immutable typed models and OpenAPI-aligned serialization. |
| Mobile local state | flutter_secure_storage for credentials; Drift/SQLite or equivalent for selected offline cache | Local product drafts, non-authoritative caches; sensitive tokens must not be placed in ordinary preferences. |
| Web | Laravel Blade Templates | Public web catalog, merchant dashboard and admin dashboard in same Laravel repository. |
| Styling | Public CSS + Vanilla JS (RTL-aware) | Accessible, responsive and RTL-aware UI with Cairo and Plus Jakarta Sans typography. |
| Database | MySQL 8.4 LTS (InnoDB) | System of record, transactional consistency and foreign keys. |
| Queue/cache | Redis + Laravel queues | Image processing, notifications, indexing, rate limiting, ephemeral caches. |
| Search | Meilisearch + Laravel Scout | Market/store/product search and faceting. MySQL remains authoritative. |
| API | JSON REST over HTTPS, `/api/v1`, OpenAPI 3.1 | Contract shared by the two Flutter apps. Publish schema and changelog. |
| Web auth | Laravel session / CSRF protection | Cookie-based web authentication. |
| Mobile auth | Laravel Sanctum personal access tokens | Separate revocable device tokens, authorization via policies and store membership. |
| Authorization | Spatie Laravel Permission + Laravel Policies | Platform roles plus explicit per-store membership and abilities. |
| Object storage | S3-compatible private/public buckets | Product media, verification documents, resized thumbnails; signed URLs for private files. |
| Notifications | Firebase Cloud Messaging + Laravel Notifications | Push to apps; database/email fallbacks; APNs configuration for iOS. |
| Email/SMS | Swappable provider adapters | Account verification, transaction messages, optional OTP. |
| Payments | Abstract gateway adapter; evaluate Paymob and Fawry marketplace capabilities | Do not hardwire gateway to order domain; validate split settlements and merchant onboarding first. |
| Maps/geocoding | Leaflet on web; Flutter map SDK; licensed map/tile provider | Shop coordinates and directions. Do not assume public OSM tile infrastructure is suitable for production load. |
| Backend tests | Pest / PHPUnit | Units, API contracts, integration and financial edge cases. |
| Web tests | Pest / PHPUnit | Blade view assertions and web journeys. |
| Mobile tests | flutter_test + integration_test | Widget, integration and device tests. |
| CI/CD | GitHub Actions or equivalent | Lint, tests, static analysis, migrations checks, staging releases. |
| Infrastructure | Docker Compose for local dev; Nginx + PHP-FPM + supervised queue workers in production | Start with 1 deployable backend; add services as needed. |
| Monitoring | Sentry (or equivalent), structured logs, metrics/alerts | Errors, payment discrepancies, slow queues and API performance. |

**Reference documentation:**
- Laravel 13 docs: https://laravel.com/docs/13.x
- Laravel Blade: https://laravel.com/docs/13.x/blade
- Flutter recommended app architecture: https://docs.flutter.dev/app-architecture/guide
- Laravel Sanctum: https://laravel.com/docs/13.x/sanctum
- OpenAPI: https://spec.openapis.org/oas/latest.html

## 2. App targets and ownership

| Client | Core responsibilities | Server interaction |
|---|---|---|
| Customer Flutter app | Markets, browsing, stores, search, cart, checkout, orders, saved items, push | REST API v1 |
| Merchant Flutter app | Store onboarding, listing creation, photos, inventory, incoming orders, promotions, settlements | REST API v1 |
| Customer website | Public discovery, category/market/store/product pages, checkout | Blade + optional REST when appropriate |
| Merchant web dashboard | More powerful batch editing, orders, employees, finance and settings | Blade |
| Admin web dashboard | Markets, taxonomy, moderation, store verification, disputes, finance oversight | Blade |

**Design convention:** Each Flutter app has its own app ID, release pipeline, navigation and audience-specific features. Shared Dart packages contain API clients, common types, localization foundations and design tokens; do not merge both apps into one role-switching binary.

## 3. API conventions

- Base path: `/api/v1` for stable, versioned endpoints.
- Use ISO 8601 UTC timestamps in API payloads; display in the chosen locale/time zone.
- Use EGP amounts represented as integer **piasters** in API/financial domain; include currency code (`EGP`). Never use binary floats for money.
- Pagination: Laravel resource pagination; consistent `data`, `links` and `meta` shapes.
- Error shape: consistent machine-readable code, message, details/field errors and correlation/request ID.
- Requests changing financial or order state require idempotency keys where applicable.
- Rate-limit login, password/OTP, search abuse, listing uploads, checkout and payment endpoints.
- Server authoritative for stock, pricing, discounts, merchant ownership, commission, payment and order state.
- All APIs must define policy and tenant-ownership boundaries; `store_id` from request body is never sufficient proof of access.
- Publish an OpenAPI schema; generate or validate mobile DTOs against it. Maintain backward compatibility for deployed app versions.

## 4. Localization and accessibility

- Arabic (`ar-EG`) and English (`en`) supported on all clients from day one.
- RTL and LTR layout, numerals, currency, addresses, validation messages and notifications tested separately.
- Store Arabic/English translations for editorial content where relevant; do not show both locales simultaneously.
- Merchants may enter listings in one language; no automatic assumption of accurate translations.
- Meet reasonable WCAG accessibility targets on web; accessible labels and touch targets on Flutter.

## 5. Payments and commercial model

- Configurable commission rules, initial policy **5%** on eligible completed sale value (exact basis and discounts subject to business decision).
- Record order-line gross/discount, commission basis/rate/amount and merchant share at transaction time.
- Model platform fee, provider fees, taxes, delivery fees and merchant settlement as separate components.
- Payment provider must support the intended legal flow: onboarding/KYC, collections, split settlements or payouts, refunds and reconciliation.
- Cash/pickup transactions cannot safely generate an automatically collectible percentage merely by appearing in the app. Support only under explicitly defined verification and billing procedures.
- Do not launch custody of third-party funds without qualified Egyptian legal/payment-provider advice.

## 6. Environments and engineering standards

- Environments: local, staging and production; segregated keys and payment credentials.
- `APP_DEBUG=false` in production; secrets in environment/secret manager only.
- Continuous formatting/static analysis: Pint + PHPStan/Larastan for PHP, `dart analyze` and formatter for Flutter.
- Signed webhooks, TLS, audit trails for security-critical changes, backups with tested restore procedures.
- Push tokens belong to devices, API tokens are revocable, merchant permissions are store-scoped.
- Background queues handle non-transactional work; critical payment/order writes occur in DB transactions.

## 7. Explicitly deferred / not first release

- Microservices, Kafka, Kubernetes, separate databases per merchant, AI shopping assistant, native POS, proprietary delivery fleet, wholesale B2B procurement, sophisticated recommendation engine.
- Multiple payment gateway integrations in parallel unless a business dependency requires them.
- Full offline order taking or offline payment acceptance.

## 8. Verification gates before implementation

1. Confirm Laravel/PHP/driver versions supported on developer machines, CI and hosting.
2. Confirm Flutter SDK/channel and package versions; pin lockfiles, not approximate ranges for release builds.
3. Confirm marketplace payment-provider underwriting, KYC, splitting/payout APIs and fee schedule.
4. Decide whether first release permits checkout with multiple merchants in one cart, or splits orders by merchant at checkout.
5. Finalize delivery vs pickup arrangements and tax invoicing responsibilities.
6. Create `contracts/openapi.yaml`, `docs/ARCHITECTURE.md`, schema diagrams and test fixtures before implementing parallel clients.


---

## Implemented Stack Reality (Verified from `composer.json` & `package.json` · Nov 2026)

| Component | Blueprint Reference | Actually Installed & Verified |
|---|---|---|
| **Backend Framework** | Laravel 12 | **`laravel/framework: ^13.17`** |
| **PHP Version** | PHP 8.3/8.4 | **`php: ^8.3`** (Laravel Boost rules target PHP 8.4) |
| **Frontend Rendering** | Blade / Alpine or Vue/Inertia | **Server-rendered Blade + Tailwind CSS `^4.0` (`@tailwindcss/vite`) + Vite `^8.0` + Alpine/Vanilla JS** |
| **API Auth & RBAC** | Sanctum + Spatie Permission | **`laravel/sanctum: ^4.3`**, **`spatie/laravel-permission: ^8.3`** |
| **Localization** | `mcamara/laravel-localization` | **`mcamara/laravel-localization: ^2.4`** (EN default + `/ar` mirrors) |
| **Test Database & Runner** | MySQL / PHPUnit | **`phpunit.xml` runs `RefreshDatabase` on SQLite `:memory:`** (`220` tests, `1,064` assertions) |
| **Delivery Operations** | Third-party/manual deferred | **Admin Open Delivery Ops built (`Phases 1–3`):** Drivers, Vehicles, Vehicle Types, Haversine `RouteDistanceService`, `PricingCalculatorService`, `ProximityMatchingService`. Mobile driver app & live GPS/wallet settlement remain deferred. |
| **SMS / OTP Provider** | SMS OTP Gateway | `OtpService` implemented with **`LogSmsProvider`** stub (needs live SMS provider in production). |
