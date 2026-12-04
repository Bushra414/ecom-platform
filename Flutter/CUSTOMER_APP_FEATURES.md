# Shaabyati (شعبياتي) — Customer Mobile App Specification: Features, Functions & Workflows

**Target App:** `shaabyati_customer` (`Flutter/`)  
**Backend API:** Laravel REST API v1 (`/api/v1/*`) with Laravel Sanctum  
**Architecture:** Feature-first Flutter (`flutter_riverpod`, `go_router`, `dio`, `flutter_secure_storage`, `cached_network_image`)  
**Languages:** Bilingual English (LTR) & Arabic (RTL)  
**Currency:** Egyptian Pound (`EGP`)

---

## 1. App Architecture & Core Foundation

The Customer App connects shoppers to physical Egyptian commercial districts (e.g., *Abdel Aziz Street*, *El-Bustan Mall*, *El-Mosky*, *Khan El-Khalili*) through a shared canonical product catalog with multi-merchant Buy Box offers, multi-vendor checkout, and 6-digit anti-fraud delivery handover OTPs.

### Technical Foundations
- **Navigation Shell (`MainNavShell`):** 5-tab persistent bottom navigation:
  1. **Explore / Home** (`/home`) — Discovery feed, banners, districts, deals, trending products.
  2. **Categories** (`/categories`) — Hierarchical taxonomy & faceted catalog browsing.
  3. **Cart** (`/cart`) — Store-grouped shopping cart & checkout entry.
  4. **Orders** (`/orders`) — Active tracking, handover OTP, history, cancellations, refunds.
  5. **Profile** (`/profile`) — Account, addresses, wishlist, reviews, language/theme settings.
- **State & Networking:**
  - `flutter_riverpod` for reactive state (auth, home feed, cart, filters, orders).
  - `dio` + `AuthInterceptor` for Bearer token injection, automatic `Accept-Language` (`en`/`ar`) header, and `401` session expiration handling.
  - `flutter_secure_storage` for Sanctum token persistence; `shared_preferences` for locale, theme mode, delivery district, and recent searches.
- **Theming (`AppColors` & `AppTheme`):**
  - Supports **Light** and **Dark** modes using Midnight Slate (`#0B0F19`), Dark Navy Slate (`#1E293B`), and Shaabyati Gold/Amber (`#F59E0B`).
  - Automatic RTL/LTR layout mirroring via `flutter_localizations` + `intl`.

---

## 2. Features & Functions Breakdown

### 2.1. Identity, Authentication & Account Management
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Guest Browsing** | Browse home feed, markets, categories, search, product details, and store profiles without logging in. Prompt login only on protected actions (cart checkout, wishlist, orders, reviews). | Public `/api/v1/*` |
| **Email/Phone Registration & Login** | Sign up or log in with email/phone + password; client-side validation; throttled error feedback (`10 req/min`). | `POST /auth/register`, `POST /auth/login` |
| **Token & Session Management** | Store Sanctum revocable device token securely; auto-hydrate user profile on app launch; logout revokes token on server and clears local storage. | `POST /auth/logout`, `GET /me` |
| **Profile & Security Settings** | View/edit name, email, phone; update password; delete account (with confirmation). | `PATCH /me` |
| **Bilingual & Theme Preferences** | Instant switch between English (LTR) and Arabic (RTL); Light/Dark/System theme toggle persisted locally. | Local (`shared_preferences`) |

---

### 2.2. Hyper-Local Discovery & Storefront
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Mobile Home Feed** | Hero banner carousel, commercial district strip, featured categories, trending/deal products, recently verified stores, pull-to-refresh, shimmer loading skeletons. | `GET /home` |
| **Delivery Location Context** | Select delivery governorate/city or saved address to preview accurate delivery fees and filter store pickup eligibility across the app. | Local + `GET /customer/addresses` |
| **Commercial Districts (Markets)** | Browse Egyptian shopping districts (AR/EN names, specialty sectors, store counts, banner imagery). Open a Market Hub to see its verified stores, map location, and district-scoped offers. | `GET /markets`, `GET /markets/{market}` |
| **Public Storefront Profiles** | View physical store details: name, district, address, GPS/Plus Code, opening hours, contact info, rating, and store-specific product listings. | `GET /stores/{slug}/public` |

---

### 2.3. Catalog, Search & Product Detail (Buy Box)
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Hierarchical Categories** | Browse root categories and subcategories with icons/thumbnails and product counts. | `GET /categories` |
| **Brand Directory** | Browse and filter by official/local brands. | `GET /brands` |
| **Search & Instant Suggestions** | Debounced autocomplete dropdown showing matching products, brands, and stores; recent search history stored locally; full search results page. | `GET /catalog/suggestions`, `GET /catalog/search` |
| **Dynamic Faceted Filtering** | Category-aware dynamic attribute filters (`CategoryAttribute`: brand, RAM, storage, condition, color, price range EGP) + sorting (relevance, best-selling, price low/high, newest). | `GET /catalog/search` |
| **Product Detail Page (PDP)** | Multi-image swipeable gallery with zoom; bilingual color swatches (hex circle + AR/EN label); variant selector (storage, RAM, etc.); grouped technical specifications table; verified customer reviews tab. | `GET /products/{slug}`, `GET /products/{product}/reviews` |
| **Multi-Merchant Buy Box** | Highlights the best in-stock offer (Add to Cart / Buy Now) plus an **Offer Comparison List** showing all local stores selling the variant: store name, district, price (EGP), condition (`New`, `Open Box`, `Refurbished`), warranty, stock status, and fulfillment options (Courier vs Store Pickup). | `GET /products/{slug}` |

---

### 2.4. Cart & Multi-Vendor Checkout
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Store-Grouped Cart** | Displays cart items grouped by merchant store/branch; quantity steppers (`+`/`-`), item removal, clear cart, real-time stock/price change warnings, and subtotal calculation. | `GET /customer/cart`, `POST /customer/cart/items`, `PATCH /customer/cart/items/{id}`, `DELETE /customer/cart/items/{id}`, `DELETE /customer/cart` |
| **Checkout Quote Engine** | Computes live multi-vendor breakdown: per-store suborders, Haversine/vehicle-based delivery fees (EGP), pickup savings (`0 EGP`), and grand total before order placement. | `POST /customer/checkout/quote` |
| **Multi-Vendor Checkout** | Select or create delivery address; choose fulfillment method per store (Courier Delivery vs Physical Store Pickup); select payment method (**Cash on Delivery (COD)**, Cards/Wallets when enabled); place order and deduct stock atomically. | `POST /customer/checkout` |

---

### 2.5. Orders, Live Tracking, Cancellations & Refunds
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Order History & Suborders** | Paginated list of orders showing order number, date, total (EGP), payment status, and suborder count (one suborder per merchant store). | `GET /customer/orders` |
| **Order Detail & 5-Step Timeline** | Per-suborder live status timeline: `Pending` → `Confirmed` → `Processing` → `Out for Delivery` → `Delivered` (or `Cancelled`). | `GET /customer/orders/{order}` |
| **6-Digit Handover OTP Banner** | Displays the secret **6-digit Delivery OTP** when a suborder is `Out for Delivery` (or ready for pickup), with clear instructions: *"Share this code with the courier/store only upon receiving your items."* | `GET /customer/orders/{order}` |
| **Self-Service Cancellation** | Cancel individual suborders while in `pending` or `confirmed` status; triggers automatic stock restoration. | `POST /customer/orders/{order}/suborders/{suborder}/cancel` |
| **Dispute & Refund Requests** | Submit refund/dispute claims on delivered suborders with reason selection, requested amount, description, and photo evidence upload. | `POST /customer/orders/{order}/suborders/{suborder}/refunds` |

---

### 2.6. Address Book, Wishlist & Verified Reviews
| Feature | Functions & Capabilities | Backend Endpoint |
|---|---|---|
| **Address Book (Maps & Plus Codes)** | Full CRUD for delivery addresses (`Home`, `Work`, `Other`); Governorate & City cascading selection; street, building, floor, apartment, landmark, delivery instructions; GPS pin & **Open Location Code (Plus Code)** support; one-tap "Set as Default". | `GET/POST /customer/addresses`, `PATCH/DELETE /customer/addresses/{id}`, `PATCH /customer/addresses/{id}/default` |
| **Wishlist / Saved Items** | Toggle heart icon on any product card or PDP; dedicated Saved Items screen showing current lowest price, stock availability, and one-tap "Move to Cart". | `GET /customer/wishlist`, `POST /customer/wishlist/toggle` |
| **Verified Purchase Reviews** | View submitted reviews and moderation status (`pending`, `approved`, `rejected`); submit 1–5 star rating, title, and comment for delivered purchases; delete own review. | `GET/POST /customer/reviews`, `DELETE /customer/reviews/{review}` |

---

## 3. Core Customer Workflows

### 3.1. Authentication & Session Lifecycle
```mermaid
flowchart TD
    A[App Launch] --> B{Sanctum Token in Secure Storage?}
    B -- No --> C[Enter as Guest on Explore Tab]
    B -- Yes --> D[GET /me to Validate Token]
    D -- 200 OK --> E[Hydrate User State & Load Cart/Wishlist]
    D -- 401 Unauthorized --> F[Clear Token & Redirect/Reset to Guest]
    C --> G{User Taps Protected Action?}
    G -- Cart/Checkout/Orders/Wishlist --> H[Prompt Login / Register Screen]
    H --> I[POST /auth/login or /auth/register]
    I -- Success --> J[Save Token + Hydrate Profile + Resume Action]
```

### 3.2. Discovery → Buy Box → Add to Cart
```mermaid
flowchart LR
    A[Home / Search / Category] --> B[Apply District, Brand & Spec Filters]
    B --> C[Select Product]
    C --> D[Choose Variant: Color Swatch / Storage / RAM]
    D --> E[Inspect Buy Box & Store Offers]
    E --> F{Compare Store, Price, Condition, Warranty, Pickup vs Delivery}
    F --> G[Tap Add to Cart on Chosen Listing]
    G --> H[POST /customer/cart/items]
    H --> I[Update Cart Badge & Show SnackBar]
```

### 3.3. Multi-Vendor Checkout Flow
1. **Cart Review:** Customer opens `CartScreen`. Items are grouped by physical store. Customer adjusts quantities or removes out-of-stock items.
2. **Address Selection:** Customer selects an existing default address or creates a new one (with Governorate/City, landmark, and GPS/Plus Code).
3. **Fulfillment & Quote:** App calls `POST /customer/checkout/quote` with selected address and per-store fulfillment choices (`Courier Delivery` vs `Store Pickup`). Server returns exact per-suborder delivery fees and grand total.
4. **Payment & Confirmation:** Customer selects payment method (e.g., `COD`) and taps **Place Order** (`POST /customer/checkout`).
5. **Split Persistence:** Backend creates one parent `Order` and independent `Suborder` records per store, deducts inventory, clears the cart, and returns the order summary.

### 3.4. Order Fulfillment, 6-Digit Handover OTP & Post-Delivery
```mermaid
stateDiagram-v2
    [*] --> Pending: Order Placed
    Pending --> Confirmed: Merchant Accepts
    Pending --> Cancelled: Customer Self-Cancels
    Confirmed --> Processing: Packing / Preparing
    Confirmed --> Cancelled: Customer Self-Cancels
    Processing --> OutForDelivery: Dispatched (6-Digit OTP Generated)
    OutForDelivery --> Delivered: Courier/Merchant Enters Customer OTP
    Delivered --> RefundRequested: Customer Submits Dispute + Photos
    Delivered --> Reviewed: Customer Submits Verified 1-5 Star Review
```

---

## 4. Implementation Status vs. Next Milestones (`Flutter/lib/`)

| Module | Current State in `Flutter/lib/` | Remaining Work to Complete |
|---|---|---|
| **Core (`core/`)** | `ApiClient`, `AuthInterceptor`, `TokenStorage`, `ApiEndpoints`, `AppColors`, `AppTheme` implemented. | Add `LocaleProvider` (EN/AR toggle), `ThemeProvider` (Light/Dark), and centralized error/offline banner handling. |
| **Auth (`features/auth/`)** | `UserModel`, `AuthProvider`, `LoginScreen`, `RegisterScreen` implemented. | Wire guest-action redirect return path; add field-level server validation error display. |
| **Home (`features/home/`)** | `HomeFeedModel`, `HomeProvider`, `HomeScreen`, `HomeBannersSlider`, `DistrictsHorizontalList`, `ProductCard` implemented. | Add Delivery Location selector modal and Markets Directory / Market Hub screens (`GET /markets/{id}`). |
| **Catalog (`features/catalog/`)** | Placeholder/starter `CategoriesScreen` & `ProductDetailScreen`. | Implement full Search + Autocomplete, Category Faceted Filter sheet, Variant/Swatch selector, Buy Box Offer Comparison, Store Public Profile, and Reviews tab. |
| **Cart & Checkout (`features/cart/`)** | Starter `CartScreen`. | Implement `CartProvider` + store-grouped Cart UI, Checkout Address step, Fulfillment & Quote step (`POST /customer/checkout/quote`), Payment & Order Confirmation. |
| **Orders (`features/orders/`)** | Starter `OrdersScreen`. | Implement `OrdersProvider`, Order Detail with 5-step Suborder Timeline, 6-Digit Handover OTP card, Self-Service Cancel, and Refund/Dispute form with image picker. |
| **Profile (`features/profile/`)** | Starter `ProfileScreen`. | Implement Address Book CRUD (with map pin / Plus Code), Wishlist screen, Verified Reviews screen, Account Settings, and Language/Theme toggles. |
