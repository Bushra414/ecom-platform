# Shaabyati (شعبياتي) — Commercial Districts & Open Delivery Operations Walkthrough

This document provides a comprehensive walkthrough of the administrative infrastructure, database architecture, backend calculation engines, and automated test coverage implemented across **Phase 1**, **Phase 2**, and **Phase 3**.

---

## 1. Architectural Architecture & Scope Summary

The platform was restructured into two distinct, decoupled operational capabilities:

1. **Commercial Districts (Phase 1)**: Digital representation of physical Egyptian commercial markets (e.g., Abdel Aziz Street, El Bustan Mall, El Mosky). Commercial districts organize store associations, product comparisons, market specialties, and merchant unlisted market requests. **Crucially, district boundaries are completely separated from delivery eligibility.**
2. **Independent Driver & Vehicle Administration (Phase 2)**: Administrative infrastructure for onboarding, reviewing national ID and license documents, approving, rejecting, suspending, and inspecting independent delivery drivers and their vehicles.
3. **Delivery Pricing & Proximity Matching (Phase 3)**:
   - **Delivery Pricing Engine**: Real-world vehicle operating cost profiles (fuel consumption, maintenance, fixed base charges, transit time compensation, handling) calculating fair, transparent delivery estimates in Egyptian Pounds (EGP).
   - **Proximity Matching Engine**: Multi-ring dispatch simulation matching verified drivers near merchant pickup points, filtering by vehicle cargo constraints, with driver-to-merchant distance used strictly for ranking and never billed to customers.

```mermaid
flowchart TD
    subgraph Phase1["Phase 1: Commercial Districts"]
        M[Markets / Districts] -->|Independent from| Deliv[Delivery Engine]
        M --> StoreAssoc[Store Association & Discovery]
        M --> Boundary[Visual Map & Geo Coordinates]
        MR[Merchant District Requests] -->|Admin Conversion| M
    end

    subgraph Phase2["Phase 2: Drivers & Vehicles"]
        D[Independent Drivers] -->|Verification Workflow| DV[Driver Vehicles]
        VT[Vehicle Types & Operating Costs] -->|Specs & Fuel Reference| DV
        DV --> DriverFilter[Verified Driver + Verified Vehicle]
    end

    subgraph Phase3["Phase 3: Pricing & Matching Engine"]
        DriverFilter --> ProxEngine[Proximity Matching Service]
        StoreAssoc -->|Merchant Lat/Lng| ProxEngine
        VT --> PriceEngine[Pricing Calculator Service]
        PriceEngine --> Est[Clamped EGP Estimate & Breakdown]
        ProxEngine --> Dispatch[Ranked Driver Candidates by Rings]
    end
```

---

## 2. Phase 1: Commercial District Administration

### Key Architectural Changes
- **Separation from Delivery Eligibility**: District boundaries (`boundary_coordinates`, `latitude`, `longitude`) are retained exclusively for store grouping, physical market discovery, and visual mapping. Delivery eligibility is determined by delivery engines and customer/merchant locations, not district boundaries.
- **Market Categories Pivot**: Implemented `market_categories` table associating commercial districts with high-level specialties (e.g., Electronics, Textiles, Hardware).
- **Merchant District Request Queue**: Merchant submissions from store setup are routed to `/admin/markets/requests` for administrative review, single-click conversion into permanent markets, or rejection with explanatory feedback.

### Implemented Routes & Views
| Route Name | URI | Method | Description |
| :--- | :--- | :--- | :--- |
| `admin.markets.index` | `/admin/markets` | `GET` | District list with search (AR/EN/City), active filter, category badges, store count, request count |
| `admin.markets.create` | `/admin/markets/create` | `GET` | Creation form with coordinates, boundary JSON, category checkboxes, banner upload |
| `admin.markets.store` | `/admin/markets` | `POST` | Validated persistence with slug generation and category syncing |
| `admin.markets.show` | `/admin/markets/{market}` | `GET` | Detail view with statistics, coordinates, opening hours, and associated stores list |
| `admin.markets.edit` | `/admin/markets/{market}/edit` | `GET` | Edit form for updating district details, boundaries, banners, and categories |
| `admin.markets.update` | `/admin/markets/{market}` | `PUT` | Updates district information |
| `admin.markets.toggle-active` | `/admin/markets/{market}/toggle-active` | `POST` | Toggles operational status (`is_active`) |
| `admin.markets.destroy` | `/admin/markets/{market}` | `DELETE` | Guarded deletion preventing removal if stores are associated |
| `admin.markets.requests.index` | `/admin/markets/requests` | `GET` | Merchant requests queue filtered by pending, approved, rejected status |
| `admin.markets.requests.show` | `/admin/markets/requests/{id}` | `GET` | Request inspection showing applicant merchant, notes, and city |
| `admin.markets.requests.approve` | `/admin/markets/requests/{id}/approve` | `POST` | Converts request to an active market via `CreateMarketFromRequest` |
| `admin.markets.requests.reject` | `/admin/markets/requests/{id}/reject` | `POST` | Rejects request with administrative notes stored for merchant feedback |

### Automated Testing (`MarketDistrictCrudTest`)
- **13 feature tests** covering index filtering, authorization, creation, update, category sync, status toggles, deletion protection when stores exist, request queue review, approval into market, and rejection.

---

## 3. Phase 2: Driver & Vehicle Administration

### Data Models & Enums
- **`Driver`**: Full driver entity with Egyptian National ID (`national_id`), license details, phone, `DriverVerificationStatus` (`pending`, `verified`, `rejected`, `suspended`), and `DriverAccountStatus` (`active`, `suspended`, `inactive`).
- **`VehicleType`**: Vehicle category specifications including `FuelType` (`petrol`, `diesel`, `cng`, `electric`), fuel reference price (EGP/L), average fuel consumption (L/100km), maintenance cost/km, other operating cost/km, cargo limits (`max_weight_kg`, length, width, height in cm), and base compensation.
- **`DriverVehicle`**: Pivot entity connecting drivers to specific registered vehicles, with plate numbers, make/model/year, license documents, and verification lifecycle (`VehicleVerificationStatus`).

### Implemented Routes & Views
| Route Name | URI | Method | Description |
| :--- | :--- | :--- | :--- |
| `admin.drivers.index` | `/admin/drivers` | `GET` | Driver directory with search by name/national ID/phone, verification status tabs, and vehicle status |
| `admin.drivers.create` | `/admin/drivers/create` | `GET` | Onboarding form for driver personal info, license, and initial vehicle assignment |
| `admin.drivers.store` | `/admin/drivers` | `POST` | Saves driver and creates associated vehicle record |
| `admin.drivers.show` | `/admin/drivers/{driver}` | `GET` | Comprehensive profile: ID card, license expiry, vehicle inventory, verification status, action buttons |
| `admin.drivers.edit` | `/admin/drivers/{driver}/edit` | `GET` | Edit driver information |
| `admin.drivers.update` | `/admin/drivers/{driver}` | `PUT` | Updates driver profile |
| `admin.drivers.verify` | `/admin/drivers/{driver}/verify` | `POST` | Approves driver verification |
| `admin.drivers.reject` | `/admin/drivers/{driver}/reject` | `POST` | Rejects driver with rejection reason |
| `admin.drivers.suspend` | `/admin/drivers/{driver}/suspend` | `POST` | Suspends driver account |
| `admin.drivers.reactivate` | `/admin/drivers/{driver}/reactivate` | `POST` | Reactivates suspended driver |
| `admin.vehicle-types.*` | `/admin/vehicle-types` | CRUD | Full management of vehicle categories, fuel parameters, cargo dimensions, and cost baselines |
| `admin.driver-vehicles.show` | `/admin/drivers/{driver}/vehicles/{vehicle}` | `GET` | Inspects specific vehicle documents, plates, and verification status |
| `admin.driver-vehicles.verify` | `/admin/driver-vehicles/{vehicle}/verify` | `POST` | Approves vehicle documents |
| `admin.driver-vehicles.reject` | `/admin/driver-vehicles/{vehicle}/reject` | `POST` | Rejects vehicle with reason |
| `admin.driver-vehicles.suspend` | `/admin/driver-vehicles/{vehicle}/suspend` | `POST` | Suspends vehicle registration |

### Automated Testing (`DriverManagementTest` & `VehicleTypeManagementTest`)
- **15 feature tests** covering complete driver onboarding, duplicate national ID protection, status transitions (verify, reject, suspend, reactivate), vehicle type CRUD, cargo capacity validation, and individual vehicle document verification.

---

## 4. Phase 3: Delivery Pricing and Proximity Matching

### 4.1 Configurable Delivery Pricing Engine
The platform calculates realistic delivery pricing using Egyptian vehicle operating costs. Delivery cost is based strictly on the trip from the **merchant pickup location to the customer delivery destination**.

#### Calculation Formula
$$\text{Fuel Cost per KM} = \frac{\text{Fuel Price (EGP/L)} \times \text{Avg Consumption (L/100km)}}{100}$$

$$\text{Estimated Price} = \text{Base Charge} + (\text{Distance} \times \text{Fuel/KM}) + (\text{Distance} \times \text{Maint/KM}) + (\text{Distance} \times \text{Other/KM}) + (\text{Duration} \times \text{Time Comp/Min}) + \text{Handling}$$

$$\text{Suggested Price} = \max(\text{Min Price}, \min(\text{Max Price}, \text{Estimated Price}))$$

- **Audit & Persistence**: Every calculation generates an immutable snapshot record in `delivery_price_estimates` with a public UUID, formula breakdown JSON, and clamping logs for dispute resolution.

### 4.2 Proximity Matching Engine
- **Proximity Service (`ProximityMatchingService`)**:
  - Computes merchant-to-driver distance using geodesic Haversine formula in `RouteDistanceService`.
  - Groups candidates into progressive concentric expansion rings (Ring 1 $\le$ Initial Radius, Ring 2 $\le$ Initial + Expansion, up to Max Radius cap).
  - Enforces strict verification gates: only drivers with status `verified`, account `active`, and having at least one active `verified` vehicle are considered.
  - Automatically filters drivers whose vehicle types do not satisfy the order's cargo requirements (e.g., weight exceeding motorcycle limit requires cargo van or pickup).
  - Sorts candidates by distance ascending.
  - **Crucial Rule**: The driver's distance to merchant is used solely for dispatch priority. It is **never** added to the delivery price billed to customers.

### 4.3 Admin Simulators & Interfaces
- `/admin/delivery`: Central delivery operational control center displaying fleet metrics, verified drivers, active vehicle types, and quick links to simulators.
- `/admin/delivery/pricing`: Management of baseline pricing profiles and fuel cost references.
- `/admin/delivery/pricing/preview`: **Interactive Pricing Calculator** allowing administrators to enter synthetic distance (km), duration (minutes), vehicle type, and see instantaneous cost breakdowns (Fuel, Maintenance, Operating, Time, Handling, Clamped Total).
- `/admin/delivery/matching`: Management of proximity matching profiles (Initial radius, Expansion step, Max radius, Max drivers per batch, Location freshness threshold).
- `/admin/delivery/matching/preview`: **Interactive Dispatch Simulator** allowing administrators to select any registered Commercial District or enter custom pickup coordinates and order weight, viewing the ranked list of matched drivers, their vehicle types, proximity distance, and assigned dispatch ring.

---

## 5. Verification & Test Suite Results

All test suites executed with 100% pass rate:

```
Test Suite Results:
- MarketDistrictCrudTest:        13 passed, 40 assertions
- DriverManagementTest:          11 passed, 37 assertions
- VehicleTypeManagementTest:      4 passed, 11 assertions
- DeliveryPricingTest:            7 passed, 21 assertions
- ProximityMatchingTest:          7 passed, 22 assertions
- AdminMerchantVerificationTest: 11 passed, 49 assertions
- AdminProductApprovalTest:      13 passed, 57 assertions
Total Admin Feature Suite:       66 passed, 237 assertions (0 failures)
```

In addition, regression tests on core authentication (`AuthWebTest` — 19 tests) and merchant portals (`NewPortalsUiRoutesTest` — 3 tests) continue to pass seamlessly without any side effects.

---

## 6. Admin Panel Navigation Integration

The administrative sidebar (`resources/views/admin/layouts/app.blade.php`) was updated with clean, styled navigation sections in the Egyptian dark-navy palette:

1. **الأسواق والمراكز التجارية (Commercial Districts)**:
   - قائمة الأسواق التجارية (`admin.markets.index`)
   - طلبات إضافة الأسواق (`admin.markets.requests.index` with dynamic pending requests counter badge)
2. **عمليات التوصيل (Delivery Operations)**:
   - نظرة عامة على التوصيل (`admin.delivery.overview`)
   - إدارة السائقين والأسطول (`admin.drivers.index`)
   - فئات المركبات ومواصفاتها (`admin.vehicle-types.index`)
   - محرك ومعادلات التسعير (`admin.delivery.pricing.index`)
   - محرك ومحاكي المطابقة الجغرافية (`admin.delivery.matching.index`)
