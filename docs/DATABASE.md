# Database Schema — Shaabyati

**Engine:** MySQL 8 (production) · SQLite `:memory:` (automated tests)  
**Migrations:** `27` migration files in `database/migrations/`  
**Total Tables:** `97` tables (`information_schema.tables`)

---

## 1. Consolidated Migration Inventory (27 Files / 97 Tables)

### A. Core Laravel, Auth, RBAC, OTP & Devices (17 tables)
1. `0001_01_01_000000_create_users_table.php` — `users` (uses `first_name`, `last_name`, `email`, `phone`, `gender`, `birthdate`, `nationality`, `google_id`, `locale`), `password_reset_tokens`, `sessions`
2. `0001_01_01_000001_create_cache_table.php` — `cache`, `cache_locks`
3. `0001_01_01_000002_create_jobs_table.php` — `jobs`, `job_batches`, `failed_jobs`
4. `2026_10_23_000424_create_permission_tables.php` — `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` (Spatie)
5. `2026_10_23_000424_create_personal_access_tokens_table.php` — `personal_access_tokens` (Sanctum)
6. `2026_10_29_000001_create_otp_challenges_and_notifications_tables.php` — `otp_challenges`, `otp_verifications`, `notifications`
7. `2026_11_30_002137_create_user_devices_table.php` — `user_devices` (FCM device tokens, platform `android`/`ios`/`web`, `last_active_at`)

### B. Geography & Commercial Districts (5 tables)
8. `2026_10_29_000002_create_governorates_and_cities_tables.php` — `governorates`, `cities`
9. `2026_10_29_000004_create_markets_tables.php` — `markets` (slug, bilingual names, city/governorate, hero/banner images, coordinates, `is_active`), `market_categories`, `market_addition_requests`

### C. Taxonomy & Canonical Catalog (9 tables)
10. `2026_10_29_000003_create_categories_brands_and_store_types_tables.php` — `categories` (self-referential `parent_id`), `brands`, `store_types`, `store_type_categories`, `category_attributes` (8 input types + filterable metadata)
11. `2026_10_29_000007_create_products_and_variants_tables.php` — `products` (canonical items with `primary_category_id`, `brand_id`), `product_categories`, `product_variants` (SKU, GTIN/barcode, color/attributes), `product_attribute_values`

### D. Merchants, Onboarding & Physical Stores (12 tables)
12. `2026_10_29_000005_create_merchants_and_onboarding_tables.php` — `merchants`, `merchant_members`, `merchant_categories`, `merchant_documents` (private storage paths), `merchant_verification_reviews`, `onboarding_progress`
13. `2026_10_29_000006_create_stores_tables.php` — `stores` (`merchant_id`, `market_id`, `store_type_id`), `store_locations` (GPS lat/lng, address), `store_hours`, `store_categories`, `store_media`, `store_verification_reviews`

### E. Listings, Inventory & Discounts (9 tables)
14. `2026_10_29_000008_create_listings_and_inventory_tables.php` — `listings` (`store_id`, `product_variant_id`, price, stock, condition, status, visibility), `listing_media`, `listing_warranties`, `listing_status_history`, `product_match_requests`, `catalog_proposals`, `inventory_movements`, `merchant_discounts`, `merchant_discount_listings`

### F. Open Delivery Operations (6 tables)
15. `2026_10_29_000009_create_delivery_and_drivers_tables.php` — `drivers`, `vehicle_types` (fuel/maintenance/base/handling cost profiles), `driver_vehicles`, `delivery_pricing_configs`, `delivery_matching_configs`, `delivery_price_estimates`

### G. Orders, Checkout, Finance & Customer Engagement (14 tables)
16. `2026_10_29_000010_create_orders_and_checkout_tables.php` — `customer_addresses` (lat/lng, plus_code, `is_default`), `orders`, `suborders` (per-store fulfillment, `delivery_otp_hash`, `delivery_otp_verified_at`), `suborder_status_history`, `order_items`
17. `2026_10_29_000011_create_finance_and_ledger_tables.php` — `refund_requests`, `settlements`, `platform_commission_configs`, `merchant_financial_ledgers`
18. `2026_10_29_000012_create_customer_engagement_tables.php` — `carts`, `cart_items`, `wishlists`, `product_reviews`, `popular_searches`
19. `2026_12_06_000001_create_admin_governance_settings_and_audit_tables.php` — `platform_settings`, `platform_setting_histories`, `delivery_subsidy_rules`, `catalog_merge_histories`, `admin_audit_logs`, plus MFA columns on `users` and `store_id`/`listing_id`/`admin_notes` on `catalog_proposals`
20. `2026_12_06_000002_extend_settlements_and_delivery_finance_tables.php` — `delivery_transactions`, `driver_reconciliations`, plus delivery snapshot columns on `orders`, `driver_id`/`estimated_weight_kg` on `suborders`, `availability_status` on `drivers`, and approval/reconciliation columns on `settlements`
21. `2026_12_06_000003_enhance_customer_weights_and_delivery_otp.php` — nullable `weight_kg` (`decimal(8,3)`) on `products` & `product_variants`; `weight_range`, `delivery_otp_hash`, `delivery_otp_encrypted` on `suborders`
22. `2026_12_06_000004_create_negotiations_tables.php` — `negotiations`, `negotiation_offers`, `negotiation_messages`, plus `cart_items.negotiation_id`, `order_items.negotiation_id`, and `order_items.pricing_source`
23. `2026_12_19_010033_create_financial_ledger_and_handoff_tables.php` — `ledger_accounts`, `ledger_transactions`, `ledger_entries` (immutable double-entry accounting in integer piasters), `driver_handoff_allocations`, `financial_discrepancies`, plus additive piaster/rate snapshot columns on `delivery_transactions` and `driver_reconciliations`
24. `2026_12_20_000001_add_weekly_settlement_and_payout_tables.php` — adds `period_key` (unique with `merchant_id`), `payout_method`, `payout_destination_snapshot`, `scheduled_for`, `failure_reason`, `attempt_count`, `held_reason`/`held_by`/`held_at` on `settlements`; encrypted payout preference columns on `merchants`; and creates `settlement_payout_attempts` and `payout_holidays`. Note: `handoff_status` on `delivery_transactions` tracks COD cash handoff, while `reconciliation_status` tracks driver compensation payout.
25. `2026_12_21_000001_add_unified_parent_order_delivery_tables.php` — adds `delivery_otp_hash`/`delivery_otp_encrypted`/`delivery_otp_verified_at` on `orders`, adds nullable `order_id` FK on `delivery_assignments`, and creates `delivery_assignment_stops` for multi-merchant pickup sequences under a single parent delivery.
26. `2026_12_15_000002_create_delivery_assignments_table.php` & `2026_12_15_194941_add_pickup_handoff_code_to_delivery_assignments_table.php` — `delivery_assignments` and encrypted/hashed merchant pickup handoff codes.
27. `2026_12_27_000001_add_barcode_and_bulk_import_tables.php` — adds `category_attributes.is_identity_attribute` and creates `product_identifier_history`, `barcode_conflicts`, `bulk_product_imports`, and `bulk_product_import_rows` for GTIN validation, conflict tracking, and queued CSV/XLSX bulk product imports.

### H. Consolidated Seeders & Testing Dataset (`database/seeders/`)
- `DatabaseSeeder.php` orchestrates: `RolesAndPermissionsSeeder`, `GeographyAndMarketSeeder`, `FullTaxonomySeeder` (`77` categories, `16` category attributes, `13` store types, `76` store-type-category mappings, `33` brands, `12` markets), `VehicleTypeSeeder`, `DeliveryMatchingConfigSeeder`, and `MinimalTestingDatasetSeeder` (one store per top-level category + named retail stores).
- Repeatable CLI rebuild: `php artisan testing:rebuild-dataset [--dry-run] [--force]` (`RebuildTestingDatasetCommand`).

---

## 2. Key Relational Invariants

- **Tenant Boundary:** `stores.merchant_id` → `merchants.id`; `listings.store_id` → `stores.id`; `suborders.store_id` → `stores.id`.
- **Canonical vs Offer Separation:** `products` & `product_variants` hold shared catalog metadata; `listings` hold merchant-specific prices, stock, warranties, and status.
- **Order Splitting:** One `orders` row fans out to `1..N` `suborders` (one per store), each owning `order_items`, `suborder_status_history`, and optional `refund_requests` and `merchant_financial_ledgers` entries.
- **District vs Delivery Decoupling:** `stores.market_id` groups physical shops for discovery; delivery pricing and driver matching operate purely on store/customer GPS coordinates (`store_locations` ↔ `customer_addresses`).
