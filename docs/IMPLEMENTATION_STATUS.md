# Verified Implementation Status — Shaabyati (شعبياتي)

**Verified Date:** 2026-12-30  
**Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4) · Blade + Tailwind CSS `^4.0` + Vite `^8.0` · Sanctum `^4.3` · Spatie Permission `^8.3` · Mcamara LaravelLocalization `^2.4` · Flutter (`flutter_riverpod`, `go_router`, `dio`, `firebase_messaging`, `google_sign_in`, `url_launcher`)  
**Database:** `27` migration files · `97` tables (`information_schema.tables`)  
**Routes:** `189` `/api/v1` endpoints + bilingual EN / `/ar` web & portal routes  
**Latest Verified Suites:** `AdminBatchListingApprovalTest` (`5/5`), `AdminProductApprovalTest` (`11/11`), `CustomerGoogleAuthApiTest` (`2/2`), `CartAndCheckoutTest` (`5/5`), `UnifiedParentOrderWorkflowTest` (`2/2`), `ShoppingModeTest` (`13/13`), `AddressBookTest` (`5/5`); Weekly Settlement & Finance suites (`13/14`, 1 pre-existing subsidy assertion in `AdminSettingsAndDeliveryTest.php:L95`); `Flutter/`, `FlutterMerchant/` & `FlutterDriver/` `flutter analyze` `0` issues on updated files; `FlutterMerchant/` (`24/24`); `FlutterDriver/` (`13/13`)

---

## 1. Verified Maturity Matrix

| Area / Module | Verified State | Implementation & Caveats |
|---|---|---|
| **Identity, Auth & Google OAuth** | **Implemented** | Web & API `AuthController`, sliding EN/AR auth (`/login`, `/register`, `/merchant/register`, `/admin/login`), Google OAuth with Customer/Merchant selection. `users` splits `first_name` & `last_name` (+ `gender`, `birthdate`, `nationality`, virtual `name` accessor/mutator). `OtpService` uses **`LogSmsProvider`** stub (real SMS gateway needed for production). |
| **RBAC & Tenant Isolation** | **Implemented** | Spatie roles (`super_admin`, `admin`, `merchant`, `customer`), `EnsureAdminAccess` (`404` stealth on `/admin`), `RedirectIfMerchantVerified`, policies (`ListingPolicy`, `MerchantPolicy`, `StorePolicy`). |
| **Customer Web Portal (`/customer/*`)** | **Implemented** | Dashboard, Google Maps Address Book (`/customer/addresses/*` with Plus Codes), Orders/Tracking/Cancellation/Refunds (`/customer/orders/*`), Wishlist (`/customer/wishlist/*`), Verified Reviews (`/customer/reviews/*`), Conversations & Negotiations (`/customer/negotiations/*`), Settings (`/customer/settings`, wired to `DeleteCustomerAccount`). |
| **Storefront, Cart & Checkout (`/`)** | **Implemented** | `/`, `/markets`, `/markets/{slug}`, `/stores`, `/stores/{slug}`, `/categories/*` (strict category scoping), `/products/{slug}` (live specs, related items, store negotiation), `/search` autocomplete & filters, `/delivery-location`, live DB `/cart/*` & `/checkout/*` (`11 EGP/km` + subsidy + `20 kg` courier weight block, COD & In-Store Pickup only). Online card gateway capture is not yet integrated. |
| **Customer Mobile App (`Flutter/`)** | **Implemented** | `shaabyati_customer` bilingual AR/EN app with `CustomerNavShell`, `RegisterScreen` (`first_name`/`last_name` + notification prefs), localized addresses, `SearchScreen` (`suggestions` + filter/sort), `ProductDetailScreen` (grouped specs, variant switching, related products, negotiate CTA), `CheckoutScreen` (`11 EGP/km` + weight limit), `OrdersScreen`/`OrderDetailScreen` (`can_review` review dialog + store chat), `WishlistScreen`, and `NegotiationsScreen`/`NegotiationThreadScreen` (drag/attach orders & listings + agreed deal checkout). |
| **Negotiations (`Negotiations` module)** | **Implemented** | `negotiations`, `negotiation_offers`, `negotiation_messages`, `NegotiationService`, 48h offers/counter-offers, drag/attach customer orders & store items, `CustomerNegotiationController` & `MerchantNegotiationController` APIs, `NegotiationActivityNotification`, and server-locked price conversion into `CartItem` / `OrderItem`. |
| **FCM & In-App Notifications** | **Implemented** | `user_devices` table, `DeviceController`, `CustomerNotificationController`, `FcmChannel`, `FcmService`, bilingual `CustomerOrderPlaced`, `SuborderStatusUpdated`, `RefundStatusUpdated`, and `NegotiationActivityNotification` respecting user notification channel preferences. |
| **Merchant Workspace (`/merchant/*`)** | **Implemented** | 4-stage Onboarding & KYC, Multi-Store switcher, Product CRUD, Read-only Inventory & `InventoryMovement` audit, Orders + required `WeightRange` parcel bracket on `courier_delivery` confirmation + **6-digit Delivery OTP** + Disputes, `MerchantFinancialLedger` (`5%` default commission), and merchant negotiation APIs. |
| **Admin Console (`/admin/*`)** | **Implemented** | Real DB Dashboard telemetry & Work Queue, Merchant KYC & private docs, Product Approval, Catalog Proposals & Canonical Merge, Merchants & Stores oversight, Centralized Taxonomy Hub, Commercial Districts, Orders (plaintext OTP masked) & Refunds, Open Delivery Ops + `11 EGP/km` Simulator + Driver Cash Reconciliation, Settlements lifecycle & CSV, Finance Overview & Statements, Analytics Reports, Persistent Settings (`10%` default commission, Subsidy Rules), Immutable Audit Logs, and `ADMIN_MFA_ENABLED` TOTP MFA. |
| **Merchant Mobile App (`FlutterMerchant/`)** | **Phases 1–8 Implemented** | `shaabyati_merchant` bilingual AR/EN app with 5-tab shell (`Home`, `Orders`, `Products`, `Finance`, `More`), Sanctum auth, 4-stage onboarding & KYC, Store CRUD + Google Maps picker, Canonical claim/create product + dynamic specs, audited Inventory & Promos, Orders & fulfillment (`WeightRange` + pickup OTP), Negotiations + Reverb WebSockets, FCM + in-app notifications, read-only Finance/Ledger/Settlements, Refunds & Disputes, Analytics & Reports, Team & Staff (`owner` + `staff` via phone OTP), Account/Notification Settings, Help & Support, and Phase 8 security/E2E QA (`24/24` Flutter tests passing, `flutter analyze` `0` issues, `app-debug.apk` built). |
| **Driver Mobile App (`FlutterDriver/`)** | **Phases 1–6 Implemented** | `shaabyati_driver` bilingual AR/EN app with 5-tab Captain shell (`Home`, `Active`, `Trips`, `Wallet`, `Account`), Phone + OTP login, 3-step onboarding (Personal/License, KYC Docs, Vehicle), Online/Paused/Offline + `geolocator` GPS, Uber-style fixed-rate dispatch & `409` race protection, 6-stage delivery lifecycle + customer 6-digit OTP handover, Google Maps launch, offline active-delivery read cache, Earnings & `HND-*` cash handoff reconciliation, Notifications, and Help & Support (`13/13` Flutter tests passing, `flutter analyze` `0` issues, `app-debug.apk` built). |
| **REST API (`/api/v1/*`)** | **189 Endpoints Active** | Public discovery, Customer portal, Auth/Profile/Google Sign-In/Devices, Merchant operations (including `barcode-lookup` & `bulk-imports`), Driver operations (`36` endpoints), and Admin moderation (including `batch-decisions`). |

---

## 2. Phase 8 QA & External Configuration Matrix

- **Fully Implemented:** Laravel `/api/v1/merchant/*` (`73` endpoints), `FlutterMerchant/` Phases 1–8 (`24/24` tests), Laravel Reverb real-time negotiation & order/notification broadcasts, Sanctum role & tenant isolation (`MerchantPhase8QaTest` `3/3` passing).
- **Implemented Requiring External Configuration:**
  - `OtpService` (`LogSmsProvider` stub → configure live Egyptian SMS provider for production staff/reset OTPs).
  - `FlutterMerchant/android/app/google-services.json` and `FlutterDriver/android/app/google-services.json` (not yet present; add Android Firebase configs for merchant/driver FCM push delivery — `storage/app/firebase-service-account.json` & `FIREBASE_PROJECT_ID` are configured on Laravel).
  - Production Reverb / Queue worker supervisors (`php artisan reverb:start`, `php artisan queue:work`) and Google Maps API key restrictions.
- **Not Implemented / Deferred:** Bulk CSV/Excel catalog import, online card gateway capture, Driver Mobile App, and persisted `support_tickets` table.

---

## 3. Baseline Status

- `php artisan test --compact`: **480 passed, 1 pre-existing failure (`AdminSettingsAndDeliveryTest`), 1 skipped** (`3,019` assertions); all Merchant API suites (`MerchantPhase3ApiTest`, `MerchantPhase4OrdersApiTest`, `MerchantNegotiationBroadcastTest`, `MerchantFinanceAndDisputesApiTest`, `MerchantPhase7ApiTest`, `MerchantPhase8QaTest`) pass.
- `FlutterMerchant/`: **0 analyzer issues**, **24/24 tests passed**.
- `Flutter/`: **0 analyzer issues**, **48 passed, 1 failed (`categories_screen_test.dart`)**.


## Latest Update — Financial Ledger, Auto Merchant Settlement & Separate Driver Pay (Phases 1–6)

- **Double-Entry Ledger & COD Handoffs (Phases 1–2):** `Money` (integer piasters), `LedgerAccount`, `LedgerTransaction`, `LedgerEntry`, `LedgerService` (immutable, balanced, reversible), `DriverHandoffAllocation`, `FinancialDiscrepancy`, and `DriverReconciliationService::confirmCashHandoff()` (`exact|partial|shortage|surplus` with `RCP-*` receipts). Global commission config updated to `10.00%`.
- **Auto Merchant Settlement & One-Click Cash Handout:** Settling a driver COD handoff automatically creates an `approved` merchant `Settlement` with an `MCH-XXXXXX` handout code (`payout_reference`); Admin completes it in one click via `POST /admin/settlements/{settlement}/cash-handout`.
- **Separate Driver Compensation Payouts (Phase 3):** `DriverReconciliationService::payDriverCompensation()` & `POST /admin/drivers/{driver}/pay-compensation` pay accrued driver earnings separately from COD cash (`DR driver_payable / CR shaabyati_cash_on_hand|shaabyati_bank`).
- **Admin Ledger & Discrepancy Dashboard (Phase 4):** `GET /admin/finance/ledger` serves the Blade trial balance & discrepancy resolution UI for browsers (and JSON when `Accept: application/json`).
- **Mobile Visibility (Phases 5–6):**
  - `FlutterMerchant`: Parses `handout_code` and displays **Cash Handout Code Ready** banner on `approved` settlements.
  - `FlutterDriver`: Displays `exceeds_holding_limit` warning, `open_discrepancies_count` banner, and **View Receipt** dialog (`GET /api/v1/driver/reconciliation/{id}/receipt`).
- **Verified:**
  - Laravel: `vendor/bin/pint --dirty --format agent` passed; `php artisan test --compact tests/Feature/Finance/LedgerAndHandoffTest.php tests/Feature/Admin/AdminSettlementAndFinanceTest.php` — **8/8 passed (69 assertions)**.
  - `FlutterMerchant`: `flutter analyze --no-pub` (`No issues found!`), `flutter test --no-pub -j 1` — **24/24 passed**.
  - `FlutterDriver`: `flutter analyze --no-pub` (`No issues found!`), `flutter test --no-pub -j 1` — **13/13 passed**.

### Finance, Orders & Delivery Audit Fixes (Verified)

- Fixed `recordAdjustment()` crash (removed stray undefined `$settledSuborderIds`).
- Separated `handoff_status` (COD cash handoff) from `reconciliation_status` (driver compensation payout) across `DriverReconciliationService` and `DriverFinanceController`.
- Hardened `LedgerService::post()` (rejects negative amounts before filtering zeros; transactional idempotency with `UniqueConstraintViolationException` fallback) and replaced `trialBalance()` N+1 queries with a single grouped `SUM()`.
- Added `handoff_type` vs. actual cash validation in `confirmCashHandoff()`, surplus clearing ledger entry (`cash_surplus_resolved`) in `resolveDiscrepancy()`, and `merchant_payout_confirmed` ledger posting in legacy `recordManualPayment()`.
- Extracted piaster-safe `SettlementService::summarizeEntries()`, switched `DeliveryTransaction::outstandingPiasters()` to `Money::toPiasters()`, and added CSV formula-injection escaping (`escapeCsvCell()`) in `AdminSettlementController` and `AdminFinanceController`.
- Verified: Pint passed; PHPUnit (`LedgerAndHandoffTest`, `AdminSettlementAndFinanceTest`, `DriverPhase3To6ApiTest`, `DriverManagementTest`, `MerchantDriverHandoffTest`) — **23/23 passed (184 assertions)**.

## Unified Parent-Order Fulfillment, Delivery Pricing & Storefront UX Polish (Dec 21–24, 2026)

- **Unified Parent-Order Fulfillment (`2026_12_21_000001_add_unified_parent_order_delivery_tables.php`, `26` migrations / `93` tables):**
  - Added parent `orders.delivery_otp_*`, `delivery_assignments.order_id`, and `delivery_assignment_stops`.
  - `Order::recalculateStatusFromSuborders()` keeps parent status in `processing` until every active suborder reaches `ready_for_pickup`, then dispatches a single multi-stop `DeliveryAssignment` via `DriverDispatchService::dispatchParentOrder()`.
  - `DriverDeliveryController` enforces per-stop `confirmCollection()`, gates `start()` on `allStopsCollected()`, verifies the single parent OTP at handover, and creates one `DeliveryTransaction` (`pickup_count = N`).
- **Checkout Pricing Fixes & Admin-Configurable Rules (`CheckoutService`, `PlatformSettingsService`, `AdminSettingsController`):**
  - Fixed `CheckoutService::placeOrder()` to read `$orderShipping` from `$quote['shipping_fee']` instead of summing zeroed per-store courier shipping fees.
  - Stopped multiplying the flat-rate fallback by `$courierCount`.
  - Added admin-configurable settings under **Admin → Settings → B. Customer Delivery Pricing**:
    - `delivery.max_customer_fee` (default `30.00` EGP, `0` = no cap)
    - `delivery.cod_fee` (default `12.00` EGP, applied on `cash_on_delivery`, persisted in `delivery_pricing_snapshot_json.cod_fee`)
    - `delivery.free_shipping_threshold` (default `2000.00` EGP, `0` = disabled; waives `shipping_fee` when `subtotal > threshold`, keeps COD fee separate)
  - Removed `Gross Delivery Cost` and all user-facing `"Unified Delivery"` / `"Included in delivery"` copy from customer checkout & confirmation views.
  - Unified checkout Step 2 into one `Delivery Method` choice (`Courier Doorstep Delivery` / `Free Store Counter Pickup`) synced via hidden `fulfillments[store_id]` inputs.
- **Customer Portal, Confirmation & Storefront Redesign (`/unslop`):**
  - **Order Confirmation (`store/checkout/confirmation.blade.php`):** Compacted into one card with one OTP notice, single-price item rows, and a full `Subtotal` / `Delivery fee` / `COD fee` / `Discount` / `Total` breakdown.
  - **Order Detail (`customer/orders/show.blade.php`):** Redesigned with hero status card, 6-step solid/dashed progress bar, dynamic store-readiness message, collapsible store accordions, crisp `select-all` order ID pill, smooth CSS/Web Animations API transitions, and `COD fee` row.
  - **Address Book (`customer/addresses/index.blade.php` + `public/js/google-maps-manager.js`):** Compacted Step 2 modal (auto-filled `Governorate` & `City / Area` hidden unless unmatched/toggled), fixed duplicate `const dot` `SyntaxError`, added Nominatim reverse-geocode fallback when Google Geocoder fails, and prevented raw coordinates from filling `Full Address`.
  - **Shops Directory (`/shops`) & Storefront (`/shops/{slug}`):** Unslopped both views with real store image slots (`storefront_photo_key` → `interior_photo_key` → `media` → `logo_key` with monogram fallback) and live store-scoped taxonomy filters (`category`, `brand`, `condition`, `in_stock`, `min_price`, `max_price`) in `StorefrontController::storeShow()`. Fixed MariaDB reserved-keyword `listings.condition` qualification.
  - **Duplicate Flash Cleanup:** Removed duplicate `session('success')` / `session('error')` / `$errors->any()` blocks from **29 child views** whose layouts already render them.
- **Note on Seeded Store Media:** All `27` seeded local stores currently have `NULL` for `logo_key`/`storefront_photo_key`/`interior_photo_key` and `0` rows in `store_media`, so `/shops` renders the monogram fallback until photos are uploaded/seeded.

## Weekly Thursday Merchant Settlements (`Africa/Cairo`) & Dead-Code Cleanup (Dec 20, 2026)

- **Schema (`2026_12_20_000001_add_weekly_settlement_and_payout_tables.php`, `25` migrations / `91` tables):** Added `period_key` (unique with `merchant_id`), `payout_method`, `payout_destination_snapshot`, `scheduled_for`, `failure_reason`, `attempt_count`, `held_reason`/`held_by`/`held_at` on `settlements`; encrypted payout preferences on `merchants`; and created `settlement_payout_attempts` and `payout_holidays`. Rollback & re-migrate verified.
- **Lifecycle & Scheduler:** Disabled per-handoff auto-settlement in `DriverReconciliationService::confirmCashHandoff()`; gated courier COD eligibility on `delivery_transactions.handoff_status = 'settled'`; excluded `disputed` suborders; added `SettlementScheduleService`, `settlements:generate-weekly` (scheduled Thursdays `08:00 Africa/Cairo`), `SettlementLifecycleNotification`, `hold`/`releaseHold`/`markFailed`, and encrypted `GET/PATCH /api/v1/merchant/businesses/{merchant}/payout-preferences`.
- **Dead-Code & Bloat Cleanup:** Removed `Flutter/shaabyati/` (101 starter files), 3 unused Dart files (`welcome_home_screen.dart`, `home_search_bar.dart`, `driver_location_service.dart`), `docs.zip`, `docs (2).zip`, `otp_17062025_en.yaml`, `postman-auth-collection.json`, `scratch/`, `storage/inertia-devtools/`, `reconcileDriver()`, `createReadyHandoutForSettledSuborders()`, and `inspire`. Truncated `storage/logs/laravel.log`. Wired weekly run, holiday, and suspension forms into `admin/settlements/index.blade.php`. Replaced hardcoded `5.00%` badge in `merchant/finance/index.blade.php` with active `marketplace.commission_rate`.
- **Verified:**
  - `vendor/bin/pint --dirty --format agent` — **passed**.
  - `Flutter/` & `FlutterDriver/` `flutter analyze --no-pub` — **No issues found!**.
  - PHPUnit (`WeeklySettlementLifecycleTest`, `LedgerAndHandoffTest`, `AdminSettlementAndFinanceTest`, `AdminSettingsAndDeliveryTest`) — **13/14 passed (134 assertions)**; 1 unrelated pre-existing failure in `AdminSettingsAndDeliveryTest::test_customer_delivery_pricing_calculates_11_egp_per_km_weight_limit_and_subsidies` (`L95`: `0.0 !== 20.0` subsidy).

## Latest Update — Seed Consolidation, Batch Approval, Bulk Import, Google Auth & Driver Multi-Pickup (Dec 27–30, 2026)

- **Database Seeder Consolidation & Cleanup:** Removed obsolete demo seeders (`CategoryCoverageMarketplaceSeeder`, `FullCategorySimulationSeeder`, `DriverSeeder`, `NamedMarketplaceStoresSeeder`, `CategorySpecificationTemplateSeeder`), added `FullTaxonomySeeder` (`77` categories, `16` category attributes, `13` store types, `76` store-type-category pivots, `33` brands, `12` markets), consolidated `MinimalTestingDatasetSeeder`, and added `php artisan testing:rebuild-dataset [--dry-run] [--force]`. Deleted 72 orphaned storage files while preserving 25 category system assets.
- **Batch Listing Approval (Admin Web & API):** Added `store_id`/`per_page` filters, vanilla-JS batch selection toolbar, product preview thumbnails + lightbox, `batchDecide`, `batchShow`, and `batchImportDecide` in `ProductApprovalController` (`routes/admin.php`), plus `POST /api/v1/admin/listings-moderation/batch-decisions` (`ListingModerationController@batchDecide`). Verified with `AdminBatchListingApprovalTest` (`5/5`) and `AdminProductApprovalTest` (`11/11`).
- **Barcode/GTIN & Bulk Product Import (`2026_12_27_000001_add_barcode_and_bulk_import_tables.php`):** Added `GtinValidator`, `BarcodeLookupService`, `ProductFingerprintService`, `ProductNormalizer`, `RelevantProductsMatcher`, `AnalyzeBulkProductImportJob`, `ExecuteBulkProductImportJob`, `MerchantBulkImportController` (web + API), Admin bulk-import & barcode-conflict views, and `FlutterMerchant` barcode scanner & bulk import screens.
- **Google Sign-In/Sign-Up (`Flutter/` + API):** Added `POST /api/v1/auth/google` supporting both `id_token` and `access_token` (`AuthController@google`) and integrated `google_sign_in: ^6.2.2` into `LoginScreen` and `RegisterScreen`. Verified with `CustomerGoogleAuthApiTest` (`2/2`).
- **Merchant Web Courier Pickup Code UI:** `Merchant/OrderController@show` now loads `DeliveryAssignmentStop` / `DeliveryAssignment` and renders a bilingual **Courier Pickup Handoff Code** card (`resources/views/merchant/orders/show.blade.php`) with driver phone, plate, status, 6-digit code, and Copy button.
- **Driver App (`FlutterDriver/`):** Fixed `GET /api/v1/driver/dashboard` returning HTTP `200` with `onboarding_required: true` when no `drivers` row exists; synced GPS location when going online; updated `DriverDispatchService::dispatchParentOrder()` to handle `'out_for_delivery'` suborders; fixed `PickupStop.fromJson()` to match backend `stop_id`/`stop_sequence`/`store_name`/`items_count`/`status` keys (fixing the `422` error); added selectable multi-merchant pickup stops, per-stop **Google Maps** driving directions (`url_launcher`), full multi-stop route waypoints, and human-readable `DioException` error extraction in both the Active tab (`features/dispatch/screens/active_delivery_screen.dart`) and detail screen (`features/active_delivery/screens/active_delivery_screen.dart`).
- **Storefront & Mobile UX Fixes:** Added double-back-to-exit across all 3 Flutter apps (`Flutter/`, `FlutterMerchant/`, `FlutterDriver/`); fixed `TextEditingController` disposed-during-animation crash in `Flutter/lib/features/orders/screens/order_detail_screen.dart` (**Negotiate Price / Ask Store** dialog); standardized address phone formatting (`StoreAddressRequest`, web modal, Flutter map picker); added dynamic "More Categories" dropdown to `store/layout/header.blade.php`; improved EN/AR store header localization in `store/stores/show.blade.php`; and fixed `DuplicateListing::mapSavedAttributes()` so product spec edit fields populate properly (e.g., `realme 12 Pro 5G`).
