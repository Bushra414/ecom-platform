<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
            MarketplaceSeeder::class,
        ]);

        $user = User::firstOrCreate(
            ['email' => 'admin@shoppingstreets.eg'],
            [
                'public_id' => (string) Str::ulid(),
                'name' => 'Abdel Aziz Market Admin',
                'phone' => '+201000000001',
                'password_hash' => Hash::make('AdminSecret123!'),
                'locale' => 'ar',
                'status' => 'active',
            ]
        );
        $user->assignRole('super_admin');

        $customer = User::firstOrCreate(
            ['email' => 'customer@shoppingstreets.eg'],
            [
                'public_id' => (string) Str::ulid(),
                'name' => 'Demo Customer',
                'phone' => '+201000000002',
                'password_hash' => Hash::make('Customer123!'),
                'locale' => 'ar',
                'status' => 'active',
            ]
        );
        $customer->assignRole('customer');

        $merchant = User::firstOrCreate(
            ['email' => 'merchant@shoppingstreets.eg'],
            [
                'public_id' => (string) Str::ulid(),
                'name' => 'Demo Merchant Store',
                'phone' => '+201000000003',
                'password_hash' => Hash::make('Merchant123!'),
                'locale' => 'ar',
                'status' => 'active',
            ]
        );
        $merchant->assignRole('merchant');
    }
}
