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
5. **Moderation:** Admin reviews pending listings (`ListingModerationController` / `ProductApprovalController`) and records `listing_status_history`.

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

- **Parent `Order` Status (`OrderStatus` enum):** `pending` → `confirmed` → `processing` → `completed` / `cancelled`.
- **Per-Store `Suborder` & `20 kg` Policy:** Tracks `fulfillment_type` (`courier_delivery` | `store_pickup`), `payment_method` (`cash_on_delivery` | `cash_in_store`), `estimated_weight_kg`, `weight_range` (`WeightRange`), `delivery_otp_hash`, `delivery_otp_encrypted`, and appends every change to `suborder_status_history`. `CheckoutService` enforces `<= 20 kg` total `courier_delivery` weight (via `CustomerDeliveryPricingService`, `11 EGP/km` + `DeliverySubsidyRule`) and validates any `Negotiation` deal prices server-side before creating `OrderItem` (`pricing_source = 'negotiated'`).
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
