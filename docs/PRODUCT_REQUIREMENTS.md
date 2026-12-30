# Product Requirements & Business Decisions — Shaabyati (شعبياتي)

**Scope:** Egypt Shopping Streets Multi-Merchant Marketplace & Open Delivery Operations  
**Pilot Markets:** Abdel Aziz Street & El Bustan Mall, Cairo (with seeded Cairo & Alexandria districts)

---

## 1. Core Product Vision

Shaabyati digitizes Egypt's physical commercial shopping streets and tech malls into searchable online storefronts while preserving the trust of physical retail:

1. **Commercial Districts (Markets):** Shoppers discover verified merchants grouped by real physical markets (`El-Ataba`, `El-Mosky`, `Abdel Aziz Street`, `Al-Bustan Mall`, `Wekalet El-Balah`, `Al-Ghouriya`, `Souq El-Manasra`, `El-Tawfiqia`, `Azbakeya Book Market`, `Khan El-Khalili`, `Fagala`, `El Mansheya`). **District boundaries are strictly decoupled from delivery eligibility.**
2. **Canonical Shared Catalog + Multi-Merchant Offers:** Products exist once in a canonical catalog (`products` + `product_variants`), while multiple physical stores attach competing `listings` (Buy Box lowest/best offer, price, condition, warranty, stock, pickup/delivery).
3. **Copy-on-Write Isolation:** Editing a shared canonical product on behalf of one merchant never mutates another merchant's listing or historical order snapshots.
4. **Store Type & Category Governance:** Every physical `Store` belongs to a `StoreType` (e.g., Mobile & Smartphones, Computers, Home Appliances), which restricts permitted `Category` presets (`store_type_categories`) and dynamically drives product specification fields (`category_attributes`).
5. **Multi-Vendor Cart & Split Suborders:** A single customer checkout groups items by physical store into one parent `Order` and per-store `Suborder` records, each with independent fulfillment (`delivery` vs `in_store_pickup`) and a **6-digit hashed Delivery OTP** for anti-fraud handover verification.
6. **Open Delivery Operations:** Independent drivers and vehicles are verified by admins; delivery pricing uses transparent vehicle operating cost profiles (EGP) and Haversine proximity matching—**driver-to-merchant dispatch distance is never billed to the customer**.

---

## 2. Approved Portal & Channel Requirements

### Customer Channels (Web Storefront `/` + Flutter App `Flutter/`)
- **Bilingual EN/AR:** Full RTL Arabic and LTR English support (`ar` default on mobile, `/` EN and `/ar` on web) with per-locale API feed caching and localized addresses/stores/warranties.
- **Discovery:** Home feed (DB-backed banners, districts, categories, featured deals, brands), Markets Directory & Market Hubs, Category two-pane/faceted catalog, debounced autocomplete & search filters (`subcategory`, `min_price`, `max_price`, `condition`, `sort`, `in_stock`), Storefront profiles, and Canonical Product Detail with multi-store Buy Box comparison, dynamic specs, variant/color switching, and related products.
- **Shopping, Delivery & Account:** Persistent DB cart grouped by store, authoritative `11 EGP/km` + `DeliverySubsidyRule` checkout quote blocking `> 20 kg` courier orders (or split/In-Store Pickup recommendation), COD and In-Store Pickup only (no card/installment claims), saved Google Maps addresses, order tracking timeline, handover-window OTP reveal, self-service cancellation, refund requests with photo evidence, wishlist, verified buyer review creation & editing, FCM + in-app alerts respecting user notification preferences, and `DeleteCustomerAccount` canceling active orders & notifying responsible merchants/drivers.
- **Store Conversations & Negotiations:** Direct store chat threads where customers can drag/attach existing orders, suborders, or store listings, exchange 48-hour price offers & counter-offers, lock accepted deals into cart, and check out at the agreed unit price.

### Merchant Workspace (`/merchant`)
- **4-Stage Onboarding & KYC:** Business identity → Physical store & GPS location/hours → First product listing → Verification documents (`merchant_documents` in private storage).
- **Multi-Store Branch Management:** Switch active store branch in session; manage branch-specific inventory, hours, and discounts.
- **Product & Offer Workflows:** Method A (Create & Propose new canonical product with auto-brand detection) and Method B (Claim existing canonical product), Duplicate Offer (`/duplicate`), bilingual Color Swatch Engine, and Dynamic Category Attributes.
- **Fulfillment & Ledger:** Suborder status transitions, 6-digit Delivery OTP verification, refund dispute responses, and immutable `MerchantFinancialLedger` (tracking `CommissionObligation` on in-store cash vs `OrderCredit` on courier COD/Online orders, `10.00%` global default commission). Auto-created `Settlement` batches (`MCH-XXXXXX` handout code) are generated once a driver's COD handoff fully settles the suborder.

### Admin Console (`/admin`)
- **Stealth Boundary:** Non-admin users receive `404` on `/admin/*`.
- **Governance & Operations:** Work Queue overview, stage-based Merchant KYC & document review, Listing moderation, Catalog Proposals review & merge, Centralized Taxonomy Hub (`StoreType`, `Category`, `CategoryAttribute` + specification audit & template cloning), Commercial Districts & Merchant District Requests, Order oversight & cancellation, Refund dispute decisions, Open Delivery Operations (unified Driver+Vehicle verification, 1 vehicle per driver, Vehicle Types, Pricing & Matching Simulators), Double-Entry Ledger & Discrepancy Resolution (`/admin/finance/ledger`), One-Click Merchant Cash Handout (`POST /admin/settlements/{settlement}/cash-handout`), and Separate Driver Compensation Payouts (`POST /admin/drivers/{driver}/pay-compensation`).
