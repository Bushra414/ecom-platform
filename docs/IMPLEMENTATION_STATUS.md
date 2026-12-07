# Verified Implementation Status — Shaabyati (شعبياتي)

**Verified Date:** 2026-12-06 (Commit `d564293`)  
**Stack:** Laravel `^13.17` (PHP `^8.3` / 8.4) · Blade + Tailwind CSS `^4.0` + Vite `^8.0` · Sanctum `^4.3` · Spatie Permission `^8.3` · Mcamara LaravelLocalization `^2.4` · Flutter (`flutter_riverpod`, `go_router`, `dio`, `firebase_messaging`)  
**Database:** `22` migration files · `83` tables (`Schema::create`)  
**Routes:** `500+` registered routes across EN, `/ar`, and `/api/v1`  
**Test Suite (`php artisan test --compact`):** `449` PHPUnit tests (**448 passing**, **0 failing**, **1 skipped**, `2,681` assertions) + `10` Flutter widget test files (`37` widget tests passing, `flutter analyze` `0` issues)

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
| **REST API (`/api/v1/*`)** | **89 Endpoints Active** | Public discovery (10), Customer portal (34), Auth/Profile/Devices (11), Merchant businesses/stores/listings/negotiations (30), Admin moderation (4). |

---

## 2. Baseline Status

All pre-existing and newly added PHPUnit and Flutter tests pass cleanly after Pint formatting:
- `php artisan test --compact`: **448 passed, 0 failed, 1 skipped** (`2,681` assertions).
- `flutter analyze && flutter test`: **0 analyzer issues**, **37/37 widget tests passed**.
