<?php

namespace Tests\Feature;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_approved_roles_and_permissions_with_web_guard(): void
    {
        app(RolePermissionSeeder::class)->run();

        $this->assertSame(48, Permission::query()->count());
        $this->assertSame(3, Role::query()->count());
        $this->assertSame(48, Permission::query()->where('guard_name', 'web')->count());
        $this->assertSame(3, Role::query()->where('guard_name', 'web')->count());

        $expectedPermissionNames = [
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

        $this->assertEqualsCanonicalizing(
            $expectedPermissionNames,
            Permission::query()->pluck('name')->all(),
        );

        $this->assertSame(38, Role::query()->where('name', 'Administrator')->firstOrFail()->permissions()->count());
        $this->assertSame(25, Role::query()->where('name', 'Pharmacist')->firstOrFail()->permissions()->count());
        $this->assertSame(20, Role::query()->where('name', 'Storekeeper')->firstOrFail()->permissions()->count());
    }

    public function test_it_can_be_run_repeatedly_without_duplicating_records(): void
    {
        $seeder = app(RolePermissionSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertSame(48, Permission::query()->count());
        $this->assertSame(3, Role::query()->count());

        foreach (Role::query()->with('permissions')->get() as $role) {
            $this->assertSame(
                $role->permissions->count(),
                $role->permissions()->distinct()->count(),
            );
        }
    }
}
