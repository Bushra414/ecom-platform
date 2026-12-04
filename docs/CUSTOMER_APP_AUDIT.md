# Shaabyati (شعبياتي) Customer App — Project Audit (`Phase 0`)

**Date:** 2026-11-30  
**Scope:** Full audit of the existing Laravel 12 backend (`app/Modules/`, `routes/api.php`) and Flutter customer application (`Flutter/lib/`).

---

## 1. Existing Backend Capabilities (`routes/api.php`)

### Available Public Discovery Endpoints (`/api/v1`)
| Endpoint | Controller | Status | Notes |
|---|---|---|---|
| `GET /home` | `MobileHomeController@index` | Implemented | Returns `banners`, `districts`, `categories`, `featured_products`, `brands` |
| `GET /markets` | `MarketController@index` | Implemented | Lists commercial districts with store counts |
| `GET /markets/{market}` | `MarketController@show` | Implemented | Market Hub details, participating stores, categories |
| `GET /categories` | `CatalogController@categories` | Implemented | Supports `?tree=1` hierarchical tree |
| `GET /brands` | `CatalogController@brands` | Implemented | Lists active brands |
| `GET /catalog/search` | `CatalogController@search` | Implemented | Filters by `q`, `category_id`, `brand_id`, paginated |
| `GET /catalog/suggestions` | `CatalogController@suggestions` | Implemented | Autocomplete suggestions |
| `GET /products/{slug}` | `MobileProductDetailController@show` | Implemented | Product details, gallery, multi-store offers (`is_buy_box`), review summary |
| `GET /products/{product}/reviews` | `ProductReviewController@publicIndex` | Implemented | Public paginated product reviews |
| `GET /stores/{slug}/public` | `StoreController@publicProfile` | Implemented | Public storefront profile, district, listings |

### Available Customer Portal Endpoints (`/api/v1/customer`, Sanctum `role:customer|super_admin`)
| Endpoint | Controller | Status | Notes |
|---|---|---|---|
| `GET/POST/PATCH/DELETE /addresses` | `AddressController` | Implemented | Full CRUD + `PATCH /addresses/{id}/default` |
| `GET /cart`, `POST /cart/items`, `PATCH/DELETE /cart/items/{id}`, `DELETE /cart` | `CartController` | Implemented | Multi-merchant cart, color variant validation, server-side totals |
| `POST /checkout/quote` | `CheckoutController@quote` | Implemented | Authoritative server quote, per-store delivery/pickup, allowed payment methods |
| `POST /checkout` | `CheckoutController@store` | Implemented | Creates 1 parent `Order` + merchant-specific `Suborder` records |
| `GET /orders`, `GET /orders/{id}` | `OrderController` | Implemented | Parent orders with suborders & items |
| `POST /orders/{order}/suborders/{suborder}/cancel` | `OrderController@cancelSuborder` | Implemented | Suborder cancellation |
| `POST /orders/{order}/suborders/{suborder}/refunds` | `RefundRequestController@store` | Implemented | Refund requests |
| `GET /wishlist`, `POST /wishlist/toggle` | `WishlistController` | Implemented | Persistent product-level wishlist |
| `GET/POST/DELETE /reviews` | `ProductReviewController` | Implemented | Customer product reviews |

### Available Authentication & Profile Endpoints
- `POST /api/v1/auth/register`, `POST /api/v1/auth/login`, `POST /api/v1/auth/logout` (`AuthController`)
- `GET /api/v1/me`, `PATCH /api/v1/me` (`ProfileController`)

---

## 2. Missing Backend Capabilities (Gaps Identified)

1. **Negotiations & Messaging**: No `Negotiation` or `Conversation`/`Message` models, migrations, or `/api/v1/customer/negotiations` & `/conversations` endpoints exist yet.
2. **Customer Notifications Center**: No `/api/v1/customer/notifications` endpoints (list, mark read, mark all read) exist yet.
3. **Customer Account Recovery / Deletion / OTP**: No `/api/v1/auth/forgot-password` or `DELETE /api/v1/me` account deletion endpoint exists yet.

---

## 3. Existing Flutter Application Audit (`Flutter/lib/`)

### Implemented So Far
- **Core**: `EnvConfig`, `Dio` client (`apiBaseUrlProvider`, `AuthInterceptor`), `TokenStorage` (`FlutterSecureStorage` + `SharedPreferences`), `AppColors` (`#091426` navy, `#FEA619` gold-orange), `AppTheme` (light + dark, `Cairo` font), `LocaleProvider` (AR default RTL / EN LTR), `ThemeModeProvider`.
- **Auth**: `SplashScreen`, `LoginScreen`, `RegisterScreen`, `AuthProvider` (authenticated + guest mode).
- **Home & Navigation**: `MainShellScreen` (currently 5 tabs: Home, Categories, Markets [placeholder], Favorites [placeholder], Account), `CustomerHomeScreen` (10 sections), `HomeHeader`, `HomeSearchBar`, `PromoBannerCarousel`, `CommercialDistrictsSection`, `CategoryGridSection`, `ProductCard`, `CompareOffersSection`, `NearbyStoresSection`.
- **Categories & Products**: `CategoriesScreen` (two-pane browser), `CategoryProductsScreen` (subcategory chips, sort, brand, in-stock filter), `ProductDetailScreen` (gallery, category breadcrumb, multi-store offer selector, quantity stepper).
- **Account & Settings**: `AccountScreen`, `SettingsScreen` (language & theme selectors, default delivery area).

### Required Improvements & Remaining Modules
1. **Navigation Alignment**: Align the 5 persistent bottom navigation destinations to **Explore, Categories, Cart, Orders, Profile** (with Cart & Orders as first-class tabs, and Markets/Districts accessible prominently from Explore, Search, and `/markets` deep routes) and preserve per-tab state.
2. **Real API Integration Without Silent Mock Substitution**: Replace hardcoded fallback returns on authenticated/transactional flows (`Cart`, `Checkout`, `Orders`, `Wishlist`, `Addresses`, `Profile`) with real `/api/v1/customer/*` calls and proper unauthorized/offline/error states.
3. **Missing Customer Modules**:
   - **Markets & Storefronts**: `/markets`, `/markets/:slug` (Market Hub), `/stores/:slug` (Storefront).
   - **Global Search**: `/search` with debounced `/catalog/suggestions` + `/catalog/search` + dynamic filters.
   - **Wishlist**: Full `WishlistScreen` connected to `/customer/wishlist` & `/customer/wishlist/toggle` (with auth redirect for guests).
   - **Cart & Multi-Merchant Checkout**: `CartScreen` (merchant-grouped), `CheckoutScreen` (address selector, per-store delivery vs. pickup, server quote via `/customer/checkout/quote`, payment method, order placement via `/customer/checkout`).
   - **Orders & Tracking**: `OrdersScreen` (Active/Completed/Cancelled), `OrderDetailScreen` (suborders, timeline, pickup OTP, cancel/refund requests).
   - **Addresses**: `AddressesScreen` + add/edit address form connected to `/customer/addresses`.
   - **Negotiations, Notifications & Account Deletion**: Implement backend migrations/endpoints + Flutter screens for Negotiations/Messaging, Notifications Center, and Account Deletion.

---

## 4. Integration Risks & Recommendations

- **Auth Redirect & Guest Cart**: Guests can browse Explore, Markets, Stores, Categories, Search, and Product Details. Attempting Wishlist, Cart sync, Checkout, or Negotiation must prompt login and return to the original action.
- **Financial Integrity**: Never compute authoritative checkout totals in Flutter; always render `CheckoutController@quote` and `CheckoutController@store` responses.
- **Unslop UI Pass**: Enforce 4px/8px grid spacing, remove any decorative filler/fake counts, keep chrome quiet (`#091426` + `#FEA619` accent), and verify both Arabic RTL and English LTR layouts.
