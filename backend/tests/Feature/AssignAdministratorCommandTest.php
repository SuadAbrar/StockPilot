<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdministratorGuard;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AssignAdministratorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_assigns_the_administrator_role_to_an_existing_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['email' => 'admin@stockpilot.test']);

        $this->artisan('stockpilot:assign-admin', ['email' => 'admin@stockpilot.test'])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole('Administrator'));
        $this->assertSame(38, $user->fresh()->getAllPermissions()->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_it_fails_for_an_unknown_email_without_creating_a_user(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('stockpilot:assign-admin', ['email' => 'missing@stockpilot.test'])
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Role::query()->where('name', 'Administrator')->firstOrFail()->users()->count());
    }

    public function test_it_fails_when_the_administrator_role_is_missing_or_uses_the_wrong_guard(): void
    {
        $user = User::factory()->create(['email' => 'admin@stockpilot.test']);
        Role::query()->create(['name' => 'Administrator', 'guard_name' => 'api']);

        $this->artisan('stockpilot:assign-admin', ['email' => 'admin@stockpilot.test'])
            ->assertFailed();

        $this->assertFalse($user->fresh()->hasRole('Administrator'));
    }

    public function test_it_is_idempotent_when_the_user_already_has_the_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['email' => 'admin@stockpilot.test']);
        $user->assignRole('Administrator');

        $this->artisan('stockpilot:assign-admin', ['email' => 'admin@stockpilot.test'])
            ->assertSuccessful();

        $this->assertSame(1, $user->fresh()->roles()->count());
        $this->assertSame(1, User::query()->role('Administrator', 'web')->count());
    }

    public function test_it_refuses_a_second_administrator_unless_explicitly_allowed(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $first = User::factory()->create(['email' => 'first@stockpilot.test']);
        $second = User::factory()->create(['email' => 'second@stockpilot.test']);
        $first->assignRole('Administrator');

        $this->artisan('stockpilot:assign-admin', ['email' => 'second@stockpilot.test'])
            ->assertFailed();

        $this->assertFalse($second->fresh()->hasRole('Administrator'));

        $this->artisan('stockpilot:assign-admin', [
            'email' => 'second@stockpilot.test',
            '--allow-additional' => true,
        ])->assertSuccessful();

        $this->assertTrue($second->fresh()->hasRole('Administrator'));
        $this->assertSame(2, User::query()->role('Administrator', 'web')->count());
    }

    public function test_the_guard_identifies_and_protects_the_last_administrator(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $guard = app(AdministratorGuard::class);

        $first->assignRole('Administrator');

        $this->assertTrue($guard->isLastAdministrator($first));
        $this->expectException(LogicException::class);
        $guard->assertSafeToRemoveOrDeactivate($first);
    }

    public function test_the_guard_allows_removing_an_administrator_when_another_exists(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $guard = app(AdministratorGuard::class);

        $first->assignRole('Administrator');
        $second->assignRole('Administrator');

        $this->assertFalse($guard->isLastAdministrator($first));
        $guard->assertSafeToRemoveOrDeactivate($first);

        $this->assertTrue(true);
    }
}
