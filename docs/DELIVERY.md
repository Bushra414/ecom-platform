# Delivery Operations, Pricing & Proximity Matching — Shaabyati

**Scope:** Independent Driver & Vehicle Administration (`Phase 2`) and Delivery Pricing & Proximity Matching Engines (`Phase 3`), strictly decoupled from Commercial Districts (`Phase 1`).

---

## 1. Domain Architecture

```mermaid
flowchart TD
    D[Independent Drivers] -->|KYC Review| DV[Driver Vehicles]
    VT[Vehicle Types & Operating Costs] -->|Specs & Fuel Reference| DV
    DV --> Eligible[Verified Driver + Verified Vehicle]
    Eligible --> ProxEngine[ProximityMatchingService]
    Store[StoreLocation Lat/Lng] --> ProxEngine
    VT --> PriceEngine[PricingCalculatorService]
    Dist[RouteDistanceService - Haversine] --> PriceEngine
    PriceEngine --> Est[Clamped EGP Estimate & Breakdown]
    ProxEngine --> Dispatch[Ranked Driver Candidates by Rings]
```

---

## 2. Driver & Vehicle Administration (`/admin/drivers`, `/admin/vehicle-types`)

- **Drivers (`DriverController`):** CRUD + KYC document review (`verify`, `reject`, `suspend`, `reactivate`).
- **Vehicle Types (`VehicleTypeController`):** Defines cargo limits (`max_weight_kg`), fuel consumption, maintenance cost, and base vehicle charges (`toggle-active`).
- **Driver Vehicles (`DriverVehicleController`):** Links vehicles to drivers with independent verification (`verify`, `reject`, `suspend`).

---

## 3. Pricing & Proximity Matching Engines (`app/Services/Delivery/`)

1. **`RouteDistanceService`:**
   - Computes great-circle Haversine distance (`6371.0 km` earth radius) between pickup (`store_locations`) and drop-off (`customer_addresses`).
   - Estimates urban transit time using `25 km/h` average speed + `5 min` buffer.
2. **`PricingCalculatorService`:**
   - Computes EGP estimate from `DeliveryPricingConfig` + `VehicleType` operating profile:
     `fuel + maintenance + operating_cost + time_compensation + max(configBase, vehicleBase) + handling`
   - Clamps total between `min_suggested_price` and `max_suggested_price`.
   - **Fairness Rule:** Driver-to-merchant dispatch distance is **never** billed to the customer.
3. **`ProximityMatchingService`:**
   - Filters verified active drivers with verified active vehicles matching optional `max_weight_kg`.
   - Expands concentric search rings (`initial_radius_km` → `radius_expansion_km` → `max_radius_km`) around the merchant store and ranks candidates by proximity.
4. **`CustomerDeliveryPricingService` (`11 EGP/km` Customer Model & Percentage Subsidy Tiers):**
   - Computes customer delivery cost (`D = L * R`, default `11 EGP/km` via `DistanceCalculator` / `HaversineDistanceCalculator` or direct distance simulation), enforces `20 kg` max weight, evaluates mutually exclusive half-open percentage tiers (`min_order_value <= V < max_order_value`) via `DeliverySubsidyRule::eligiblePercentageTiers()` + `DeliverySubsidyTierValidator`, applies per-parent-order `max_platform_subsidy` caps, and separates `gross_delivery_cost`, `subsidy_amount` (`platform_subsidy`), and `customer_delivery_contribution` (`customer_contribution`).
   - Legacy fixed rules are flagged `is_legacy_fixed = true`, archived, and excluded from active calculation.
   - Driver-to-merchant dispatch distance is never billed to the customer.
   - **Checkout Caps, COD Fee & Free Shipping (`PlatformSettingsService` + `CheckoutService`):** Customer shipping is charged once at the parent order level (not multiplied by store count in flat-rate fallback), capped at `delivery.max_customer_fee` (default `30.00` EGP, `0` = no cap), and waived (`0.00` EGP) when `subtotal > delivery.free_shipping_threshold` (default `2,000.00` EGP, `0` = disabled). Cash on Delivery adds `delivery.cod_fee` (default `12.00` EGP, stored in `orders.delivery_pricing_snapshot_json.cod_fee`).
5. **`DriverReconciliationService` & `DeliveryTransaction`:**
   - Tracks per-order delivery costs, subsidies, driver compensation, cash collected vs handed over, and immutable `DriverReconciliation` batches.
6. **Interactive Admin Simulators:** `/admin/delivery/pricing/preview`, `/admin/delivery/matching/preview`, and `/admin/delivery/customer-simulator` (supporting both direct distance km and GPS coordinates) allow operators to test operating costs, ring dispatch, and `11 EGP/km` percentage subsidy splits & caps.

---

## 4. Driver Mobile App & Live Dispatch (`FlutterDriver/` + `/api/v1/driver/*`)

- **36 Driver API Endpoints** (`DriverAuthController`, `DriverOnboardingController`, `DriverDispatchController`, `DriverDeliveryController`, `DriverFinanceController`, `DriverNotificationController`) protected by Sanctum + Spatie `driver` role (`DriverPolicy`).
- **Unified Parent-Order Dispatch (`DriverDispatchService::dispatchParentOrder()` + `delivery_assignment_stops`):** Triggered once active `courier_delivery` suborders in the parent order reach `ready_for_pickup` (or `out_for_delivery`). Creates one multi-stop `DeliveryAssignment` containing all store pickups (`confirmCollection()` accepts any pending `stop_id` in any order), gates `start()` on `allStopsCollected()`, verifies the single parent 6-digit OTP at handover, and creates one `DeliveryTransaction` (`pickup_count = N`). Uses real driver GPS (synced automatically when going online) via `ProximityMatchingService` and fixed server-computed compensation via `DeliveryPricingService`, with `lockForUpdate()` first-to-accept concurrency (`409` on duplicate accept).
- **Driver Multi-Pickup Choice & Google Maps Navigation (`FlutterDriver`):** The Active tab (`features/dispatch/screens/active_delivery_screen.dart`) and detail screen (`features/active_delivery/screens/active_delivery_screen.dart`) let drivers tap any pending store card to choose where to start their pickup, launch **Google Maps driving directions** (`url_launcher`) for that stop or the full ordered waypoint route, and display human-readable API validation errors instead of raw `DioException` dumps.
- **Merchant Web Pickup Handoff Code:** `/merchant/orders/{order}` displays a bilingual **Courier Pickup Handoff Code** card with assigned driver phone, vehicle plate, status, 6-digit code, and Copy button.
- **Onboarding-Required Dashboard:** `GET /api/v1/driver/dashboard` returns HTTP `200` with `onboarding_required: true` when an authenticated driver account has not yet created a `drivers` profile row.
- **Handover & Cash Reconciliation:** Driver verifies the customer's 6-digit handover OTP (`OrderFulfillmentService::verifyDeliveryOtpAndComplete`), creating `DeliveryTransaction`, and submits cash handoffs (`status: 'submitted'`) with a server-generated `HND-*` confirmation code for admin verification.

---

## 5. How the Handoff Works (Plain-English Overview)

### Order Handoff (Merchant → Driver → Customer)
1. **Merchant marks the order ready:** Once the shop finishes packing the order, they tap **Hand Over to Driver** in the Merchant app. The order immediately appears as an available job for all online, verified drivers.
2. **Driver accepts the job:** A driver accepts the order in the Driver app. As soon as they accept, the system creates a secret 6-digit pickup code and shows it only on the Merchant's order screen.
3. **Merchant-to-Driver pickup:** When the driver arrives at the shop, the merchant reads out that 6-digit pickup code. The driver types it into their app to prove they picked up the parcel, which unlocks the delivery stage.
4. **Driver-to-Customer delivery:** When the driver reaches the customer, the customer gives the driver their own 6-digit delivery code (and pays cash if it is Cash on Delivery). The driver enters that code in the app to complete the order.

### Cash Handoff (Driver → Admin / Cashier)
1. **Cash is tracked automatically:** Every time a driver completes a Cash-on-Delivery order, the amount of cash they collected from the customer and their delivery fee are recorded in their Wallet.
2. **Driver submits a cash handoff:** When the driver is ready to turn in the cash they are holding, they tap **Submit Cash Handoff** in the Wallet tab. The system generates a confirmation code (like `HND-XXXXXX`) and shows it on the driver's screen.
3. **Admin verifies and settles:** The driver shows that confirmation code to the admin/cashier when handing over the cash. The admin checks the code on the driver's profile in the Admin panel and clicks **Complete Reconciliation**.
4. **Balance resets:** Once reconciled, those trips are locked, the driver's "Cash Held" balance resets to zero, and the driver is free to submit new cash handoffs for future orders.


## 6. Streamlined Financial Loop (Double-Entry Ledger, Separate Driver Pay & Auto Merchant Settlement)

1. **Driver Cash Handoff (Exact / Partial / Shortage / Surplus):**
   - Admin confirms received cash via `DriverReconciliationService::confirmCashHandoff()` (`POST /admin/drivers/{driver}/reconcile`) with an `RCP-*` receipt reference.
   - Posts balanced double-entry ledger entries (`DR shaabyati_cash_on_hand` / `CR driver_cash_held`, and `CR cash_surplus_suspense` when surplus).
   - Shortage and surplus handoffs create open `FinancialDiscrepancy` records for investigation/resolution via `POST /admin/finance/discrepancies/{discrepancy}/resolve`.
2. **Automatic Merchant Settlement (`MCH-XXXXXX`):**
   - Only when a delivery transaction reaches `handoff_status = 'settled'` (not on partial/shortage handoffs), `SettlementService::createReadyHandoutForSettledSuborders()` automatically creates an `approved` `Settlement` batch per merchant with a server-generated `MCH-XXXXXX` handout code stored in `payout_reference`.
   - `FlutterMerchant` displays the **Cash Handout Code Ready** banner on `approved` settlements (`handout_code`).
3. **One-Click Merchant Cash Handout:**
   - Admin clicks **Confirm Merchant Cash Handout** (`POST /admin/settlements/{settlement}/cash-handout`) to move the batch directly to `reconciled`, posting `DR merchant_payable` / `CR shaabyati_cash_on_hand` (cash) or `CR shaabyati_bank` (InstaPay/bank transfer).
4. **Separate Driver Compensation Payout (`DPC-*`):**
   - Drivers never deduct earnings from collected COD cash.
   - Admin pays accrued compensation separately via `POST /admin/drivers/{driver}/pay-compensation` (`DriverReconciliationService::payDriverCompensation()`), posting `DR driver_payable` / `CR shaabyati_cash_on_hand|shaabyati_bank`.
5. **Driver App Wallet Alerts & Receipts:**
   - `FlutterDriver` displays holding-limit warnings (`exceeds_holding_limit`), open discrepancy alerts (`open_discrepancies_count`), and a **View Receipt** dialog backed by `GET /api/v1/driver/reconciliation/{reconciliation}/receipt`.

### Status Separation & Ledger Notes
- `delivery_transactions.handoff_status` tracks **COD cash handoff** (`outstanding` → `partial` → `settled`).
- `delivery_transactions.reconciliation_status` tracks **driver compensation payout** (`pending` → `reconciled`). Paying wages and handing over COD cash are strictly independent.
- Resolving a `cash_surplus` discrepancy posts `cash_surplus_resolved` (`DR cash_surplus_suspense` / `CR shaabyati_cash_on_hand`).
- `CommissionObligation` is implemented as `LedgerEntryType::CommissionObligation` in `merchant_financial_ledgers` (not a standalone model).
