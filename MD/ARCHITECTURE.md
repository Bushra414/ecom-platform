# Architecture — Shopping Streets Marketplace

**Status:** Approved design direction, implementation contracts proposed.  
**See:** [SYSTEM_DESIGN.md](SYSTEM_DESIGN.md), [STACK.md](STACK.md), [DATABASE.md](DATABASE.md).

## 1. Architectural style

A **Laravel modular monolith** provides one deployment, one MySQL transactional boundary, clear modules and independently scalable queue/search infrastructure. Do not use microservices at launch. Web (Blade) and mobile (Flutter/REST) invoke the same application actions; neither client owns money, authorization or stock rules.

```mermaid
flowchart LR
  WEB[Customer/Merchant/Admin Web] --> WC[Web Controllers]
  MOBILE[Two Flutter Apps] --> API[API v1 Controllers]
  WC --> APP[Application Actions]
  API --> APP
  APP --> DOMAIN[Domain Models + Policies]
  DOMAIN --> MYSQL[(MySQL)]
  APP --> OUTBOX[Transactional Outbox]
  OUTBOX --> WORKERS[Redis Queue Workers]
  WORKERS --> SEARCH[Meilisearch]
  WORKERS --> PUSH[FCM/Email/SMS]
  APP --> PAY[Payment Gateway Adapter]
  APP --> MEDIA[S3 Object Storage]
```

## 2. Module ownership

| Module | Owned concepts | Public application contracts |
|---|---|---|
| Identity | users, auth, sessions | `AuthenticateUser`, `ResolveActor` |
| Merchants | business, membership, verification, payment eligibility | `RegisterMerchant`, `VerifyMerchant`, `AssertMerchantCapability` |
| Markets | market, geography, boundaries | `FindMarkets`, `ResolveMarket` |
| Stores | storefront, hours, location, delivery zones | `CreateStore`, `UpdateStore`, `ResolveFulfillment` |
| Catalog | categories, products, variants, matching | `SearchCanonicalCatalog`, `ProposeProduct`, `MergeProducts` |
| Listings | offers, warranties, merchant media | `PublishListing`, `UpdateOffer`, `GetComparableOffers` |
| Inventory | stock, movements, reservations | `ReserveStock`, `CommitReservation`, `ReleaseReservation` |
| Search | read models, filters, facets | `SearchProducts`, `SearchStores` |
| Promotions | campaign eligibility, discounts | `PricePromotion`, `ValidateCoupon` |
| Cart | customer cart | `UpdateCart`, `ValidateCart` |
| Checkout | pricing, checkout sessions, order creation | `QuoteCheckout`, `ConfirmCheckout` |
| Orders | parent and merchant orders, lifecycle | `TransitionMerchantOrder`, `RequestCancellation` |
| Fulfillment | delivery/pickup, tracking | `CreateShipment`, `MarkReadyForPickup` |
| Payments | gateway adapter, intents, callbacks, refunds | `StartPayment`, `ApplyVerifiedPaymentEvent`, `RequestRefund` |
| Finance | ledger, commission, settlement | `PostLedgerTransaction`, `CalculateMerchantAllocation`, `BuildSettlement` |
| Reviews | verified ratings | `SubmitReview`, `ModerateReview` |
| Moderation | cases and decisions | `OpenCase`, `ApplyModerationAction` |
| Notifications | templates, device tokens | `DispatchTransactionalNotification` |
| Analytics | metrics and projections | `BuildDailyMetrics` |

## 3. Module directory convention

```text
app/
  Modules/
    Checkout/
      Actions/ConfirmCheckout.php
      Actions/QuoteCheckout.php
      Data/CheckoutQuoteData.php
      Enums/CheckoutStatus.php
      Events/CheckoutConfirmed.php
      Exceptions/CheckoutConflict.php
      Models/CheckoutSession.php
      Services/CheckoutService.php
      Tests/
    Payments/
      Contracts/PaymentGateway.php
      Adapters/ProviderNameGateway.php
      Actions/ApplyVerifiedPaymentEvent.php
      Jobs/ProcessPaymentWebhook.php
      Models/PaymentIntent.php
    ...
  Shared/{Money,Contracts,Exceptions,Support}/
routes/{api,web,merchant,admin}.php
resources/views/{customer,merchant,admin,shared}/
```

Avoid service/repository wrappers that add no business value. Use Eloquent for local module persistence, explicit query objects for complex reads, application actions for orchestration, and interfaces at external/provider boundaries.

## 4. Dependency rules

1. Controllers depend on application actions and request/response resources, not cross-module database internals.
2. Domain logic does not depend on HTTP, Flutter, provider SDKs or queue drivers.
3. Modules communicate synchronously when a user transaction requires a definitive result; use events/outbox for async side effects.
4. Inventory reservation and order creation share a MySQL transaction. Never await payment gateway response while holding locks.
5. Payment events are verified and normalized by Payments; only Finance posts accounting entries.
6. Analytics and search indexes are projections, never authoritative for stock, price or payment state.
7. Merchant scoping is enforced in policies **and** application actions, including jobs.

## 5. Transactions and outbox

- Within DB transaction: validate eligibility → lock/check inventory → reserve stock → persist checkout/order state → insert `outbox_events` → commit.
- After commit: queue publisher forwards events; workers perform idempotent notifications, search updates and external calls.
- Payment intent creation may be initiated after DB commit. Record provider correlation and handle uncertain network responses with idempotency key and provider status lookup.
- A verified payment callback is persisted with unique provider event ID before any state transition. Processing uses row locks and idempotent transition guards.

## 6. Checkout saga (single DB + external gateway)

This is an **orchestrated state machine**, not a distributed DB transaction: reserve stock → pending order → create provider intent → customer pays → verify provider event → commit inventory and mark paid; on expiration/failure, release reservations; on late success, reconcile and either fulfill safely or refund. The gateway must support idempotent creation/lookup. Pending payment and order expiry windows must be coordinated with provider behavior.

## 7. API/web separation

- REST `/api/v1` for Flutter, OpenAPI 3.1 as contract source.
- Blade views for customer/merchant/admin web, with Laravel session/CSRF.
- Same actions and policies, separate presenters (`JsonResource` vs Blade view data).
- Do not return internal DB IDs, private object keys, verification documents, or gateway secrets to public clients.
- Public search endpoints rate-limited and cached where appropriate; checkout always revalidates against MySQL.

## 8. Multi-tenancy and access control

Tenant boundary is **merchant**, with optional store-level restrictions. Merchant membership can be scoped to multiple stores; platform admin access is separate. A request resolving `/merchant/listings/{id}` must prove membership and access to `listing.store.merchant_id`, not merely trust a submitted `merchant_id`. Use Laravel policies and permission gates, audit financial changes, and test IDOR across tenants.

## 9. Integration adapters

- `PaymentGateway`: initiate/lookup payment, verify webhook, refund; optional split payout capability separately.
- `MapProvider`: geocoding/place lookup; lat/lng remain portable domain values.
- `NotificationChannel`: push/email/SMS; failures retry without changing payment state.
- `ObjectStorage`: private document vs public optimized media paths.
- `SearchIndexer`: incremental index/upsert/delete and full rebuild.

## 10. Runtime and deployment

```text
HTTPS reverse proxy / CDN
  -> Laravel app nodes (web + API)
  -> MySQL 8.4 primary + backups
  -> Redis (cache, locks, queues)
  -> Meilisearch (rebuildable)
  -> Object storage
Workers: payments | orders | search | notifications | media | analytics
Scheduler: reservation expiry | reconciliation | settlement | metrics
Monitoring: structured logs, traces, queue lag, webhook failures, payment mismatch alerts
```

Define a single deployment migration protocol, zero-downtime compatible schema changes, queue worker restarts, and rollback plan. Prefer managed hosting with reliable workers/scheduler; do not assume basic cPanel shared hosting supports this topology.

## 11. Testing strategy

- Unit: pricing, commission precedence, transition guards, category matching.
- Integration: MySQL transaction/locking, ledger balance, provider adapter, outbox.
- Contract: OpenAPI validation and generated Flutter clients/models.
- Security: merchant cross-tenant access and authorization matrix.
- E2E: checkout success/failure/pending/duplicate callbacks, partial refund, late payment, settlement.
- Performance: pilot load test with search + checkout concurrency and real-world Arabic queries.

## 12. Architecture decision records to create

`ADR-001` modular monolith; `ADR-002` shared canonical catalog + provisional products; `ADR-003` shared-schema tenant isolation; `ADR-004` payment provider and merchant-of-record model; `ADR-005` one-merchant vs multi-merchant checkout activation; `ADR-006` inventory reservation TTL; `ADR-007` commission/tax/fee allocation; `ADR-008` returns/settlement holdback.


---

## Implemented Module Reality (As of Nov 2026 · Commit `6fba5cc`)

The active codebase implements **8 domain modules** under `app/Modules/` alongside portal web controllers (`app/Http/Controllers/{Admin,Merchant,Customer,Store}`), domain services (`app/Services/{Delivery,Store}`), and middleware (`EnsureAdminAccess`, `RedirectIfMerchantVerified`, `SetAppLocale`):

- `App\Modules\Identity` — Web/API auth, Sanctum tokens, E.164 OTP verification (`OtpService` + `LogSmsProvider` stub)
- `App\Modules\Merchants` — Merchant profiles, multi-member roles, KYC onboarding milestones & eligibility gates
- `App\Modules\Stores` — Store branches, locations, hours, categories, verification reviews, StoreTypes, Commercial Districts (`Market`, `MarketAdditionRequest`)
- `App\Modules\Catalog` — Hierarchical `Category`, `Brand`, `CategoryAttribute`, `Product`, `ProductVariant`, `CatalogProposal`
- `App\Modules\Listings` — Store `Listing` offers, `ListingMedia`, warranties, status history, `InventoryMovement`
- `App\Modules\Moderation` — Transactional admin KYC & listing approval/rejection actions and events
- `App\Modules\Orders` — `CustomerAddress`, `Order`, `Suborder`, `OrderItem`, `RefundRequest`, `Settlement`, `PlatformCommissionConfig`, `MerchantFinancialLedger`, `OrderFulfillmentService` (6-digit Delivery OTP & ledger entries)
- `App\Modules\Delivery` — Open Delivery Operations (`Driver`, `VehicleType`, `DriverVehicle`, `DeliveryPricingConfig`, `DeliveryMatchingConfig`, `DeliveryPriceEstimate`) paired with `App\Services\Delivery\{RouteDistanceService,PricingCalculatorService,ProximityMatchingService}`
