<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create([
            'name' => 'Abdel Aziz Market Admin',
            'email' => 'admin@shoppingstreets.eg',
            'phone' => '+201000000001',
            'password_hash' => Hash::make('AdminSecret123!'),
            'locale' => 'ar',
            'status' => 'active',
        ]);
        $user->assignRole('super_admin');

        $customer = User::factory()->create([
            'name' => 'Demo Customer',
            'email' => 'customer@shoppingstreets.eg',
            'phone' => '+201000000002',
            'password_hash' => Hash::make('Customer123!'),
            'locale' => 'ar',
            'status' => 'active',
        ]);
        $customer->assignRole('customer');
    }
}
