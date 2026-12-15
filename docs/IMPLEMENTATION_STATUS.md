# Verified Implementation Status — Shaabyati (شعبياتي)

**Verified Date:** 2026-12-15  
**Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4) · Blade + Tailwind CSS `^4.0` + Vite `^8.0` · Sanctum `^4.3` · Spatie Permission `^8.3` · Mcamara LaravelLocalization `^2.4` · Flutter (`flutter_riverpod`, `go_router`, `dio`, `firebase_messaging`)  
**Database:** `22` migration files · `83` tables (`Schema::create`)  
**Routes:** `500+` registered routes across EN, `/ar`, and `/api/v1`  
**Test Suite (`php artisan test --compact`):** `482` PHPUnit tests (**480 passing**, **1 pre-existing Admin failure** in `AdminSettingsAndDeliveryTest`, **1 skipped**, `3,019` assertions) + `FlutterMerchant/` (`24/24` widget/model tests passing, `flutter analyze` `0` issues) + `Flutter/` (`48/49` passing, `1` failure in `categories_screen_test.dart`, `flutter analyze` `0` issues)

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
| **REST API (`/api/v1/*`)** | **135 Endpoints Active** | Public discovery, Customer portal, Auth/Profile/Devices, Merchant operations (`73` endpoints across businesses, onboarding, stores, catalog/listings, inventory, promos, orders, negotiations, finance/settlements, disputes, analytics, and team), and Admin moderation. |

---

## 2. Phase 8 QA & External Configuration Matrix

- **Fully Implemented:** Laravel `/api/v1/merchant/*` (`73` endpoints), `FlutterMerchant/` Phases 1–8 (`24/24` tests), Laravel Reverb real-time negotiation & order/notification broadcasts, Sanctum role & tenant isolation (`MerchantPhase8QaTest` `3/3` passing).
- **Implemented Requiring External Configuration:**
  - `OtpService` (`LogSmsProvider` stub → configure live Egyptian SMS provider for production staff/reset OTPs).
  - `FlutterMerchant/android/app/google-services.json` (not yet present; add Android Firebase config for `shaabyati_merchant` FCM push delivery — `storage/app/firebase-service-account.json` & `FIREBASE_PROJECT_ID` are configured on Laravel).
  - Production Reverb / Queue worker supervisors (`php artisan reverb:start`, `php artisan queue:work`) and Google Maps API key restrictions.
- **Not Implemented / Deferred:** Bulk CSV/Excel catalog import, online card gateway capture, Driver Mobile App, and persisted `support_tickets` table.

---

## 3. Baseline Status

- `php artisan test --compact`: **480 passed, 1 pre-existing failure (`AdminSettingsAndDeliveryTest`), 1 skipped** (`3,019` assertions); all Merchant API suites (`MerchantPhase3ApiTest`, `MerchantPhase4OrdersApiTest`, `MerchantNegotiationBroadcastTest`, `MerchantFinanceAndDisputesApiTest`, `MerchantPhase7ApiTest`, `MerchantPhase8QaTest`) pass.
- `FlutterMerchant/`: **0 analyzer issues**, **24/24 tests passed**.
- `Flutter/`: **0 analyzer issues**, **48 passed, 1 failed (`categories_screen_test.dart`)**.
