# Merchant Web Workspace & Future Mobile Capabilities — Shaabyati

**Web Portal:** `/merchant/*` (EN) & `/ar/merchant/*` (AR)  
**REST API v1:** `/api/v1/merchant/*` (`24` endpoints active for onboarding, stores, catalog proposals, and listings)

---

## 1. Implemented Web Workspace (`/merchant`)

- **Dashboard (`/merchant/dashboard`):** Store-scoped KPIs, pending/active suborder counts, and `MerchantFinancialLedger` summary.
- **4-Stage Onboarding & KYC (`/merchant/onboarding/*`):** Guided milestone hub (`business`, `store`, `listing`, `verification`) with private KYC document uploads (`merchant_documents`) and stage-level admin feedback handling.
- **Multi-Store Branch Switcher (`/merchant/stores/*`):** Full CRUD for physical branches, GPS coordinates (`store_locations`), operating hours (`store_hours`), store media, and session-scoped active store switching (`HasActiveStore`).
- **Category & Store-Type Governance:**
  - Each `Store` is bound to a `StoreType`, which presets permitted `Category` options (`store_type_categories`).
  - Selected categories dynamically drive `CategoryAttribute` specification fields (inherited from parent categories via `allCustomAttributes()`).
- **Product & Offer Workflows (`/merchant/products/*`):**
  - **Method A (Create + Propose):** Create a new canonical product + variant + listing with `DetectBrandFromTitle` and dynamic category specs.
  - **Method B (Claim Canonical):** Search existing canonical products/variants and attach a competing store offer.
  - **Copy-on-Write Isolation:** Editing a shared canonical product forks merchant-isolated data (`DuplicateProductForMerchant`) without affecting other merchants.
  - **Duplicate Offer (`/duplicate`):** Clone an existing offer (`DuplicateListing`) for another variant/condition.
  - **Bilingual Color Engine & Discounts:** `ColorEngineService` swatch normalization + `MerchantDiscount` promotional pricing.
- **Inventory Audit (`/merchant/inventory/*`):** Read-only stock overview and `InventoryMovement` history (stock quantities are updated through product/offer edits or order reservations).
- **Orders, 6-Digit OTP & Disputes (`/merchant/orders/*`):** Suborder list/detail, status transitions (`OrderFulfillmentService`), **6-digit Delivery OTP** verification (`verifyDeliveryOtp`), and refund dispute responses (`respondToDispute`).
- **Financial Ledger (`/merchant/finance`):** Immutable `MerchantFinancialLedger` showing COD `CommissionObligation` vs Online `OrderCredit` (`5%` default `PlatformCommissionConfig`).

---

## 2. Future Merchant Mobile App Readiness

- The `/api/v1/merchant/*` layer already supports business management, onboarding progress, selling eligibility, verification document upload, store CRUD/location/hours, catalog proposals, and listing CRUD/publish.
- **Remaining for a dedicated Merchant Mobile App:** Merchant-side suborder fulfillment API endpoints (`/api/v1/merchant/orders/*`, OTP verification), merchant FCM push alerts on new suborders, and a dedicated Flutter Merchant app.
