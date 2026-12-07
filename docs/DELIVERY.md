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
5. **`DriverReconciliationService` & `DeliveryTransaction`:**
   - Tracks per-order delivery costs, subsidies, driver compensation, cash collected vs handed over, and immutable `DriverReconciliation` batches.
6. **Interactive Admin Simulators:** `/admin/delivery/pricing/preview`, `/admin/delivery/matching/preview`, and `/admin/delivery/customer-simulator` (supporting both direct distance km and GPS coordinates) allow operators to test operating costs, ring dispatch, and `11 EGP/km` percentage subsidy splits & caps.
