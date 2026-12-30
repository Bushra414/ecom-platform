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
     * Seed the application's database with the complete 77-category taxonomy and testing stores.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            FullTaxonomySeeder::class,
            VehicleTypeSeeder::class,
            DeliveryMatchingConfigSeeder::class,
            MinimalTestingDatasetSeeder::class,
        ]);

        // Ensure the sole super_admin account exists on a fresh database without modifying an existing one.
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@shoppingstreets.eg'],
            [
                'public_id' => (string) Str::ulid(),
                'first_name' => 'Abdel Aziz',
                'last_name' => 'Market Admin',
                'phone' => '+201000000001',
                'password_hash' => Hash::make('AdminSecret123!'),
                'locale' => 'ar',
                'status' => 'active',
            ]
        );
        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }
    }
}
