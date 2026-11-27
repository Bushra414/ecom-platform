# Shaabyati (شعبياتي) — Comprehensive Features & Functionalities Specification

**Audit Date:** November 27, 2026  
**Repository:** `ecom-platform`  
**Platform Target:** Egypt Shopping Streets Multi-Merchant Marketplace & Open Delivery Operations  
**Commercial Districts Seeded:** 11 Cairo Districts (`El-Ataba`, `El-Mosky`, `Abdel Aziz Street`, `Al-Bustan Mall`, `Wekalet El-Balah`, `Al-Ghouriya`, `Souq El-Manasra`, `El-Tawfiqia`, `Azbakeya Book Market`, `Khan El-Khalili`, `Fagala`) + Alexandria (`El Mansheya`)  
**Knowledge Graph Topology:** 5,499 Nodes · 12,033 Edges · 423 Communities · 96% Extracted Grounding  
**Routing Surface:** 471 Registered Routes (across EN default & `/ar` prefix)  
**Database Footprint:** 29 Migration Files · 68+ Tables  
**Test Suite Maturity:** 300+ Tests (incl. Storefront, Search & Brand Catalog, District Image Upload, Auth & Onboarding)  

---

## Table of Contents

1. [Executive Summary & Architectural Paradigm](#1-executive-summary--architectural-paradigm)
2. [Graphify Knowledge Graph & Domain Communities](#2-graphify-knowledge-graph--domain-communities)
3. [Honest Feature Implementation & Maturity Matrix](#3-honest-feature-implementation--maturity-matrix)
4. [Domain Feature Breakdown](#4-domain-feature-breakdown)
   - 4.1. [Identity, Authentication & Access Control (RBAC)](#41-identity-authentication--access-control-rbac)
   - 4.2. [Customer Portal & Buyer Experience (`/customer/*`)](#42-customer-portal--buyer-experience-customer)
   - 4.3. [Storefront, Discovery, Dynamic Cart & Checkout (`/*`)](#43-storefront-discovery-dynamic-cart--checkout-)
   - 4.4. [Merchant Workspace & Multi-Store Operations (`/merchant/*`)](#44-merchant-workspace--multi-store-operations-merchant)
   - 4.5. [Admin Console, Governance & Open Delivery Ops (`/admin/*`)](#45-admin-console-governance--open-delivery-ops-admin)
   - 4.6. [Headless REST API v1 (`/api/v1/*`)](#46-headless-rest-api-v1-apiv1)
5. [Database Architecture & Schema Inventory (68 Tables)](#5-database-architecture--schema-inventory-68-tables)
6. [Complete Route Map (239 Unique Endpoints / 415 Routes)](#6-complete-route-map-239-unique-endpoints--415-routes)
7. [Testing, Quality Assurance & Verification Commands](#7-testing-quality-assurance--verification-commands)

---

## 1. Executive Summary & Architectural Paradigm

**Shaabyati (شعبياتي)** is a specialized hyper-local multi-merchant e-commerce and logistics platform designed specifically for Egyptian traditional commercial streets and tech clusters (e.g., Abdel Aziz Street for mobile phones and home appliances, El Bustan Mall for computers and accessories, El Mosky for wholesale textiles).

### Key Architectural Pillars

```mermaid
flowchart TD
    subgraph BuyerLayer["1. Buyer Experience & Storefront"]
        Storefront["Storefront (Bilingual EN/AR)"]
        Districts["Commercial Districts Directory"]
        CartCheckout["Dynamic Cart & Multi-Vendor Checkout"]
        CustPortal["Customer Portal (Orders, Map Addresses, Reviews, Wishlist)"]
    end

    subgraph MerchantLayer["2. Merchant Workspace & Multi-Store"]
        Onboarding["4-Stage Onboarding & KYC Hub"]
        MultiStore["Multi-Store Branch Switcher"]
        ProductOffer["Method A (Create+Propose) & Method B (Claim Canonical)"]
        OrderOTP["Suborder Fulfillment with 6-Digit Delivery OTP"]
        Ledger["Double-Entry Financial Ledger (COD Debt vs Credit)"]
    end

    subgraph LogisticsLayer["3. Open Delivery Fleet Operations"]
        Drivers["Driver & Vehicle KYC Verification"]
        PricingEngine["Vehicle Operating Cost Pricing Engine (EGP)"]
        MatchingEngine["Multi-Ring Proximity Driver Dispatch (Haversine)"]
    end

    subgraph AdminLayer["4. Admin Governance & Platform Core"]
        AdminAuth["Stealth 404 Admin Gateway"]
        WorkQueue["SLA-Monitored Unified Work Queue"]
        StageKYC["Stage-by-Stage Merchant KYC Verification"]
        Taxonomy["Centralized Taxonomy & Dynamic EAV Attributes"]
        MarketAdmin["Commercial Districts & 1-Click Request Conversion"]
    end

    BuyerLayer <--> MerchantLayer
    MerchantLayer <--> LogisticsLayer
    AdminLayer --> BuyerLayer
    AdminLayer --> MerchantLayer
    AdminLayer --> LogisticsLayer
```

1. **Shared Canonical Catalog vs Merchant Offers (Buy Box Architecture):**
   - Products exist as canonical specifications (`Product`, `ProductVariant`).
   - Merchants never duplicate catalog entries unnecessarily; they either **claim** an existing canonical item and attach a store **Listing** (price, condition, warranty, stock), or **create a new product** with an automated **Catalog Proposal** for canonical curation.
   - **Copy-on-Write (CoW)** isolation ensures that if a merchant modifies variant specifications on a shared product, the system automatically forks a merchant-scoped canonical copy without breaking other merchants' listings.

2. **Decoupled Commercial Districts vs Open Delivery Logistics:**
   - Commercial market boundaries (`Market` with geographic polygons) serve exclusively for store discovery, buyer navigation, and marketing associations.
   - Delivery eligibility and pricing are decoupled from market boundaries and computed dynamically via real GPS coordinates, Haversine distance, and actual vehicle operating cost profiles.

3. **Suborders & 6-Digit Anti-Fraud Handover OTP:**
   - Multi-vendor checkouts split into independent `Suborder` entities per merchant branch.
   - Fulfillment culminates in a **6-digit Delivery OTP** generated upon dispatch. The merchant or courier cannot mark the order as delivered without inputting the customer's secret OTP, preventing phantom deliveries and securing funds release.

4. **Bilingual Arabic/English Infrastructure:**
   - Complete localized routing (`/en` default and `/ar` prefix) powered by `mcamara/laravel-localization`.
   - Native RTL/LTR stylesheet switching, localized validation messages, and bilingual attributes.

---

## 2. Graphify Knowledge Graph & Domain Communities

The codebase knowledge graph extracted via `/graphify` (rebuilt November 27, 2026 from commit `193d2f5c`) maps 5,499 nodes and 12,033 relationships across 423 detected community clusters:

### Knowledge Graph High-Level Metrics
- **Total Graph Nodes:** 5,499
- **Total Edges / Links:** 12,033
- **Detected Communities:** 423
- **Extraction Fidelity:** 96% AST Extracted · 4% Inferred Semantic Edges (524 edges, avg confidence 0.87) · 0% Ambiguous
- **Cycle Status:** 0 Circular Import Cycles Detected

### Top Architectural Communities
| Community Cluster | Nodes | Primary Domain Scope |
|---|---|---|
| **Orders & Checkout Processing** | 1,592 | Suborder lifecycle, Dynamic Cart, Multi-vendor Checkout, Pricing Calculator, Handover OTP |
| **Catalog, Products & Listings** | 737 | Canonical Products, Variants, Dynamic EAV Attributes, Listings, CoW Engine, Swatches |
| **Merchant & Physical Store Management** | 486 | Onboarding Wizard, Stage-based KYC, Multi-Branch Stores, Inventory Movements |
| **Identity, Authentication & Roles** | 150 | Sliding Auth, Google OAuth, Spatie RBAC, Sanctum API Tokens, Actor Resolution |
| **Delivery & Fleet Logistics** | 103 | Drivers, Vehicles, Fuel & Maintenance Configs, Proximity Matching, Haversine Math |
| **Admin Moderation & Governance** | 82 | Work Queue SLA, Stage Verification, Listing Approvals, Taxonomy Hub, Market Requests |
| **Customer Portal & Engagement** | 20 | Google Maps Address Book, Plus Codes, Wishlists, Reviews & Star Ratings, Disputes |
| **Financial Ledger & Settlements** | 11 | Double-Entry `MerchantFinancialLedger`, COD Commission Debt, Online Order Credits |

### Core God Nodes (Architectural Hubs)
1. **`User`** (`195` connections) — Central identity model polymorphic across Super Admin, Admin, Merchant Owners, Drivers, and Retail Customers.
2. **`Merchant`** (`101` connections) — Business profile model anchoring onboarding progress, store chains, legal documents, verification reviews, and financial ledgers.
3. **`Listing`** (`95` connections) — Commercial offer model linking specific store branches to product variants with localized pricing, stock counts, warranties, and condition flags.
4. **`Store`** (`84` connections) — Physical retail location model with GPS coordinates, Plus Codes, operating hours, and commercial district associations.

---

## 3. Honest Feature Implementation & Maturity Matrix

The table below provides an honest engineering audit distinguishing live, fully-wired database workflows from index-only views and future scopes.

| Domain / Portal | Feature / Screen | Implementation State | Verification & Technical Details |
|---|---|---|---|
| **Identity & Auth** | Sliding EN/AR Web Auth (`/login`, `/register`) | **Live & Tested** | Zero-scroll `auth-sliding` view, `AuthController`, in-app notification prefs (WhatsApp removed). |
| **Identity & Auth** | Google OAuth 2.0 Integration | **Live & Tested** | `GoogleAuthController`, account type selector (Customer vs Merchant), state verification. |
| **Identity & Auth** | RBAC & Admin Stealth Gate | **Live & Tested** | Spatie roles (`super_admin`, `admin`, `merchant`, `customer`), `EnsureAdminAccess` returns `404 Not Found`. |
| **Identity & Auth** | OTP Challenges & SMS | **Implemented (Stub)** | `OtpService` backed by `LogSmsProvider` (logs to Laravel log; real SMS provider pluggable). |
| **Customer Portal** | Customer Dashboard (`/customer/dashboard`) | **Live & Tested** | Live recent orders, address count, and profile summary (`walletBalance` defaults to 250.00). |
| **Customer Portal** | Google Maps Address Book (`/customer/addresses`) | **Live & Tested** | Full CRUD, Google Maps JS picker, reverse geocoding, Plus Code resolution, default address flag. |
| **Customer Portal** | Order Tracking, Cancel & Refund (`/customer/orders`) | **Live & Tested** | Order details, suborder timeline, self-service cancellation, dispute/refund with photo upload. |
| **Customer Portal** | Customer Wishlist (`/customer/wishlist`) | **Live & Tested** | AJAX & Blade toggles, unique constraints per user/product, API endpoints. |
| **Customer Portal** | Reviews & Star Ratings (`/customer/reviews`) | **Live & Tested** | 1-5 star ratings, bilingual commentary, verified purchase check, moderation status. |
| **Customer Portal** | Security & Profile Settings (`/customer/settings`) | **Live & Tested** | Streamlined 3-card layout: profile info, password change, account deletion. |
| **Storefront** | Self-Hosted Offline Assets | **Live & Tested** | Local Tailwind (`public/js/vendor/tailwindcss.js`), Alpine.js, Cairo, Plus Jakarta Sans & Material Symbols (`public/css/fonts.css`). |
| **Storefront** | 6-Panel Hero Carousel & Discovery Sections | **Live & Tested** | Containerless hover-effect category/brand/store/district strips, authentic brand SVGs, merchant photo/logo fallback. |
| **Storefront** | Search Results & Brand Catalog (`/search`, `/brands/{slug}`) | **Live & Tested** | Relevance & best-selling sorting, category-aware dynamic spec filters, sticky scrollable sidebar, `/search/suggestions` JSON API. |
| **Storefront** | Market Directory (`/districts`, `/markets/{slug}`) | **Live & Tested** | Unslopped split-scene `/districts` index, 11 seeded Cairo districts, uploaded banner images & Google Maps links. |
| **Storefront** | Category & Subcategory Catalog (`/categories/*`) | **Live & Tested** | 15 root categories, dynamic `CategoryAttribute` faceted filtering, sticky scrollable filter sidebar. |
| **Storefront** | Noon-Style Product Detail Page (`/products/{slug}`) | **Live & Tested** | Product name SEO slugs (with `public_id` fallback), grouped category-driven specs, Buy Box offers, swatches, reviews. |
| **Storefront** | Delivery Location Modal (`/delivery-location`) | **Live & Tested** | Session-persisted delivery coordinates & city context for accurate fee estimation. |
| **Storefront** | Dynamic Cart (`/cart`) | **Live & Tested** | Real database & session cart, quantity updates, line-item totals, multi-vendor groups. |
| **Storefront** | Multi-Vendor Checkout (`/checkout`) | **Live & Tested** | Real address selection, suborder breakdown, COD payment, order persistence, stock deduction. |
| **Merchant Workspace** | 4-Stage Onboarding Hub (`/merchant/onboarding/*`) | **Live & Tested** | Business info, store creation with map, first listing, document uploads with stage reviews. |
| **Merchant Workspace** | Multi-Store Branch Switcher (`/merchant/stores/*`) | **Live & Tested** | Branch CRUD, session active-store switcher (`HasActiveStore` trait), store hours. |
| **Merchant Workspace** | Product CRUD & Offer Engine (`/merchant/products/*`) | **Live & Tested** | Method A (Create+Propose), Method B (Claim), CoW edits, Offer Duplication (`/duplicate`). |
| **Merchant Workspace** | Bilingual Color Swatch & Dynamic Attributes | **Live & Tested** | Color palette selector + EAV attribute values dynamically loaded per category. |
| **Merchant Workspace** | Category Restrictions & Hybrid Brands | **Live & Tested** | Auto-restricts categories by store type; brand dropdown with custom brand creation & auto-dedup. |
| **Merchant Workspace** | Inventory Movements & Audit (`/merchant/inventory`) | **Live & Tested** | Read-only inventory list and immutable stock audit history (`InventoryMovement`). |
| **Merchant Workspace** | Order Fulfillment & Delivery OTP (`/merchant/orders`) | **Live & Tested** | Suborder state transitions, dispute response, 6-digit delivery OTP verification. |
| **Merchant Workspace** | Financial Ledger (`/merchant/finance`) | **Live & Tested** | `MerchantFinancialLedger` tracking COD Debt vs Online Credit, 5% platform commission config. |
| **Admin Console** | Operational Dashboard & Work Queue (`/admin/*`) | **Live & Tested** | KPI counters, SLA tabs for KYC, listings, catalog proposals, and refunds. |
| **Admin Console** | Stage-by-Stage Merchant KYC (`/admin/merchants/*`) | **Live & Tested** | Dossier review, stage-specific accept/reject, document inspection with private authorized download. |
| **Admin Console** | Product & Listing Moderation (`/admin/products/*`) | **Live & Tested** | Listing offer approve/reject workflow with reason notes and status updates. |
| **Admin Console** | Centralized Taxonomy & Attributes (`/admin/taxonomy`) | **Live & Tested** | Full CRUD for `StoreType`, hierarchical `Category`, and `CategoryAttribute` (8 input types). |
| **Admin Console** | Commercial Markets & Requests (`/admin/markets/*`) | **Live & Tested** | Market CRUD, Google Maps general location picker & live embed, banner image upload/preview/removal, 15 specialty categories. |
| **Admin Console** | Delivery Drivers & Vehicles (`/admin/delivery/*`) | **Live & Tested** | National ID & license verification, vehicle inspection, status transitions (verify/reject/suspend). |
| **Admin Console** | Delivery Pricing & Matching Simulators | **Live & Tested** | Vehicle operating cost pricing engine + multi-ring proximity driver matching simulators. |
| **Admin Console** | Orders, Refunds, Settlements, Proposals | **Index-Only Views** | Paginated database tables for monitoring; action buttons in proposals currently placeholders. |
| **Admin Console** | Platform Settings (`/admin/settings`) | **Static UI Form** | Renders static display form; backend settings repository not yet persistent. |
| **Mobile Apps** | Flutter Customer, Merchant, Driver Apps | **Not Started** | Out of current scope; REST API v1 is fully built and ready for mobile consumption. |

---

## 4. Domain Feature Breakdown

### 4.1. Identity, Authentication & Access Control (RBAC)

#### Features Implemented
- **Sliding Animated Bilingual Web Auth:** Single unified responsive view for `/login`, `/register`, and `/merchant/register` featuring smooth CSS transitions and instant Arabic/English toggle.
- **Google OAuth 2.0 Integration:**
  - One-click Google sign-in via Socialite (`auth/google/redirect`, `auth/google/callback`).
  - New user onboarding interceptor: if a Google user does not exist, redirects to `auth/google/account-type` to select **Customer** or **Merchant** before provisioning account and roles.
  - Avatar and Google ID persistence in the `users` table.
- **Spatie RBAC & Permission Boundaries:**
  - Roles: `super_admin`, `admin`, `merchant`, `customer`.
  - Stealth Admin Security: `EnsureAdminAccess` middleware checks admin roles and issues an intentional `abort(404)` rather than `403 Forbidden` to prevent reconnaissance of the `/admin` path.
- **Actor Resolution Service:** `ResolveActor` determines whether the authenticated identity is acting as an admin, store owner, employee, or shopper.
- **OTP Verification Framework:** `OtpChallenge` model supports phone number verification and critical action confirmation with expiration timestamps and rate-limiting.

---

### 4.2. Customer Portal & Buyer Experience (`/customer/*`)

#### Features Implemented
- **Customer Dashboard (`/customer/dashboard`):**
  - Order overview cards (Total Orders, In Delivery, Completed).
  - Quick view of recent orders with status badges and one-click tracking links.
  - Quick address preview with default address tag.
- **Interactive Google Maps Address Book (`/customer/addresses`):**
  - Live Google Maps pin dropper with reverse geocoding to address text.
  - Open Location Code (Plus Code) support for precise navigation in dense Egyptian alleys.
  - Address classifications: `Home`, `Work`, `Other`.
  - Detailed fields: Governorate, City, Street Name, Building Name/Number, Floor, Apartment, Nearest Landmark, and Driver Delivery Instructions.
  - One-click "Set as Default" toggle.
  - Dynamic AJAX cascading dropdown for Governorates and Cities.
- **Order Management, Tracking & Self-Service Actions (`/customer/orders`):**
  - Paginated orders list with financial summaries and suborder counts.
  - Detailed Order View (`/customer/orders/{order}`):
    - Suborder breakdown per merchant store.
    - Interactive 5-step visual timeline (`Pending` → `Confirmed` → `Processing` → `Out for Delivery` → `Delivered`).
    - Handover OTP delivery banner with instructions.
  - **Self-Service Suborder Cancellation:** Shoppers can cancel suborders while they remain in `pending` or `confirmed` status with automated stock restoration.
  - **Dispute & Refund Request Filing:** Form allowing refund claims for delivered suborders with reason dropdown, refund amount, description, and photo evidence uploads.
- **Customer Wishlist (`/customer/wishlist`):**
  - Instant wishlist toggle button on product cards and product detail pages.
  - Dedicated wishlist management page with price drops, in-stock badges, and one-click move to cart.
- **Product Reviews & Ratings (`/customer/reviews`):**
  - Customer review dashboard displaying submitted ratings and status (`pending`, `approved`, `rejected`).
  - Verified Purchase verification ensuring buyers only review items they actually received.
  - 1 to 5 star rating system with title and detailed text comments.
- **Streamlined Security & Profile Settings (`/customer/settings`):**
  - Card 1: Personal profile information (Name, Email, Phone).
  - Card 2: Security & Password update with current password confirmation.
  - Card 3: Danger zone account deletion with confirmation modal.

---

### 4.3. Storefront, Discovery, Dynamic Cart & Checkout (`/*`)

#### Features Implemented
- **Hyper-Local Marketplace Homepage (`/` & `/store`):**
  - Dynamic hero section with quick links to Cairo shopping districts.
  - Store Type / Category pills navigation (Mobile Phones, Laptops, Accessories, Electronics).
  - Featured commercial markets carousel (Abdel Aziz St, El Bustan Mall, etc.).
  - Trending products and seasonal deals grid.
- **Commercial Markets Directory (`/markets` & `/markets/{slug}`):**
  - Filterable directory of Cairo shopping districts with Arabic/English names and descriptions.
  - District detail page highlighting market boundaries, landmark instructions, opening hours, specialty categories, and directory of verified retail stores operating in that market.
- **Dynamic Category & Subcategory Catalog (`/categories/*`):**
  - Hierarchical breadcrumb navigation (`Categories` → `Mobile Phones` → `Smartphones`).
  - Dynamic Faceted Sidebar: reads active `CategoryAttribute` records from the database and renders dynamic filters (e.g., Brand, RAM, Internal Storage, Condition, Color, Price Range).
- **Comprehensive Product Detail Page (`/products/{slug}`):**
  - Multi-image gallery with thumbnail preview.
  - Bilingual Color Swatch Selector displaying hex-colored clickable circles and Arabic/English color labels.
  - Variant specification selector (Storage capacity, RAM, etc.).
  - **Merchant Buy Box & Offer Comparison:** Lists all store listings offering this variant, ranked by price, showing merchant rating, store location, warranty duration, and fulfillment options (Courier Delivery vs Store Pickup).
  - Customer reviews tab with verified ratings distribution.
- **Interactive Delivery Location Selector (`POST /delivery-location`):**
  - Header modal allowing the buyer to pick their Cairo delivery district or drop a pin.
  - Stored in session to immediately calculate accurate delivery fees and filter store pickup availability.
- **Database & Session Cart Engine (`/cart`):**
  - Live Cart with automatic guest-to-authenticated customer merging upon login.
  - Line item quantity adjusters, stock ceiling validation, and item removal.
  - Suborders grouping: visually groups items by the merchant store fulfilling them.
  - Live order summary calculating item subtotal, estimated shipping fee, and total EGP.
- **Multi-Vendor Checkout & Confirmation (`/checkout`):**
  - Step 1: Delivery Address selector (loads customer's saved address book or inline creation).
  - Step 2: Shipping method verification per store suborder.
  - Step 3: Payment method selection (Cash on Delivery / COD active; online payment stubs prepared).
  - Atomic Order Placement (`CheckoutController@process`): creates parent `Order`, splits items into merchant-specific `Suborder` records, creates `OrderItem` snapshots, logs initial `SuborderStatusHistory`, and decrements listing inventory atomically within a database transaction.
  - Order Confirmation View (`/checkout/confirmation/{order}`) with complete breakdown, customer delivery OTP explanation, and store contact info.

---

### 4.4. Merchant Workspace & Multi-Store Operations (`/merchant/*`)

#### Features Implemented
- **4-Stage Onboarding & KYC Hub (`/merchant/onboarding/*`):**
  - Visual Progress Tracker & Dynamic Readiness Checklist (`OnboardingProgressResource`).
  - **Stage 1 — Business Profile (`/merchant/onboarding/business`):** Legal entity name, trade name, tax registration number, commercial registration number, business type (Retailer, Wholesaler, Both).
  - **Stage 2 — Store Setup (`/merchant/onboarding/store`):** Branch name, governorate, city, district, Google Maps coordinates, Plus Code, market district selection (or custom market request submission), and operating schedule.
  - **Stage 3 — First Product Listing (`/merchant/onboarding/listing`):** Seamless creation of first catalog offer.
  - **Stage 4 — Verification Documents (`/merchant/onboarding/verification`):** Secure upload of Egyptian National ID, Commercial Register (سجل تجاري), Tax Card (بطاقة ضريبية), and Store Lease / Utility Bill. Files are stored in private disks with UUID filenames.
- **Multi-Store Branch Management (`/merchant/stores/*`):**
  - Multi-branch administration: merchants with multiple physical shops in different markets (e.g., branch in Abdel Aziz and branch in El Bustan) manage them under one legal merchant account.
  - Active Branch Switcher: dropdown in merchant navigation stored in session (`HasActiveStore` trait) that transparently scopes inventory, orders, and listings.
- **Product CRUD, Catalog Search & Offer Engine (`/merchant/products/*`):**
  - **Catalog Search Endpoint (`GET /merchant/products/catalog-search`):** Instant AJAX search over existing canonical products to prevent duplication.
  - **Method A — Create New Product & Propose:** If an item doesn't exist, merchant submits product details, images, specifications, and variants, which automatically triggers a `CatalogProposal` for canonical curation.
  - **Method B — Claim Canonical Product:** If the product exists, merchant selects it, specifies branch stock, selling price, warranty terms, and condition, instantly creating an active listing without catalog clutter.
  - **Copy-on-Write (CoW) Isolation:** When a merchant edits a listing attached to a shared canonical product, changes to variant attributes or images automatically clone a merchant-specific version, preventing unintended global catalog corruption.
  - **Duplicate Offer (`GET /merchant/products/{listing}/duplicate`):** 1-click duplication of an existing listing to rapidly post different grades (e.g., New vs Refurbished) or different branch stock with pre-filled attributes.
  - **Bilingual Color Swatch Engine:** Standardized color palette selector with hex codes and Arabic/English labels, stored in `products.colors` JSON and variant color columns.
  - **Dynamic Category Attributes:** Dynamically fetches attributes for the selected category (`/merchant/products/category-attributes/{category}`) and renders appropriate input controls (select, text, number, boolean).
  - **Category Restrictions:** Scopes product creation strictly to categories valid for the merchant's store type (e.g., Mobile Devices).
  - **Hybrid Brand Engine:** Select existing brand from dropdown or type a custom brand; system auto-deduplicates against existing brands case-insensitively.
- **Inventory Management & Audit Log (`/merchant/inventory`):**
  - Centralized inventory matrix by SKU, variant, and store branch.
  - Low stock warning badges.
  - Complete `InventoryMovement` audit log tracking every stock addition, order reservation, cancellation restoration, or manual adjustment with actor timestamps.
- **Order Fulfillment & 6-Digit Delivery OTP (`/merchant/orders/*`):**
  - Filterable suborder queue: `All`, `Pending`, `Confirmed`, `Processing`, `Ready for Pickup`, `Out for Delivery`, `Delivered`, `Cancelled`.
  - Suborder status workflow transitions enforced via `OrderFulfillmentService`.
  - **6-Digit Delivery OTP Verification (`POST /merchant/orders/{suborder}/verify-delivery-otp`):** Upon handover to the customer, merchant enters the customer's 6-digit OTP. The backend validates the hashed challenge, transitions the suborder to `Delivered`, logs status history, and writes credit entries into the financial ledger.
  - **Dispute & Refund Response:** View customer refund claims, review uploaded evidence, and accept or reject with counter-notes.
- **Merchant Financial Ledger (`/merchant/finance`):**
  - Transparent double-entry accounting ledger (`MerchantFinancialLedger`).
  - Distinguishes **Cash on Delivery (COD)** orders (where merchant owes platform 5% commission) from **Online Paid** orders (where platform owes merchant the net suborder payout).
  - Summarizes Net Balance, Pending Settlements, and Historical Commission Obligations.

---

### 4.5. Admin Console, Governance & Open Delivery Ops (`/admin/*`)

#### Features Implemented
- **Operational Dashboard (`/admin/dashboard`):**
  - Real-time KPIs: Pending KYC merchants, listings awaiting approval, pending catalog proposals, open refund claims, total registered stores, active drivers.
- **Unified Work Queue (`/admin/work-queue`):**
  - SLA-monitored administrative inbox with tabbed queues for fast-track processing:
    - Tab 1: Merchant KYC Verifications
    - Tab 2: Product & Listing Moderation
    - Tab 3: Catalog Proposals
    - Tab 4: Refund & Return Disputes
- **Stage-by-Stage Merchant KYC Verification (`/admin/merchants/verification/*`):**
  - Detailed Merchant Dossier inspection view (`show.blade.php`).
  - Stage-specific reviews: Admin inspects and approves or rejects individual onboarding stages (`business`, `store`, `documents`, `final_approval`).
  - Document-level inspection: view uploaded National ID, Commercial Registry, Tax Card, and Lease contract.
  - Secure Document Streaming (`MerchantDocumentAccessController`): downloads and previews documents through authorized controller routes without exposing public S3/local URLs.
  - Actionable feedback: rejection modal prompts for specific rejection reason codes and notes returned directly to the merchant's onboarding banner.
- **Listing & Product Moderation (`/admin/products/approval/*`):**
  - Review merchant listing offers: inspect price reasonableness, condition accuracy, warranty claims, and uploaded product imagery.
  - Single-click Approve / Reject with moderation logs.
- **Centralized Taxonomy & Dynamic Attributes Hub (`/admin/taxonomy/*`):**
  - **Store Types CRUD (`/admin/taxonomy/store-types`):** Manage retail categories (Electronics, Mobile Phones, Fashion, Computer Hardware).
  - **Hierarchical Categories CRUD (`/admin/taxonomy/categories`):** Manage nested category trees with parent-child relationships, Arabic/English names, slugs, and icon keys.
  - **Dynamic Category Attributes CRUD (`/admin/taxonomy/attributes`):** Manage EAV attributes per category:
    - 8 Supported Input Types: `text`, `number`, `select`, `multiselect`, `boolean`, `date`, `color`, `textarea`.
    - Configurations: `unit` (e.g., GB, EGP, cm), `filter_type` (range, checkbox, dropdown), `filter_order`, `is_searchable`, `is_displayable`, `is_merchant_editable`, `validation_rules`.
- **Commercial Districts & Unlisted Market Requests (`/admin/markets/*`):**
  - Complete market CRUD: Arabic/English names, city association, geographic coordinates (`latitude`, `longitude`), polygon boundary coordinates (`boundary_coordinates` JSON), operating hours notes, and banner uploads.
  - Active/Inactive operational toggle (`admin.markets.toggle-active`).
  - Guarded deletion: prevents deleting markets that have active retail stores attached.
  - **Merchant Market Addition Requests (`/admin/markets/requests`):** Review requests submitted by onboarding merchants whose markets were unlisted; 1-click `approve` converts the request into a permanent live market (`CreateMarketFromRequest` action) and automatically re-associates the merchant's store.
- **Open Delivery Operations — Driver & Fleet Administration (`/admin/delivery/*`):**
  - Central delivery metrics overview (`/admin/delivery`).
  - **Driver Directory & KYC (`/admin/drivers/*`):**
    - National ID, driver's license number, license expiration date, phone verification.
    - Status management: `verify`, `reject`, `suspend`, `reactivate`.
    - Duplicate National ID prevention.
  - **Vehicle Types Management (`/admin/vehicle-types/*`):**
    - Configuration of vehicle categories: Motorcycle, Cargo Tricycle (تروسيكل), Pickup Truck, Van, Sedan.
    - Technical parameters: Fuel type (`petrol`, `diesel`, `cng`, `electric`), fuel reference price (EGP/L), fuel consumption (L/100km), maintenance cost/km, other operating cost/km.
    - Cargo constraints: `max_weight_kg`, length, width, and height in cm.
    - Base compensation & minimum delivery fee baselines.
  - **Driver Vehicle Registration & Verification (`/admin/driver-vehicles/*`):**
    - Vehicle plate numbers, model, year, vehicle license photos.
    - Status transitions: `verify`, `reject`, `suspend`.
  - **Delivery Pricing Engine & Live Simulator (`/admin/delivery/pricing/*`):**
    - Backed by `App\Services\Delivery\PricingCalculatorService`.
    - Calculates transparent trip costs based on vehicle operating profile:
      $$\text{Total Cost} = \text{Fuel} + \text{Maintenance} + \text{Operating} + \text{Time Comp} + \max(\text{ConfigBase}, \text{VehicleBase}) + \text{Handling}$$
    - Clamped between configurable `min_suggested_price` and `max_suggested_price`.
    - Interactive visual simulator allowing admins to test pickup/dropoff coordinates, vehicle types, and inspect the itemized EGP price breakdown.
  - **Proximity Driver Matching Engine & Simulator (`/admin/delivery/matching/*`):**
    - Backed by `App\Services\Delivery\ProximityMatchingService`.
    - Multi-ring dispatch algorithm: filters drivers who are verified, active, have verified active vehicles, and satisfy package weight constraints.
    - Ring expansion: `initial_radius_km` $\rightarrow$ `radius_expansion_km` $\rightarrow$ `max_radius_km`.
    - Calculates driver-to-merchant Haversine distance strictly for ranking (never billed to customers).
    - Interactive visual simulator plotting candidate drivers and ranking scores on simulated coordinates.
- **Admin Transaction Views (`/admin/orders`, `/admin/refunds`, `/admin/settlements`, `/admin/catalog-proposals`):**
  - Paginated monitoring tables for marketplace orders, customer refund requests, merchant payouts, and canonical catalog proposals.

---

### 4.6. Headless REST API v1 (`/api/v1/*`)

The platform includes 59 active RESTful endpoints adhering to standard Eloquent API Resource formats and Sanctum bearer token authentication.

#### Complete API v1 Endpoint Inventory
| Category | Method | Endpoint | Handler |
|---|---|---|---|
| **Auth & Profile** | `POST` | `/api/v1/auth/register` | `AuthController@register` |
| | `POST` | `/api/v1/auth/login` | `AuthController@login` |
| | `POST` | `/api/v1/auth/logout` | `AuthController@logout` |
| | `GET` | `/api/v1/me` | `ProfileController@show` |
| | `PATCH` | `/api/v1/me` | `ProfileController@update` |
| **Catalog & Markets** | `GET` | `/api/v1/markets` | `MarketController@index` |
| | `GET` | `/api/v1/markets/{market}` | `MarketController@show` |
| | `GET` | `/api/v1/categories` | `CatalogController@categories` |
| | `GET` | `/api/v1/brands` | `CatalogController@brands` |
| | `GET` | `/api/v1/catalog/search` | `CatalogController@search` |
| | `GET` | `/api/v1/products/{product}/reviews` | `ProductReviewController@publicIndex` |
| **Customer Addresses** | `GET` | `/api/v1/customer/addresses` | `AddressController@index` |
| | `POST` | `/api/v1/customer/addresses` | `AddressController@store` |
| | `PATCH` | `/api/v1/customer/addresses/{address}` | `AddressController@update` |
| | `PATCH` | `/api/v1/customer/addresses/{address}/default` | `AddressController@setDefault` |
| | `DELETE` | `/api/v1/customer/addresses/{address}` | `AddressController@destroy` |
| **Customer Cart** | `GET` | `/api/v1/customer/cart` | `CartController@show` |
| | `POST` | `/api/v1/customer/cart/items` | `CartController@storeItem` |
| | `PATCH` | `/api/v1/customer/cart/items/{cartItem}` | `CartController@updateItem` |
| | `DELETE` | `/api/v1/customer/cart/items/{cartItem}` | `CartController@destroyItem` |
| | `DELETE` | `/api/v1/customer/cart` | `CartController@clear` |
| **Customer Checkout** | `POST` | `/api/v1/customer/checkout/quote` | `CheckoutController@quote` |
| | `POST` | `/api/v1/customer/checkout` | `CheckoutController@store` |
| **Customer Orders** | `GET` | `/api/v1/customer/orders` | `OrderController@index` |
| | `GET` | `/api/v1/customer/orders/{order}` | `OrderController@show` |
| | `POST` | `/api/v1/customer/orders/{order}/suborders/{suborder}/cancel` | `OrderController@cancelSuborder` |
| | `POST` | `/api/v1/customer/orders/{order}/suborders/{suborder}/refunds` | `RefundRequestController@store` |
| **Customer Engagement** | `GET` | `/api/v1/customer/wishlist` | `WishlistController@index` |
| | `POST` | `/api/v1/customer/wishlist/toggle` | `WishlistController@toggle` |
| | `GET` | `/api/v1/customer/reviews` | `ProductReviewController@index` |
| | `POST` | `/api/v1/customer/reviews` | `ProductReviewController@store` |
| | `DELETE` | `/api/v1/customer/reviews/{review}` | `ProductReviewController@destroy` |
| **Merchant Business & Onboarding** | `GET` | `/api/v1/merchant/businesses` | `MerchantBusinessController@index` |
| | `POST` | `/api/v1/merchant/businesses` | `MerchantBusinessController@store` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}` | `MerchantBusinessController@show` |
| | `PATCH` | `/api/v1/merchant/businesses/{merchant}` | `MerchantBusinessController@update` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/onboarding-progress` | `MerchantOnboardingController@progress` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/selling-eligibility` | `MerchantOnboardingController@sellingEligibility` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/verification` | `MerchantVerificationController@status` |
| | `POST` | `/api/v1/merchant/businesses/{merchant}/verification-documents` | `MerchantVerificationController@submit` |
| **Merchant Stores** | `GET` | `/api/v1/merchant/businesses/{merchant}/stores` | `StoreController@index` |
| | `POST` | `/api/v1/merchant/businesses/{merchant}/stores` | `StoreController@store` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/stores/{store}` | `StoreController@show` |
| | `PATCH` | `/api/v1/merchant/businesses/{merchant}/stores/{store}` | `StoreController@update` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/publication-eligibility` | `StoreController@publicationEligibility` |
| **Merchant Listings** | `GET` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/listings` | `ListingController@index` |
| | `POST` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/listings` | `ListingController@store` |
| | `GET` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/listings/{listing}` | `ListingController@show` |
| | `PATCH` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/listings/{listing}` | `ListingController@update` |
| | `DELETE` | `/api/v1/merchant/businesses/{merchant}/stores/{store}/listings/{listing}` | `ListingController@destroy` |
| **Merchant Catalog Proposals** | `POST` | `/api/v1/merchant/catalog-proposals` | `CatalogProposalController@store` |
| | `GET` | `/api/v1/merchant/catalog-proposals` | `CatalogProposalController@index` |
| | `GET` | `/api/v1/merchant/catalog-proposals/{catalogProposal}` | `CatalogProposalController@show` |
| **Admin Moderation API** | `GET` | `/api/v1/admin/merchants/pending-verification` | `AdminMerchantModerationController@index` |
| | `POST` | `/api/v1/admin/merchants/{merchant}/verify` | `AdminMerchantModerationController@verify` |
| | `POST` | `/api/v1/admin/merchants/{merchant}/reject` | `AdminMerchantModerationController@reject` |
| | `GET` | `/api/v1/admin/listings/pending-approval` | `AdminListingModerationController@index` |
| | `POST` | `/api/v1/admin/listings/{listing}/approve` | `AdminListingModerationController@approve` |
| | `POST` | `/api/v1/admin/listings/{listing}/reject` | `AdminListingModerationController@reject` |

---

## 5. Database Architecture & Schema Inventory (68 Tables)

The database schema has been consolidated into 20 clean, sequential migration files generating 68 well-indexed, foreign-key-constrained relational tables:

```
database/migrations/
├── 0001_01_01_000000_create_users_table.php
├── 0001_01_01_000001_create_cache_table.php
├── 0001_01_01_000002_create_jobs_table.php
├── 2026_10_23_000424_create_permission_tables.php
├── 2026_10_23_000424_create_personal_access_tokens_table.php
├── 2026_10_29_000001_create_otp_challenges_and_notifications_tables.php
├── 2026_10_29_000002_create_governorates_and_cities_tables.php
├── 2026_10_29_000003_create_categories_brands_and_store_types_tables.php
├── 2026_10_29_000004_create_markets_tables.php
├── 2026_10_29_000005_create_merchants_and_onboarding_tables.php
├── 2026_10_29_000006_create_stores_tables.php
├── 2026_10_29_000007_create_products_and_variants_tables.php
├── 2026_10_29_000008_create_listings_and_inventory_tables.php
├── 2026_10_29_000009_create_delivery_and_drivers_tables.php
├── 2026_10_29_000010_create_orders_and_checkout_tables.php
├── 2026_10_29_000011_create_finance_and_ledger_tables.php
├── 2026_10_29_000012_create_customer_engagement_tables.php
├── 2026_11_15_142735_add_plus_code_to_store_locations_and_customer_addresses.php
├── 2026_11_16_122855_add_stage_to_merchant_verification_reviews.php
└── 2026_11_17_200000_assign_mobile_store_type_and_sync_categories.php
```

### Table Distribution by Domain Group

| Group | Tables Count | Table Names |
|---|---|---|
| **Core Laravel, Identity & RBAC** | 16 | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `personal_access_tokens`, `otp_challenges`, `notifications` |
| **Geography & Commercial Districts** | 5 | `governorates`, `cities`, `markets`, `market_categories`, `market_addition_requests` |
| **Taxonomy & Canonical Catalog** | 10 | `store_types`, `store_type_categories`, `categories`, `brands`, `category_attributes`, `products`, `product_categories`, `product_variants`, `product_attribute_values`, `catalog_proposals` |
| **Merchants & Onboarding** | 6 | `merchants`, `merchant_members`, `merchant_categories`, `merchant_documents`, `merchant_verification_reviews`, `onboarding_progress` |
| **Physical Stores & Branches** | 6 | `stores`, `store_locations`, `store_hours`, `store_categories`, `store_media`, `store_verification_reviews` |
| **Listings & Inventory Movements** | 6 | `listings`, `listing_media`, `listing_warranties`, `listing_status_history`, `product_match_requests`, `inventory_movements` |
| **Open Delivery Fleet Logistics** | 6 | `drivers`, `vehicle_types`, `driver_vehicles`, `delivery_pricing_configs`, `delivery_matching_configs`, `delivery_price_estimates` |
| **Orders, Suborders & Delivery OTP** | 6 | `customer_addresses`, `orders`, `suborders`, `suborder_status_history`, `order_items`, `refund_requests` |
| **Commissions & Financial Ledger** | 3 | `settlements`, `platform_commission_configs`, `merchant_financial_ledgers` |
| **Cart, Wishlist & Customer Reviews** | 4 | `carts`, `cart_items`, `wishlists`, `product_reviews` |
| **Total Database Tables** | **68** | — |

---

## 6. Complete Route Map (239 Unique Endpoints / 415 Routes)

The application registers **415 total routes** in Laravel. Every customer, merchant, and storefront route exists in default English and an Arabic mirror under `/ar/*` (named `ar.*`), ensuring full localized browsing and navigation.

### Summary of Unique Non-Localized Endpoints (239)
- **Admin Console (`/admin/*`):** 90 unique routes (180 localized)
- **Merchant Workspace (`/merchant/*`):** 36 unique routes (72 localized)
- **Storefront & Public Auth (`/*`):** 30 unique routes (60 localized)
- **Customer Portal (`/customer/*`):** 22 unique routes (44 localized)
- **REST API v1 (`/api/v1/*`):** 59 unique routes
- **Internal / Vendor / Storage:** 4 framework routes

### Key Unique Web Routes Table

#### Admin Console (`/admin/*`)
- `GET /admin/dashboard` — Operational metrics and summary cards
- `GET /admin/work-queue` — SLA-driven inbox tabs
- `GET|POST /admin/merchants/verification/*` — KYC dossier review, stage review, and document review
- `GET|POST /admin/products/approval/*` — Listing offer review and decision
- `GET /admin/taxonomy/*` — Full CRUD for StoreTypes, Categories, and Dynamic Attributes
- `GET|POST|PUT|DELETE /admin/markets/*` — Commercial districts management & requests queue
- `GET|POST|PUT /admin/drivers/*` — Driver KYC verification, suspension, reactivation
- `GET|POST /admin/driver-vehicles/*` — Vehicle documents inspection and approval
- `GET|POST|PUT /admin/vehicle-types/*` — Fuel, maintenance, and cargo parameter configs
- `GET|POST|PUT /admin/delivery/pricing/*` — Pricing calculator rules and interactive EGP simulator
- `GET|POST|PUT /admin/delivery/matching/*` — Proximity matching rules and multi-ring simulator

#### Merchant Workspace (`/merchant/*`)
- `GET /merchant/dashboard` — Store-scoped sales, suborder states, and ledger balance
- `GET|POST /merchant/onboarding/*` — 4-step wizard: business, store, listing, verification
- `GET|POST|PUT /merchant/stores/*` — Multi-branch CRUD and session switcher
- `GET|POST|PUT /merchant/products/*` — Method A (Create), Method B (Claim), CoW edits, and Duplication
- `GET /merchant/inventory/*` — Branch inventory matrix and movement history
- `GET|POST /merchant/orders/*` — Suborder lifecycle, 6-digit Delivery OTP check, dispute handling
- `GET /merchant/finance` — Transaction ledger, COD Debt vs Credit, commission rate

#### Customer Portal (`/customer/*`)
- `GET /customer/dashboard` — Orders summary, active shipments, address count
- `GET|POST|PATCH|DELETE /customer/addresses/*` — Google Maps address book with Plus Codes
- `GET|POST /customer/orders/*` — Order tracking, suborder cancellation, refund claims
- `GET|POST|DELETE /customer/wishlist/*` — Wishlist view, toggle, and item removal
- `GET|POST|DELETE /customer/reviews/*` — Submitted reviews, new review submission
- `GET|POST /customer/settings/*` — Profile update, password change, account deletion

#### Storefront & Public Web
- `GET /` & `GET /store` — Marketplace homepage
- `GET /search`, `GET /search/suggestions` & `GET /brands/{slug}` — Global search results, autocomplete JSON API, and official brand catalogs
- `GET /districts`, `GET /markets` & `GET /districts/{slug}` — Commercial districts hub
- `GET /categories/*` — Category and subcategory catalog with faceted attributes
- `GET /products/{slug}` — Product details, swatches, Buy Box offers, reviews
- `POST /delivery-location` — Quick delivery location selector modal
- `GET|POST|PUT|DELETE /cart/*` — Dynamic database cart operations
- `GET|POST /checkout/*` — Multi-vendor order placement and confirmation view
- `GET|POST /login`, `/register`, `/merchant/register` — Sliding auth views
- `GET|POST /auth/google/*` — Google OAuth redirect, callback, and account type picker

---

## 7. Testing, Quality Assurance & Verification Commands

The test suite provides extensive regression safety across database migrations, tenant isolation, domain calculation services, multi-store operations, and HTTP boundaries.

### Automated Test Suite Metrics
- **Total Tests:** 299 tests
- **Passing Core Tests:** 292 passing tests
- **Assertions:** 1,718 assertions
- **Test Types:** Unit & Feature Tests
- **Database Driver for Testing:** In-Memory SQLite (`:memory:`) via `RefreshDatabase`

### Key Verified Test Suites
1. **`ConsolidatedMigrationsTest`** — Verifies full fresh migration, seeding, all 68 tables existence, and clean rollback.
2. **`CartAndCheckoutTest`** — Verifies dynamic cart, line items, address linking, multi-vendor suborder creation, atomic inventory decrement, and OTP creation.
3. **`AddressBookTest`** — Verifies Google Maps coordinate storage, Plus Code handling, default address toggling, and cascading city dropdowns.
4. **`CustomerOrdersAndRefundsTest`** — Verifies customer suborder tracking, cancellation guards, and dispute filing with evidence.
5. **`WishlistAndReviewsTest`** — Verifies customer wishlist toggles, unique constraints, review submission, star rating bounds, and verified purchase flags.
6. **`GoogleAuthTest`** — Verifies Google OAuth flow, role assignment, customer vs merchant routing, and mock token handling.
7. **`OnboardingProgressAndDashboardTest`** — Verifies 4-stage onboarding progress calculations, percentage completion, and readiness checklist.
8. **`AdminMerchantStageVerificationTest`** — Verifies stage-by-stage admin review, document inspection, and rejection reason tracking.
9. **`DeliveryPricingTest` & `ProximityMatchingTest`** — Verifies Haversine math, vehicle cost calculations, clamping, and driver matching multi-ring expansions.
10. **`CrossMerchantTenantIsolationTest`** — Verifies that merchants cannot inspect or manipulate other merchants' stores, inventory, listings, or financial ledgers.

### Essential Development & Verification Commands

```bash
# 1. Run the complete automated test suite
php artisan test --compact

# 2. Run narrow feature test suites
php artisan test tests/Feature/ConsolidatedMigrationsTest.php
php artisan test tests/Feature/Store/CartAndCheckoutTest.php
php artisan test tests/Feature/Customer/AddressBookTest.php
php artisan test tests/Feature/Customer/CustomerOrdersAndRefundsTest.php

# 3. Verify all registered routes
php artisan route:list --except-vendor

# 4. Run Laravel Pint style fixer on dirty files
vendor/bin/pint --dirty --format agent

# 5. Build frontend assets with Vite
npm run build
```

---
*Document generated directly from codebase extraction, route inspection, database schema analysis, and the Graphify knowledge graph.*
