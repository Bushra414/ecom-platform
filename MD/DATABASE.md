# Database Design — Shopping Streets Marketplace

**Status:** Implementation blueprint; final SQL/migrations require gateway and business-policy validation.  
**DBMS:** MySQL 8.4 LTS, InnoDB, `utf8mb4`.  
**See:** [SYSTEM_DESIGN.md](SYSTEM_DESIGN.md), [WORKFLOWS.md](WORKFLOWS.md).

## 1. Conventions

- Internal keys: `BIGINT UNSIGNED AUTO_INCREMENT`; external IDs: `CHAR(26)` ULID with unique index. FKs refer to internal IDs.
- Times: `DATETIME(6)` in UTC, nullable only when genuinely optional. `created_at`, `updated_at` unless immutable append-only rows.
- Money: `DECIMAL(18,4)` and `currency CHAR(3)`; integer minor units may be preferable for payment-provider boundaries. No floats.
- Quantities: `INT UNSIGNED` unless weight-based sales introduced; no implicit fractional inventory.
- `status` fields: explicit PHP enums and validated transitions, stored as `VARCHAR(32)` for forward migration flexibility.
- Soft-delete merchant-facing catalog content only where safe. **Never soft-delete financial audit entries to hide history.**
- Foreign keys use `RESTRICT` for financial/order history and deliberate cascade only for disposable dependent records.
- Product media use object keys, not full mutable URLs. Private verification documents use private bucket and authorized signed access.
- Arabic/English searchable fields: explicit `*_ar`, `*_en`; fallback policy in API; normalization in search index.

## 2. Identity and merchants

| Table | Columns (types abbreviated) | Indexes / constraints |
|---|---|---|
| `users` | `id`, `public_id`, `name`, `email?`, `phone?`, `password_hash?`, `locale`, `status`, `email_verified_at?`, `phone_verified_at?`, timestamps | UNIQUE public_id, UNIQUE nullable normalized email, UNIQUE nullable E.164 phone; at least one contact method enforced in application |
| `user_addresses` | `id`, `user_id`, `label`, `recipient_name`, `phone`, `governorate_id`, `city_id`, `address_line1`, `address_line2?`, `latitude?`, `longitude?`, `is_default` | INDEX user_id; validated coordinate bounds |
| `merchants` | `id`, `public_id`, `legal_name`, `display_name`, `business_type`, `tax_reference?`, `verification_status`, `status`, timestamps | UNIQUE public_id; INDEX verification_status/status |
| `merchant_members` | `id`, `merchant_id`, `user_id`, `role`, `status`, `joined_at` | UNIQUE (merchant_id,user_id); INDEX user_id |
| `merchant_documents` | `id`, `merchant_id`, `document_type`, `private_object_key`, `status`, `uploaded_by`, `reviewed_by?`, timestamps | INDEX (merchant_id,status); no public URL |
| `merchant_verification_reviews` | `id`, `merchant_id`, `reviewer_id`, `decision`, `reason?`, `created_at` | INDEX (merchant_id,created_at) |
| `merchant_payment_accounts` | `id`, `merchant_id`, `provider`, `provider_account_ref?`, `onboarding_status`, `payout_status`, `verified_at?` | UNIQUE (provider,provider_account_ref) when nonnull; INDEX merchant_id |

Use Spatie tables for global roles/permissions. **Merchant-local role** is in membership and enforced via policies; do not grant global admin roles for store staff. Consider merchant-member role assignments as a join table if multiple local roles are needed.

## 3. Geography and stores

| Table | Columns | Indexes / constraints |
|---|---|---|
| `governorates` | `id`, `name_ar`, `name_en`, `code` | UNIQUE code |
| `cities` | `id`, `governorate_id`, `name_ar`, `name_en` | INDEX governorate_id |
| `markets` | `id`, `public_id`, `city_id`, `name_ar`, `name_en`, `slug`, `description_ar?`, `description_en?`, `status` | UNIQUE public_id, UNIQUE (city_id,slug) |
| `market_boundaries` | `id`, `market_id`, `geojson`, `revision` | INDEX market_id; validate GeoJSON application-side |
| `stores` | `id`, `public_id`, `merchant_id`, `market_id`, `name_ar`, `name_en`, `slug`, `status`, `visibility`, timestamps, `deleted_at?` | UNIQUE public_id, UNIQUE (merchant_id,slug); INDEX (market_id,status) |
| `store_locations` | `id`, `store_id`, `address_text`, `latitude DECIMAL(10,7)`, `longitude DECIMAL(10,7)`, `place_id?` | UNIQUE store_id if one location per store |
| `store_hours` | `id`, `store_id`, `weekday TINYINT`, `opens_at`, `closes_at`, `is_closed` | Multiple time intervals/day supported by row index or `slot` field; INDEX (store_id,weekday) |
| `store_categories` | `store_id`, `category_id` | PK (store_id,category_id) |
| `store_media` | `id`, `store_id`, `object_key`, `kind`, `sort_order` | INDEX (store_id,sort_order) |
| `delivery_zones` | `id`, `name_ar`, `name_en`, `geometry_json?`, `status` | INDEX status |
| `store_delivery_zones` | `id`, `store_id`, `zone_id`, `fee DECIMAL(18,4)`, `min_order?`, `eta_min?`, `eta_max?` | UNIQUE (store_id,zone_id) |

## 4. Catalog and listings

| Table | Columns | Indexes / constraints |
|---|---|---|
| `categories` | `id`, `parent_id?`, `slug`, `name_ar`, `name_en`, `is_active`, `sort_order` | UNIQUE slug, INDEX parent_id; prevent ancestry cycles |
| `brands` | `id`, `slug`, `name`, `logo_key?` | UNIQUE slug |
| `products` | `id`, `public_id`, `brand_id?`, `primary_category_id`, `name_ar`, `name_en`, `model?`, `catalog_status`, `created_by?` | UNIQUE public_id; INDEX (primary_category_id,catalog_status) |
| `product_categories` | `product_id`, `category_id` | PK (product_id,category_id) |
| `product_variants` | `id`, `public_id`, `product_id`, `gtin?`, `option_signature`, `canonical_sku?`, `status` | UNIQUE public_id; UNIQUE valid GTIN if provided; UNIQUE (product_id,option_signature) |
| `product_attributes` | `id`, `category_id`, `code`, `label_ar`, `label_en`, `data_type`, `is_required`, `is_filterable` | UNIQUE (category_id,code) |
| `product_attribute_options` | `id`, `attribute_id`, `code`, `value_ar`, `value_en` | UNIQUE (attribute_id,code) |
| `product_attribute_values` | `id`, `attribute_id`, `product_id?`, `variant_id?`, `value_text?`, `value_number?`, `value_bool?`, `option_id?` | Ensure exactly one product/variant owner and value type; indexes by attribute and owner |
| `product_media` | `id`, `product_id`, `variant_id?`, `object_key`, `sort_order` | INDEX (product_id,sort_order) |
| `product_match_requests` | `id`, `merchant_id`, `source_product_id`, `target_product_id?`, `status`, `reviewed_by?` | INDEX (status,created_at) |
| `listings` | `id`, `public_id`, `merchant_id`, `store_id`, `product_variant_id`, `seller_sku?`, `price`, `compare_at_price?`, `currency`, `condition`, `status`, `visibility`, `fulfillment_flags`, timestamps | UNIQUE public_id; INDEX (store_id,status); INDEX (product_variant_id,status); store must belong to merchant |
| `listing_media` | `id`, `listing_id`, `object_key`, `sort_order` | INDEX (listing_id,sort_order) |
| `listing_warranties` | `id`, `listing_id`, `warranty_type`, `months?`, `terms_ar?`, `terms_en?` | INDEX listing_id |
| `listing_price_history` | `id`, `listing_id`, `old_price`, `new_price`, `actor_id`, `created_at` | INDEX (listing_id,created_at) |
| `listing_status_history` | `id`, `listing_id`, `from_status`, `to_status`, `actor_id`, `reason?`, `created_at` | INDEX listing_id |

**Duplicate listing policy:** one active listing per `(store_id,product_variant_id,condition)` unless merchant explicitly supports separate fulfillment/offer packages. Enforce using application transactional checks or a generated active-key strategy in MySQL (a simple unique index including `status` is insufficient for historical records).

## 5. Inventory

| Table | Columns | Constraints |
|---|---|---|
| `inventory_stocks` | `id`, `listing_id`, `on_hand INT`, `reserved INT`, `safety_stock INT`, `version INT` | UNIQUE listing_id; all quantities >= 0; available must not be negative under active reservations |
| `inventory_reservations` | `id`, `listing_id`, `checkout_session_id`, `order_item_id?`, `quantity`, `status`, `expires_at`, `released_at?` | INDEX (status,expires_at); UNIQUE (checkout_session_id,listing_id) for one reservation per listing/checkout |
| `inventory_movements` | `id`, `listing_id`, `quantity_delta SIGNED INT`, `movement_type`, `reference_type`, `reference_id`, `actor_id?`, `created_at` | INDEX (listing_id,created_at); unique business operation key recommended |

Atomic reservation example (within transaction): `UPDATE inventory_stocks SET reserved = reserved + :qty, version = version + 1 WHERE listing_id = :id AND on_hand - reserved - safety_stock >= :qty`. Require affected row count = 1. Expiration job releases only still-active reservations, using row lock/idempotent state transition. On capture, decrement both `on_hand` and `reserved` once; append movement. Define reservation lifetime and recovery for late successful payment.

## 6. Cart, checkout, orders

| Table | Columns | Constraints |
|---|---|---|
| `carts` | `id`, `user_id`, `currency`, `status` | One active cart/user/currency policy |
| `cart_items` | `id`, `cart_id`, `listing_id`, `quantity` | UNIQUE (cart_id,listing_id) |
| `checkout_sessions` | `id`, `public_id`, `user_id`, `cart_id`, `status`, `expires_at`, `idempotency_key`, `pricing_snapshot_json` | UNIQUE public_id; UNIQUE (user_id,idempotency_key) scoped operation |
| `checkout_addresses` | `id`, `checkout_session_id`, `address_snapshot_json` | UNIQUE checkout_session_id |
| `orders` | `id`, `public_id`, `order_number`, `user_id`, `currency`, `subtotal`, `discount_total`, `shipping_total`, `tax_total`, `grand_total`, `payment_status`, `status` | UNIQUE public_id/order_number; INDEX (user_id,created_at) |
| `merchant_orders` | `id`, `order_id`, `merchant_id`, `store_id`, `fulfillment_method`, `status`, `subtotal`, `discount_total`, `shipping_total`, `tax_total`, `total` | INDEX (merchant_id,status,created_at) |
| `order_items` | `id`, `merchant_order_id`, `listing_id`, `product_variant_id`, `quantity`, `unit_price`, `discount_amount`, `tax_amount`, `line_total`, `snapshot_json` | INDEX merchant_order_id; preserve historical FKs via RESTRICT |
| `order_status_history` | `id`, `merchant_order_id`, `from_status`, `to_status`, `actor_id?`, `reason?`, `created_at` | INDEX (merchant_order_id,created_at) |
| `shipments` | `id`, `merchant_order_id`, `provider?`, `tracking_reference?`, `status`, `delivery_snapshot_json?` | INDEX merchant_order_id |
| `shipment_events` | `id`, `shipment_id`, `status`, `metadata_json`, `occurred_at` | INDEX (shipment_id,occurred_at) |
| `returns` | `id`, `merchant_order_id`, `requested_by`, `status`, `reason`, `requested_at` | INDEX (merchant_order_id,status) |
| `return_items` | `id`, `return_id`, `order_item_id`, `quantity`, `condition?` | UNIQUE (return_id,order_item_id) |

Amounts are **snapshotted** at order placement, including applied tax rules, merchant display name, product name, seller SKU, warranty and fulfillment promises. For split checkout, each merchant order is independently fulfillable/refundable.

## 7. Payments and financial ledger

| Table | Columns | Constraints |
|---|---|---|
| `payment_intents` | `id`, `order_id`, `provider`, `amount`, `currency`, `status`, `provider_reference?`, `expires_at?` | UNIQUE (provider,provider_reference) where present |
| `payment_attempts` | `id`, `payment_intent_id`, `provider_transaction_id?`, `status`, `failure_code?`, `created_at` | UNIQUE (provider_transaction_id) scoped by provider via denormalized provider or join check |
| `payment_webhook_events` | `id`, `provider`, `event_id`, `event_type`, `payload_json`, `signature_verified_at`, `processed_at?`, `processing_status` | UNIQUE (provider,event_id) |
| `refunds` | `id`, `payment_intent_id`, `provider_refund_id?`, `amount`, `currency`, `status`, `reason`, `idempotency_key` | UNIQUE (payment_intent_id,idempotency_key) |
| `refund_items` | `id`, `refund_id`, `order_item_id`, `quantity`, `amount` | INDEX refund_id |
| `commission_rules` | `id`, `merchant_id?`, `category_id?`, `rate_bps`, `fixed_fee`, `currency`, `effective_from`, `effective_to?`, `priority` | INDEX (merchant_id,category_id,effective_from); define precedence |
| `merchant_order_financials` | `id`, `merchant_order_id`, `revision`, `gross`, `commission`, `provider_fee`, `merchant_net`, `currency`, `created_at` | UNIQUE (merchant_order_id,revision); immutable versions |
| `ledger_accounts` | `id`, `account_code`, `owner_type?`, `owner_id?`, `currency`, `account_type` | UNIQUE (account_code,currency) |
| `ledger_transactions` | `id`, `event_type`, `reference_type`, `reference_id`, `idempotency_key`, `posted_at` | UNIQUE idempotency_key |
| `ledger_entries` | `id`, `transaction_id`, `account_id`, `debit`, `credit` | INDEX (account_id,transaction_id); only one of debit/credit > 0 |
| `settlements` | `id`, `merchant_id`, `currency`, `amount`, `status`, `period_start`, `period_end` | INDEX (merchant_id,status) |
| `settlement_items` | `id`, `settlement_id`, `merchant_order_id`, `allocation_type`, `amount`, `reference_id?` | Unique payable allocation reference; avoid duplicate payout |
| `payouts` | `id`, `settlement_id`, `provider`, `provider_payout_ref?`, `amount`, `status`, `requested_at?`, `confirmed_at?` | UNIQUE (provider,provider_payout_ref) where present |
| `reconciliation_runs` | `id`, `provider`, `period_start`, `period_end`, `status`, `difference_amount`, `report_key?` | INDEX (provider,period_start) |

**Ledger invariant:** each posted transaction has `SUM(debit)=SUM(credit)` in the same currency, enforced in the posting service inside one DB transaction. Never edit posted entries; create reversing entries. Reserve separate accounts for payment clearing, merchant payable, platform revenue, provider fees, refunds and payout clearing. Chargebacks/disputes require a dedicated adjustment type before launch if supported by gateway.

## 8. Engagement, moderation and infrastructure

- `promotions(id, merchant_id?, store_id?, type, starts_at, ends_at, status, rules_json)`; `promotion_targets`; `promotion_redemptions`; `coupons`.
- `favorites(user_id, subject_type, subject_id)` with safe polymorphic allowlist; `recently_viewed`; `saved_searches`.
- `store_reviews`, `product_reviews`, `review_media`, `review_reports` with purchase verification when appropriate.
- `notifications`, `device_tokens`, `notification_preferences`.
- `moderation_cases`, `moderation_actions`, `content_reports`, `audit_logs` (actor, scope, action, before/after redacted JSON, correlation ID).
- `search_synonyms`, `search_query_logs` (retention-limited), `store_daily_metrics`, `listing_daily_metrics`, `market_daily_metrics`.
- `outbox_events(id, event_type, aggregate_type, aggregate_id, payload_json, occurred_at, published_at?, retry_count)` and `idempotency_records(actor_scope, operation, key, request_hash, response_ref, expires_at)`.

## 9. Migration order

1. Geography, users/auth/roles → merchants/members/documents.
2. Markets/stores/hours/locations/zones → categories/brands/products/variants/attributes.
3. Listings/media/warranties → inventory and audit histories.
4. Carts/checkout → orders/merchant_orders/items/shipping/returns.
5. Payment intents/events/refunds → commission rules/ledger → settlements/payouts.
6. Promotions/reviews/notifications/moderation/outbox/analytics.

## 10. Mandatory migration and integration tests

- FK integrity, unique public IDs, localized slugs, and category cycle prevention.
- Cross-merchant access denied at repository/policy/API layers.
- Concurrent reservations never oversell; release and consume exactly once.
- Replayed checkout requests return same order; duplicate payment webhook posts one capture.
- Total refunds never exceed captured amount; double-entry postings always balance.
- Settlement allocation cannot pay the same liability twice; late refund creates adjustment.
- Catalog merges preserve listing ownership and order snapshots.


---

## Implementation Reality & Migration Reconciliation (As of Nov 2026)

> The schema below documents what is **actually migrated** across all **`17` consolidated migration files (`68` tables)** in `database/migrations/`, and how it compares to the early design blueprint above.

### Active Database Tables by Domain (`68` Tables)

| Domain | Implemented Tables | Notes / Divergences from Blueprint |
|---|---|---|
| **Laravel Core, Auth, OTP & RBAC (16)** | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `personal_access_tokens`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `otp_challenges` | `users` includes `google_id`, `avatar`, and `preferences` directly in `0001_01_01_000000_create_users_table`; OTP and notifications grouped in `2026_10_29_000001_create_otp_challenges_and_notifications_tables`. |
| **Geography & Commercial Districts (5)** | `governorates`, `cities`, `markets`, `market_categories`, `market_addition_requests` | Blueprint `market_boundaries` not created separately; `markets` includes coordinates, `boundary_coordinates` JSON, banner/hours fields, and `market_categories` inside `2026_10_29_000004_create_markets_tables`. |
| **Taxonomy & Canonical Catalog (9)** | `categories`, `brands`, `store_types`, `store_type_categories`, `category_attributes`, `products`, `product_categories`, `product_variants`, `product_attribute_values` | `store_types`, `store_type_categories`, and `category_attributes` run in `2026_10_29_000003_create_categories_brands_and_store_types_tables` before `stores`; `products.colors`, variant color/hex, and `product_attribute_values` live in `2026_10_29_000007_create_products_and_variants_tables`. |
| **Merchants & Onboarding (6)** | `merchants`, `merchant_members`, `merchant_categories`, `merchant_documents`, `merchant_verification_reviews`, `onboarding_progress` | Consolidated into `2026_10_29_000005_create_merchants_and_onboarding_tables`. |
| **Stores (6)** | `stores`, `store_locations`, `store_hours`, `store_categories`, `store_media`, `store_verification_reviews` | `stores` includes `store_type_id`, geography FKs, verification status, media/license keys, and `store_verification_reviews` inline in `2026_10_29_000006_create_stores_tables`. |
| **Listings, Proposals & Inventory (7)** | `listings`, `listing_media`, `listing_warranties`, `listing_status_history`, `product_match_requests`, `catalog_proposals`, `inventory_movements` | Consolidated into `2026_10_29_000008_create_listings_and_inventory_tables`; stock is held on `listings.stock_quantity` with immutable `inventory_movements` log. |
| **Open Delivery Operations (6)** | `drivers`, `vehicle_types`, `driver_vehicles`, `delivery_pricing_configs`, `delivery_matching_configs`, `delivery_price_estimates` | Supersedes blueprint static `delivery_zones` / `store_delivery_zones`; consolidated into `2026_10_29_000009_create_delivery_and_drivers_tables` before orders so `suborders` can reference `delivery_price_estimates` inline. |
| **Orders, Fraud/OTP & Ledger (9)** | `customer_addresses`, `orders`, `suborders`, `suborder_status_history`, `order_items`, `refund_requests`, `settlements`, `platform_commission_configs`, `merchant_financial_ledgers` | Blueprint `user_addresses` -> **`customer_addresses`**; `merchant_orders` -> **`suborders`**. `2026_10_29_000010_create_orders_and_checkout_tables` includes `delivery_otp`, cancellation fields, `delivery_price_estimate_id`, and `suborder_status_history`; `2026_10_29_000011_create_finance_and_ledger_tables` includes merchant dispute fields, settlements, and ledgers. |
| **Customer Engagement (4)** | `carts`, `cart_items`, `wishlists`, `product_reviews` | Consolidated into `2026_10_29_000012_create_customer_engagement_tables`. |

### Schema Areas Not Yet Migrated
- Atomic checkout stock reservation tables (`inventory_reservations`)
- Online payment gateway transactions & webhook idempotency logs
- Driver wallets, cash collection reconciliation, & live GPS location stream tables (deferred until Driver Mobile App phase)
- Product Q&A and support ticket tables
