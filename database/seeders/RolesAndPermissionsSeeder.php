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
            // Granular admin console permissions
            'dashboard.view',
            'merchants.view',
            'merchants.verify',
            'merchants.suspend',
            'listings.view',
            'listings.moderate',
            'catalog.view',
            'catalog.approve',
            'catalog.merge',
            'markets.manage',
            'orders.view',
            'orders.manage',
            'refunds.view',
            'refunds.decide',
            'delivery.view',
            'delivery.manage',
            'delivery.pricing.manage',
            'delivery.subsidies.manage',
            'finance.view',
            'finance.settlements.manage',
            'finance.reconciliation.manage',
            'settings.view',
            'settings.manage',
            'reports.view',
            'reports.export',
            'audit.view',
            'admin.manage',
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
            Role::firstOrCreate(['name' => 'driver', 'guard_name' => $guard]);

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
                'dashboard.view',
                'merchants.view',
                'merchants.verify',
                'merchants.suspend',
                'listings.view',
                'listings.moderate',
                'catalog.view',
                'catalog.approve',
                'catalog.merge',
                'markets.manage',
                'orders.view',
                'orders.manage',
                'refunds.view',
                'refunds.decide',
                'delivery.view',
                'delivery.manage',
                'delivery.pricing.manage',
                'delivery.subsidies.manage',
                'finance.view',
                'reports.view',
                'reports.export',
                'audit.view',
            ]);

            $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => $guard]);
            $superAdminRole->syncPermissions(Permission::where('guard_name', $guard)->get());
        }
    }
}
