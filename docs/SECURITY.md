# Security, Access Control & Privacy — Shaabyati

---

## 1. Three-Tier Identity & Role Model

Platform access is enforced via **Spatie Laravel Permission** (`super_admin`, `admin`, `merchant`, `customer`, `driver`):

| Role / Tier | Scope & Access Boundary |
|---|---|
| **Admin (`super_admin`, `admin`)** | Protected by `EnsureAdminAccess` (`admin.access` middleware). Non-admin users hitting `/admin/*` receive **`404` stealth responses** (never `403` revealing admin routes). |
| **Merchant** | Scoped strictly to `MerchantMember` organization memberships and owned `Store` branches. Onboarding routes use `RedirectIfMerchantVerified`. |
| **Customer** | Scoped to personal `orders`, `customer_addresses`, `carts`, `wishlists`, `product_reviews`, `notifications`, and `user_devices`. |
| **Driver** | Dedicated `driver` role linked to `Driver` record; isolated to assigned deliveries, own earnings/reconciliations, and `RCP-*` handoff receipts (`403` on other drivers' receipts). |

---

## 2. Verified Implemented Controls

- **Admin Stealth & MFA:** `/admin/*` is shielded by `EnsureAdminAccess` (`404` stealth for non-admins) and `EnsureAdminMfaVerified` (`admin.mfa` middleware). Pure-PHP RFC 6238 TOTP MFA (`TotpService` + recovery codes) is activated by `ADMIN_MFA_ENABLED=true` in `.env` (`config/admin.php`).
- **Immutable Audit Trail:** `AdminAuditLog` + `AdminAuditService` record admin actions with old/new values, reason, IP, and reference IDs, blocking updates and deletes at the model level.
- **Web Authentication:** Laravel session cookies (`HttpOnly`, `SameSite`), CSRF tokens, throttled login/OTP routes, and Google OAuth (`GoogleAuthController`) with explicit Customer vs Merchant account-type selection.
- **Mobile API Authentication:** Laravel Sanctum per-device revocable tokens (`personal_access_tokens`), stored in `FlutterSecureStorage` on mobile. Auth endpoints are throttled (`10/min`); authenticated API routes are throttled (`60/min`).
- **Tenant & Resource Authorization:**
  - Dedicated policies: `ListingPolicy`, `MerchantPolicy`, `StorePolicy`.
  - Merchant controllers resolve stores through `HasActiveStore` and authenticated user memberships rather than trusting raw request `merchant_id` / `store_id` inputs.
- **Private KYC Document Storage:** Merchant verification files (`merchant_documents`) and store photos are stored on private storage and served exclusively via authorized `MerchantDocumentAccessController` (`preview` / `download`) routes.
- **Security Headers & Input Safety:** `SecurityHeaders` middleware applied globally; Form Requests validate all web and API inputs; `ProductImageResolver` and `ImageUploadService` enforce safe image MIME/extension handling and background optimization (`OptimizeImageVariantsJob`).
- **Financial Integrity & CSV Safety:** `LedgerService` enforces balanced double-entry postings in integer piasters (rejects negative amounts, handles concurrent `idempotency_key` retries safely), `LedgerTransaction` & `LedgerEntry` block updates/deletes at the model level, and CSV exports in `AdminSettlementController` / `AdminFinanceController` escape cells starting with `=`, `+`, `-`, or `@` against spreadsheet formula injection.
- **Anti-Fraud Delivery Handover:** `Suborder` stores `delivery_otp_hash` (`Hash::make`) and `delivery_otp_encrypted` (`Crypt::encryptString`), both `$hidden` from serialization. `revealCustomerHandoverOtp()` exposes the plaintext OTP solely to the owning customer during active handover statuses (`ready_for_pickup`, `handed_to_courier`, `out_for_delivery`); admins never see plaintext OTPs.
- **Negotiation & Price Integrity:** `NegotiationService` strictly authorizes participants (`customer_id` vs active `MerchantMember`), blocks self-acceptance, enforces 48-hour offer expiry, and `CheckoutService` validates `NegotiationStatus::Accepted`, quantity lock, listing match, and ownership inside `DB::transaction` + `lockForUpdate()`.

---

## 3. Production Launch Security Checklist

- [ ] Replace `LogSmsProvider` stub in `OtpService` with a production Egyptian SMS gateway.
- [ ] Enforce admin MFA and short session lifetimes for financial/settlement operators.
- [ ] Complete payment gateway webhook signature verification & idempotency tests before enabling online card checkout.
- [ ] Configure strict production `CORS` origins and `APP_DEBUG=false`.
