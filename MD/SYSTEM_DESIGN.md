# Shopping Streets Marketplace — System Design

**Status:** Approved product decisions / proposed engineering blueprint  
**Version:** 1.0 · 2026-10-23  
**Pilot:** Abdel Aziz Street, Cairo, Egypt  
**Companion documents:** [DATABASE.md](DATABASE.md), [ARCHITECTURE.md](ARCHITECTURE.md), [API.md](API.md), [WORKFLOWS.md](WORKFLOWS.md), [SECURITY.md](SECURITY.md), [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md), [STACK.md](STACK.md), [UI.md](UI.md).

## 1. Purpose

Build a digital commerce layer for **real physical shopping districts**. Customers find markets, browse actual stores, compare offers for the same product, buy through checkout and online payment, and choose supported fulfillment. Merchants self-register, create physical storefronts, list products, manage stock and promotions, and process orders. Administrators manage markets, trust, catalogs and finances. The initial market is Abdel Aziz Street, but neither the taxonomy nor database assumes electronics-only commerce.

## 2. Locked product decisions

| Topic | Decision |
|---|---|
| Launch commercial capability | Full checkout and online payment from launch |
| Business coverage | Physical product sellers first; service booking later |
| Merchant entry | Self-register and create listings immediately; verification afterward |
| Catalog | Shared canonical products/variants with merchant-specific offers |
| Platforms | Customer website; Flutter customer app; Flutter merchant app; merchant web dashboard; admin web dashboard |
| Locale | Arabic RTL and English LTR; EGP initially |
| Backend | Laravel modular monolith, shared MySQL database |
| Commission | Configurable by policy; **5% is a proposal, not a fixed contract** |

**Payment activation gate:** merchants may create draft and eligible public listings before verification, but accepting online payments requires merchant verification and any payment-provider onboarding legally/operationally required. Distinguish `listing_visibility`, `merchant_verification_status`, and `payments_enabled`.

## 3. Product scope

- Markets/districts and real physical store locations are first-class discoverable entities.
- Product categories support electronics, appliances, clothing, footwear, home goods, furniture, beauty, hardware, auto parts, stationery, food retail, wholesale and other tangible goods. Restricted categories require policy and legal review.
- One merchant may operate multiple stores and belong to multiple categories; one user may be customer and merchant staff.
- One canonical product has variants; each merchant/store publishes its own listing with price, warranty, condition, stock, shipping/pickup and promotional rules.
- Allow provisional catalog products for unmatched merchandise; later deduplicate/merge with audit history.
- Initial delivery model: store pickup and merchant-managed delivery, subject to a configured coverage/fee policy. Marketplace logistics are deferred.
- Multi-merchant cart/order **domain is supported**, but enable combined multi-merchant payment only when gateway split/reconciliation, per-store fulfillment, and refund allocation are tested. If not ready at launch, enforce one merchant per checkout in the API and UI.

## 4. System context

```mermaid
flowchart TB
  CW[Customer Web Vue/Inertia] --> WEB[Laravel Web Controllers]
  MW[Merchant Web Vue/Inertia] --> WEB
  AW[Admin Web Vue/Inertia] --> WEB
  CA[Flutter Customer App] --> API[REST API v1]
  MA[Flutter Merchant App] --> API
  WEB --> DOMAIN[Laravel Domain Modules]
  API --> DOMAIN
  DOMAIN --> SQL[(MySQL 8.4)]
  DOMAIN --> REDIS[(Redis)]
  DOMAIN --> SEARCH[(Meilisearch)]
  DOMAIN --> OBJECT[(S3-compatible Storage)]
  DOMAIN --> EXT[Payment / Maps / FCM / Email / SMS]
```

**Strong consistency:** checkout pricing, reservations, orders, payment recording, ledger postings. **Eventual consistency:** search indexing, images, notifications, analytics. Never call an external gateway while holding database row locks.

## 5. Domain ownership

| Bounded context | Owns | Key invariants |
|---|---|---|
| Identity | users, auth, roles | Only authenticated and authorized actors can mutate resources |
| Merchants | businesses, memberships, verification | Payment capability gated separately from listing capability |
| Markets & Stores | markets, store locations, hours, delivery zones | A store belongs to an owner; geographic market is discoverability, not tenant security |
| Catalog | canonical products, variants, taxonomy, matching | Catalog identity not confused with a seller's offer |
| Listings & Inventory | seller offers, prices, stock, reservations | Available = on_hand - reserved - safety_stock; no oversell |
| Checkout & Orders | carts, checkout, order snapshots, merchant orders | Server owns price calculation and order state |
| Payments | provider intents, attempts, webhook verification, refunds | Provider callback idempotent; browser redirect is not proof |
| Finance | commission, balanced ledger, settlement, payout | Posted ledger immutable; no duplicate allocation |
| Operations | moderation, notifications, reviews, audit | Tenant isolation and traceability |

## 6. Primary entity relationships

```mermaid
erDiagram
  USERS ||--o{ MERCHANT_MEMBERS : joins
  MERCHANTS ||--o{ MERCHANT_MEMBERS : employs
  MERCHANTS ||--o{ STORES : owns
  MARKETS ||--o{ STORES : groups
  PRODUCTS ||--o{ PRODUCT_VARIANTS : has
  PRODUCT_VARIANTS ||--o{ LISTINGS : offered_as
  STORES ||--o{ LISTINGS : publishes
  LISTINGS ||--|| INVENTORY_STOCKS : tracked_by
  USERS ||--o{ ORDERS : places
  ORDERS ||--o{ MERCHANT_ORDERS : splits
  MERCHANT_ORDERS ||--o{ ORDER_ITEMS : contains
  LISTINGS ||--o{ ORDER_ITEMS : purchased_as
  ORDERS ||--o{ PAYMENT_INTENTS : paid_via
  MERCHANT_ORDERS ||--o{ SETTLEMENT_ITEMS : allocated_to
  SETTLEMENTS ||--o{ SETTLEMENT_ITEMS : includes
```

## 7. Key journeys

1. **Merchant:** register → business → store/market → catalog match or proposal → listing/stock → public visibility under moderation policy → verification → provider onboarding → payment-enabled.
2. **Customer:** discover market/store/product → compare listings → cart → address/fulfillment → server pricing → reserve stock → create pending order → provider payment → verified webhook → paid order → merchant fulfillment.
3. **Finance:** captured payment → balanced ledger allocation → commission/fee calculation → refund/dispute adjustments → settlement eligibility → provider payout → reconciliation.
4. **Return:** customer request → eligibility → merchant/platform decision → return confirmation → gateway refund → ledger reversal → settlement adjustment.

See [WORKFLOWS.md](WORKFLOWS.md) for transitions and failure handling.

## 8. Technology and deployment

Laravel 13 / PHP 8.3+ (verify deployment compatibility), MySQL 8.4 LTS, Redis, Meilisearch, S3-compatible storage, Vue 3 + TypeScript + Inertia 3 + Tailwind 4, Flutter + Riverpod + Dio + go_router, Sanctum, Spatie Permission, FCM. Payment and map providers are adapters, not hard dependencies in domain models. Deployment needs HTTPS, scheduler, queue workers, backups, health checks, audit logging, and separate payment reconciliation jobs. See [STACK.md](STACK.md) and [ARCHITECTURE.md](ARCHITECTURE.md).

## 9. Non-functional targets (initial engineering goals, not measured SLAs)

- Accessible, mobile-first Arabic/English UX; WCAG 2.2 AA target.
- P95 catalog API latency target < 500 ms under defined pilot load (excluding external payment redirects); establish baselines in load testing.
- All payment and order write endpoints idempotent; zero known oversell under concurrency tests.
- Encrypt sensitive data in transit and at rest where appropriate; private verification documents.
- Daily backups with restore drills; formalize RPO/RTO before production.
- Structured logs with correlation IDs, queue alerts, webhook failure alerts, reconciliation mismatch alerts.
- Do not store card PAN/CVV; use provider-hosted/tokenized payment collection.

## 10. Outstanding commercial dependencies

Payment-provider merchant-of-record and split/payout capability; Egyptian legal/tax and invoice obligations; refund/return rules by category; merchant verification documents; commission contract; delivery liability and shipping fee allocation; wholesale eligibility; cash-on-delivery policy. These are launch gates, not implied solved engineering details.

## 11. Implementation sequencing

Foundation → markets/merchant/store → shared catalog/listings → inventory/search → checkout/order reservation → gateway/webhooks → fulfillment → ledger/refunds/settlement → apps and operational hardening. **Checkout and payment must be end-to-end production-tested before accepting live orders.**


---

## Implementation Reality & Architecture Alignment (As of Nov 2026 · Commit `6fba5cc`)

- **Web Frontend Stack Reality:** The platform is built as a bilingual server-rendered Laravel application using **Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine / Vanilla JS** rather than Vue/Inertia.js.
- **Modular Monolith Boundaries:** Domain logic is cleanly organized under `app/Modules/` (`Identity`, `Merchants`, `Stores`, `Catalog`, `Listings`, `Moderation`, `Orders`, `Delivery`) with portal web controllers under `app/Http/Controllers/{Admin,Merchant,Customer,Store}` and domain calculation services under `app/Services/{Delivery,Store}`.
- **Delivery Model Pivot:** Static merchant-managed delivery zones (`delivery_zones`) were replaced by **two separated capabilities**:
  1. **Commercial Districts (`markets`):** Purely digital marketplace & store discovery (decoupled from delivery eligibility).
  2. **Open Delivery Operations (`App\Modules\Delivery` + `App\Services\Delivery`):** Vehicle cost profiles, dynamic EGP pricing estimation (`PricingCalculatorService`), and proximity-based driver matching (`ProximityMatchingService`). Live GPS streaming, driver wallets, and push dispatch remain deferred until a mobile driver app is built.
- **Pending Production Integrations:** Real SMS gateway adapter (replacing `LogSmsProvider`), database-backed Cart/Inventory Reservations, and Egyptian Payment Gateway adapters/webhooks (Paymob/Fawry/Vodafone Cash — `/cart` & `/checkout` are currently static UI prototypes).
