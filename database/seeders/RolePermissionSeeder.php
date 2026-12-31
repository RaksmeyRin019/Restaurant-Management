<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | Permission List
        |--------------------------------------------------------------------------
        */

        $permissions = [
            'payments.view',
            'payments.create',
            'payments.record_cash',
            'payments.verify',
            'payments.refund',

            'orders.view',
            'orders.create',
            'orders.update',
            'orders.delete',
            'orders.submit',
            'orders.cancel',

            'kitchen.view',
            'kitchen.update',
            'kitchen.assign',

            'settings.view',
            'settings.update',

            'tax_rates.view',
            'tax_rates.create',
            'tax_rates.update',
            'tax_rates.delete',

            'branch_tax_rates.view',
            'branch_tax_rates.create',
            'branch_tax_rates.update',
            'branch_tax_rates.delete',

            // Restaurant
            'restaurants.view',
            'restaurants.create',
            'restaurants.update',
            'restaurants.delete',

            // Branches
            'branches.view',
            'branches.create',
            'branches.update',
            'branches.delete',

            // Warehouses
            'warehouses.view',
            'warehouses.create',
            'warehouses.update',
            'warehouses.delete',

            // Users
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.assign-branches',
            'users.assign-roles',

            // Restaurant Tables
            'restaurant-tables.view',
            'restaurant-tables.create',
            'restaurant-tables.update',
            'restaurant-tables.delete',
            'restaurant-tables.manage-qr',

            // Categories
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',

            // Products
            'products.view',
            'products.create',
            'products.update',
            'products.delete',

            // Product Variations
            'product-variations.view',
            'product-variations.create',
            'product-variations.update',
            'product-variations.delete',

            // Ingredients
            'ingredients.view',
            'ingredients.create',
            'ingredients.update',
            'ingredients.delete',

            // Units
            'units.view',
            'units.create',
            'units.update',
            'units.delete',

            // Unit Conversion
            'unit_conversions.view',
            'unit_conversions.create',
            'unit_conversions.update',
            'unit_conversions.delete',

            // Product
            'products.view',
            'products.create',
            'products.update',
            'products.delete',

            // Inventory
            'inventory.view',
            'inventory.adjust',
            'inventory.transfer',
            'inventory.approve-adjustments',
            'inventory.approve-transfers',

            // Suppliers
            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.delete',

            // Purchasing
            'purchases.view',
            'purchases.create',
            'purchases.update',
            'purchases.delete',
            'purchases.submit',
            'purchases.approve',
            'purchases.return',
            'purchases.cancel',
            'purchases.receive',

            // stock adjustments
            'stock_adjustments.view',
            'stock_adjustments.create',
            'stock_adjustments.update',
            'stock_adjustments.delete',
            'stock_adjustments.approve',

            // Stock transfers
            'stock_transfers.view',
            'stock_transfers.create',
            'stock_transfers.update',
            'stock_transfers.delete',
            'stock_transfers.dispatch',
            'stock_transfers.receive',

            // Purchase Receipts
            'purchase_receipts.view',
            'purchase_receipts.create',
            'purchase_receipts.update',
            'purchase_receipts.delete',
            'purchase_receipts.complete',

            // Recipes
            'recipes.view',
            'recipes.create',
            'recipes.update',
            'recipes.delete',

            // Orders
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.cancel',
            'orders.complete',

            // Kitchen
            'kitchen.view',
            'kitchen.update-status',

            // Payments
            'payments.view',
            'payments.create',
            'payments.verify',
            'payments.refund',

            // Coupons
            'coupons.view',
            'coupons.create',
            'coupons.update',
            'coupons.delete',

            // Taxes
            'taxes.view',
            'taxes.create',
            'taxes.update',
            'taxes.delete',

            // Reports
            'reports.view',
            'reports.export',

            // Activity Logs
            'activity-logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        /*
        |--------------------------------------------------------------------------
        | Create Roles
        |--------------------------------------------------------------------------
        */

        $roles = [
            'super_admin',
            'restaurant_admin',
            'branch_manager',
            'staff',
        ];

        foreach ($roles as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        /*
        |--------------------------------------------------------------------------
        | Assign Permissions
        |--------------------------------------------------------------------------
        */

        $allPermissions = Permission::where('guard_name', 'web')->get();

        // Super admin: all permissions.
        Role::findByName('super_admin', 'web')
            ->syncPermissions($allPermissions);

        // Restaurant admin: all restaurant operational permissions.
        Role::findByName('restaurant_admin', 'web')
            ->syncPermissions($allPermissions);

        // Branch manager: manage daily branch operations.
        $branchManagerPermissions = [
            'branches.view',

            'warehouses.view',
            'warehouses.create',
            'warehouses.update',

            'users.view',

            'restaurant-tables.view',
            'restaurant-tables.create',
            'restaurant-tables.update',
            'restaurant-tables.manage-qr',

            'categories.view',

            'products.view',
            'products.create',
            'products.update',

            // Ingredients
            'ingredients.view',
            'ingredients.create',
            'ingredients.update',

            // Units
            'units.view',
            'units.create',
            'units.update',

            'inventory.view',
            'inventory.adjust',
            'inventory.transfer',
            'inventory.approve-adjustments',
            'inventory.approve-transfers',

            'suppliers.view',

            'purchases.view',
            'purchases.create',
            'purchases.update',
            'purchases.submit',
            'purchases.approve',
            'purchases.return',
            'purchases.cancel',
            'purchases.receive',

            'recipes.view',
            'recipes.create',
            'recipes.update',

            'orders.view',
            'orders.create',
            'orders.update',
            'orders.cancel',
            'orders.complete',

            'kitchen.view',
            'kitchen.update-status',

            'payments.view',
            'payments.create',
            'payments.verify',

            'coupons.view',
            'taxes.view',

            'reports.view',
            'reports.export',
        ];

        Role::findByName('branch_manager', 'web')
            ->syncPermissions($branchManagerPermissions);

        // Staff: basic restaurant operations.
        $staffPermissions = [
            'warehouses.view',

            'restaurant-tables.view',
            'restaurant-tables.manage-qr',

            'categories.view',
            'products.view',

            // Ingredients
            'ingredients.view',

            // Units
            'units.view',

            'inventory.view',

            'orders.view',
            'orders.create',
            'orders.update',

            'kitchen.view',
            'kitchen.update-status',

            'payments.view',
            'payments.create',
        ];

        Role::findByName('staff', 'web')
            ->syncPermissions($staffPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
