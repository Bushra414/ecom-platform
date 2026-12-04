# Shaabyati / Shopping Streets — Backend Architecture Guide

## 1. Overall Backend Architecture

The backend is a **Laravel 13 / PHP 8.4** modular monolith powering:
- **Web Portals** (Blade + localized `/en` and `/ar` routes via `mcamara/laravel-localization`): Public storefront, Customer portal, Merchant portal, and Admin governance portal.
- **Versioned Mobile REST API (`/api/v1`)** (Laravel Sanctum): Public catalog/discovery endpoints, authenticated customer endpoints (`/api/v1/customer/*`), merchant onboarding/listing endpoints (`/api/v1/merchant/*`), and admin moderation endpoints (`/api/v1/admin/*`).

Domain business logic is organized into cohesive modules under `app/Modules/`, while portal-specific HTTP orchestration for web lives under `app/Http/Controllers/{Admin,Customer,Merchant,Store}/`.

---

## 2. Directory and Folder Responsibilities

- **`app/Http/Controllers/{Admin,Customer,Merchant,Store}`**: Web controllers for Blade portals. Should remain lightweight: parse requests, invoke Actions/Services, return views or localized redirects.
- **`app/Http/Middleware`**: Cross-cutting HTTP middleware (`SetAppLocale`, `SecurityHeaders`, `EnsureAdminAccess`, `RedirectIfMerchantVerified`).
- **`app/Modules/{Domain}/`**: Self-contained business domains (`Catalog`, `Delivery`, `Identity`, `Listings`, `Marketing`, `Merchants`, `Moderation`, `Orders`, `Stores`). Inside each module:
  - `Actions/`: Single-responsibility write workflows or targeted computations (`execute(...)`).
  - `Data/`: Typed DTOs constructed via `fromRequest()`.
  - `Enums/`: Backed PHP 8.1+ enums (`OrderStatus`, `ListingStatus`, `StoreStatus`, `PaymentMethod`, etc.).
  - `Http/Controllers/Api/`: Versioned JSON API controllers.
  - `Http/Requests/`: Form Requests for authorization and validation.
  - `Http/Resources/`: `JsonResource` serializers defining API contracts.
  - `Models/`: Eloquent models, relationships, casts, and query scopes.
  - `Policies/`: Resource authorization policies (`ListingPolicy`, `MerchantPolicy`, `StorePolicy`).
  - `Services/`: Multi-step domain services (e.g. `CartService`, `CheckoutService`, `CategoryHierarchyService`, `RelatedProductsService`, `SearchSuggestionService`, `CatalogMetadataService`).
- **`app/Jobs/`**: Queued background jobs (`OptimizeImageVariantsJob`).
- **`app/Notifications/`**: Notification classes and custom channels (`FcmChannel`, `ListingModerationDecided`, `MerchantVerificationDecided`).
- **`app/Services/`**: Shared infrastructure services (`ImageUploadService`, `ImageOptimizationService`, `FcmService`, `ProductImageResolver`, `OtpService`).
- **`app/Support/`**: Global helpers (`helpers.php`) and shared traits (`HasLocalizedName`, `PaginationMeta`).
- **`app/View/Composers/`**: Memoized view composers (`StoreHeaderComposer`, `CustomerPortalComposer`).

---

## 3. Request Lifecycle

```text
routes/{web,api,admin,merchant,customer}.php
  -> Middleware (SetAppLocale, SecurityHeaders, auth:web|auth:sanctum, role:..., throttle:...)
  -> Form Request (validation + authorize())
  -> Controller (lightweight HTTP orchestration + $this->authorize())
  -> Action / Service (DB::transaction, business rules, domain events)
  -> Eloquent Model (scopes, relationships, enum casts)
  -> JsonResource (API) or Blade View (Web)
```

---

## 4. Authentication and Authorization Flow

- **Web Authentication**: Session-based `auth:web` guard supporting email/phone login (`App\Modules\Identity\Http\Controllers\Web\AuthController`) and Google OAuth (`GoogleAuthController`).
- **Mobile API Authentication**: Token-based `auth:sanctum` (`App\Modules\Identity\Http\Controllers\Api\AuthController`), issuing one active Personal Access Token per named device.
- **Role-Based Access Control**: `spatie/laravel-permission` enforces portal boundaries via route middleware (`role:customer|super_admin`, `role:merchant|super_admin`, `role:super_admin|admin`, plus `admin.access` via `EnsureAdminAccess`).
- **Resource Ownership**: Enforced via Policies (`StorePolicy`, `MerchantPolicy`, `ListingPolicy`) and query scopes (`ownedBy(User $user)` on `Order`, `CustomerAddress`, `Wishlist`, `ProductReview`).
- **OTP Verification**: Two distinct OTP workflows exist intentionally:
  - `App\Services\OtpService` + `App\Models\OtpVerification`: Merchant onboarding email/phone OTP verification (`OnboardingWebController`).
  - `App\Modules\Identity\Otp\Services\OtpService` + `OtpChallenge`: Standalone phone challenge service backed by `SmsProvider` (`LogSmsProvider` bound in `AppServiceProvider`).

---

## 5. Main Business Domains and Relationships

1. **Identity**: `User`, `UserDevice` (FCM tokens), `OtpChallenge`, `OtpVerification`.
2. **Merchants & Stores**: A `User` belongs to `Merchant` businesses via `MerchantMember`. A `Merchant` owns one or more `Store` branches located in a `Market` (commercial district) under `City`/`Governorate`, typed by `StoreType`, with `StoreLocation`, `StoreHours`, and allowed `Category` assignments.
3. **Catalog & Listings**: Canonical shared `Product` -> `ProductVariant` (color/option/GTIN) -> store-specific `Listing` (price, stock, condition, `ListingMedia`, `ListingWarranty`, `MerchantDiscount`). Shared products edited by a merchant are forked via `CopyOnWriteCatalogService` (`DuplicateProductForMerchant`).
4. **Orders & Checkout**: `Cart` / `CartItem` -> `CheckoutService` -> `Order` (aggregate customer order, `OrderStatus` enum) -> per-store `Suborder` (with `FulfillmentType`, `DeliveryPriceEstimate`, `SuborderStatusHistory`) -> `OrderItem`, `InventoryMovement`, `MerchantFinancialLedger`, `RefundRequest`.
5. **Delivery & Moderation**: `Driver`, `DriverVehicle`, `VehicleType`, `DeliveryPricingConfig`, `DeliveryMatchingConfig`; `ListingDecisionMade` event triggers `ReevaluateStorePublicationOnListingApproval`.

---

## 6. Database Interaction Patterns

- **External Route Keys**: Public-facing models (`User`, `Merchant`, `Store`, `Product`, `Listing`, `Order`, `Suborder`) use ULID `public_id` as `getRouteKeyName()`, keeping auto-increment integer IDs internal.
- **Transactional Integrity**: Multi-record writes (`CheckoutService::placeOrder`, `CustomerOrderActionService::cancelSuborder`, `CartService::addItem`, `UpdateMerchantListing::execute`, `ProposeProduct::execute`) execute inside `DB::transaction()` with `lockForUpdate()` ordered consistently by primary key to prevent deadlocks and overselling.
- **N+1 Prevention**: API resources check `$this->relationLoaded(...)` (`ProductResource`) and controllers eager-load nested relations (`brand`, `primaryCategory`, `store.market`, `media`, `discounts`).

---

## 7. API Response Conventions

All `/api/v1` endpoints return JSON using a consistent envelope:
- **Single / Collection**:
  ```json
  { "data": ..., "message": "..." }
  ```
- **Paginated**:
  ```json
  {
    "data": [...],
    "meta": { "current_page": 1, "last_page": 5, "per_page": 15, "total": 72 },
    "message": "..."
  }
  ```
  Controllers reuse `App\Support\Traits\PaginationMeta::paginationMeta($paginator)`.
- **Validation & Auth Errors**: Configured in `bootstrap/app.php` to always render JSON for `api/*` routes or `expectsJson()` requests.
- **Currency**: Defaults to `config('storefront.currency', 'EGP')`.

---

## 8. Background Jobs, Events, and Caching

- **Jobs**: `OptimizeImageVariantsJob` (`ShouldQueue`, `ShouldBeUnique`, 3 retries) processes responsive `thumbnail`, `card`, `detail`, and `zoom` variants via `ImageOptimizationService`.
- **Events & Listeners**: `ListingDecisionMade` -> `ReevaluateStorePublicationOnListingApproval`; `UserRegistered` dispatched on registration.
- **Caching**:
  - `mobile_home_feed`: 5-minute cache in `MobileHomeController` (TTL via `config('storefront.mobile_home_cache_minutes')`).
  - `api_categories_tree`, `api_categories_flat`, `categories:active:ids_tree`, `category_tree_root_*`: 1-hour cache across `CatalogController`, `SearchCatalog`, and `CategoryHierarchyService`.
  - `catalog_search_meta:{categoryId}`: 5-minute cache in `CatalogMetadataService`.
  - `search_suggestions:*` & `popular_searches:*`: 5-minute cache in `SearchSuggestionService`.
  - **Cache Invalidation**: `Category` model `saved`/`deleted` hooks call `CategoryHierarchyService::clearCache()`, clearing tree caches and `mobile_home_feed`.

---

## 9. Where Developers Should Add New Features

- **New domain action / write workflow**: `app/Modules/{Domain}/Actions/` (plus `Data/` DTO and `Http/Requests/` FormRequest).
- **New API endpoint**: Controller in `app/Modules/{Domain}/Http/Controllers/Api/`, route in `routes/api.php`, response formatted with a `JsonResource` in `app/Modules/{Domain}/Http/Resources/`.
- **New web portal page**: Controller in `app/Http/Controllers/{Admin,Customer,Merchant,Store}/`, route in the matching `routes/{admin,customer,merchant,web}.php` file.
- **Shared model traits or helpers**: `app/Support/Traits/` or `app/Support/helpers.php`.

---

## 10. Key Architectural Conventions

- Always use backed PHP enums for workflow states (`OrderStatus`, `ListingStatus`, `StoreStatus`, `PaymentMethod`, `FulfillmentType`, etc.).
- Keep `ProductImageResolver::resolve()` free of unnecessary filesystem `stat()` checks for known storage directories (`products/`, `listings/`, `markets/`, `drivers/`, `vehicles/`, `refunds/`, `stores/`).
- Share localized model name accessors via `App\Support\Traits\HasLocalizedName`.
- Use `localized_route()` / `localized_redirect()` for all web portal links and redirects to preserve active `en`/`ar` locale routing.
- Always run `php artisan config:clear` (or `composer test`) before running PHPUnit locally if `bootstrap/cache/config.php` was generated, and run `vendor/bin/pint --dirty` after PHP changes.

---

## Updated `app/` Directory Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/ (19 portal controllers)
│   │   ├── Customer/ (6 portal controllers)
│   │   ├── Merchant/ (8 portal controllers + Concerns/HasActiveStore.php)
│   │   └── Store/ (CartController, CheckoutController, DeliveryLocationController, MarketController, ShopDirectoryController, ShoppingModeController, StorefrontController)
│   ├── Middleware/ (EnsureAdminAccess, RedirectIfMerchantVerified, SecurityHeaders, SetAppLocale)
│   └── Requests/Admin/
├── Jobs/
│   └── OptimizeImageVariantsJob.php
├── Models/
│   ├── OtpVerification.php
│   └── User.php
├── Modules/
│   ├── Catalog/ (Actions: DetectBrandFromTitle, DuplicateProductForMerchant, ProposeProduct, SearchCatalog; Services: CatalogMetadataService, CategoryHierarchyService, CategorySpecificationService, ColorEngineService, ProductReviewService, RelatedProductsService, SearchSuggestionService, StoreCatalogService, Testing/LegacyStoreCatalogFallback; Resources incl. OfferResource, ProductDetailResource, ProductResource)
│   ├── Delivery/ (Enums, Models, Services)
│   ├── Identity/ (Actions, Data, Enums, Events, Http, Models, Otp/)
│   ├── Listings/ (Actions: CreateListing, DuplicateListing, SubmitListingForReview, UpdateListing, UpdateMerchantListing; Data, Enums, Http, Models, Policies, Services)
│   ├── Marketing/ (Models)
│   ├── Merchants/ (Actions, Data, Enums, Http, Models, Policies, Services)
│   ├── Moderation/ (Actions, Events, Http, Listeners)
│   ├── Orders/ (Enums incl. OrderStatus; Http, Models, Services incl. CartService, CheckoutService, CustomerAddressService, CustomerOrderActionService, OrderFulfillmentService)
│   └── Stores/ (Actions, Data, Enums, Http, Models, Policies, Services)
├── Notifications/ (Channels/FcmChannel, ListingModerationDecided, MerchantVerificationDecided)
├── Providers/AppServiceProvider.php
├── Services/
│   ├── Images/ (ImageOptimizationService, ImageUploadService)
│   ├── Notifications/FcmService.php
│   ├── OtpService.php
│   └── ProductImageResolver.php
├── Support/
│   ├── Traits/ (HasLocalizedName, PaginationMeta)
│   └── helpers.php
└── View/Composers/ (CustomerPortalComposer, StoreHeaderComposer)
```
