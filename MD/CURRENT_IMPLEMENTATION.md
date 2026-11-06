# Shaabyati (شعبياتي) — Complete Implementation Status & Codebase Inventory

**Platform:** Shopping Streets Marketplace · Egypt  
**Pilot District:** Abdel Aziz Street & El Bustan Mall, Cairo  
**Technology Stack:** Laravel 12 (PHP 8.4), MySQL 8, Tailwind CSS, Blade & Alpine.js, Sanctum, Spatie Permission, Mcamara LaravelLocalization  
**Test Suite Status:** **135 tests passing** (670 assertions, 0 errors, 0 failures)  
**Registered Routes:** **182 routes** across Storefront, Customer Portal, Merchant Workspace, Admin Console, and REST API v1.

---

## 1. Executive Architecture Summary

Shaabyati connects online consumers across Egypt directly with physical retail stores located in famous commercial shopping streets.
Key architectural principles implemented:
1. **Canonical Catalog vs. Merchant Offers:** Shared product models (`products`, `product_variants`) are separated from store-specific listings (`listings`, `inventory_movements`, `listing_warranties`), enabling price comparison across Abdel Aziz Street merchants.
2. **3-Tier Identity & Multi-Portal Isolation:** Dedicated portals for `super_admin` (`/admin`), `merchant` (`/merchant`), and `customer` (`/customer`), backed by strict middleware boundaries (`EnsureAdminAccess`, `role:merchant|super_admin`, `role:customer|super_admin`).
3. **100% Bilingual RTL/LTR Architecture:** Dynamic locale routing (`/` for default and `/ar/` for Arabic) with full layout reversal, Cairo Arabic typography, and dedicated RTL stylesheets.
4. **Physical Street Fulfillment:** Support for both Nationwide Courier Delivery and 0 EGP Store Counter Pickup with OTP verification codes.
5. **Brand Design System:** Shaabyati Midnight Navy (`#0E1B2E`), Surface Navy (`#132238`), Border (`#1e3557`), and Shaabi Orange (`#E89725`), featuring an animated SVG brand loader component.

---

## 2. Portal-by-Portal Feature Matrix

### Portal 1: Public Storefront & Discovery (`/`, `/markets`, `/categories`, `/products`, `/cart`, `/checkout`)
| Screen ID | Route / URL | Controller Action | Implementation Status | Features Delivered |
|---|---|---|---|---|
| **C-01** | `/` or `/store` | `StorefrontController@index` | **Complete** | Hero commercial district banner, active markets carousel, departments mega-menu, local deals strip, recent verified stores, platform trust pillars. |
| **C-02** | `/markets` | `MarketController@index` | **Complete** | Physical shopping districts directory (Abdel Aziz Street, El Bustan, etc.) with store counts, governorate/city tags, and street photography. |
| **C-03** | `/markets/{slug}` | `MarketController@show` | **Complete** | Dedicated market district portal with interactive street map, district category filters, and live store offers. |
| **C-04** | `/categories` | `StorefrontController@categories` | **Complete** | Full hierarchical taxonomy catalog with major categories and subcategories. |
| **C-05** | `/categories/{category}` | `StorefrontController@category` | **Complete** | Faceted filtering sidebar (price slider, brand checkboxes, condition, express delivery), sorting toolbar, and product grid. |
| **C-07** | `/products/{slug}` | `StorefrontController@productShow` | **Complete** | Canonical product tech specs + multi-store offer comparison table (retailer name, price difference, condition, warranty, stock, and pickup vs courier). |
| **C-08** | `/stores/{slug}` | `StorefrontController@storeShow` | **Complete** | Branded storefront profile for physical retail shops on commercial streets. |
| **C-12** | `/cart` | `CheckoutController@cart` | **Complete** | Multi-merchant shopping cart grouped by store branch for transparent shipping fee calculation. |
| **C-13 to C-15** | `/checkout` | `CheckoutController@checkout` | **Complete** | Checkout pipeline: saved delivery address pin, courier delivery vs. free street store pickup, payment selection (COD, Card/Meeza, Vodafone Cash). |
| **C-16** | `/checkout/confirmation/{order}` | `CheckoutController@confirmation` | **Complete** | Post-checkout receipt with order reference (`ORD-XXXXX`), pickup instructions, and estimated delivery window. |

---

### Portal 2: Customer Account Portal (`/customer`)
| Screen ID | Route / URL | Controller Action | Implementation Status | Features Delivered |
|---|---|---|---|---|
| **Layout** | `customer.layouts.app` | Extends `store.layout.app` | **Complete** | Responsive 2-column layout (sticky desktop sidebar + mobile slide-out drawer with backdrop) preserving marketplace header & cart. |
| **Sidebar** | `customer.components.sidebar` | Component | **Complete** | Avatar initial, verified customer badge, NilePay wallet balance (`250.00 EGP`), active commercial street indicator, active-link navigation. |
| **C-17** | `/customer/dashboard` | `DashboardController@index` | **Complete** | Welcome banner, KPI cards (Orders count, Wallet balance, Delivery addresses), recent orders table, saved delivery addresses with default tag, retailer partner CTA. |
| **C-17** | `/customer/orders` | `CustomerOrderController@index` | **Complete** | Complete orders history list, suborders store package counts, price breakdown, status badges, and pagination. |
| **C-18** | `/customer/orders/{order}` | `CustomerOrderController@show` | **Complete** | Live milestones timeline tracker (Confirmed → Preparing → Ready → Delivered), counter pickup OTP code box for branch pickup, suborders breakdown. |
| **C-21 & C-23** | `/customer/settings` | `CustomerSettingsController@index` | **Complete** | Comprehensive all-option customer settings hub covering 5 distinct categories (see breakdown below). |
| **Settings 1** | POST `.../settings/profile` | `CustomerSettingsController@updateProfile` | **Complete** | Full Name, Egyptian Mobile (`+20 1X XXXX XXXX`), Email, optional 14-digit National ID (for tax receipts), gender, and birthdate. |
| **Settings 2** | POST `.../settings/preferences` | `CustomerSettingsController@updatePreferences` | **Complete** | Default commercial street selector (Abdel Aziz St, El Bustan, etc.), fulfillment method (Courier vs 0 EGP Store Pickup), interface language, installments display. |
| **Settings 3** | POST `.../settings/notifications` | `CustomerSettingsController@updateNotifications` | **Complete** | Granular toggles: WhatsApp (orders & deals), SMS (courier & security), Email (invoices & weekly market digests), and Price Drop alerts. |
| **Settings 4** | POST `.../settings/security` | `CustomerSettingsController@updateSecurity` | **Complete** | Password update with current password check, 1-click SMS/WhatsApp OTP quick login preference, active session review. |
| **Settings 5** | GET `.../settings/export-data` | `CustomerSettingsController@exportData` | **Complete** | Machine-readable JSON download of personal profile, saved addresses, and order history compliant with Egyptian Consumer Protection Law (Law 181/2018). |

---

### Portal 3: Merchant Workspace (`/merchant`)
| Screen ID | Route / URL | Controller Action | Implementation Status | Features Delivered |
|---|---|---|---|---|
| **Shell** | `merchant.layouts.app` | Dedicated layout | **Complete** | Dark-surface sidebar, brand logo mark, mobile drawer, branch switcher, and user account menu. |
| **M-01** | `/merchant/dashboard` | `DashboardController@index` | **Complete** | Daily action queue (unfulfilled orders, low stock), KYC readiness status, sales overview, active branch indicator. |
| **M-02** | `/merchant/onboarding` | `OnboardingWebController@index` | **Complete** | 5-stage onboarding wizard: Business Identity, Physical Store, First Listing, KYC Document Upload, Payment Setup. |
| **M-03** | `/merchant/orders` | `OrderController@index` | **Complete** | Suborders fulfillment queue, filter by status (In Preparation, Ready for Pickup, Handed to Courier), packing slips. |
| **M-04** | `/merchant/orders/{suborder}` | `OrderController@show` | **Complete** | Suborder detail, item specifications, customer pickup verification code handling, fulfillment action buttons. |
| **M-05** | `/merchant/products` | `ProductController@index` | **Complete** | Merchant catalog listings, pricing, stock levels, item condition, moderation status (Approved, Pending Review). |
| **M-06 & M-07** | `/merchant/products/create` | `ProductController@create` | **Complete** | Unified catalog search: sell existing canonical products or propose new products for the catalog. |
| **M-07** | `/merchant/products/{listing}/edit` | `ProductController@edit` | **Complete** | Listing offer editor: price (EGP), stock quantity, store branch, condition, warranty terms. |
| **M-09** | `/merchant/inventory` | `InventoryController@index` | **Complete** | Real-time stock control, low-stock alerts, inline adjustment with mandatory reason codes. |
| **M-10** | `/merchant/inventory/{listing}/history` | `InventoryController@history` | **Complete** | Immutable stock movement ledger (Order Reservations, Manual Adjustments, Returns, Restocks). |
| **M-13** | `/merchant/stores` | `StoreController@index` | **Complete** | Physical branches management in commercial districts with addresses, phone, and opening hours. |
| **M-14** | `/merchant/finance` | `FinanceController@index` | **Complete** | Net earnings, platform commissions, settlement history, and payout accounts. |

---

### Portal 4: Unified Admin Console (`/admin`)
| Screen ID | Route / URL | Controller Action | Implementation Status | Features Delivered |
|---|---|---|---|---|
| **Security** | `EnsureAdminAccess` | Middleware | **Complete** | Hidden from public, guests, customers, and merchants with **404 Not Found** responses. |
| **Auth** | `/admin/login` | `AdminAuthController@showLogin` | **Complete** | Dedicated administrative login interface separate from customer/merchant storefronts. |
| **ADM-01** | `/admin/dashboard` | `DashboardController@index` | **Complete** | Executive dashboard: GMV, captured revenue, platform commission, active merchants, stores, urgent backlogs. |
| **ADM-02** | `/admin/work-queue` | `WorkQueueController@index` | **Complete** | Centralized operations inbox for KYC submissions, listing moderation, catalog proposals, and exceptions. |
| **ADM-03** | `/admin/markets` | `MarketDistrictController@index` | **Complete** | Egyptian commercial districts directory, geofenced boundary coordinates, city links, active stores count. |
| **ADM-04** | `/admin/merchants/verification` | `MerchantVerificationController@index` | **Complete** | KYC verification queue for merchant Commercial Registry (السجل التجاري) and Tax Cards (البطاقة الضريبية). |
| **ADM-06** | `/admin/merchants/verification/{merchant}` | `MerchantVerificationController@show` | **Complete** | Dossier review, secure document preview/download, approve/reject decision with reason logging. |
| **ADM-08** | `/admin/catalog-proposals` | `CatalogProposalController@index` | **Complete** | Review merchant-submitted new products and taxonomy suggestions. |
| **ADM-09 & ADM-10** | `/admin/products/approval` | `ProductApprovalController@index` | **Complete** | Listing offer quality control, price gouging checks, counterfeit flags, approve/reject decisions. |
| **ADM-11** | `/admin/orders` | `AdminOrderController@index` | **Complete** | Global oversight of platform orders, customer details, payment states, and merchant suborders. |
| **ADM-13** | `/admin/refunds` | `AdminRefundController@index` | **Complete** | Dispute management and statutory return refund requests under the 14-day policy. |
| **ADM-15** | `/admin/settlements` | `AdminSettlementController@index` | **Complete** | Payout batches, gross sales, platform fees, gateway fees, and net payout distribution. |
| **ADM-20** | `/admin/settings` | `AdminSettingsController@index` | **Complete** | Default commission rate (5%), pilot market setting, statutory return window (14 days), KYC document protocols. |

---

### Portal 5: REST API v1 (`/api/v1`)
- **Authentication**: `/api/v1/auth/login`, `/api/v1/auth/register`, `/api/v1/auth/logout`.
- **Identity & Profile**: `/api/v1/me` (view and update customer profile).
- **Catalog & Taxonomy**: `/api/v1/categories`, `/api/v1/brands`, `/api/v1/catalog/search`.
- **Commercial Districts**: `/api/v1/markets`, `/api/v1/markets/{market}`.
- **Merchant Management**:
  - `/api/v1/merchant/businesses`: Index, store, show, update business entity.
  - `/api/v1/merchant/businesses/{merchant}/stores`: Branch CRUD.
  - `/api/v1/merchant/businesses/{merchant}/listings`: Merchant offers CRUD.
  - `/api/v1/merchant/businesses/{merchant}/catalog/proposals`: Propose new products.
  - `/api/v1/merchant/businesses/{merchant}/onboarding-progress`: Milestone status.
  - `/api/v1/merchant/businesses/{merchant}/selling-eligibility`: Payment activation gate.
- **Admin Moderation**:
  - `/api/v1/admin/merchants-verification`: KYC review queue and decisions.
  - `/api/v1/admin/listings-moderation`: Listing quality control and decisions.

---

## 3. Database Schema & Migration Inventory

| Table Name | Primary Purpose | Key Fields & Constraints |
|---|---|---|
| `users` | Unified identity accounts | `public_id` (ULID), `name`, `email`, `phone`, `password_hash`, `locale`, `status`, `preferences` (JSON). |
| `permissions`, `roles`, `model_has_roles` | Spatie RBAC | Guards for `web` and `api`; roles `super_admin`, `merchant`, `customer`. |
| `otp_challenges` | Mobile verification | `phone`, `code_hash`, `purpose`, `attempts`, `expires_at`, `verified_at`. |
| `governorates` & `cities` | Egyptian geography | `name_ar`, `name_en`, `code` (e.g. Cairo, Giza, Alexandria). |
| `markets` | Commercial districts | `slug`, `city_id`, `name_ar`, `name_en`, `boundary_coordinates` (JSON), `status`. |
| `market_addition_requests` | Community expansion | `user_id`, `requested_market_name`, `city_name`, `notes`, `status`. |
| `categories` | Product taxonomy | Self-referencing `parent_id`, `slug`, `name_ar`, `name_en`, `sort_order`. |
| `brands` | Official brands | `slug`, `name`, `logo_key`. |
| `products` | Canonical shared catalog | `public_id`, `brand_id`, `primary_category_id`, `name_ar`, `name_en`, `model`, `catalog_status`. |
| `product_variants` | Product SKUs | `gtin` (barcode), `option_signature`, `canonical_sku`, `status`. |
| `catalog_proposals` | Merchant proposals | `merchant_id`, `name_ar`, `name_en`, `specifications` (JSON), `status`, `reviewed_by`. |
| `merchants` | Business entities | `public_id`, `legal_name`, `display_name`, `business_type`, `verification_status`. |
| `merchant_documents` | KYC document storage | `merchant_id`, `document_type`, `private_object_key`, `status`, `file_size_bytes`. |
| `merchant_verification_reviews` | Verification audit trail | `merchant_id`, `reviewer_id`, `decision`, `reason`. |
| `stores` | Physical branch shops | `market_id`, `merchant_id`, `name_ar`, `name_en`, `address_ar`, `status`. |
| `store_locations` & `store_hours` | Map pins & schedule | `latitude`, `longitude`, `day_of_week`, `opens_at`, `closes_at`. |
| `listings` | Merchant offers | `store_id`, `product_variant_id`, `price`, `compare_at_price`, `stock_quantity`, `condition`, `status`. |
| `listing_warranties` | Warranty terms | `listing_id`, `warranty_type`, `months`, `terms_ar`. |
| `inventory_movements` | Stock audit ledger | `listing_id`, `change_type`, `quantity_delta`, `quantity_after`, `reason`. |
| `customer_addresses` | Delivery destinations | `user_id`, `governorate_id`, `city_id`, `street_address`, `building_no`, `latitude`, `longitude`, `is_default`. |
| `orders` | Master orders | `order_number`, `customer_id`, `status`, `payment_status`, `payment_method`, `total_amount`, `shipping_address` (JSON). |
| `suborders` | Per-store packages | `order_id`, `store_id`, `merchant_id`, `fulfillment_type`, `pickup_code`, `status`, `total_amount`. |
| `order_items` | Line items | `order_id`, `suborder_id`, `listing_id`, `unit_price`, `quantity`, `total_price`. |
| `refund_requests` | 14-day return claims | `order_id`, `customer_id`, `merchant_id`, `reason`, `amount`, `status`, `evidence_media` (JSON). |
| `settlements` | Payout batches | `merchant_id`, `batch_number`, `gross_sales`, `commission_fee`, `net_payout`, `status`. |

---

## 4. Test Suite Coverage & Verification Gates

The platform maintains an automated test suite verifying security boundaries, domain actions, and UI rendering:

| Test File | Coverage Focus | Test Count |
|---|---|---|
| `tests/Feature/Customer/CustomerSettingsTest.php` | Auth protection, profile update, Egyptian phone validation, district preferences, notifications, security password change, JSON data export, and sidebar rendering. | 9 tests |
| `tests/Feature/MultiPortalRoutingTest.php` | Guest registration, admin 404 security isolation, merchant 403 isolation, customer portal locale routing. | 11 tests |
| `tests/Feature/NewPortalsUiRoutesTest.php` | Super-admin access to work-queue, markets, proposals, orders, settlements, settings; merchant access; storefront markets and checkout. | 3 tests |
| `tests/Feature/AdminDashboardTest.php` | Operations overview, KPI telemetry, conversion funnels, customer 404 boundaries, bilingual locale rendering. | 12 tests |
| `tests/Feature/Admin/AdminMerchantVerificationTest.php` | KYC queue, document preview/download permissions, approve/request changes/reject decisions. | 14 tests |
| `tests/Feature/Admin/AdminProductApprovalTest.php` | Listing quality control, policy checklist, price checks, approve/reject decisions. | 11 tests |
| `tests/Feature/Merchant/VerifiedMerchantPanelTest.php` | Merchant dashboard, inventory stock adjustments, order fulfillment, listing creation. | 8 tests |
| `tests/Feature/MerchantRegistrationTest.php` | Self-service merchant signup and organization setup. | 4 tests |
| `tests/Feature/MerchantVerificationTest.php` | Document upload workflow and KYC status progression. | 6 tests |
| `tests/Feature/StoreRegistrationTest.php` | Physical store creation, commercial street association, opening hours. | 5 tests |
| `tests/Feature/CatalogAndListingTest.php` | Canonical matching, listing offer creation, pricing validation. | 7 tests |
| `tests/Feature/ListingModerationAndStorePublicationTest.php` | Store publication eligibility evaluation and listing approval dependencies. | 8 tests |
| `tests/Feature/CrossMerchantTenantIsolationTest.php` | Multi-tenant IDOR protection ensuring merchants cannot inspect or mutate rival store data. | 6 tests |
| `tests/Feature/OnboardingProgressAndDashboardTest.php` | Progressive 5-step onboarding milestone evaluations. | 5 tests |
| `tests/Feature/StorefrontTest.php` | Public explore page, category filters, canonical offer comparison table. | 6 tests |
| `tests/Feature/AuthWebTest.php` & `AuthApiTest.php` | Web session auth, sliding auth shell, Sanctum API tokens, rate limiting. | 13 tests |
| `tests/Unit/OtpServiceTest.php` | Egyptian mobile OTP generation, hashing, verification, attempt limits, expiration. | 4 tests |
| **Total** | **Comprehensive Full-Platform Regression Suite** | **135 tests (100% Passing)** |

---

## 5. What Was Most Recently Completed (Last Turn)

1. **Customer Dashboard Sidebar**:
   - Reusable Blade component [`resources/views/customer/components/sidebar.blade.php`](file:///c:/Users/bushr/ecom-platform/resources/views/customer/components/sidebar.blade.php).
   - Dedicated customer layout [`resources/views/customer/layouts/app.blade.php`](file:///c:/Users/bushr/ecom-platform/resources/views/customer/layouts/app.blade.php) extending `store.layout.app`.
   - Responsive desktop sidebar + mobile slide-out drawer with backdrop + 1-tap horizontal tab bar.
2. **Customer Settings (All Options)**:
   - Route group under `customer.settings.*` in [`routes/customer.php`](file:///c:/Users/bushr/ecom-platform/routes/customer.php).
   - Controller [`CustomerSettingsController.php`](file:///c:/Users/bushr/ecom-platform/app/Http/Controllers/Customer/CustomerSettingsController.php).
   - Rich 5-card interactive view [`resources/views/customer/settings/index.blade.php`](file:///c:/Users/bushr/ecom-platform/resources/views/customer/settings/index.blade.php).
   - Database migration adding `preferences` JSON column to `users`.
   - Full bilingual Arabic and English translations in `lang/ar/customer.php` and `lang/en/customer.php`.
   - Feature test suite [`CustomerSettingsTest.php`](file:///c:/Users/bushr/ecom-platform/tests/Feature/Customer/CustomerSettingsTest.php) with 9 passing tests.
3. **Sliding Authentication Redesign & Edge Alignment**:
   - Compact zero-scroll card geometry (500px card height) on [`resources/views/auth/auth-sliding.blade.php`](file:///c:/Users/bushr/ecom-platform/resources/views/auth/auth-sliding.blade.php).
   - Brand logo emblem anchored directly to the outer edge of the container with a clean 10px margin (top-outer corner: top-left in RTL Login, top-right in LTR Login, top-right in RTL Register, top-left in LTR Register).
   - Removed redundant textual brand name heading (`<h2>{{ __('auth.brand_name') }}</h2>`) since the brand name is already in the logo badge emblem, preserving clean subtitle messaging.
   - 2-step registration transition with communication channel toggles (WhatsApp & Notification channels) seamlessly integrated into onboarding.
   - Smooth mirrored sliding coordinate animations in RTL and LTR without panel clipping or off-screen vanishing.
   - Full test suite passing (135 tests, 670 assertions) and verified with Laravel Pint.

