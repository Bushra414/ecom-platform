# Admin Console — Complete Operational & Governance Specification

**Route prefix:** `/admin` · **Audience:** Platform Owner & Operations Team (`super_admin` role) · **Theme:** Shaabyati Midnight Navy (`#0E1B2E`) & Shaabi Orange (`#E89725`)

---

## 1. Portal Architecture & Navigation

The Admin Console unifies day-to-day marketplace operations (queues, moderation, KYC verification, dispute resolution) with high-level platform governance (commercial district expansion, taxonomy, payment gateway health, double-entry financial reconciliation, and security audits).

### Sidebar Navigation Structure
1. **Executive:** Overview (`/admin/dashboard`), Work Queue (`/admin/work-queue`)
2. **Commercial Districts:** Markets (`/admin/markets`), Stores Directory (`/admin/stores`)
3. **Merchants & Partners:** Verification Queue (`/admin/merchant-verification`), Merchant Directory (`/admin/merchants`)
4. **Catalog & Moderation:** Catalog Proposals (`/admin/catalog-proposals`), Listings Moderation (`/admin/listings`)
5. **Orders & Support:** Orders (`/admin/orders`), Support Tickets (`/admin/support`), Reviews Moderation (`/admin/reviews`)
6. **Finance & Payouts:** Payments (`/admin/payments`), Refunds (`/admin/refunds`), Settlements (`/admin/settlements`), General Ledger (`/admin/finance`)
7. **Governance & System:** Customers (`/admin/customers`), Team & Access (`/admin/team`), Platform Settings (`/admin/settings`), Integrations (`/admin/integrations`), Security Audit (`/admin/security`), System Health (`/admin/system-health`)

---

## 2. Screen Specifications

### ADM-01 — Operations & Governance Overview (`/admin/dashboard`)
- **Purpose:** Executive platform telemetry, daily action backlogs, and health indicators.
- **Contents:**
  - KPI Tiles: Gross Merchandise Volume (GMV), Authorized vs Captured Revenue, Net Platform Commission, Active Merchants, Live Stores, Total Listings.
  - Urgent Action Strip: Pending KYC verification count, Listing moderation backlog, Unresolved order exceptions, Refund requests pending review.
  - Conversion Funnel: Store discovery → Cart additions → Completed checkouts.
  - Recent Platform Events: Audit stream of privileged logins, system alerts, and provider webhook health.
- **Actions:** Date range filtering (Today, 7D, 30D, MTD, Custom), district filter (Abdel Aziz Street pilot vs All), quick link to claim urgent queue tasks.

### ADM-02 — Unified Work Queue (`/admin/work-queue`)
- **Purpose:** Centralized inbox for operational staff to claim, review, and resolve cross-functional platform tasks.
- **Contents:** Tabbed or unified task table: Merchant KYC submissions, Catalog product proposals, Listing moderation requests, Store publication blockers, Customer support tickets, Delivery exceptions, Refund claims.
- **Actions:** Filter by category, priority, age (SLA countdown); claim task, assign to operator, add internal notes, batch escalate.

### ADM-03 — Commercial Districts & Markets (`/admin/markets`)
- **Purpose:** Manage physical shopping districts, boundaries, and street hubs.
- **Contents:** Markets directory: Market name (Arabic & English), City (Cairo, Giza, Alexandria), Geofenced coordinates/polygon, Assigned categories, Active stores count, Status (Active, Draft, Paused).
- **Actions:** Create new district, edit boundary coordinates on map, pause/resume district visibility, inspect district stores.

### ADM-04 — Merchant KYC Verification Queue (`/admin/merchant-verification`)
- **Purpose:** Review business documentation before granting merchant payment acceptance capabilities.
- **Contents:** Applicant business name, Legal entity, Registration number, Submitted documents (Commercial Register, Tax Card, National ID), Submission timestamp, Review status (Pending, Changes Requested, Approved, Rejected).
- **Actions:** Quick filter by status, open merchant review dossier, preview private documents via secure pre-signed URLs.

### ADM-05 — Merchant Directory (`/admin/merchants`)
- **Purpose:** Search and inspect all registered merchant businesses.
- **Contents:** Merchant name, Legal representative, Contact (masked phone & email), Assigned market, Active stores count, Approved listings count, KYC Status, Payment Activation Status, Account State (Active, Restricted, Suspended).
- **Actions:** Search by business name/CR/phone; filter by KYC/payment state; open full merchant dossier; restrict account with mandatory reason log.

### ADM-06 — Merchant Dossier & Detail (`/admin/merchants/{id}`)
- **Purpose:** 360-degree view of a merchant business.
- **Contents:** Tabbed interface:
  1. *Profile & Legal:* Business registration, tax ID, physical headquarters, bank details.
  2. *Branches:* Physical stores, district location, map coordinates, opening hours.
  3. *Catalog & Offers:* All listed products, stock, condition, moderation status.
  4. *KYC Documents:* Document viewer, reviewer audit trail, notes history.
  5. *Orders:* Suborders fulfilled by this merchant, fulfillment SLA, cancellation rates.
  6. *Financials:* Ledger balance, total paid-out, pending settlement, commission rate.
  7. *Audit Log:* Timestamped record of status changes and administrative actions.
- **Actions:** Approve/reject KYC, request document correction, adjust commission rate, toggle account restriction, view payout statement.

### ADM-07 — Stores Directory & Publication Review (`/admin/stores`)
- **Purpose:** Audit physical branch readiness and public storefront publication.
- **Contents:** Store name, District/market, Address line, GPS pin on map, Phone, Assigned merchant, Published listing count, Verification badge, Publication state (Published, Hidden, Blocked).
- **Actions:** Review store profile, inspect address accuracy, suspend branch with notification to merchant, re-evaluate publication eligibility.

### ADM-08 — Catalog Proposals & Taxonomy Review (`/admin/catalog-proposals`)
- **Purpose:** Review new canonical product proposals submitted by merchants when no barcode/model match exists.
- **Contents:** Proposed product title (AR/EN), Brand, Model number, Category/Subcategory, Attributes, Merchant-supplied images, System-suggested potential duplicate matches.
- **Actions:** Match and link to existing canonical product/variant, approve as new canonical catalog product, reject with duplicate reason, request clearer specifications.

### ADM-09 — Listing Moderation Queue (`/admin/listings`)
- **Purpose:** Quality control of merchant offers before they go live on customer product pages.
- **Contents:** Canonical product match, Merchant offer title, Offered price (EGP), Available stock, Condition (New, Open Box, Refurbished), Warranty details, Merchant photos, Policy check flags.
- **Actions:** Batch approve, open detail review, quick reject with standard reason dropdown (misleading price, incorrect condition, watermarked photo, counterfeit risk).

### ADM-10 — Listing Moderation Detail (`/admin/listings/{id}`)
- **Purpose:** In-depth evaluation of a flagged or high-value listing offer.
- **Contents:** Split comparison: Canonical reference product (specifications, MSRP, official photo) vs Merchant Offer (seller SKU, photos, description, price, condition). Policy checklist and internal notes log.
- **Actions:** Approve listing (triggers store publication check), reject with actionable merchant feedback, request price/image correction, suspend offer.

### ADM-11 — Orders & Suborders Operations (`/admin/orders`)
- **Purpose:** Global oversight of customer orders and merchant suborders across Egypt.
- **Contents:** Order number, Customer name, Date/time, Market, Merchant suborders count, Total amount (EGP), Payment status (Pending, Authorized, Captured, Failed), Fulfillment status (Processing, Ready for Pickup, In Transit, Delivered, Cancelled), Risk score.
- **Actions:** Filter by payment/fulfillment status, district, date; inspect order; flag suspicious activity; re-trigger webhook notification.

### ADM-12 — Order Dossier & Timeline (`/admin/orders/{id}`)
- **Purpose:** Complete authoritative record of an order lifecycle.
- **Contents:** Immutable order snapshot, individual merchant suborders, customer delivery address with map pin, gateway transaction ID, payment webhook event log, fulfillment tracking milestones, customer support history.
- **Actions:** Add internal operational note, initiate contact with customer/merchant, trigger delivery re-dispatch, escalate to finance.

### ADM-13 — Refund Requests & Disputes (`/admin/refunds`)
- **Purpose:** Review and authorize payment refunds and order return payouts.
- **Contents:** Request ID, Order number, Customer claim, Return reason, Uploaded evidence photos, Maximum refundable amount, Prior refund history, Merchant dispute response.
- **Actions:** Approve full/partial refund, reject claim with policy reason, execute gateway refund via payment adapter (enforcing dual-control threshold if > 5,000 EGP).

### ADM-14 — Payments Monitoring & Gateway Webhooks (`/admin/payments`)
- **Purpose:** Real-time observability of payment gateway attempts and webhook deliveries.
- **Contents:** Transaction reference, Payment gateway (Paymob, Fawry, Vodafone Cash, Card), Amount, Gateway response code, Signed webhook delivery status, Reconciliation status.
- **Actions:** Search by gateway reference or order ID, inspect raw webhook payloads, retry failed webhook parsing, flag unmatched charges.

### ADM-15 — Merchant Settlements & Payout Batches (`/admin/settlements`)
- **Purpose:** Generate, review, and disburse weekly/bi-weekly merchant payout batches.
- **Contents:** Settlement batch number, Merchant business, Settlement cycle period, Gross sales, Platform commissions deducted, Gateway fees, Net payable to merchant, Bank IBAN/Vodafone Cash wallet, Payout status (Draft, Pending Approval, Processing, Settled, Failed).
- **Actions:** Generate settlement preview, review deductions, approve batch payout, export bank transfer file, mark settled upon gateway confirmation.

### ADM-16 — Finance & General Ledger Reconciliation (`/admin/finance`)
- **Purpose:** Double-entry ledger validation and escrow reconciliation.
- **Contents:** Accounts summary: Escrow liabilities, Merchant payables, Platform commission earned, Gateway clearing accounts, Cash-on-Delivery clearing accounts. Daily automated trial balance balance verification.
- **Actions:** Run automated reconciliation job, inspect ledger entries, post authorized adjusting entries, export financial audit reports.

### ADM-17 — Customer Directory & Account Management (`/admin/customers`)
- **Purpose:** Overview of consumer shopper profiles.
- **Contents:** Customer name, Phone (masked for privacy), Email, Account creation date, Total orders count, Lifetime value (EGP), Account state (Active, Flagged, Banned).
- **Actions:** View customer order history, review open support tickets, reset 2FA, suspend account for fraudulent checkout behavior.

### ADM-18 — Reviews & Public Feedback Moderation (`/admin/reviews`)
- **Purpose:** Maintain truth in advertising and prevent fake reviews or offensive content.
- **Contents:** Target (Product or Store), Reviewer, Rating (1 to 5 stars), Review text, Photos, Verified purchase badge, Report count, Status (Published, Flagged, Removed).
- **Actions:** Approve flagged review, remove review violating content policy, flag suspicious review rings.

### ADM-19 — Support Tickets & Dispute Resolution (`/admin/support`)
- **Purpose:** Handle customer-to-merchant escalations and technical inquiries.
- **Contents:** Ticket number, Subject, Requesting party (Customer or Merchant), Linked order/product, Priority (Low, Normal, Urgent), SLA timer, Assigned agent, Status (Open, In Progress, Waiting on Customer, Resolved).
- **Actions:** Reply, attach internal notes, link to refund action, resolve ticket, reopen upon customer reply.

### ADM-20 — Platform Settings, Integrations & Security (`/admin/settings`, `/admin/integrations`, `/admin/security`, `/admin/system-health`)
- **Purpose:** Core platform configuration, API secrets, security policies, and service health.
- **Contents:**
  - *Settings:* Currency, default commission rates, return policy windows, feature flags.
  - *Integrations:* Payment provider API keys, SMS OTP provider (VictoryLink, Twilio), Maps API, S3 private storage.
  - *Security & Audit:* Immutable operator action logs, session management, failed login rate-limiting.
  - *System Health:* Laravel queues, failed jobs table, Redis cache, Meilisearch index sync, database connection pool.
- **Actions:** Update system configuration with audit log, test integration connectivity, retry failed queue jobs, revoke operator sessions.



---

## Implementation Reality & Route Mapping (As of Nov 2026 · Commit `6fba5cc`)

> All `/admin/*` web routes are wrapped in `auth` + `EnsureAdminAccess` (returning HTTP `404` for non-admin sessions) and localized across `/` (EN) and `/ar/*` (AR), totaling **`176` registered admin routes**.

### Implemented vs Incomplete Admin Modules

| Module / Screen | Implemented Routes & Controller | Status & Notes |
|---|---|---|
| **Auth** | `GET/POST /admin/login`, `POST /admin/logout` (`AdminAuthController`) | **Implemented** |
| **Executive Dashboard** | `GET /admin/dashboard` (`DashboardController@index`) | **Implemented** (DB KPI metrics) |
| **Operations Work Queue** | `GET /admin/work-queue` (`WorkQueueController@index`) | **Implemented** (tabs: `all`, `kyc`, `listings`, `proposals`, `refunds`) |
| **Merchant KYC Verification** | `GET /admin/merchants/verification`, `/verification/{merchant}`, `POST .../decide`, private doc `preview`/`download` (`MerchantVerificationController`, `MerchantDocumentAccessController`) | **Implemented** *(Note: route uses `/admin/merchants/verification`, not `/admin/merchant-verification`)* |
| **Product Offer Moderation** | `GET /admin/products/approval`, `/approval/{listing}`, `POST .../decide` (`ProductApprovalController`), `GET /admin/products` | **Implemented** *(Note: route uses `/admin/products/approval`, not `/admin/listings`)* |
| **Catalog Proposals Queue** | `GET /admin/catalog-proposals` (`CatalogProposalController@index`) | **Index-Only UI** — lists DB proposals; `Approve as Canonical` and `Merge Duplicate` buttons in view are currently `type="button"` placeholders without backend endpoints |
| **Centralized Taxonomy Hub** | `/admin/taxonomy`, `/admin/taxonomy/store-types/*`, `/admin/taxonomy/categories/*`, `/admin/taxonomy/attributes/*` (`TaxonomyController`) | **Implemented** (full CRUD across store types, categories, and dynamic filter attributes) |
| **Commercial Districts (Phase 1)** | `/admin/markets/*` CRUD + `toggle-status`, `/admin/markets/requests/*` (`index`, `show`, `approve`, `reject`) (`MarketDistrictController`) | **Implemented** — decoupled from delivery eligibility; `CreateMarketFromRequest` converts requests |
| **Open Delivery Overview (Phases 2–3)** | `GET /admin/delivery` (`DeliveryOverviewController@index`) | **Implemented** |
| **Drivers & Vehicles (Phase 2)** | `/admin/drivers/*` CRUD + `verify`, `reject`, `suspend`, `reactivate`, `POST /admin/drivers/{driver}/vehicles`, `/admin/driver-vehicles/{vehicle}/*` (`show`, `verify`, `reject`, `suspend`) (`DriverController`, `DriverVehicleController`) | **Implemented** |
| **Vehicle Types (Phase 2)** | `/admin/vehicle-types/*` (`index`, `create`, `store`, `show`, `edit`, `update`, `toggle-active`) (`VehicleTypeController`) | **Implemented** *(note `show()` controller method exists, while Blade views exist for `index`, `create`, `edit`)* |
| **Delivery Pricing & Simulator (Phase 3)** | `/admin/delivery/pricing/*` CRUD + `set-active` + `GET /admin/delivery/pricing/preview` (`DeliveryPricingController`) | **Implemented** (`PricingCalculatorService` breakdown & clamping) |
| **Proximity Matching & Simulator (Phase 3)** | `/admin/delivery/matching/*` CRUD + `set-active` + `GET /admin/delivery/matching/preview` (`DeliveryMatchingController`) | **Implemented** (`ProximityMatchingService`; uses synthetic/override driver coordinates until mobile GPS telemetry exists) |
| **Orders, Refunds, Settlements** | `GET /admin/orders` (`AdminOrderController`), `GET /admin/refunds` (`AdminRefundController`), `GET /admin/settlements` (`AdminSettlementController`) | **Index-Only UI** — paginated DB lists & status tabs only; no detail/action workflows wired yet |
| **Platform Settings** | `GET /admin/settings` (`AdminSettingsController@index`) | **Static Display UI** — renders hardcoded values (`14 days`, `20%`, `50 EGP`) with non-submitting button |
| **Spec-Only Screens (Not Built)** | Full Merchant list (`ADM-05`), Stores list (`ADM-07`), Payments (`ADM-14`), Ledger (`ADM-16`), Customers (`ADM-17`), Reviews (`ADM-18`), Support (`ADM-19`), Driver Wallets/Payouts | **Not Implemented** |
