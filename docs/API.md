# REST API v1 Contract — Shaabyati

**Base Path:** `/api/v1` · **Total Endpoints:** `189` active routes in `routes/api.php`  
**Auth:** Laravel Sanctum Bearer tokens (`personal_access_tokens`) · **Locale:** `Accept-Language: en|ar` · **Currency:** `EGP`

---

## 1. Public Discovery (10 Endpoints)

| Method | Route | Controller | Description |
|---|---|---|---|
| `GET` | `/home` | `MobileHomeController@index` | Banners, commercial districts, categories, featured products, brands |
| `GET` | `/markets` | `MarketController@index` | Commercial districts directory with store counts |
| `GET` | `/markets/{market}` | `MarketController@show` | Market Hub details, participating stores, categories |
| `GET` | `/categories` | `CatalogController@categories` | Category list (`?tree=1` for hierarchical tree) |
| `GET` | `/brands` | `CatalogController@brands` | Active brands directory |
| `GET` | `/catalog/search` | `CatalogController@search` | Search & filter (`q`, `category_id`, `brand_id`, paginated) |
| `GET` | `/catalog/suggestions` | `CatalogController@suggestions` | Instant autocomplete suggestions |
| `GET` | `/products/{slug}` | `MobileProductDetailController@show` | Product detail, gallery, multi-store offers (`is_buy_box`), review summary |
| `GET` | `/products/{product}/reviews` | `ProductReviewController@publicIndex` | Public paginated product reviews |
| `GET` | `/stores/{slug}/public` | `StoreController@publicProfile` | Public storefront profile, district, active listings |

---

## 2. Authentication, Profile & FCM Devices (11 Endpoints)

- **Throttled Auth (`throttle:10,1`):**
  - `POST /auth/register` (`AuthController@register`)
  - `POST /auth/login` (`AuthController@login`)
  - `POST /auth/google` (`AuthController@google` — accepts Google `id_token` or `access_token` for Customer sign-up/sign-in)
  - `POST /auth/forgot-password` (`PasswordResetController@forgot` — 6-digit OTP via email/phone; anti-enumeration `200 OK`)
  - `POST /auth/verify-reset-code` (`PasswordResetController@verifyCode` — verifies 6-digit OTP & issues 15-min `reset_token`)
  - `POST /auth/reset-password` (`PasswordResetController@reset` — resets `password_hash` & revokes Sanctum tokens)
- **Authenticated (`auth:sanctum`, `throttle:60,1`):**
  - `POST /auth/logout` (`AuthController@logout`)
  - `GET /me` (`ProfileController@show`)
  - `PATCH /me` (`ProfileController@update` — updates `first_name`, `last_name`, `email`, `phone`, `gender`, `birthdate`, `nationality`, `locale`, password)
  - `DELETE /me` (`ProfileController@destroy` — deletes customer account, cancels/deletes active orders, restores stock, revokes tokens/devices, and notifies responsible merchants/drivers)
  - `POST /devices` (`DeviceController@store` — registers/updates FCM token in `user_devices`)
  - `DELETE /devices/{device}` (`DeviceController@destroy` — revokes FCM token)

---

## 3. Customer Portal (`/api/v1/customer`, 34 Endpoints)

Protected by `['auth:sanctum', 'role:customer|super_admin', 'throttle:60,1']`:

- **Addresses (`AddressController`):** `GET /addresses`, `POST /addresses`, `PATCH /addresses/{address}`, `PATCH /addresses/{address}/default`, `DELETE /addresses/{address}`
- **Cart (`CartController`):** `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{cartItem}`, `DELETE /cart/items/{cartItem}`, `DELETE /cart`
- **Checkout (`CheckoutController`):** `POST /checkout/quote` (authoritative `11 EGP/km` + subsidy + `<= 20 kg` weight quote), `POST /checkout` (atomic `Order` + `Suborder` creation + negotiated price lock)
- **Orders & Refunds (`OrderController`, `RefundRequestController`):** `GET /orders`, `GET /orders/{order}` (includes handover-gated `delivery_otp` & per-item `can_review`), `POST /orders/{order}/suborders/{suborder}/cancel`, `POST /orders/{order}/suborders/{suborder}/refunds`
- **Wishlist (`WishlistController`):** `GET /wishlist`, `POST /wishlist/toggle`
- **Reviews (`ProductReviewController`):** `GET /reviews`, `POST /reviews`, `PATCH /reviews/{review}`, `DELETE /reviews/{review}`
- **Notifications (`CustomerNotificationController`):** `GET /notifications`, `PATCH /notifications/{notification}/read`, `POST /notifications/read-all`
- **Conversations & Negotiations (`CustomerNegotiationController`):** `GET /negotiations`, `POST /negotiations`, `GET /negotiations/{negotiation}`, `GET /negotiations/{negotiation}/attachables`, `POST /negotiations/{negotiation}/messages` (supports attaching customer orders/suborders or store listings), `POST /negotiations/{negotiation}/offers`, `POST /negotiations/{negotiation}/accept`, `POST /negotiations/{negotiation}/reject`, `POST /negotiations/{negotiation}/cancel`, `POST /negotiations/{negotiation}/add-to-cart`

---

## 4. Merchant Operations (`/api/v1/merchant`, 73 Endpoints)

Protected by `auth:sanctum`:
- **Businesses (`MerchantBusinessController`):** `GET /businesses`, `POST /businesses`, `GET /businesses/{merchant}`, `PATCH /businesses/{merchant}`
- **Onboarding & Verification (`MerchantOnboardingController`, `MerchantVerificationController`):**
  - `GET /businesses/{merchant}/onboarding-progress`, `GET /businesses/{merchant}/selling-eligibility`
  - `GET /businesses/{merchant}/verification`, `POST /businesses/{merchant}/verification-documents`
- **Stores (`StoreController`):** `GET /store-types`, `GET/POST /businesses/{merchant}/stores`, `GET/PATCH /stores/{store}`, `POST /stores/{store}/location`, `POST /stores/{store}/hours`, `GET /stores/{store}/publication-eligibility`
- **Market Requests & Catalog Proposals (`MarketController`, `CatalogController`):** `POST /market-requests`, `GET /businesses/{merchant}/catalog/proposals`, `POST /businesses/{merchant}/catalog/proposals`
- **Listings & Catalog Claim (`ListingController`, `CatalogController`):** `GET/POST /stores/{store}/listings`, `GET/PATCH/DELETE /listings/{listing}`, `POST /listings/{listing}/publish`, `GET /listings/{listing}/status-history`, `GET /catalog/products`, `GET /catalog/categories/{category}/attributes`
- **Inventory & Promos (`MerchantInventoryController`, `MerchantDiscountController`):** `GET /stores/{store}/inventory`, `GET /inventory/{listing}/movements`, `POST /inventory/{listing}/adjust`, `GET/POST /stores/{store}/discounts`, `PATCH/DELETE /discounts/{discount}`, `POST /discounts/{discount}/toggle`
- **Orders & Fulfillment (`MerchantOrderController`):** `GET /businesses/{merchant}/orders`, `GET /stores/{store}/orders`, `GET /orders/{suborder}`, `POST /orders/{suborder}/status`, `POST /orders/{suborder}/verify-delivery-otp`
- **Negotiations (`MerchantNegotiationController`):** `GET /negotiations`, `GET /negotiations/{negotiation}`, `POST /negotiations/{negotiation}/messages`, `POST /negotiations/{negotiation}/offers`, `POST /negotiations/{negotiation}/accept`, `POST /negotiations/{negotiation}/reject`
- **Finance & Settlements — Read-Only (`MerchantFinanceController`):** `GET /businesses/{merchant}/finance/overview`, `GET /stores/{store}/finance/overview`, `GET /businesses/{merchant}/finance/ledger`, `GET /stores/{store}/finance/ledger`, `GET /businesses/{merchant}/settlements`, `GET /settlements/{settlement}`
- **Refunds & Disputes (`MerchantDisputeController`):** `GET /businesses/{merchant}/disputes`, `GET /stores/{store}/disputes`, `GET /disputes/{refundRequest}`, `POST /disputes/{refundRequest}/respond`
- **Analytics & Reports (`MerchantAnalyticsController`):** `GET /businesses/{merchant}/analytics`, `GET /stores/{store}/analytics` (`?period=today|7d|30d|90d`)
- **Team & Staff (`MerchantTeamController`):** `GET /businesses/{merchant}/team`, `POST /businesses/{merchant}/team/send-otp`, `POST /businesses/{merchant}/team`, `PATCH /businesses/{merchant}/team/{member}`, `DELETE /businesses/{merchant}/team/{member}` (`owner` + `staff` with phone OTP verification)

- **Bulk Product Imports & Barcode Lookup (`MerchantBulkImportController`):**
  - `POST /catalog/barcode-lookup` — GTIN/barcode lookup against canonical variants with conflict detection
  - `GET /stores/{store}/bulk-imports/template` — downloads CSV/XLSX bulk import template
  - `POST /stores/{store}/bulk-imports` — uploads and queues bulk import analysis (`AnalyzeBulkProductImportJob`)
  - `GET /bulk-imports`, `GET /bulk-imports/{import}`, `DELETE /bulk-imports/{import}`
  - `PATCH /bulk-imports/{import}/rows/{rowId}` — saves merchant row decision (`use_existing` / `create_new` / `skip`)
  - `POST /bulk-imports/{import}/confirm` — executes confirmed import (`ExecuteBulkProductImportJob`)
  - `GET /bulk-imports/{import}/error-report` — downloads row-level error report

---

## 5. Admin Moderation (`/api/v1/admin`, 5 Endpoints)

Protected by `['auth:sanctum', 'role:super_admin|admin']`:
- `GET /listings-moderation` (`ListingModerationController@index`)
- `POST /listings-moderation/{listing}/decisions` (`ListingModerationController@decide`)
- `POST /listings-moderation/batch-decisions` (`ListingModerationController@batchDecide` — approve/reject/suspend multiple listings in one request)
- `GET /merchants-verification` (`VerificationDecisionController@index`)
- `POST /merchants-verification/{merchant}/decisions` (`VerificationDecisionController@decide`)

---

## 6. Driver Operations (`/api/v1/driver`, 36 Endpoints)

- **Throttled OTP Auth (`throttle:10,1`):** `POST /driver/auth/send-otp`, `POST /driver/auth/verify-otp`
- **Authenticated Driver (`auth:sanctum`, `role:driver|super_admin`):**
  - **Session & Onboarding:** `POST /driver/auth/logout`, `GET /driver/me`, `GET /driver/onboarding`, `PATCH /driver/profile`, `GET/POST /driver/documents`, `GET /driver/vehicle-types`, `GET/POST /driver/vehicles`
  - **Availability, GPS & Dispatch:** `GET /driver/dashboard`, `GET/POST /driver/availability`, `POST /driver/location`, `GET /driver/assignments`, `GET /driver/assignments/{assignment}`, `POST /driver/assignments/{assignment}/accept`, `POST /driver/assignments/{assignment}/reject`
  - **Active Delivery & History:** `GET /driver/deliveries/active`, `GET /driver/deliveries`, `GET /driver/deliveries/{assignment}`, `POST /driver/deliveries/{assignment}/arrive-pickup`, `POST /driver/deliveries/{assignment}/confirm-collection`, `POST /driver/deliveries/{assignment}/start`, `POST /driver/deliveries/{assignment}/arrive-destination`, `POST /driver/deliveries/{assignment}/verify-handover`
  - **Earnings & Cash Reconciliation:** `GET /driver/earnings`, `GET /driver/transactions`, `GET/POST /driver/reconciliation` (generates `HND-*` handoff confirmation code)
  - **Notifications & FCM Devices:** `GET /driver/notifications`, `PATCH /driver/notifications/{notification}/read`, `POST /driver/notifications/read-all`, `POST /driver/devices`, `DELETE /driver/devices/{device}`

- **Recent Finance & Handoff Additions:**
  - `GET /api/v1/merchant/settlements` / `GET /api/v1/merchant/settlements/{settlement}` now include `handout_code` (`MCH-XXXXXX` when `payout_reference` starts with `MCH-`, else `null`).
  - `GET /api/v1/driver/earnings` includes `max_cash_holding_limit`, `exceeds_holding_limit`, and `open_discrepancies_count`.
  - `GET /api/v1/driver/reconciliation/{reconciliation}/receipt` returns detailed `RCP-*` handoff receipt (`expected_amount`, `actual_received`, `difference`, `handoff_type`, `allocations`) scoped strictly to the owning driver (`403` otherwise).

- **Weekly Settlement & Payout Preference Endpoints:**
  - `GET /api/v1/merchant/businesses/{merchant}/payout-preferences` — returns masked preferred payout method & destination (never exposes raw bank/InstaPay identifiers).
  - `PATCH /api/v1/merchant/businesses/{merchant}/payout-preferences` — validates method-specific fields, encrypts at rest, audits changes, and returns masked summary.
  - `GET /api/v1/merchant/businesses/{merchant}/settlements` — counts/filters aligned (`pending`, `approved`, `on_hold`, `failed`, `paid`, `rejected`) and includes `period_key`, `scheduled_for`, `payout_method`, `masked_payout_destination`, `failure_reason`, `attempt_count`, and `held_reason`.
