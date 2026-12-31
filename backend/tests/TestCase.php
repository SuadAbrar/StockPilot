<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsRole(string $roleName): User
    {
        if (! Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($roleName);
        $this->app['auth']->forgetGuards();
        $this->actingAs($user, 'web');

        return $user;
    }
}
