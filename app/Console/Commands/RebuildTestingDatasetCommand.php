<?php

namespace App\Console\Commands;

use Database\Seeders\MinimalTestingDatasetSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RebuildTestingDatasetCommand extends Command
{
    protected $signature = 'testing:rebuild-dataset
        {--dry-run : Report what would be removed and rebuilt without modifying the database}
        {--force : Execute without interactive confirmation}';

    protected $description = 'Safely clean up demo data and rebuild the minimal testing dataset while preserving the full taxonomy, sole admin, one customer, and one driver.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refusing to run testing:rebuild-dataset in production environment.');

            return self::FAILURE;
        }

        $adminEmail = 'admin@shoppingstreets.eg';
        $keepCustomerEmail = 'customer1@shoppingstreets.eg';
        $keepDriverEmail = 'driver1@shoppingstreets.eg';

        $admin = DB::table('users')->where('email', $adminEmail)->first();
        if (! $admin) {
            $this->error("Required sole admin account ({$adminEmail}) was not found. Aborting.");

            return self::FAILURE;
        }

        $keepCustomer = DB::table('users')->where('email', $keepCustomerEmail)->first();
        $keepDriverUser = DB::table('users')->where('email', $keepDriverEmail)->first();
        $keepDriver = $keepDriverUser
            ? DB::table('drivers')->where('user_id', $keepDriverUser->id)->first()
            : null;

        $keepUserIds = collect([$admin->id, $keepCustomer?->id, $keepDriverUser?->id])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $categoriesBefore = $this->taxonomyChecksum();

        $plan = [
            'keep_admin' => "{$admin->email} (ID={$admin->id})",
            'keep_customer' => $keepCustomer ? "{$keepCustomer->email} (ID={$keepCustomer->id})" : 'none found',
            'keep_driver' => $keepDriverUser ? "{$keepDriverUser->email} (ID={$keepDriverUser->id}, driver_id=".($keepDriver?->id ?? 'none').')' : 'none found',
            'delete_users' => DB::table('users')->whereNotIn('id', $keepUserIds)->count(),
            'delete_customer_addresses' => $keepCustomer
                ? DB::table('customer_addresses')->where('user_id', '!=', $keepCustomer->id)->count()
                : DB::table('customer_addresses')->count(),
            'delete_drivers' => $keepDriver
                ? DB::table('drivers')->where('id', '!=', $keepDriver->id)->count()
                : DB::table('drivers')->count(),
            'delete_driver_vehicles' => $keepDriver
                ? DB::table('driver_vehicles')->where('driver_id', '!=', $keepDriver->id)->count()
                : DB::table('driver_vehicles')->count(),
            'delete_merchants' => DB::table('merchants')->count(),
            'delete_stores' => DB::table('stores')->count(),
            'delete_products' => DB::table('products')->count(),
            'delete_variants' => DB::table('product_variants')->count(),
            'delete_listings' => DB::table('listings')->count(),
            'categories_preserved' => $categoriesBefore['count'],
        ];

        $this->table(['Metric', 'Value'], collect($plan)->map(fn ($v, $k) => [$k, (string) $v])->values()->all());

        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No database records were modified.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Proceed with cleaning up demo records and rebuilding the minimal testing dataset?')) {
            $this->warn('Aborted.');

            return self::INVALID;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            DB::transaction(function () use ($keepUserIds, $keepCustomer, $keepDriver): void {
                // 1. Delete listing, product, and store transactional/demo tables
                $wipeTables = [
                    'listing_media',
                    'listing_warranties',
                    'listing_status_histories',
                    'inventory_movements',
                    'listings',
                    'product_attribute_values',
                    'product_variants',
                    'product_categories',
                    'products',
                    'store_hours',
                    'store_locations',
                    'store_categories',
                    'stores',
                    'merchant_members',
                    'merchants',
                ];

                foreach ($wipeTables as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                // 2. Clean non-kept customer addresses
                if (Schema::hasTable('customer_addresses')) {
                    $q = DB::table('customer_addresses');
                    if ($keepCustomer) {
                        $q->where('user_id', '!=', $keepCustomer->id);
                    }
                    $q->delete();
                }

                // 3. Clean non-kept drivers & driver vehicles
                if (Schema::hasTable('driver_vehicles')) {
                    $q = DB::table('driver_vehicles');
                    if ($keepDriver) {
                        $q->where('driver_id', '!=', $keepDriver->id);
                    }
                    $q->delete();
                }

                if (Schema::hasTable('drivers')) {
                    $q = DB::table('drivers');
                    if ($keepDriver) {
                        $q->where('id', '!=', $keepDriver->id);
                    }
                    $q->delete();
                }

                // 4. Delete non-kept users and their role/token/session assignments
                DB::table('model_has_roles')
                    ->where('model_type', 'App\\Models\\User')
                    ->whereNotIn('model_id', $keepUserIds)
                    ->delete();

                if (Schema::hasTable('personal_access_tokens')) {
                    DB::table('personal_access_tokens')
                        ->where('tokenable_type', 'App\\Models\\User')
                        ->whereNotIn('tokenable_id', $keepUserIds)
                        ->delete();
                }

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')
                        ->whereNotNull('user_id')
                        ->whereNotIn('user_id', $keepUserIds)
                        ->delete();
                }

                DB::table('users')->whereNotIn('id', $keepUserIds)->delete();
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        // 5. Rebuild minimal testing dataset (14 stores, 59 products)
        $this->call('db:seed', [
            '--class' => MinimalTestingDatasetSeeder::class,
            '--force' => true,
        ]);

        // 6. Verify invariants
        $categoriesAfter = $this->taxonomyChecksum();
        if ($categoriesBefore['hash'] !== $categoriesAfter['hash']) {
            $this->error('TAXONOMY CHECKSUM MISMATCH! Review database backup immediately.');

            return self::FAILURE;
        }

        $adminAfter = DB::table('users')->where('id', $admin->id)->first();
        if (! $adminAfter || $adminAfter->password_hash !== $admin->password_hash || $adminAfter->email !== $admin->email) {
            $this->error('ADMIN ACCOUNT INTEGRITY CHECK FAILED!');

            return self::FAILURE;
        }

        Cache::flush();

        $this->info('Minimal testing dataset rebuilt successfully.');
        $this->line('Categories preserved intact: '.$categoriesAfter['count'].' (checksum OK)');
        $this->line('Admin preserved intact: '.$adminAfter->email.' (ID='.$adminAfter->id.')');

        return self::SUCCESS;
    }

    /**
     * @return array{count: int, hash: string}
     */
    private function taxonomyChecksum(): array
    {
        $rows = DB::table('categories')
            ->orderBy('id')
            ->get([
                'id',
                'parent_id',
                'slug',
                'name_ar',
                'name_en',
                'is_active',
                'is_assignable',
                'is_nav_visible',
                'sort_order',
            ])
            ->toArray();

        return [
            'count' => count($rows),
            'hash' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
        ];
    }
}
