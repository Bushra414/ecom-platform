# REST API Contract — Shopping Streets Marketplace

**Base:** `/api/v1` · **Format:** JSON over HTTPS · **Status:** Proposed v1 contract.  
**Web:** Inertia controllers use the same application actions; API is optimized for Flutter.  
**Specification:** Publish OpenAPI 3.1 and generate typed client models before mobile implementation.

## 1. Protocol conventions

- Identifiers are opaque public ULIDs; never expose internal database IDs.
- Locale: `Accept-Language: ar|en`; response includes `locale`, translated labels and fallback behavior.
- Money: `{ "amount": "18900.0000", "currency": "EGP" }` (decimal string, never JSON float).
- Dates: ISO 8601 UTC; presentation localizes to Egypt.
- Pagination: cursor where stable sort required; response `{data,meta:{next_cursor,has_more}}`.
- Filters: `?market_id=...&category_id=...&brand_id=...&min_price=...&max_price=...&sort=price_asc`.
- Errors: `{ "error": { "code": "STOCK_UNAVAILABLE", "message": "...", "details": {}, "request_id": "..." } }`.
- HTTP: 400 malformed; 401 unauthenticated; 403 unauthorized; 404 not found (including tenant-hidden); 409 state conflict; 422 validation; 429 rate limit; 500 unexpected.
- Write retries: `Idempotency-Key` required on checkout confirmation, payment/refund requests and other money-affecting operations. Same key + different request hash → 409.
- Auth: web session+CSRF; mobile Sanctum bearer token per device. Refresh/revocation policy defined during auth implementation. Use no long-lived tokens in URL.

## 2. Public discovery

| Method | Route | Description |
|---|---|---|
| GET | `/markets` | Search/filter markets |
| GET | `/markets/{market}` | Market details |
| GET | `/markets/{market}/stores` | Stores in district |
| GET | `/stores/{store}` | Public store details, hours, pickup/delivery summary |
| GET | `/stores/{store}/listings` | Merchant offers |
| GET | `/categories` | Hierarchical taxonomy |
| GET | `/brands` | Brand directory |
| GET | `/products` | Canonical catalog browse |
| GET | `/products/{product}` | Product with variants and summary |
| GET | `/products/{product}/offers` | Comparable merchant offers |
| GET | `/listings/{listing}` | Seller-specific offer details |
| GET | `/search` | Federated products/stores/markets with facets |

Public product listing responses include a `purchasable` flag based on listing visibility, merchant payment eligibility, stock and fulfillment capability; checkout still revalidates.

## 3. Identity and customer

| Method | Route | Description |
|---|---|---|
| POST | `/auth/register` | Register user |
| POST | `/auth/login` | Obtain device token |
| POST | `/auth/logout` | Revoke current token |
| GET | `/me` | Profile and memberships |
| PATCH | `/me` | Profile update |
| GET/POST | `/me/addresses` | Saved addresses |
| PATCH/DELETE | `/me/addresses/{address}` | Modify/remove address |
| GET | `/cart` | Active cart |
| POST | `/cart/items` | Add listing/quantity |
| PATCH | `/cart/items/{item}` | Update quantity |
| DELETE | `/cart/items/{item}` | Remove item |
| POST | `/checkout/sessions` | Create checkout session from cart |
| GET | `/checkout/sessions/{session}` | Current quote/expiry |
| POST | `/checkout/sessions/{session}/quote` | Reprice with address and fulfillment selection |
| POST | `/checkout/sessions/{session}/confirm` | Reserve stock/create pending order/payment intent |
| GET | `/orders` | Customer order history |
| GET | `/orders/{order}` | Parent order and merchant-order statuses |
| POST | `/orders/{order}/cancellation-requests` | Request cancellation |
| POST | `/returns` | Request eligible return |
| GET | `/returns/{return}` | Return status |
| GET/POST | `/favorites` | View/save favorites |
| DELETE | `/favorites/{favorite}` | Remove favorite |
| POST | `/devices` | Register FCM token |
| DELETE | `/devices/{device}` | Revoke token |

## 4. Merchant

All routes require an authenticated merchant member and context-specific policies. Where multiple merchant businesses are supported, prefer explicit `{merchant}` in resource creation routes or a validated active-merchant header, never an unchecked request field.

| Method | Route | Description |
|---|---|---|
| GET/POST | `/merchant/businesses` | List memberships / create business |
| GET/PATCH | `/merchant/businesses/{merchant}` | Business profile |
| POST | `/merchant/businesses/{merchant}/verification-documents` | Upload private docs |
| GET | `/merchant/businesses/{merchant}/activation` | Verification/payment readiness |
| GET/POST | `/merchant/businesses/{merchant}/stores` | Stores |
| GET/PATCH | `/merchant/stores/{store}` | Store details |
| POST | `/merchant/stores/{store}/media` | Store media |
| GET | `/merchant/catalog/search` | Match canonical products |
| POST | `/merchant/catalog/proposals` | Provisional product proposal |
| GET/POST | `/merchant/stores/{store}/listings` | Listings |
| GET/PATCH | `/merchant/listings/{listing}` | Listing detail/update |
| POST | `/merchant/listings/{listing}/publish` | Submit/publish under policy |
| POST | `/merchant/listings/{listing}/inventory-adjustments` | Audited stock adjustment |
| GET | `/merchant/orders` | Merchant-scoped orders |
| GET | `/merchant/orders/{merchantOrder}` | Order details |
| POST | `/merchant/orders/{merchantOrder}/accept` | Accept order |
| POST | `/merchant/orders/{merchantOrder}/fulfillment-events` | Allowed state transition |
| GET | `/merchant/settlements` | Settlement and payout history |
| GET | `/merchant/analytics/overview` | Store performance |
| GET/POST | `/merchant/promotions` | Merchant campaigns |

## 5. Administration

| Method | Route | Description |
|---|---|---|
| GET/POST/PATCH | `/admin/markets[/{market}]` | Manage districts |
| GET | `/admin/merchants` | Merchant directory |
| POST | `/admin/merchants/{merchant}/verification-decisions` | Approve/reject/request changes |
| GET | `/admin/catalog/proposals` | Canonical matching queue |
| POST | `/admin/catalog/proposals/{proposal}/decisions` | Review proposal |
| GET | `/admin/moderation/cases` | Reports |
| POST | `/admin/moderation/cases/{case}/actions` | Moderate with audit |
| GET | `/admin/orders` | Operational orders |
| GET | `/admin/payments` | Gateway event/payment health |
| GET | `/admin/settlements` | Settlement queue |
| POST | `/admin/settlements/{settlement}/approve` | Permissioned approval |
| GET | `/admin/analytics/overview` | Platform metrics |
| GET | `/admin/audit-logs` | Read-only audit trail |

## 6. Payment webhooks (provider → server)

`POST /webhooks/payments/{provider}` is **not** a customer API. Verify provider signature over raw body, validate timestamp/replay protection as provider permits, persist event under unique `(provider,event_id)`, return safe acknowledgment and process idempotently. Never accept client-provided `paid=true` as proof. No webhook secrets in logs.

## 7. Request/response examples

**Add cart item**

```http
POST /api/v1/cart/items
Authorization: Bearer <token>
Content-Type: application/json

{"listing_id":"01EXAMPLELISTING000000001","quantity":2}
```

**Checkout confirmation**

```http
POST /api/v1/checkout/sessions/01EXAMPLECHECKOUT0000001/confirm
Idempotency-Key: 01EXAMPLEREQUEST00000001
Content-Type: application/json

{"address_id":"01EXAMPLEADDRESS00000001","fulfillment":{"store_id":"01EXAMPLESTORE000000001","method":"delivery"},"accepted_quote_version":3}
```

**Response: 201 (illustrative)**

```json
{
  "data": {
    "order_id": "01EXAMPLEORDER000000001",
    "status": "pending_payment",
    "payment": {
      "status": "requires_action",
      "redirect_url": "https://example-payment-provider.invalid/session/example"
    },
    "amount": {"amount":"18900.0000","currency":"EGP"}
  },
  "request_id":"req_example"
}
```

`redirect_url` is supplied only by the validated gateway adapter; never construct it from untrusted client input. If multi-merchant checkout is disabled, a cart containing multiple merchants returns `409 CHECKOUT_MERCHANT_LIMIT` with actionable correction details.

## 8. Core error codes

`UNAUTHENTICATED`, `FORBIDDEN`, `RESOURCE_NOT_FOUND`, `VALIDATION_FAILED`, `RATE_LIMITED`, `MERCHANT_NOT_PAYMENT_READY`, `LISTING_NOT_PURCHASABLE`, `PRICE_CHANGED`, `STOCK_UNAVAILABLE`, `CHECKOUT_EXPIRED`, `CHECKOUT_ALREADY_CONFIRMED`, `PAYMENT_PENDING`, `PAYMENT_FAILED`, `REFUND_NOT_ELIGIBLE`, `ORDER_STATE_CONFLICT`, `IDEMPOTENCY_CONFLICT`.

## 9. Contract testing and versioning

- Publish OpenAPI schema with examples, auth scopes and enums.
- Test backwards-compatible additive changes; introduce `/api/v2` for breaking contracts.
- Contract-test Arabic/English, nullability, money precision and pagination.
- Client retries only safe reads and explicitly idempotent writes; network timeouts trigger status lookup rather than blind duplicate payment attempts.


---

## Implementation Reality & Endpoint Inventory (As of Nov 2026 · Commit `6fba5cc`)

> There are **`37` active routes** registered under `/api/v1/*` (`routes/api.php`). All protected endpoints use **Laravel Sanctum** (`auth:sanctum`).

### Implemented `/api/v1/*` Endpoints

| Group | Method & URI | Controller Action |
|---|---|---|
| **Auth** | `POST /api/v1/auth/register`, `POST /api/v1/auth/login`, `POST /api/v1/auth/logout` | `Identity\Api\AuthController` |
| **Profile** | `GET /api/v1/me`, `PATCH /api/v1/me` | `Identity\Api\ProfileController` |
| **Public Catalog & Markets** | `GET /api/v1/markets`, `GET /api/v1/markets/{market}`, `GET /api/v1/categories`, `GET /api/v1/brands`, `GET /api/v1/catalog/search` | `Stores\Api\MarketController`, `Catalog\Api\CatalogController` |
| **Merchant Business & KYC** | `GET/POST /api/v1/merchant/businesses`, `GET/PATCH /api/v1/merchant/businesses/{merchant}`, `GET .../onboarding-progress`, `GET .../selling-eligibility`, `GET .../verification`, `POST .../verification-documents` | `Merchants\Api\MerchantBusinessController`, `MerchantOnboardingController`, `MerchantVerificationController` |
| **Merchant Catalog & Markets** | `POST /api/v1/merchant/businesses/{merchant}/catalog/proposals`, `POST /api/v1/merchant/market-requests` | `Catalog\Api\CatalogController`, `Stores\Api\MarketController` |
| **Merchant Stores** | `GET/POST /api/v1/merchant/businesses/{merchant}/stores`, `GET/PATCH /api/v1/merchant/stores/{store}`, `POST .../hours`, `POST .../location`, `GET .../publication-eligibility` | `Stores\Api\StoreController` |
| **Merchant Listings** | `GET/POST /api/v1/merchant/stores/{store}/listings`, `GET/PATCH /api/v1/merchant/listings/{listing}`, `POST .../publish`, `GET .../status-history` | `Listings\Api\ListingController` |
| **Admin Moderation (`role:admin\|super_admin`)** | `GET /api/v1/admin/merchants-verification`, `POST .../decisions`, `GET /api/v1/admin/listings-moderation`, `POST .../decisions` | `Moderation\Api\VerificationDecisionController`, `ListingModerationController` |

### Spec-Only API Domains (Not Implemented Yet)
- Customer Cart, Address Book CRUD, Checkout, & Payment Webhook APIs
- Order Tracking & Return/Dispute APIs
- Taxonomy, Storefront Cart Quotes, & Delivery Operations / Driver Mobile App APIs
