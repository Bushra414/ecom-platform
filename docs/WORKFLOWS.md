# Workflows & State Machines — Shaabyati

All state transitions are authorized, validated, and audited server-side within database transactions.

---

## 1. Merchant Onboarding & Verification

```mermaid
flowchart TD
  A[User registers] --> B[Stage 1: Business Profile]
  B --> C[Stage 2: Physical Store + Market + GPS/Hours]
  C --> D[Stage 3: First Product Listing]
  D --> E[Stage 4: KYC Documents Uploaded]
  E --> F{Admin Verification Review}
  F -->|Needs Changes / Flagged| B
  F -->|Approved| G[Store Eligible for Publication]
```

- `EvaluateMerchantSellingEligibility` and `EvaluateStorePublicationEligibility` determine whether a merchant and its physical stores can publish active offers.
- Admin verification supports both whole-merchant decisions and per-stage/document flags (`MerchantVerificationController@flagStage`).

---

## 2. Product Catalog & Listing Publication

1. **Method A (Create + Propose):** Merchant creates a new product with dynamic `CategoryAttribute` values, `DetectBrandFromTitle` auto-matching, and optional bilingual color variants (`ColorEngineService`).
2. **Method B (Claim Canonical):** Merchant attaches a store `Listing` to an existing canonical `ProductVariant`.
3. **Copy-on-Write Isolation:** Editing a shared canonical product creates/forks merchant-isolated product data (`DuplicateProductForMerchant`) without mutating other merchants' offers.
4. **Duplicate Offer:** `DuplicateListing` clones an existing store offer for rapid variant/condition listing.
5. **Moderation & Batch Approval:** Admin reviews pending listings (`ListingModerationController` / `ProductApprovalController`) individually or in bulk (`batchDecide` / `batchImportDecide` / `POST /api/v1/admin/listings-moderation/batch-decisions`) and records `listing_status_history`.
6. **Barcode/GTIN & Bulk Product Import:** Merchants can scan/lookup GTIN barcodes (`BarcodeLookupService`, logging conflicts to `barcode_conflicts`) or upload CSV/XLSX files (`AnalyzeBulkProductImportJob` → row-level `use_existing`/`create_new`/`skip` review → `ExecuteBulkProductImportJob`).

---

## 3. Cart, Checkout & Multi-Vendor Order Splitting

```mermaid
flowchart TD
  A[Cart Items Grouped by Store] --> B[Server Quote: CheckoutController@quote]
  B --> C{Stock & Store Eligibility Valid?}
  C -->|No| D[409 / 422 Validation Error]
  C -->|Yes| E[DB::transaction + lockForUpdate]
  E --> F[Reserve Stock + Create Order & 1..N Suborders]
  F --> G[Generate 6-Digit Hashed Delivery OTP]
  G --> H[Notify Customer & Merchant]
```

- **Parent `Order` Status (`OrderStatus` enum):** `pending` → `confirmed` → `processing` → `ready_for_pickup` → `out_for_delivery` → `delivered`/`completed` / `cancelled`. `Order::recalculateStatusFromSuborders()` prevents premature pickup dispatch until every active suborder is `ready_for_pickup`.
- **Single Delivery Fee, Cap, COD Fee & Free Shipping (`CheckoutService`):** Customer chooses one `Delivery Method` (`courier_delivery` | `store_pickup`) across all stores in the order. Courier `suborders.shipping_fee` is `0.00`; the parent `orders.shipping_fee` holds the single delivery charge capped by `delivery.max_customer_fee` (default `30.00` EGP) and waived (`0.00`) when `subtotal > delivery.free_shipping_threshold` (default `2,000.00` EGP). Cash on Delivery adds `delivery.cod_fee` (default `12.00` EGP, stored in `delivery_pricing_snapshot_json.cod_fee`) to `orders.total_amount`. Flat-rate fallback is charged once per order (not multiplied by store count).
- **Per-Store `Suborder` & `20 kg` Policy:** Tracks `fulfillment_type`, `payment_method`, `estimated_weight_kg`, `weight_range` (`WeightRange`), and appends every change to `suborder_status_history`. `CheckoutService` enforces `<= 20 kg` total `courier_delivery` weight and validates any `Negotiation` deal prices server-side before creating `OrderItem` (`pricing_source = 'negotiated'`).
- **Notifications:** On checkout, suborder transitions, refunds, and negotiations, `CustomerOrderPlaced`, `SuborderStatusUpdated`, `RefundStatusUpdated`, and `NegotiationActivityNotification` are dispatched `afterCommit()` respecting user notification channel preferences (`in_app_orders`, `email_updates`, `in_app_deals`).

---

## 4. Fulfillment, 6-Digit OTP Handover & Financial Ledger

1. When confirming a `courier_delivery` suborder, merchant selects a parcel weight bracket (`WeightRange`: `under_2kg` .. `15_to_20kg`; `over_20kg` is blocked).
2. Merchant advances suborder (`OrderFulfillmentService`) from `pending` → `confirmed` → `in_preparation` → `ready_for_pickup` / `out_for_delivery`.
3. `delivery_otp_hash` (`Hash::make`) + `delivery_otp_encrypted` (`Crypt::encryptString`) are generated on delivery dispatch; `revealCustomerHandoverOtp()` exposes plaintext OTP solely to the owning customer during active handover statuses (`ready_for_pickup`, `handed_to_courier`, `out_for_delivery`).
4. At handover, merchant verifies the customer's **6-digit Delivery OTP** (`verifyDeliveryOtp`), setting `delivery_otp_verified_at` and marking the suborder `delivered`.
5. Completion records an immutable `MerchantFinancialLedger` entry:
   - **COD:** Records `CommissionObligation` (merchant owes platform `PlatformCommissionConfig` / `10%` default).
   - **Online (when enabled):** Records `OrderCredit` (platform owes merchant net of commission).

---

## 5. Post-Checkout Price Adjustments & Negotiations (`NegotiationService`)

1. **Only post-checkout and before merchant confirmation (`suborder.status === 'pending'`):** Customer requests a combined total price adjustment on a placed `Suborder` (e.g., 2 TVs totaling `20,000 EGP` → proposing `18,000 EGP` total), optionally dragging/attaching orders or store listings in `NegotiationMessage`.
2. Either side proposes or counters a combined total (`NegotiationOffer`, `48h` `expires_at`). A participant cannot accept their own latest offer.
3. Mutual acceptance while `suborder.status === 'pending'` sets `NegotiationStatus::Accepted` and atomically scales `OrderItem` (`unit_price`, `total_price`, `pricing_source = 'negotiated'`), updates `Suborder` (`subtotal`, `total_amount`), recalculates parent `Order` (`subtotal`, `total_amount`), and appends an audit note to `SuborderStatusHistory`.

## 5. Internal Merchant Settlement Lifecycle (`SettlementService`)

- `draft` / `pending_approval` → `approved` → `paid_manually` → `reconciled` (or `rejected` releasing claimed `MerchantFinancialLedger` entries).
- Reconciled and paid batches are locked against modification, and every transition is recorded in `AdminAuditLog`.

---

## 5. Cancellation, Refunds & Delivery Dispatch

- **Customer Cancellation / Refund:** Customer can cancel eligible pending suborders or submit a `RefundRequest` with photo evidence (`CustomerOrderActionService`); merchants can respond (`respondToDispute`) and admins issue final decisions (`AdminRefundController@decide`).
- **Delivery Dispatch Simulation:** `PricingCalculatorService` computes EGP estimates from `DeliveryPricingConfig` + `VehicleType` + `RouteDistanceService` (Haversine); `ProximityMatchingService` expands concentric radius rings around `store_locations` to rank verified drivers with matching `DriverVehicle` capacity.


- **Streamlined COD Cash Loop (Driver → Admin → Merchant):**
  1. Driver delivers COD order & verifies customer OTP → books `cod_collected` and `driver_comp_earned` double-entry ledger transactions.
  2. Driver initiates cash handoff (`HND-*`) → Admin confirms exact/partial/shortage/surplus receipt (`RCP-*`) at `POST /admin/drivers/{driver}/reconcile`.
  3. On newly `settled` suborders only, the backend automatically creates an `approved` merchant `Settlement` batch with an `MCH-XXXXXX` handout code visible in both Admin and `FlutterMerchant`.
  4. Admin completes the merchant payout in one click (`POST /admin/settlements/{settlement}/cash-handout` → `reconciled`).
  5. Admin pays driver compensation separately (`POST /admin/drivers/{driver}/pay-compensation` → `DPC-*`), never deducted from COD cash.

- **Authoritative Weekly Thursday Settlement Policy (`Africa/Cairo`):**
  1. Confirming a driver's COD handoff sets `delivery_transactions.handoff_status = 'settled'` and does **not** immediately create a merchant settlement.
  2. `php artisan settlements:generate-weekly` runs Thursdays at `08:00 Africa/Cairo` (`routes/console.php`) for the completed **Friday `00:00:00` → Wednesday `23:59:59` Cairo** period (converted to UTC).
  3. Only settled courier COD orders (plus eligible online/pickup orders) enter the batch; `disputed` suborders are excluded. Zero minimum payout threshold; unique `(merchant_id, period_key)` enforces idempotency.
  4. Payout dates automatically skip configured `payout_holidays` and active global/method suspensions.
  5. Payout failures record `settlement_payout_attempts`, keep ledger entries claimed, and remain retryable; confirmed payouts record a paid attempt and post `merchant_payout_confirmed` to the double-entry ledger.
