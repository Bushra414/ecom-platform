# Implementation Plan — Shopping Streets Marketplace

**Status:** Proposed execution roadmap; effort estimates depend on team, gateway and launch scope.  
**Goal:** Production-ready pilot for Abdel Aziz Street with real online checkout and payment.

## 1. Delivery strategy

Build **vertical slices**, not disconnected dashboards: identity → merchant/store → canonical catalog/listing → discovery → checkout → verified payment → fulfillment → ledger/refund/settlement. Reuse domain actions across web and Flutter clients. Deploy staging early with seeded demo markets and test gateway.

## 2. Workstreams and dependency order

| Phase | Deliverables | Exit criteria |
|---|---|---|
| 0 — Product/legal/payment discovery | Merchant-of-record decision; gateway feasibility; verification, tax/invoice, refund, commission, delivery policies; risk register | Written provider capability matrix and signed-off launch policies |
| 1 — Foundation | Laravel 13, MySQL, Redis, CI/CD, auth, roles, API conventions, OpenAPI scaffold, localization, logs | Staging deploy, auth and tenant isolation tests passing |
| 2 — Market and merchant | Markets/cities, merchant registration, store/location/hours, activation checklist, verification document workflow | Merchant creates store; admin reviews verification |
| 3 — Catalog and listings | Categories, brands, canonical products/variants, provisional matching, merchant listings, media, warranty | Multiple merchants list offers against one product |
| 4 — Inventory and discovery | Atomic stock, price history, Meilisearch, filters, compare offers, customer web browse | Search and comparison usable; stock race tests pass |
| 5 — Checkout and payments | Cart, quotes, delivery/pickup, reservations, pending orders, provider adapter, signed webhooks | Sandbox paid order end-to-end; duplicate callbacks safe |
| 6 — Fulfillment and customer service | Merchant orders, pickup/delivery statuses, cancellation/return/refund, push/email | Full order lifecycle including partial refund tested |
| 7 — Finance | Commission rules, balanced ledger, provider reconciliation, settlements/payout adapter | Financial reconciliation and duplicate payout tests pass |
| 8 — Flutter apps | Customer app browse/cart/checkout/orders; merchant app listings/stock/orders | API contract and device E2E tests pass |
| 9 — Production hardening | Performance, Arabic RTL, accessibility, security, observability, backups, runbooks, pilot onboarding | Launch checklist signed off; gateway production enabled |

Phases can overlap when contracts are stable; gateway due diligence **must start in Phase 0** because it may change payout/checkout design.

## 3. Suggested first vertical slice

1. Seed Abdel Aziz market and categories.
2. Register merchant, create store and canonical TV product.
3. Two stores publish distinct offers for same product.
4. Customer compares price, adds an eligible listing to cart and receives server quote.
5. Reserve one unit, create pending order and initiate sandbox payment.
6. Verify webhook, mark paid, commit stock, create merchant fulfillment task.
7. Merchant accepts and completes pickup; customer sees status.
8. Post ledger allocation and reconcile sandbox payment.

This slice proves the unique marketplace proposition and the riskiest transaction boundaries.

## 4. Engineering tickets by module

### Identity and Merchants
- Registration/login, device tokens, user profile, address book.
- Merchant membership/roles and store-level policy scopes.
- Business verification upload/review; payment eligibility gate.

### Catalog and Listings
- Category hierarchy and bilingual names; brand/model normalization.
- Product variants/attributes and canonical matching proposal queue.
- Merchant listing CRUD, image optimization, condition/warranty, price history.

### Inventory and Checkout
- Inventory stock row, adjustment audit, reservation TTL and release job.
- Cart validation and quote versioning; delivery/pickup calculation.
- Idempotent checkout confirm and pending order creation.

### Payments and Finance
- Gateway adapter and signed webhook processing; status reconciliation.
- Refund/partial refund; merchant order allocation; commission precedence.
- Balanced ledger posting, settlement eligibility, payout reconciliation.

### Experiences
- Customer website and Flutter app: market → store → product → offers → checkout → order history.
- Merchant dashboard and Flutter app: activation → listings → inventory → orders → settlements.
- Admin dashboard: markets → verification → catalog moderation → payments → finance → audit.

## 5. Definition of done per ticket

- Business rule implemented in module action with policy checks.
- Database migration reversible where safe; indexes/FKs documented.
- OpenAPI schema updated and examples provided for mobile-facing changes.
- Unit and integration tests for happy path, authorization, failure and retry.
- Arabic/English and RTL/LTR verified for visible UI.
- Logs and metrics added for payment/order/queue-affecting changes.
- Feature flag and rollback plan for high-risk changes.
- No secrets, customer private data or sensitive documents leaked to client/logs.

## 6. Test gates

| Gate | Required evidence |
|---|---|
| Inventory | Parallel checkout tests prove no oversell; reservation expiry safe |
| Payments | Valid/invalid/replayed/out-of-order webhooks; timeout and late success recovery |
| Finance | Ledger balances; refund allocation; no double settlement |
| Tenancy | Customer and merchant cross-tenant IDOR tests |
| UX | Arabic RTL, English LTR, dark/light, low-bandwidth, mobile breakpoints |
| Operations | Worker restarts, queue failure recovery, backup restore, provider reconciliation |
| Launch | Real provider onboarding, merchant terms, refund/tax policy, support playbooks |

## 7. Dependencies and risk register

| Risk | Impact | Mitigation |
|---|---|---|
| Gateway cannot split/payout for marketplace | Blocks automated merchant settlement | Confirm merchant-of-record and manual/contractual settlement fallback before code |
| Merchant documents/verification unclear | Payment activation delays | Provider and local legal checklist in Phase 0 |
| Multi-merchant checkout too complex | Refund/shipping/payment failures | Domain supports it; feature-flag to one merchant per checkout |
| Canonical matching produces duplicates | Poor comparison accuracy | Provisional products, review queue, merge audit |
| Overselling under load | Customer trust and refund cost | Atomic stock reservation, idempotent expiry, concurrency tests |
| Merchant adoption friction | Insufficient catalog coverage | Immediate listing, assisted onboarding, bulk import in follow-up |
| Shared hosting lacks workers/search | Unreliable payments/jobs | Provision proper application hosting and managed infrastructure |

## 8. Launch readiness checklist

- [ ] Payment gateway and merchant settlement model contractually confirmed.
- [ ] Merchant verification and payment eligibility enforced.
- [ ] Real order paid/refunded/reconciled in controlled production test.
- [ ] No oversell and no duplicate charge/ledger/payout under retry tests.
- [ ] Merchant order lifecycle and support escalation documented.
- [ ] Arabic and English customer/merchant experiences reviewed.
- [ ] Backups, incident alerts, worker monitoring and support channels active.
- [ ] Terms, privacy, merchant agreement, return/refund/tax obligations reviewed.
- [ ] Pilot merchants trained and product catalog quality checked.

## 9. First implementation task

Create a Laravel project skeleton, establish module conventions, build migration set **identity → merchants → markets/stores → catalog → listings → inventory**, and add a seeded test case where two stores offer one canonical product. Only after this foundation passes policy and data-integrity tests should checkout/payment actions be implemented.


---

## Current Milestone Progress & Reality Check (As of Nov 2026 · Commit `6fba5cc`)

| Workstream / Phase | Status | Notes |
|---|---|---|
| **Core Architecture, Auth, RBAC & Bilingual EN/AR Routing** | **Completed & Tested** | Laravel `^13.17`, Sanctum `^4.3`, Spatie Permission `^8.3`, LaravelLocalization `^2.4`, Sliding EN/AR Auth UI. `OtpService` uses `LogSmsProvider` stub pending real SMS gateway integration. |
| **Merchant Onboarding, KYC & Store Publication Gates** | **Completed & Tested** | 4-step milestone wizard, private KYC document review, `EvaluateMerchantSellingEligibility`, `EvaluateStorePublicationEligibility`, `RedirectIfMerchantVerified`. |
| **Centralized Taxonomy & Dynamic Attribute Engine** | **Completed & Tested** | Admin Taxonomy Hub (`StoreType`, `Category`, `CategoryAttribute` with 8 input types & storefront filters), zero-grocery cleanup migration applied. |
| **Canonical Catalog, Merchant Product CRUD & Offer Duplication** | **Completed & Tested** | Dual mode (Claim Canonical vs Create+Propose), Copy-on-Write product edits, Offer Duplication (`/duplicate`), Bilingual Color Engine, Read-only Inventory & Movement log. |
| **Multi-Store Switching, Order OTP & Commission Ledger** | **Completed & Tested** | Branch switcher (`HasActiveStore`), Suborder fulfillment, 6-digit hashed Delivery OTP, Dispute response (`OrderFulfillmentService`), immutable `MerchantFinancialLedger` (`5%` default commission). |
| **Commercial Districts Separation (Delivery Phase 1)** | **Completed & Tested** | Full `/admin/markets/*` CRUD, `market_categories` pivot, merchant district requests & `CreateMarketFromRequest`, completely decoupled from delivery eligibility. |
| **Driver, Vehicle & Pricing/Matching Engines (Delivery Phases 2–3)** | **Completed & Tested** | Drivers, `DriverVehicle` verification, `VehicleType` operating-cost profiles, `RouteDistanceService` (Haversine), `PricingCalculatorService` (clamped EGP), `ProximityMatchingService` (ring expansion) + preview simulators. |
| **Customer Portal (`/customer/*`)** | **Completed (Streamlined)** | Orders (`index`, `show`), Dashboard (real orders & `customer_addresses`; `walletBalance = 250.00` hardcoded), 3-card Settings (Profile, Security, Delete Account). |
| **Storefront Homepage, Cart & Online Checkout** | **Prototype / Pending** | `/markets*`, `/stores/{slug}`, `/products/{slug}` read live DB models; Homepage & `/categories` use `StoreCatalogService` curated arrays + live attribute filters; `/cart`, `/checkout`, `/checkout/confirmation/{order}` are static prototype views without DB cart or payment gateway yet. |
| **Admin Operational Actions (Orders/Refunds/Settlements/Proposals/Settings)** | **Pending** | Controllers serve **Index-Only** DB lists (`CatalogProposalController`, `AdminOrderController`, `AdminRefundController`, `AdminSettlementController`) or static display UI (`AdminSettingsController`). |
| **Mobile Apps, Live GPS, Driver Bidding & Settlement Engine** | **Deferred / Not Started** | Explicitly postponed until dedicated Driver Mobile App phase. |
