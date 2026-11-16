# Customer Storefront — Complete Experience Specification

**Clients:** Customer Website & Customer Mobile App · **Theme:** Luxury Commercial Marketplace · **Brand:** Shaabyati Midnight Navy (`#0E1B2E`) & Shaabi Orange (`#E89725`)

---

## 1. Customer Navigation & Route Map

The Customer Experience is discovery-led, modern, and transparent. It connects online consumers directly to physical Egyptian shopping districts, showcasing genuine local store offers with authentic price and stock availability.

### Website Navigation
- **Top Header:** Marketplace Logo, Commercial District Selector (e.g. "Abdel Aziz Street, Cairo"), Search Bar with Category Dropdown, Language Toggle (العربية / English), Saved Items, Cart with dynamic item counter, Account Menu.
- **Category Mega-Menu:** Consumer Electronics, Mobile & Accessories, Home Appliances, Computing, Photography, Gaming.
- **Mobile Bottom Navigation (Flutter & Mobile Web):**
  - `Explore` · `Markets` · `Saved` · `Cart` · `Account`

---

## 2. Screen Specifications

### C-01 — Marketplace Home / Explore (`/` or `/explore`)
- **Purpose:** Primary marketplace landing page highlighting real shopping street districts and vetted retail offers.
- **Contents:**
  - Hero commercial street banner: Spotlight on Abdel Aziz Street, Cairo.
  - Active Commercial Districts carousel with store count badges.
  - Featured product categories with icon visual cards.
  - "Deals from Local Stores": Verified discounted listings with genuine historical price badges.
  - "Recently Verified Stores": Local physical retailers newly onboarded to the district.
  - Platform Trust Pillars: 100% Genuine Authorized Products, Physical Store Pickup available, Official Warranty.
- **Actions:** District selector modal, keyword search, browse categories, save offer, add to cart.

### C-02 — Markets & Districts Directory (`/markets`)
- **Purpose:** Explore all physical commercial shopping districts in Cairo and across Egypt.
- **Contents:** District cards: District name (AR/EN), Governorate/City, Specialized retail sectors (e.g. Electronics, Gold, Furniture), Active physical stores count, Public street photography.
- **Actions:** Search districts by city/sector, click to open dedicated Market Hub page.

### C-03 — Market District Hub (`/markets/{slug}`)
- **Purpose:** Dedicated portal for a specific commercial district (e.g. Abdel Aziz Street).
- **Contents:** District history & identity, interactive street map showing verified physical stores, district-wide category filters, top-rated local retailers, live deals available exclusively within this district.
- **Actions:** Filter offers by this market, get GPS walking directions to physical stores, browse stores in district.

### C-04 — Category Directory (`/categories`)
- **Purpose:** Full hierarchical taxonomy browse.
- **Contents:** Major parent categories and subcategories with thumbnail photography, active offer counts, and popular brands in Egypt.
- **Actions:** Select subcategory, filter by active commercial district.

### C-05 — Category & Subcategory Catalog (`/categories/{slug}` & `/categories/{category}/{subcategory}`)
- **Purpose:** Faceted search and browsing for products within a category.
- **Contents:**
  - Faceted Sidebar: Price range slider (EGP), Brand checkboxes, Condition (Brand New, Open Box), Express Delivery toggle, Store branch location, Customer rating filter.
  - Toolbar: Total items count, Sort by (Featured, Price: Low to High, Price: High to Low, Highest Rated, Newest), Grid / List layout switch.
  - Product Listing Cards: Product title, Canonical image, "Starting from EGP X" across Y local stores, Physical district badge, Quick Add to Cart.
- **Actions:** Apply filters (updates data table smoothly via Shaabyati loader), change sort order, save to wishlist.

### C-06 — Search & Instant Suggestions (`/search`)
- **Purpose:** High-performance search across products, stores, and districts.
- **Contents:** Live autocomplete dropdown: matching products, matching local stores, matching commercial streets. Search results page with faceted filtering.
- **Actions:** Query search, view recent searches, filter search results.

### C-07 — Canonical Product Detail & Merchant Offer Comparison (`/products/{slug}`)
- **Purpose:** Authoritative product specifications combined with transparent multi-store offer comparison.
- **Contents:**
  - Canonical Product Information: Brand, Model, Title, Image gallery with zoom, Official tech specs table.
  - Featured Buy Box: Lowest verified in-stock merchant offer with Add to Cart / Buy Now buttons.
  - "Offers from Other Stores on Abdel Aziz Street": Interactive offer comparison table:
    - Retailer Store Name & District location
    - Offered Price (EGP) & Price Difference
    - Item Condition (New, Open Box, Refurbished)
    - Warranty (Official Agent 12M, Store Warranty, None)
    - Stock Status (In Stock - ready today, Low Stock)
    - Fulfillment options (Pickup in Store, Same-Day Courier Delivery)
- **Actions:** Select preferred merchant offer, Add to Cart, view store location on map, toggle specification tabs.

### C-08 — Storefront Profile (`/stores/{slug}`)
- **Purpose:** Branded online storefront for a physical retail store.
- **Contents:** Store name, District address, Physical shop photo, Phone & WhatsApp button, Opening hours, Customer satisfaction score, Store categories, All active listings published by this store.
- **Actions:** Browse store's catalog, get directions via Google Maps, ask store a question.

### C-09 — Store Catalog Listings (`/stores/{slug}/products`)
- **Purpose:** Dedicated catalog listing view scoped strictly to a single physical store.
- **Contents:** All offers published by the merchant at this branch with in-store stock availability.
- **Actions:** Sort and filter store products, add multiple items from same store to cart.

### C-10 — Offer Detail Page (`/offers/{id}`)
- **Purpose:** Deep-link view for a specific merchant's offer on a product.
- **Contents:** Merchant-specific pricing, unique product condition notes, seller photos, warranty certificate terms, branch stock level.
- **Actions:** Add to Cart, share offer, contact store.

### C-11 — Saved Items & Wishlist (`/saved`)
- **Purpose:** Customer's saved items, favorite stores, and price-drop alerts.
- **Contents:** Saved product list, real-time current lowest price, in-stock indicator, "Move to Cart" button.
- **Actions:** Remove saved item, transfer to active cart, view price changes.

### C-12 — Shopping Cart (`/cart`)
- **Purpose:** Review cart items grouped by merchant store before checkout.
- **Contents:**
  - Item lines grouped by Merchant Store (to support transparent shipping calculation).
  - Quantity selector, current price per unit, line subtotal.
  - Out-of-stock / price-change alert banner if stock changed during session.
  - Order Summary: Subtotal, Estimated Delivery Fee, Total (EGP).
- **Actions:** Adjust quantities, remove items, enter promotional discount coupon, proceed to checkout.

### C-13 — Checkout: Delivery Address (`/checkout/address`)
- **Purpose:** Select or enter physical delivery destination in Egypt.
- **Contents:** Saved customer addresses, Add New Address form (Governorate, City, Street Name, Building/Floor, Landmark), Map Pin Selector for precise courier delivery, Delivery notes.
- **Actions:** Select address, add new address with validation, proceed to fulfillment step.

### C-14 — Checkout: Fulfillment Method (`/checkout/fulfillment`)
- **Purpose:** Choose delivery or in-store physical pickup.
- **Contents:**
  - Option 1: Standard Courier Delivery across Cairo & Nationwide (with estimated delivery window and fee).
  - Option 2: Physical Store Pickup in District (e.g. Collect directly from Shop 14, Abdel Aziz Street today for 0 EGP).
- **Actions:** Select delivery method per merchant store, view total fulfillment charges.

### C-15 — Checkout: Secure Payment (`/checkout/payment`)
- **Purpose:** Choose payment method and authorize purchase.
- **Contents:**
  - Available Payment Methods: Credit/Debit Cards (Visa, MasterCard, Meeza), Mobile Wallets (Vodafone Cash, Orange Cash, InstaPay), Cash on Delivery (COD, if eligible).
  - Comprehensive Order Breakdown: Items total, Delivery fees, VAT, Grand Total (EGP).
- **Actions:** Select payment method, enter card or wallet details securely via iframe/SDK, submit payment.

### C-16 — Order Confirmation (`/checkout/confirmation`)
- **Purpose:** Authoritative post-checkout receipt and next steps.
- **Contents:** Unique Order Reference (`ORD-XXXXX`), Authoritative payment confirmation status, Merchant store summary, Estimated delivery date, Print receipt button.
- **Actions:** Track order link, continue shopping, download PDF invoice.

### C-17 — Customer Orders List (`/account/orders`)
- **Purpose:** Complete order history for logged-in customer.
- **Contents:** List of past orders: Date, Order number, Items thumbnail preview, Merchant stores, Total amount (EGP), Status badge (Processing, In Transit, Delivered, Cancelled).
- **Actions:** Filter by year/status, open order tracking, re-order items.

### C-18 — Order Tracking & Timeline (`/account/orders/{id}`)
- **Purpose:** Live tracking and item details for a placed order.
- **Contents:**
  - Visual status progress tracker: Order Placed → Confirmed by Merchant → Dispatched → Out for Delivery → Delivered.
  - Delivery Courier details & tracking number.
  - Itemized receipt with price and payment method snapshot.
  - Branch pickup instructions with map pin (if store pickup selected).
- **Actions:** Track live package, request return/refund (if within eligibility window), contact customer support.

### C-19 — Returns & Refund Requests (`/account/returns`)
- **Purpose:** Manage product returns compliant with the Egyptian Consumer Protection Law (14-day policy).
- **Contents:** Return eligibility checker, return reason selector (Defective/Damaged, Incorrect item received, Changed mind), Photo evidence uploader, Return pickup status.
- **Actions:** Submit return request, print return shipping label, track refund credit.

### C-20 — Notification Center (`/account/notifications`)
- **Purpose:** Customer activity and order status alerts.
- **Contents:** Order dispatched alert, Price drop on saved item, Merchant reply to question, Refund processed notice.
- **Actions:** Mark as read, click through to corresponding order or product.

### C-21 — Customer Profile (`/account/profile`)
- **Purpose:** Personal account information.
- **Contents:** Full name, Mobile phone (with OTP verification badge), Email address, Preferred language (Arabic/English).
- **Actions:** Update details, change password, verify phone number.

### C-22 — Saved Addresses (`/account/addresses`)
- **Purpose:** Manage saved home and work delivery locations.
- **Contents:** List of addresses with default tag, Map coordinates preview, Detailed street and apartment info.
- **Actions:** Add, edit, delete address; set default delivery location.

### C-23 — Shopping Preferences (`/account/preferences`)
- **Purpose:** Personalize the discovery experience.
- **Contents:** Preferred Commercial District (e.g. default to Abdel Aziz Street), Notification preferences (WhatsApp, SMS, Email), Theme toggle (Dark / Light).
- **Actions:** Save preferences.

### C-24 — My Reviews (`/account/reviews`)
- **Purpose:** Product and store feedback authored by the customer.
- **Contents:** Items eligible for review from completed orders, submitted reviews with star ratings and comments.
- **Actions:** Write review for verified purchase, edit review within 30 days.

### C-25 — Help & Customer Support (`/account/support`)
- **Purpose:** Customer service help center.
- **Contents:** Frequently asked questions, Active support tickets, Ticket creation form linked to an order.
- **Actions:** Open ticket, chat with platform support, attach screenshot.

### C-26 — Authentication (`/login`, `/register`, `/verify-phone`)
- **Purpose:** Customer sign in and registration.
- **Contents:** Sliding auth shell, Mobile Phone / Email login, Password, SMS OTP verification for Egyptian mobile numbers (`+20 1X XXXX XXXX`), Remember me.
- **Actions:** Login, Register, Request OTP, Reset Password.

### C-27 — Legal, Policies & Trust Pages
- **Purpose:** Consumer trust and statutory compliance.
- **Pages:** About Shopping Streets Egypt, How Commercial Districts Work, Terms of Service, Privacy Policy, 14-Day Return & Refund Policy, Nationwide Delivery Coverage, Contact Us.
- **Contents:** Accurate bilingual legal terms reflecting actual operations in Egypt.



---

## Implementation Reality & Route Mapping (As of Nov 2026 · Commit `6fba5cc`)

> Authenticated customer portal routes live under **`/customer/*`** (`16` EN+AR routes), NOT `/account/*`. Public browsing routes are served by `StorefrontController`, `MarketController`, and `CheckoutController`.

### What Is Live & DB-Backed vs Static Prototype

| Flow / Route | Controller / Service | Current Status |
|---|---|---|
| **Sliding Auth (`/login`, `/register`)** | `AuthController` (`showLogin`, `showRegister`, `login`, `register`) | **Implemented & Tested** (bilingual sliding panel UI) |
| **District Discovery (`/markets`, `/markets/{slug}`)** | `MarketController` | **Implemented & DB-Backed** |
| **Store & Product Detail (`/stores/{slug}`, `/products/{slug}`)** | `StorefrontController` | **Implemented & DB-Backed** (active offers, variants, store info) |
| **Homepage & Categories (`/`, `/store`, `/categories*`)** | `StorefrontController` + `StoreCatalogService` | **Hybrid (Curated Demo Catalog + Live DB Attributes)** — homepage sections (`store/sections/*`) & `/categories*` grids render curated arrays in `StoreCatalogService` enriched with live DB `CategoryAttribute` filter definitions; homepage `Add to Cart` buttons are static UI buttons (`type="button"`). |
| **Cart, Checkout & Confirmation (`/cart`, `/checkout`, `/checkout/confirmation/{order}`)** | `CheckoutController` | **Static UI Prototype** — renders hardcoded sample cart/checkout HTML (`ORD-SHB-9841`, `PK-8402`); no DB cart persistence, stock reservation, delivery fee quote wiring, or payment gateway integration yet. |
| **Customer Hub (`/customer/dashboard`)** | `Customer\DashboardController` | **Implemented** (real `Order` & `CustomerAddress` queries; `walletBalance = 250.00` is currently hardcoded in controller). |
| **Customer Orders (`/customer/orders`, `/customer/orders/{order}`)** | `Customer\CustomerOrderController` | **Implemented & DB-Backed** |
| **Customer Settings (`/customer/settings`)** | `Customer\CustomerSettingsController` | **Implemented (Streamlined to 3 Cards)** — Profile Update (`/profile`), Security/Password (`/security`), and Delete Account (`/delete-account`). Commercial preferences, notification toggles, and GDPR export sections were intentionally removed (`CustomerSettingsTest`). |
| **Spec-Only (Not Built Yet)** | `/saved`, `/explore`, `/search`, `/offers/{id}`, `/account/returns` submission form, customer reviews UI, saved wallet/cards management | **Not Implemented** |
