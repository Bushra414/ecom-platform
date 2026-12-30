# Administration Console (`/admin`) — Shaabyati

**Access Boundary:** Protected by `EnsureAdminAccess` (`admin.access`). Non-admin users receive **`404` stealth responses**.  
**Auth:** Dedicated `/admin/login` (throttled `5/min`) and `/admin/logout`.

---

## 1. Implemented Admin Capabilities (`routes/admin.php`)

| Area | Controller | Implemented Capabilities |
|---|---|---|
| **Dashboard & Work Queue** | `DashboardController`, `WorkQueueController` | Operational KPIs (`/admin/dashboard`) and SLA-tabbed Work Queue (`/admin/work-queue`) for KYC, listings, proposals, and refunds. |
| **Merchant KYC Verification** | `MerchantVerificationController`, `MerchantDocumentAccessController` | Queue list, merchant detail, whole-merchant `decide`, per-stage `flagStage`, and authorized private document `preview`/`download` + store photo preview. |
| **Listing Moderation** | `ProductApprovalController` | Pending offer queue (`/admin/products/approval`) with `store_id` & `per_page` filters, product preview thumbnails + lightbox, vanilla-JS batch selection & **Batch Listing Approval** (`batchDecide`, `batchShow`, `batchImportDecide`), side-by-side detail, and `decide` (approve/reject/suspend with audit history & notification). |
| **Centralized Taxonomy Hub** | `TaxonomyController` | Full CRUD for **Store Types** (`/admin/taxonomy/store-types`), **Categories** (`/admin/taxonomy/categories`), and **Attributes** (`/admin/taxonomy/attributes`), plus **Specification Audit** (`/attributes/audit`) and **Template Cloning** (`/attributes/clone-template`). |
| **Commercial Districts** | `MarketDistrictController` | Full CRUD for `Market` districts (`/admin/markets`), `toggle-status`, banner/image upload, and **Merchant District Requests** (`/admin/markets/requests`) with `approve` (`CreateMarketFromRequest`) and `reject`. |
| **Open Delivery Operations** | `DeliveryOverviewController`, `DriverController`, `DriverVehicleController`, `VehicleTypeController`, `DeliveryPricingController`, `DeliveryMatchingController` | Full driver & vehicle KYC (`verify`, `reject`, `suspend`, `reactivate`), `VehicleType` CRUD + toggle, `DeliveryPricingConfig` CRUD + `set-active` + `preview` simulator, and `DeliveryMatchingConfig` CRUD + `set-active` + `preview` simulator. |
| **Orders Oversight** | `AdminOrderController` | Order list (`/admin/orders`), order detail (`/admin/orders/{order}`), and admin suborder cancellation (`/admin/orders/{order}/suborders/{suborder}/cancel`). |
| **Refunds & Disputes** | `AdminRefundController` | Refund queue (`/admin/refunds`) and final refund decision workflow (`/admin/refunds/{refundRequest}/decision`). |

| **Catalog Governance** | `CatalogProposalController` | Full proposal review (`index`, `show`), filters, **Approve as New Canonical**, **Match Existing**, **Reject / Request Modification**, **Barcode Conflicts** (`/admin/catalog-proposals/barcode-conflicts`), **Bulk Product Imports** (`/admin/catalog-proposals/bulk-imports`), and **Controlled Canonical Product Merge** (`/admin/catalog-proposals/merge`) with `CatalogMergeHistory`. |
| **Merchants & Stores Oversight** | `AdminMerchantController`, `AdminStoreController` | Merchant directory & profile overview (`/admin/merchants`), Store oversight (`/admin/stores`), and audited `suspend`, `reactivate`, and `disableListings` actions. |
| **Settlements & Financial Reporting** | `AdminSettlementController`, `AdminFinanceController` | Settlement preview, duplicate-prevention batch creation, `approve`, `reject`, `recordPayment`, `reconcile`, CSV exports, Platform Finance Overview (including the **Delivery Subsidy Budget Monitor** with date/tier/district/status filters & tier performance table), Merchant Statements, and Delivery Statements. |
| **Analytics & Audit Logs** | `AdminReportController`, `AdminAuditLogController` | Sales, Marketplace, Delivery, and Customer analytics with filters & CSV export; immutable append-only `AdminAuditLog` viewer (`/admin/audit-logs`). |
| **Platform Settings & Subsidies** | `AdminSettingsController` | Persistent `PlatformSetting` + `PlatformSettingHistory` (`10%` default commission, `11 EGP/km` delivery rate, `20 kg` max weight, `delivery.max_customer_fee` default `30 EGP`, `delivery.cod_fee` default `12 EGP`, `delivery.free_shipping_threshold` default `2,000 EGP`), percentage-based half-open `[min, max)` `DeliverySubsidyRule` tier CRUD + delete protection + overlap/gap validation (`DeliverySubsidyTierValidator`), read-only legacy fixed rules archive, and `11 EGP/km` Customer Simulator. |
| **Admin Roles & TOTP MFA** | `AdminUserController`, `AdminMfaController` | Granular Spatie permissions management and pure-PHP RFC 6238 TOTP MFA (`/admin/mfa/setup`, `/admin/mfa/challenge`), activated via `ADMIN_MFA_ENABLED=true`. |

---

## 2. Admin REST API v1 (`/api/v1/admin/*`)

- `GET /api/v1/admin/listings-moderation`, `POST /api/v1/admin/listings-moderation/{listing}/decisions` & `POST /api/v1/admin/listings-moderation/batch-decisions`
- `GET /api/v1/admin/merchants-verification` & `POST /api/v1/admin/merchants-verification/{merchant}/decisions`


## Finance, Ledger & Driver Payout Routes (Latest)

- `POST /admin/settlements/{settlement}/cash-handout` (`admin.settlements.cash-handout`) — One-click merchant cash handout: transitions `draft|pending|pending_approval|approved` directly to `reconciled` and posts balanced `merchant_payout_confirmed` ledger entries. Legacy `approve`, `record-payment`, and `reconcile` routes remain for backward compatibility.
- `POST /admin/drivers/{driver}/pay-compensation` (`admin.drivers.pay-compensation`) — Pays accrued driver compensation separately from COD cash handoffs (`DPC-*` reference, `DR driver_payable / CR shaabyati_cash_on_hand|shaabyati_bank`).
- `GET /admin/finance/ledger` (`admin.finance.ledger`) — Renders the Double-Entry Trial Balance, System Account Balances, Open Discrepancies, and Recent Immutable Ledger Transactions Blade view for browser requests, or returns JSON when `Accept: application/json`.
- `POST /admin/finance/discrepancies/{discrepancy}/resolve` (`admin.finance.discrepancies.resolve`) — Marks an open cash shortage/surplus discrepancy resolved with audited notes.

- **Hardening:** All settlement and finance CSV exports escape cells starting with `=`, `+`, `-`, or `@` against spreadsheet formula injection; legacy `record-payment` posts `merchant_payout_confirmed` to the double-entry ledger; `GET /admin/finance/ledger` computes the trial balance in one grouped SQL query.

## Weekly Settlement Schedule & Lifecycle Controls
- `POST /admin/settlements/generate-weekly` (`admin.settlements.generate-weekly`) — Manually runs idempotent Friday→Wednesday `Africa/Cairo` weekly batch generation.
- `POST /admin/settlements/{settlement}/hold` & `/release-hold` — Place/release settlement holds without losing claimed ledger entries.
- `POST /admin/settlements/{settlement}/fail` — Records a failed payout attempt in `settlement_payout_attempts`, increments `attempt_count`, keeps entries claimed for retry.
- `POST /admin/settlements/holidays` & `DELETE /admin/settlements/holidays/{holiday}` — Manages `payout_holidays` (exact date or recurring annual).
- `POST /admin/settlements/suspension` — Suspends/resumes all or per-method payouts (`instapay`, `bank_transfer`, `cash`).
- All three schedule controls (**Weekly Settlement Run**, **Payout Suspension**, **Payout Holidays**) are wired in `resources/views/admin/settlements/index.blade.php`.
