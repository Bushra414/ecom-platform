# Merchant Web Workspace & Mobile App — Shaabyati

**Web Portal:** `/merchant/*` (EN) & `/ar/merchant/*` (AR)  
**Mobile App:** `FlutterMerchant/` (`shaabyati_merchant`)  
**REST API v1:** `/api/v1/merchant/*` (`73` endpoints active across onboarding, stores, catalog/listings, inventory, promos, orders, negotiations, finance/settlements, disputes, analytics, and team management)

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
- **Orders, 6-Digit OTP & Disputes (`/merchant/orders/*`):** Suborder list/detail, **Courier Pickup Handoff Code** card on `/merchant/orders/{order}` (driver phone, plate, status, decrypted 6-digit code, Copy button), status transitions (`OrderFulfillmentService`), **6-digit Delivery OTP** verification (`verifyDeliveryOtp`), and refund dispute responses (`respondToDispute`).
- **Bulk CSV/XLSX Product Import & Barcode Lookup (`/merchant/products/bulk/*`):** Template download, queued import validation/analysis (`AnalyzeBulkProductImportJob`), per-row match/decision review (`use_existing` / `create_new` / `skip`), confirmed execution (`ExecuteBulkProductImportJob`), error-report download, and GTIN/barcode conflict detection.
- **Spec Edit Fix:** `DuplicateListing::mapSavedAttributes()` returns English option values for `select` fields and extracts numeric values for `measurement`/`number` fields so edit forms remain populated.
- **Financial Ledger (`/merchant/finance`):** Immutable `MerchantFinancialLedger` showing `CommissionObligation` (in-store cash) vs `OrderCredit` (courier COD & online; `10.00%` global default `PlatformCommissionConfig`), plus auto-created `Settlement` batches with `MCH-XXXXXX` handout codes.

---

## 2. Merchant Mobile App (`FlutterMerchant/` — Phases 1–8 Implemented)

- **Foundation, Auth & Multi-Store Context (Phases 1–2):** Sanctum auth, bilingual AR/EN RTL/LTR shell (`Home`, `Orders`, `Products`, `Finance`, `More`), active business/store header switcher, 4-stage onboarding + KYC document upload, and Store CRUD with Google Maps location picker & cascading Governorate → City → Commercial Market selection.
- **Products, Inventory & Promos (Phase 3):** Canonical product claim, new product proposal with dynamic category attributes & image upload, listing edit/delete/toggle, audited inventory adjustments & movement history, and promotional discount campaigns (`MerchantDiscount`).
- **Orders & Fulfillment (Phase 4):** Business/store-scoped order inbox with status counts, parcel `WeightRange` confirmation on courier orders, status transitions, and store pickup OTP verification.
- **Negotiations, Chat & Real-Time Alerts (Phase 5):** Customer negotiation inbox & chat with offer/counteroffer/accept/reject, Laravel Reverb WebSocket live updates, in-app notification center, and FCM push registration.
- **Finance, Settlements & Disputes (Phase 6):** Read-only server-verified Finance tab (`Overview`, `Ledger`, `Settlements`, and `SettlementDetailScreen` displaying the **Cash Handout Code Ready** `MCH-XXXXXX` banner when a settlement is `approved`) plus Refunds & Disputes inbox/detail with merchant accept/contest responses and evidence photo upload (`max: 3`).
- **Analytics, Team, Account Settings & Support (Phase 7):** Business/store analytics (`Today`/`7D`/`30D`/`90D` KPIs, sales series, top/low-activity products, store comparison, category performance), Team & Staff management limited to `owner` and `staff` (equal operational access, 6-digit phone OTP verification required to add staff), Account & Notification Preferences (`PATCH /api/v1/me`), and bilingual Help & Support center.
- **Barcode Scanner & Bulk Import (`FlutterMerchant/`):** Camera barcode scanner sheet (`barcode_scanner_sheet.dart`) wired to `POST /api/v1/merchant/catalog/barcode-lookup` and bulk import management screen (`bulk_import_screen.dart`), plus double-back-to-exit in `merchant_shell_screen.dart`.
