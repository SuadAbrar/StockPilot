<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_administrator_can_create_pharmacist_and_storekeeper_accounts(): void
    {
        $this->actingAsRole('Administrator');

        $pharmacistResponse = $this->postJson('/api/users', [
            'name' => 'Hana Pharmacist',
            'email' => 'hana@greencross.test',
            'password' => 'InitialPass1',
            'password_confirmation' => 'InitialPass1',
            'roles' => ['Pharmacist'],
        ]);

        $pharmacistResponse->assertCreated()
            ->assertJsonPath('data.name', 'Hana Pharmacist')
            ->assertJsonPath('data.email', 'hana@greencross.test')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.roles', ['Pharmacist']);

        $pharmacist = User::query()->where('email', 'hana@greencross.test')->firstOrFail();
        $this->assertTrue($pharmacist->hasRole('Pharmacist'));
        $this->assertTrue(Hash::check('InitialPass1', $pharmacist->password));

        $storekeeperResponse = $this->postJson('/api/users', [
            'name' => 'Dawit Storekeeper',
            'email' => 'dawit@greencross.test',
            'password' => 'InitialPass2',
            'password_confirmation' => 'InitialPass2',
            'roles' => ['Storekeeper'],
        ]);

        $storekeeperResponse->assertCreated()
            ->assertJsonPath('data.roles', ['Storekeeper']);

        $storekeeper = User::query()->where('email', 'dawit@greencross.test')->firstOrFail();
        $this->assertTrue($storekeeper->hasRole('Storekeeper'));
    }

    public function test_created_staff_account_can_sign_in_with_the_initial_password(): void
    {
        $this->actingAsRole('Administrator');

        $this->postJson('/api/users', [
            'name' => 'New Pharmacist',
            'email' => 'new.pharmacist@greencross.test',
            'password' => 'InitialPass1',
            'password_confirmation' => 'InitialPass1',
            'roles' => ['Pharmacist'],
        ])->assertCreated();

        $this->app['auth']->forgetGuards();

        $this->postJson('/api/login', [
            'email' => 'new.pharmacist@greencross.test',
            'password' => 'InitialPass1',
        ])->assertOk()
            ->assertJsonPath('data.email', 'new.pharmacist@greencross.test')
            ->assertJsonPath('data.roles', ['Pharmacist']);
    }

    public function test_user_creation_validates_payload_and_blocks_privileged_roles(): void
    {
        $this->actingAsRole('Administrator');
        User::factory()->create(['email' => 'taken@greencross.test']);

        $this->postJson('/api/users', [
            'name' => '',
            'email' => 'taken@greencross.test',
            'password' => 'short',
            'password_confirmation' => 'different',
            'roles' => ['Administrator'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'roles.0']);

        $this->postJson('/api/users', [
            'name' => 'Missing Role',
            'email' => 'missing.role@greencross.test',
            'password' => 'InitialPass1',
            'password_confirmation' => 'InitialPass1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['roles']);
    }

    public function test_administrator_can_list_and_filter_staff_accounts(): void
    {
        $this->actingAsRole('Administrator');

        $pharmacist = User::factory()->create([
            'name' => 'Abebe Pharmacist',
            'email' => 'abebe@greencross.test',
        ]);
        $pharmacist->assignRole('Pharmacist');

        $storekeeper = User::factory()->create([
            'name' => 'Bethel Storekeeper',
            'email' => 'bethel@greencross.test',
            'is_active' => false,
        ]);
        $storekeeper->assignRole('Storekeeper');

        $this->getJson('/api/users?search=Abebe')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pharmacist->id)
            ->assertJsonPath('data.0.roles', ['Pharmacist']);

        $this->getJson('/api/users?role=Storekeeper')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $storekeeper->id);

        $this->getJson('/api/users?is_active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $storekeeper->id);

        $this->getJson('/api/users?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_administrator_can_update_staff_profile_role_status_and_password(): void
    {
        $this->actingAsRole('Administrator');
        $staff = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old.staff@greencross.test',
        ]);
        $staff->assignRole('Pharmacist');

        $response = $this->patchJson("/api/users/{$staff->id}", [
            'name' => 'New Name',
            'email' => 'new.staff@greencross.test',
            'roles' => ['Storekeeper'],
            'is_active' => false,
            'password' => 'NewSecurePass1',
            'password_confirmation' => 'NewSecurePass1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new.staff@greencross.test')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.roles', ['Storekeeper']);

        $staff->refresh();
        $this->assertTrue($staff->hasRole('Storekeeper'));
        $this->assertFalse($staff->hasRole('Pharmacist'));
        $this->assertTrue(Hash::check('NewSecurePass1', $staff->password));

        $this->app['auth']->forgetGuards();

        $this->postJson('/api/login', [
            'email' => 'new.staff@greencross.test',
            'password' => 'NewSecurePass1',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Your account is inactive.');
    }

    public function test_administrator_can_reactivate_a_staff_account_with_a_partial_patch(): void
    {
        $this->actingAsRole('Administrator');
        $staff = User::factory()->create(['is_active' => false]);
        $staff->assignRole('Storekeeper');

        $this->patchJson("/api/users/{$staff->id}", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.roles', ['Storekeeper']);
    }

    public function test_administrator_cannot_deactivate_self_and_administrator_accounts_are_protected(): void
    {
        $admin = $this->actingAsRole('Administrator');

        $this->patchJson("/api/users/{$admin->id}", ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('Administrator');

        $this->patchJson("/api/users/{$otherAdmin->id}", ['is_active' => false])
            ->assertForbidden();
    }

    public function test_non_administrator_roles_cannot_manage_staff_accounts(): void
    {
        $target = User::factory()->create();
        $target->assignRole('Pharmacist');

        foreach (['Pharmacist', 'Storekeeper'] as $role) {
            $this->actingAsRole($role);

            $this->getJson('/api/users')->assertForbidden();
            $this->getJson("/api/users/{$target->id}")->assertForbidden();
            $this->postJson('/api/users', [
                'name' => 'Not Allowed',
                'email' => "not.allowed.{$role}@greencross.test",
                'password' => 'InitialPass1',
                'password_confirmation' => 'InitialPass1',
                'roles' => ['Pharmacist'],
            ])->assertForbidden();
            $this->patchJson("/api/users/{$target->id}", ['name' => 'Not Allowed'])->assertForbidden();
        }
    }

    public function test_staff_management_requires_the_specific_management_permission(): void
    {
        $target = User::factory()->create();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('users.view');
        $this->actingAs($viewer, 'web');

        $this->getJson('/api/users')->assertOk();
        $this->postJson('/api/users', [
            'name' => 'Not Allowed',
            'email' => 'viewer.attempt@greencross.test',
            'password' => 'InitialPass1',
            'password_confirmation' => 'InitialPass1',
            'roles' => ['Pharmacist'],
        ])->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['name' => 'Not Allowed'])->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['is_active' => false])->assertForbidden();
    }

    public function test_status_only_permission_can_only_change_the_account_status(): void
    {
        $target = User::factory()->create();

        $statusEditor = User::factory()->create();
        $statusEditor->givePermissionTo('users.update-status');
        $this->actingAs($statusEditor, 'web');

        $this->patchJson("/api/users/{$target->id}", ['name' => 'Not Allowed'])->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['roles' => ['Storekeeper']])->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }
}
