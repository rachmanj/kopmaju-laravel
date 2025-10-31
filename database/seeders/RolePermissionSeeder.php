<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User Management
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',

            // Branch Management
            'view-branches',
            'create-branches',
            'edit-branches',
            'delete-branches',

            // Member Management
            'view-members',
            'create-members',
            'edit-members',
            'delete-members',

            // Savings Management
            'view-savings',
            'create-savings',
            'edit-savings',
            'delete-savings',
            'process-savings-transactions',

            // Loan Management
            'view-loans',
            'create-loans',
            'edit-loans',
            'delete-loans',
            'approve-loans',
            'disburse-loans',

            // Inventory Management
            'view-inventory',
            'create-inventory',
            'edit-inventory',
            'delete-inventory',
            'manage-stock',

            // POS Operations
            'view-pos',
            'process-sales',
            'manage-shift',

            // Financial Management
            'view-financials',
            'create-journals',
            'view-reports',
            'export-reports',

            // System Administration
            'view-system-settings',
            'edit-system-settings',
            'view-audit-logs',

            // Consignment Management
            'view-consignment',
            'create-consignment',
            'edit-consignment',
            'settle-consignment',

            // Procurement Management
            'view-procurement',
            'create-purchase-orders',
            'receive-goods',
            'manage-suppliers',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        $superAdmin = Role::create(['name' => 'super-admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $branchManager = Role::create(['name' => 'branch-manager']);
        $branchManager->givePermissionTo([
            'view-users',
            'view-members',
            'create-members',
            'edit-members',
            'view-savings',
            'create-savings',
            'edit-savings',
            'process-savings-transactions',
            'view-loans',
            'create-loans',
            'edit-loans',
            'approve-loans',
            'disburse-loans',
            'view-inventory',
            'manage-stock',
            'view-pos',
            'process-sales',
            'manage-shift',
            'view-financials',
            'view-reports',
            'export-reports',
            'view-consignment',
            'create-consignment',
            'edit-consignment',
            'settle-consignment',
            'view-procurement',
            'create-purchase-orders',
            'receive-goods',
            'manage-suppliers',
        ]);

        $cashier = Role::create(['name' => 'cashier']);
        $cashier->givePermissionTo([
            'view-members',
            'view-savings',
            'process-savings-transactions',
            'view-inventory',
            'view-pos',
            'process-sales',
            'manage-shift',
        ]);

        $loanOfficer = Role::create(['name' => 'loan-officer']);
        $loanOfficer->givePermissionTo([
            'view-members',
            'create-members',
            'edit-members',
            'view-loans',
            'create-loans',
            'edit-loans',
            'approve-loans',
            'disburse-loans',
            'view-savings',
            'process-savings-transactions',
        ]);

        $financeAdmin = Role::create(['name' => 'finance-admin']);
        $financeAdmin->givePermissionTo([
            'view-financials',
            'create-journals',
            'view-reports',
            'export-reports',
            'view-savings',
            'view-loans',
            'view-consignment',
            'view-procurement',
        ]);
    }
}
