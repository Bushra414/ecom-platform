# Backend Architecture & Module Boundaries — Shaabyati

**Framework:** Laravel `^13.17` (PHP `^8.3` / 8.4) Modular Monolith  
**Database:** MySQL 8 (production) · SQLite `:memory:` (test suite)  
**Frontend (Web):** Blade + Tailwind CSS `^4.0` + Vite `^8.0` + Alpine/Vanilla JS + `mcamara/laravel-localization` (`^2.4`)  
**Auth & RBAC:** Laravel Sanctum `^4.3` + Spatie Laravel Permission `^8.3` + Laravel Socialite (Google OAuth)

---

## 1. Architectural Pattern

Shaabyati uses a **Domain-Oriented Modular Monolith**:
- **Portal HTTP Layer (`app/Http/Controllers/{Admin,Customer,Merchant,Store,Web}/`):** Thin web controllers for Blade portals; parse requests, invoke Module Actions/Services, and return views or `localized_redirect()` responses.
- **Business Domains (`app/Modules/{Domain}/`):** Self-contained domains housing Models, Enums, Actions, Services, Data DTOs, Policies, and `/api/v1` Controllers/Requests/Resources.
- **Shared Infrastructure (`app/Services/`, `app/Notifications/`, `app/Jobs/`, `app/Support/`, `app/View/Composers/`):** Cross-cutting services (`LedgerService`, `Money`, `ImageUploadService`, `ImageOptimizationService`, `FcmService`, `OtpService`, `ProductImageResolver`, `PlatformSettingsService`, `AdminAuditService`, `TotpService`), queued jobs (`OptimizeImageVariantsJob`), notification channels (`FcmChannel`), traits (`HasLocalizedName`, `PaginationMeta`), and global helpers (`localized_route()`, `localized_redirect()`).

---

## 2. Domain Modules (`app/Modules/`)

| Module | Core Responsibilities | Key Components |
|---|---|---|
| **Identity** | Auth, OTP, RBAC, User profiles, FCM devices, Customer notifications | `AuthController`, `PasswordResetController`, `ProfileController`, `DeleteCustomerAccount`, `DeviceController`, `CustomerNotificationController`, `ResolveActor`, `UserDevice`, `OtpChallenge` |
| **Stores** | Commercial districts (`Market`), district addition requests, physical `Store` branches, hours, GPS locations | `Market`, `MarketAdditionRequest`, `Store`, `StoreLocation`, `StoreHour`, `CreateMarketFromRequest`, `EvaluateStorePublicationEligibility` |
| **Merchants** | Merchant businesses, team memberships, 4-stage onboarding, KYC documents & reviews | `Merchant`, `MerchantMember`, `MerchantDocument`, `OnboardingProgress`, `EvaluateMerchantSellingEligibility` |
| **Catalog** | Store types, hierarchical categories, dynamic `CategoryAttribute` specs, brands, canonical `Product` & `ProductVariant`, search & reviews | `StoreType`, `Category`, `CategoryAttribute`, `Brand`, `Product` (`weight_kg`), `ProductVariant` (`weight_kg`), `SearchCatalog`, `SearchSuggestionService`, `CategorySpecificationService`, `RelatedProductsService`, `ColorEngineService`, `ProductReviewService` (`submitReview`, `updateReview`), `DetectBrandFromTitle`, `DuplicateProductForMerchant` |
| **Listings** | Merchant-specific offers, Copy-on-Write edits, duplicate offers, warranties, inventory movements, merchant discounts | `Listing`, `ListingWarranty`, `InventoryMovement`, `MerchantDiscount`, `CreateListing`, `UpdateMerchantListing`, `DuplicateListing`, `SubmitListingForReview` |
| **Negotiations** | Customer-to-store chat threads, dragged/attached orders & listings, 48h offers/counter-offers, cart deal locking | `Negotiation`, `NegotiationOffer`, `NegotiationMessage`, `NegotiationStatus`, `NegotiationService`, `CustomerNegotiationController`, `MerchantNegotiationController` |
| **Moderation** | Admin verification decisions for merchants and listings | `ListingModerationController`, `VerificationDecisionController`, `ApproveMerchantVerification`, `DecideListingModeration` |
| **Orders** | Customer addresses, DB carts, multi-vendor checkout, `Order` / `Suborder`, `WeightRange`, 6-digit handover OTP, refunds, `MerchantFinancialLedger`, `SettlementService` (auto `MCH-*` handout + one-click `confirmCashHandout()` + piaster-safe `summarizeEntries()`) | `CartService`, `CheckoutService`, `OrderFulfillmentService`, `CustomerOrderActionService`, `CustomerAddressService`, `SettlementService`, `Order`, `Suborder`, `OrderItem` (`pricing_source`, `negotiation_id`), `WeightRange`, `RefundRequest`, `MerchantFinancialLedger`, `Settlement`, `OrderStatus`, `LedgerEntryType` (`CommissionObligation`, `OrderCredit`, etc.) |
| **Delivery** | Independent drivers, vehicle types, driver vehicles (1 vehicle per driver), `11 EGP/km` customer pricing, `20 kg` policy, subsidies, Haversine proximity matching, Uber-style dispatch, cash handoffs & separate driver compensation payouts | `Driver`, `VehicleType`, `DriverVehicle`, `DeliveryTransaction`, `DriverReconciliation`, `DriverHandoffAllocation`, `FinancialDiscrepancy`, `DriverReconciliationService`, `DriverDispatchService`, `CustomerDeliveryPricingService`, `DeliveryPricingConfig`, `DeliverySubsidyRule`, `DeliveryMatchingConfig`, `RouteDistanceService`, `PricingCalculatorService`, `ProximityMatchingService` |
| **Marketing** | Promotional banners and storefront campaigns | `Banner` (and marketing models) |

---

## 3. Request Lifecycle & Localization

```text
routes/{web,api,admin,merchant,customer}.php
  -> Middleware (SetAppLocale, SecurityHeaders, auth:web|auth:sanctum, admin.access / role:..., throttle:...)
  -> Form Request (validation + authorize())
  -> Controller (thin adapter)
  -> Action / Domain Service (DB::transaction + lockForUpdate on stock/order writes)
  -> Eloquent Models + JsonResource / Blade View (with StoreHeaderComposer & CustomerPortalComposer)
```

- **Bilingual Routing:** All web routes run under `mcamara/laravel-localization` with English as default (`/`) and Arabic prefixed (`/ar/*`, named `ar.*`). Always use `localized_route()` / `localized_redirect()` for portal links.
- **Image Resolution:** `ProductImageResolver::resolve()` resolves storage paths (`products/`, `listings/`, `markets/`, `drivers/`, `vehicles/`, `refunds/`, `stores/`) cleanly without unnecessary filesystem `stat()` calls, paired with `OptimizeImageVariantsJob` for background image optimization.
