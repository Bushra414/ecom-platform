# Merchant Capabilities & Operations Guide — Shopping Streets Marketplace

**Shaabyati (شعبياتي) — Egypt Commercial Districts Layer**  
**Pilot District:** Abdel Aziz Street, Downtown Cairo  
**Target Audience:** Merchants, Store Owners, Platform Integrators, and Technical Team

---

## 1. Overview & Merchant Ecosystem

The **Shopping Streets Marketplace** bridges physical retail commerce with digital discovery across Egypt's most famous specialized commercial districts (such as Abdel Aziz Street for electronics and appliances, El Bustan Mall for computer hardware, and El Mosky for wholesale goods).

Merchants on the platform operate physical storefronts while managing digital catalogs, receiving customer orders, and expanding their customer reach. Every merchant interaction is available through both:
- **Web Merchant Hub:** Dedicated, responsive dark-orange portal (`/merchant/...` and `/ar/merchant/...`) supporting both English (LTR) and Arabic (RTL).
- **RESTful API v1:** Sanctum token-authenticated JSON endpoints (`/api/v1/merchant/...`) powering web, mobile (Flutter), and POS integrations.

---

## 2. Complete Merchant Lifecycle & Milestones

The merchant experience is organized into **3 distinct milestones** tracked in real time:

```mermaid
flowchart LR
    subgraph M1["Milestone 1: Registration"]
        A[Account Created] --> B[Business Entity]
        B --> C[Store Profile & Market]
    end

    subgraph M2["Milestone 2: Publication"]
        D[Physical Address & GPS] --> E[First Product Listed]
        E --> F[Listing Approved]
        F --> G[Store Goes Live / Public]
    end

    subgraph M3["Milestone 3: Online Selling"]
        H[Submit KYC Documents] --> I[Admin Verification Review]
        I --> J[Payment Provider Onboarding]
        J --> K[Online Checkout Enabled]
    end

    M1 --> M2 --> M3
```

---

## 3. Account Registration & Authentication

### What Merchants Can Do:
1. **Register as a Merchant:**
   - Sign up via the web registration page (`/merchant/register` or `/login` with the merchant toggle selected).
   - Register via API (`POST /api/v1/auth/register`) with `"role": "merchant"` or `"is_merchant": true`.
   - Accounts are automatically assigned the Spatie `merchant` permission role.
2. **Egyptian Mobile & Phone Verification:**
   - Register with standard Egyptian mobile numbers normalized to E.164 format (`+201XXXXXXXXX`).
   - Request and verify single-use, time-limited OTP codes managed by `OtpService` with attempt rate-limiting and resend cooldowns.
3. **Session & Device Token Management:**
   - Web session authentication with cookie protection and CSRF token verification.
   - Revocable Sanctum device tokens for mobile apps and headless integrations (`/api/v1/auth/login`, `/api/v1/auth/logout`).
4. **Dual Role Support:**
   - A merchant account can also browse, favorite items, and make purchases as a customer without needing a separate login account.

---

## 4. Merchant Business Entity Management

### What Merchants Can Do:
1. **Create Merchant Business Entities:**
   - Define a customer-facing `display_name` (e.g., "Al-Basha Electronics").
   - Record official `legal_name` (e.g., "Al-Basha Trading LLC") for commercial registration and tax filing.
   - Select primary business model:
     - `retail` — Direct-to-consumer sales.
     - `wholesale` — Bulk volume sales to retail stores and workshops.
     - `both` — Dual retail and wholesale pricing.
   - Associate primary and secondary industry categories (e.g., Mobile Phones, Home Appliances).
   - Upload business branding (logos, brand descriptions, and public profile info).
2. **Multi-Business Ownership:**
   - A single authenticated user can own or participate in multiple distinct merchant businesses.
   - All assets, inventories, and financials are isolated between businesses.
3. **Team & Staff Collaboration (`merchant_members`):**
   - Assign roles within a merchant business:
     - `owner` — Full administrative control, payment management, and entity configuration.
     - `manager` — Can manage stores, product listings, pricing, and order fulfillment.
     - `staff` / `clerk` — Daily inventory adjustments and order handling.
4. **Tenant Security & Data Isolation:**
   - Strict server-side policies (`MerchantPolicy`, `StorePolicy`, `ListingPolicy`) enforce multi-tenant isolation.
   - Merchant A cannot inspect, edit, or delete Merchant B's business, stores, listings, or documents (enforced by HTTP 403 Forbidden).

---

## 5. Physical Storefronts & Location Management

### What Merchants Can Do:
1. **Create Multiple Physical Storefronts:**
   - A single merchant business can operate multiple retail branches or warehouse showrooms.
   - Each store has bilingual naming (`name_ar`, `name_en`), branch descriptions, and contact info.
2. **Assign to Active Shopping Districts / Markets:**
   - Anchor stores to real-world commercial districts (e.g., Abdel Aziz Street, El Bustan Computer Center).
   - Only active, supported markets can host live stores.
3. **Set Physical Address & Geolocation Coordinates:**
   - Precise text address in Egypt (district, street, building number, landmark, floor/shop number).
   - Interactive map location picker saving GPS coordinates (`latitude`, `longitude`) for shopper map discovery and localized proximity searches.
4. **Store Communications & WhatsApp Integration:**
   - Public store customer service phone number.
   - Direct WhatsApp Business link allowing shoppers on the marketplace to tap and start a direct chat with the shop counter.
5. **Operating Hours Management:**
   - Specify weekly opening and closing schedules per day (`monday` through `sunday`).
   - Flag specific rest days (e.g., Friday morning closure, Sunday off).
6. **Storefront Media & Identity:**
   - Upload facade, showroom interior, and street sign photos so physical shoppers can readily identify the shop when walking down the commercial street.
7. **Request Addition of Unlisted Markets:**
   - If a merchant's physical market is not yet officially on the platform, they can submit a **Market Addition Request** directly from the store form without losing their store draft.

---

## 6. Shared Catalog & Product Listing Operations

Merchants do not have to write product descriptions or photograph specs from scratch. The platform uses a **Two-Tier Catalog Architecture**:
1. **Tier 1:** Canonical Master Catalog (centralized products, specs, and variants).
2. **Tier 2:** Merchant Listings (merchant's specific offer: price, inventory, condition, warranty).

### What Merchants Can Do:
1. **Search Master Product Catalog:**
   - Search by brand, model, barcode (GTIN), or keywords in Arabic and English (e.g., "Samsung A55", "iPhone 15 Pro", "Air Fryer 8L").
2. **Instant Canonical Listing Creation:**
   - Select the canonical product and target variant (e.g., Samsung Galaxy A55 — 256GB Black).
   - Inherits validated specs, high-resolution product imagery, brand attribution, and standardized categories.
3. **Customize Merchant-Specific Offer Details:**
   - **Price:** Set competitive price in Egyptian Pounds (`EGP`).
   - **Inventory:** Real-time in-stock unit count (`stock_quantity`).
   - **Condition:**
     - `new` — Brand new in sealed box (جديد).
     - `used` — Pre-owned unit inspected by merchant (مستعمل).
     - `refurbished` — Factory or workshop certified renewed unit (مجدد).
   - **Warranty:** Specify warranty coverage type (e.g., Official Agent Warranty, 14-day Store Replacement Guarantee, 1-Year Local Guarantee).
   - **Merchant Photos:** Optional custom photos showing the actual unit or box in the physical store.
4. **Propose New / Unlisted Products:**
   - If a product does not exist in the master catalog, the merchant can submit a **Product Proposal**.
   - Input basic category, brand, and model details to create a provisional product.
   - The provisional listing is saved as a draft and sent to catalog curators for matching or creation, preventing catalog fragmentation.
5. **Listing Lifecycle Control:**
   - `draft` — In preparation by merchant; hidden from marketplace.
   - `pending_review` — Submitted for moderation review.
   - `approved` — Verified and eligible for marketplace visibility.
   - `rejected` — Returned with actionable feedback and reviewer notes.
   - `suspended` — Temporarily hidden due to policy or stock concerns.

---

## 7. Store Publication & Visibility Engine

A store is **never** made visible merely because a registration form was filled. The platform enforces **5 Strict Server-Side Publication Rules** via `EvaluateStorePublicationEligibility`:

| Rule # | Requirement | Description |
| :---: | :--- | :--- |
| **1** | **Merchant Account Active** | The parent merchant business entity must be active (not banned or suspended). |
| **2** | **Store Profile Complete** | The store must have bilingual names, an assigned category, and a physical address. |
| **3** | **Active Market** | The assigned commercial district (e.g., Abdel Aziz Street) must be active. |
| **4** | **At Least 1 Approved Listing** | The store must have at least one product listing approved by moderators. |
| **5** | **Clean Standing** | Neither the store nor the merchant is suspended, penalized, or soft-deleted. |

### Automated Publication:
* The moment an administrator approves the merchant's first product listing, an internal event (`ListingDecisionMade`) fires.
* The listener (`ReevaluateStorePublicationOnListingApproval`) automatically re-checks the 5 rules.
* If eligible, the store's visibility is automatically flipped from `hidden` to **`public`**, and the merchant's milestone progress is updated!

---

## 8. Business Verification (KYC) & Document Compliance

To ensure customer trust and protect against counterfeit or unlicensed trade, merchants can verify their legal identity.

### What Merchants Can Do:
1. **Submit Official Business Documents:**
   - **National ID (بطاقة الرقم القومي):** Front and back copy of the shop owner or authorized legal representative.
   - **Commercial Register (السجل التجاري):** Valid Egyptian commercial registration certificate.
   - **Tax Card (البطاقة الضريبية):** Official Egyptian Tax Authority card.
2. **Private & Secure Storage:**
   - All verification files are saved to the isolated `private` disk (`app/private/...`).
   - Documents are **never** accessible via public URLs or search engines.
   - Only authorized compliance officers with `admin` or `super_admin` permissions can inspect documents.
3. **Track Real-Time Review Status:**
   - `not_submitted` — No documentation uploaded yet.
   - `pending` — Documents in review queue with administrative team.
   - `needs_changes` — Specific documents require re-upload with explanatory reviewer notes.
   - `approved` — Merchant identity successfully verified.
   - `rejected` — Submission rejected with detailed compliance reasoning.
4. **Interactive Resubmission:**
   - Review audit history and resubmit corrected files directly from `/merchant/onboarding/verification`.

---

## 9. Online Selling & Payment Activation

The marketplace separates **Public Discovery** from **Online Checkout**:
- **Public Discovery:** Shoppers can locate the store on the map, browse inventory, view store hours, call the shop, and chat on WhatsApp as soon as the store is published.
- **Online Checkout:** Customer online card payments and installment purchases are unlocked only when selling eligibility is satisfied.

### What Merchants Can Do:
1. **Evaluate Selling Eligibility:**
   - Real-time check through `EvaluateMerchantSellingEligibility`.
   - Identifies whether the merchant has approved KYC documents and an active payment gateway provider account.
2. **Payment Gateway Provider Onboarding:**
   - Connect merchant settlement account for payouts and online debit/credit card acceptance (e.g., Meeza, Visa, Mastercard, Fawry, Mobile Wallets).
   - Review payout status and banking details.

---

## 10. Merchant Onboarding Web Dashboard

The merchant web portal includes a dedicated milestone command center at `/merchant/onboarding`:

```
+--------------------------------------------------------------------------------+
|  [Onboarding Portal]  * Al-Basha Electronics                                  |
|  Welcome, Store Owner! Let's get your store ready for shoppers.                |
|                                                     [ Continue Setup  -> ]     |
+--------------------------------------------------------------------------------+
|  MILESTONE 1: MERCHANT REGISTRATION                                [Completed] |
|  [x] Phone verified   [x] Business Profile   [x] Store Created                 |
+--------------------------------------------------------------------------------+
|  MILESTONE 2: STORE PUBLICATION                             [Under Review]     |
|  [x] Address & GPS   [x] Product Listed   [o] Listing Approval  [o] Published  |
|  * Blocker: Your first product is in the moderation review queue.              |
+--------------------------------------------------------------------------------+
|  MILESTONE 3: ONLINE SELLING ACTIVATION                     [Action Required]  |
|  [o] Documents Uploaded  [o] Identity Approved  [o] Payment Gateway Connected  |
|                                                     [ Upload Documents -> ]    |
+--------------------------------------------------------------------------------+
```

### Contextual Actions Provided:
- **"Continue Store Setup"** — Takes merchant directly to complete uncompleted store details.
- **"Add / Manage Products"** — Opens catalog search and listing creation wizard.
- **"Submit Verification Documents"** — Navigates to the secure KYC file uploader.
- **"View Published Store"** — Links to the live marketplace storefront once published.

---

## 11. REST API Endpoint Reference

All merchant capabilities are exposed as clean REST endpoints under `/api/v1`:

### Public Discovery Endpoints
| HTTP Method | Route | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/markets` | List supported commercial districts and markets |
| `GET` | `/api/v1/categories` | Browse product categories hierarchy |
| `GET` | `/api/v1/brands` | Browse verified catalog brands |
| `GET` | `/api/v1/catalog/search` | Search shared master catalog (by name, brand, SKU) |

### Merchant Business & Team
| HTTP Method | Route | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/merchant/businesses` | List all businesses owned by or accessible to current user |
| `POST` | `/api/v1/merchant/businesses` | Create a new merchant business entity |
| `GET` | `/api/v1/merchant/businesses/{merchant}` | Retrieve business profile and settings |
| `PATCH` | `/api/v1/merchant/businesses/{merchant}` | Update business display name, legal name, or type |
| `GET` | `/api/v1/merchant/businesses/{merchant}/onboarding-progress` | Get complete 3-milestone progress breakdown |
| `GET` | `/api/v1/merchant/businesses/{merchant}/selling-eligibility` | Check selling activation status and blockers |

### Stores & Physical Locations
| HTTP Method | Route | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/merchant/businesses/{merchant}/stores` | List all physical storefronts under a business |
| `POST` | `/api/v1/merchant/businesses/{merchant}/stores` | Register a new physical store in an active market |
| `GET` | `/api/v1/merchant/stores/{store}` | View store details, location, and operating hours |
| `PATCH` | `/api/v1/merchant/stores/{store}` | Update store names, description, or contact phones |
| `POST` | `/api/v1/merchant/stores/{store}/location` | Save physical address and map GPS coordinates |
| `POST` | `/api/v1/merchant/stores/{store}/hours` | Save store opening/closing weekly schedule |
| `GET` | `/api/v1/merchant/stores/{store}/publication-eligibility` | Evaluates the 5 rules for public marketplace visibility |
| `POST` | `/api/v1/merchant/market-requests` | Propose addition of an unlisted commercial district |

### Catalog & Product Listings
| HTTP Method | Route | Description |
| :--- | :--- | :--- |
| `POST` | `/api/v1/merchant/businesses/{merchant}/catalog/proposals` | Propose a new provisional product for the catalog |
| `GET` | `/api/v1/merchant/stores/{store}/listings` | List all inventory offers in a specific store |
| `POST` | `/api/v1/merchant/stores/{store}/listings` | Create a new listing tied to a canonical variant |
| `GET` | `/api/v1/merchant/listings/{listing}` | View listing details, condition, and warranty |
| `PATCH` | `/api/v1/merchant/listings/{listing}` | Update price, stock quantity, or condition |
| `POST` | `/api/v1/merchant/listings/{listing}/publish` | Submit listing into admin review queue |
| `GET` | `/api/v1/merchant/listings/{listing}/status-history` | View review decisions and history |

### Verification & Compliance
| HTTP Method | Route | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/merchant/businesses/{merchant}/verification` | View KYC review status and submitted documents |
| `POST` | `/api/v1/merchant/businesses/{merchant}/verification-documents` | Upload National ID, Commercial Register, or Tax Card |

---

## 12. Security & Compliance Checklist for Merchants

- [x] **Zero Document Leakage:** Verification files are stored with cryptographically generated paths on non-public storage.
- [x] **Idempotent Operations:** Resubmitting the same request does not duplicate store branches or business records.
- [x] **Input Validation:** Strict Egyptian phone format, positive numeric prices, and positive integers for stock.
- [x] **Rate Limiting:** OTP requests and authentication attempts are throttled to prevent brute-force attacks.
- [x] **Cross-Tenant Protection:** Sanctum token requests are verified against merchant ownership policies. Attempting to modify another merchant's store yields a `403 Forbidden`.



---

## Recent Merchant Platform Capabilities Update (As of Nov 2026 · Commit `6fba5cc`)

The following web workspace capabilities are live in `/merchant`:

1. **Multi-Store Branch Management & Switcher:** Merchants operating multiple branches can create/edit branches under `/merchant/stores` and switch active store scope across Dashboard, Products, and Orders (`POST /merchant/stores/{store}/switch`).
2. **Dual Catalog Creation & Copy-on-Write Protection:**
   - **Method A (Create & Propose):** Propose new product specs + commercial offer (`POST /merchant/products/create`).
   - **Method B (Claim Canonical):** Attach an offer directly to an approved shared catalog item (`POST /merchant/products/claim`).
   - **Copy-on-Write Isolation:** Editing core product/variant attributes on a shared canonical product safely clones into a merchant-scoped record without mutating other merchants' listings.
3. **Duplicate Offer Workflow:** Any existing listing can be cloned via `GET /merchant/products/{listing}/duplicate`, pre-filling the offer creation screen so the merchant can quickly adjust specs, color, or pricing for a variant listing.
4. **Bilingual Color Engine & Dynamic Category Attributes:** Listings support Arabic/English color swatch presets (`colors` JSON + hex codes) and category-specific dynamic attributes loaded via `/merchant/products/category-attributes/{category}`.
5. **6-Digit Delivery OTP & COD vs Online Financial Ledger:** Store order preparation and handoff verify the customer's 6-digit OTP (`POST /merchant/orders/{suborder}/verify-delivery-otp`), support dispute responses, and record immutable commission debt (`COD`) vs order credits (`Online`) in `MerchantFinancialLedger` (`/merchant/finance`).
