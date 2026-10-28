<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guards = ['web', 'sanctum'];

        // Global platform permissions
        $permissions = [
            'view-admin-dashboard',
            'manage-markets',
            'review-merchant-verifications',
            'moderate-catalog',
            'moderate-reviews',
            'view-operational-orders',
            'manage-commission-rules',
            'approve-settlements',
            'manage-payouts',
            'view-audit-logs',
            'manage-admins',
            'view-merchant-dashboard',
            'manage-store-products',
            'manage-store-orders',
            'manage-store-settings',
        ];

        foreach ($guards as $guard) {
            foreach ($permissions as $permission) {
                Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
            }

            // Roles
            $customerRole = Role::firstOrCreate(['name' => 'customer', 'guard_name' => $guard]);

            $merchantRole = Role::firstOrCreate(['name' => 'merchant', 'guard_name' => $guard]);
            $merchantRole->syncPermissions([
                'view-merchant-dashboard',
                'manage-store-products',
                'manage-store-orders',
                'manage-store-settings',
            ]);

            $moderatorRole = Role::firstOrCreate(['name' => 'market_moderator', 'guard_name' => $guard]);
            $moderatorRole->syncPermissions([
                'view-admin-dashboard',
                'manage-markets',
                'moderate-catalog',
                'moderate-reviews',
            ]);

            $reviewerRole = Role::firstOrCreate(['name' => 'verification_reviewer', 'guard_name' => $guard]);
            $reviewerRole->syncPermissions([
                'view-admin-dashboard',
                'review-merchant-verifications',
            ]);

            $financeRole = Role::firstOrCreate(['name' => 'finance_operator', 'guard_name' => $guard]);
            $financeRole->syncPermissions([
                'view-admin-dashboard',
                'manage-commission-rules',
                'approve-settlements',
                'manage-payouts',
            ]);

            $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => $guard]);
            $adminRole->syncPermissions([
                'view-admin-dashboard',
                'manage-markets',
                'review-merchant-verifications',
                'moderate-catalog',
                'moderate-reviews',
                'view-operational-orders',
                'view-audit-logs',
            ]);

            $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => $guard]);
            $superAdminRole->syncPermissions(Permission::where('guard_name', $guard)->get());
        }
    }
}
