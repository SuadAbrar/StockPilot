<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the approved RBAC permissions and roles.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissionNames() as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach ($this->rolePermissions() as $roleName => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($permissionNames);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<int, string>
     */
    private function permissionNames(): array
    {
        return [
            'dashboard.view',

            'users.view',
            'users.create',
            'users.update',
            'users.update-status',
            'users.assign-roles',

            'profile.view',
            'profile.update',
            'profile.change-password',

            'categories.view',
            'categories.create',
            'categories.update',
            'categories.update-status',

            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.update-status',

            'products.view',
            'products.create',
            'products.update',
            'products.update-status',

            'batches.view',

            'stock.receive',
            'stock.receive-review',
            'stock.issue',
            'stock.issue-exception',

            'stock-adjustments.view',
            'stock-adjustments.create',

            'expired-stock.view',
            'expired-stock.dispose',
            'expired-stock.record-handling',

            'stock-movements.view',

            'alerts.low-stock.view',
            'alerts.expiry.view',

            'reports.stock-levels.view',
            'reports.movements.view',
            'reports.expiry.view',
            'reports.valuation.view',
            'reports.export',

            'audit-logs.view',

            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',

            'permissions.view',
            'permissions.assign',

            'settings.view',
            'settings.update',
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rolePermissions(): array
    {
        return [
            'Administrator' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.update-status',
                'users.assign-roles',
                'profile.view',
                'profile.update',
                'profile.change-password',
                'categories.view',
                'categories.create',
                'categories.update',
                'categories.update-status',
                'suppliers.view',
                'suppliers.create',
                'suppliers.update',
                'suppliers.update-status',
                'products.view',
                'batches.view',
                'stock-adjustments.view',
                'expired-stock.view',
                'stock-movements.view',
                'alerts.low-stock.view',
                'alerts.expiry.view',
                'reports.stock-levels.view',
                'reports.movements.view',
                'reports.expiry.view',
                'reports.valuation.view',
                'reports.export',
                'audit-logs.view',
                'roles.view',
                'roles.create',
                'roles.update',
                'roles.delete',
                'permissions.view',
                'permissions.assign',
                'settings.view',
                'settings.update',
            ],
            'Pharmacist' => [
                'dashboard.view',
                'profile.view',
                'profile.update',
                'profile.change-password',
                'categories.view',
                'suppliers.view',
                'products.view',
                'products.create',
                'products.update',
                'products.update-status',
                'batches.view',
                'stock.receive-review',
                'stock.issue-exception',
                'stock-adjustments.view',
                'stock-adjustments.create',
                'expired-stock.view',
                'expired-stock.dispose',
                'stock-movements.view',
                'alerts.low-stock.view',
                'alerts.expiry.view',
                'reports.stock-levels.view',
                'reports.movements.view',
                'reports.expiry.view',
                'reports.valuation.view',
                'reports.export',
            ],
            'Storekeeper' => [
                'dashboard.view',
                'profile.view',
                'profile.update',
                'profile.change-password',
                'categories.view',
                'suppliers.view',
                'products.view',
                'batches.view',
                'stock.receive',
                'stock.issue',
                'stock-adjustments.view',
                'expired-stock.view',
                'expired-stock.record-handling',
                'stock-movements.view',
                'alerts.low-stock.view',
                'alerts.expiry.view',
                'reports.stock-levels.view',
                'reports.movements.view',
                'reports.expiry.view',
                'reports.export',
            ],
        ];
    }
}
