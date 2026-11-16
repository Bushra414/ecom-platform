<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConsolidatedMigrationsTest extends TestCase
{
    public function test_consolidated_migrations_fresh_seed_and_full_rollback_succeed(): void
    {
        try {
            $exitCode = Artisan::call('migrate:fresh', ['--seed' => true]);
            $this->assertSame(0, $exitCode);

            $expectedTables = [
                'users',
                'password_reset_tokens',
                'sessions',
                'cache',
                'cache_locks',
                'jobs',
                'job_batches',
                'failed_jobs',
                'permissions',
                'roles',
                'model_has_permissions',
                'model_has_roles',
                'role_has_permissions',
                'personal_access_tokens',
                'otp_challenges',
                'notifications',
                'governorates',
                'cities',
                'categories',
                'brands',
                'store_types',
                'store_type_categories',
                'category_attributes',
                'markets',
                'market_categories',
                'market_addition_requests',
                'merchants',
                'merchant_members',
                'merchant_categories',
                'merchant_documents',
                'merchant_verification_reviews',
                'onboarding_progress',
                'stores',
                'store_locations',
                'store_hours',
                'store_categories',
                'store_media',
                'store_verification_reviews',
                'products',
                'product_categories',
                'product_variants',
                'product_attribute_values',
                'listings',
                'listing_media',
                'listing_warranties',
                'listing_status_history',
                'product_match_requests',
                'catalog_proposals',
                'inventory_movements',
                'drivers',
                'vehicle_types',
                'driver_vehicles',
                'delivery_pricing_configs',
                'delivery_matching_configs',
                'delivery_price_estimates',
                'customer_addresses',
                'orders',
                'suborders',
                'suborder_status_history',
                'order_items',
                'refund_requests',
                'settlements',
                'platform_commission_configs',
                'merchant_financial_ledgers',
                'carts',
                'cart_items',
                'wishlists',
                'product_reviews',
            ];

            $this->assertCount(68, $expectedTables);

            foreach ($expectedTables as $table) {
                $this->assertTrue(Schema::hasTable($table), "Missing expected table: {$table}");
            }

            $this->assertTrue(Schema::hasColumns('users', ['google_id', 'avatar', 'preferences']));
            $this->assertTrue(Schema::hasColumns('markets', [
                'latitude',
                'longitude',
                'boundary_coordinates',
                'banner_image_key',
                'opening_hours_note',
            ]));
            $this->assertTrue(Schema::hasColumns('category_attributes', [
                'unit',
                'filter_type',
                'filter_order',
                'is_searchable',
                'is_displayable',
                'is_merchant_editable',
                'default_value',
                'validation_rules',
            ]));
            $this->assertTrue(Schema::hasColumns('stores', [
                'store_type_id',
                'governorate_id',
                'city_id',
                'district',
                'verification_status',
                'logo_key',
                'storefront_photo_key',
                'interior_photo_key',
                'license_document_key',
                'rejection_reason',
            ]));
            $this->assertTrue(Schema::hasColumns('products', ['colors']));
            $this->assertTrue(Schema::hasColumns('product_variants', ['color_name_ar', 'color_name_en', 'color_hex']));
            $this->assertTrue(Schema::hasColumns('product_attribute_values', ['value_json', 'value_date']));
            $this->assertTrue(Schema::hasColumns('suborders', [
                'delivery_otp',
                'delivery_otp_verified_at',
                'delivery_proof_media',
                'delivery_price_estimate_id',
                'cancelled_at',
                'cancelled_by',
                'cancellation_reason',
            ]));
            $this->assertTrue(Schema::hasColumns('refund_requests', [
                'merchant_response',
                'merchant_notes',
                'merchant_evidence_media',
                'contested_at',
            ]));

            $this->assertGreaterThan(0, DB::table('migrations')->count());

            DB::statement('PRAGMA foreign_keys = ON');
            $resetExitCode = Artisan::call('migrate:reset');
            $this->assertSame(0, $resetExitCode);

            foreach ($expectedTables as $table) {
                $this->assertFalse(Schema::hasTable($table), "Table should have been dropped on rollback: {$table}");
            }
        } finally {
            RefreshDatabaseState::$migrated = false;
        }
    }
}
