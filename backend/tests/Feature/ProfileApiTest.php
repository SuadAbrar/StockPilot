<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_it_returns_the_authenticated_users_profile_with_effective_access(): void
    {
        $user = $this->actingAsRole('Pharmacist');

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.roles', ['Pharmacist']);
    }

    public function test_users_can_update_their_own_name_and_email(): void
    {
        $user = $this->actingAsRole('Storekeeper');

        $this->patchJson('/api/profile', [
            'name' => 'Updated Storekeeper',
            'email' => 'updated.storekeeper@example.com',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Storekeeper')
            ->assertJsonPath('data.email', 'updated.storekeeper@example.com')
            ->assertJsonPath('data.roles', ['Storekeeper']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Storekeeper',
            'email' => 'updated.storekeeper@example.com',
        ]);

        $this->patchJson('/api/profile', [
            'name' => 'Renamed Storekeeper',
            'email' => 'updated.storekeeper@example.com',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Renamed Storekeeper')
            ->assertJsonPath('data.email', 'updated.storekeeper@example.com');
    }

    public function test_profile_update_validates_input_and_blocks_privilege_changes(): void
    {
        $user = $this->actingAsRole('Pharmacist');
        User::factory()->create(['email' => 'taken@example.com']);

        $this->patchJson('/api/profile', [
            'name' => '',
            'email' => 'not-an-email',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->patchJson('/api/profile', [
            'email' => 'taken@example.com',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->patchJson('/api/profile', [
            'name' => 'Escalation Attempt',
            'roles' => ['Administrator'],
            'permissions' => ['users.view'],
            'is_active' => false,
            'password' => 'NewPassword123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['roles', 'permissions', 'is_active', 'password']);

        $user->refresh();
        $this->assertNotSame('Escalation Attempt', $user->name);
        $this->assertTrue($user->hasRole('Pharmacist'));
        $this->assertFalse($user->hasRole('Administrator'));
        $this->assertTrue($user->is_active);
    }

    public function test_password_change_requires_the_current_password_and_a_matching_new_password(): void
    {
        $user = $this->actingAsRole('Pharmacist');

        $this->patchJson('/api/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->patchJson('/api/profile/password', [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->patchJson('/api/profile/password', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_users_can_change_their_password_and_sign_in_with_the_new_one(): void
    {
        $user = User::factory()->create([
            'email' => 'password.change@example.com',
            'password' => 'OldPassword1',
        ]);
        $user->assignRole('Storekeeper');

        $this->postJson('/api/login', [
            'email' => 'password.change@example.com',
            'password' => 'OldPassword1',
        ])->assertOk();

        $this->patchJson('/api/profile/password', [
            'current_password' => 'OldPassword1',
            'password' => 'NewPassword2',
            'password_confirmation' => 'NewPassword2',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('NewPassword2', $user->fresh()->password));
        $this->getJson('/api/user')->assertOk();

        $this->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/login', [
            'email' => 'password.change@example.com',
            'password' => 'OldPassword1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/login', [
            'email' => 'password.change@example.com',
            'password' => 'NewPassword2',
        ])->assertOk()
            ->assertJsonPath('data.email', 'password.change@example.com');
    }

    public function test_profile_endpoints_enforce_their_specific_permissions(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('profile.view');
        $this->actingAs($viewer, 'web');
        $this->getJson('/api/profile')->assertOk();
        $this->patchJson('/api/profile', ['name' => 'Not Allowed'])->assertForbidden();
        $this->patchJson('/api/profile/password', [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertForbidden();

        $editor = User::factory()->create();
        $editor->givePermissionTo('profile.update');
        $this->app['auth']->forgetGuards();
        $this->actingAs($editor, 'web');
        $this->getJson('/api/profile')->assertForbidden();
        $this->patchJson('/api/profile', ['name' => 'Allowed Editor'])->assertOk();
        $this->patchJson('/api/profile/password', [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertForbidden();

        $passwordEditor = User::factory()->create();
        $passwordEditor->givePermissionTo('profile.change-password');
        $this->app['auth']->forgetGuards();
        $this->actingAs($passwordEditor, 'web');
        $this->getJson('/api/profile')->assertForbidden();
        $this->patchJson('/api/profile', ['name' => 'Not Allowed'])->assertForbidden();
        $this->patchJson('/api/profile/password', [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertNoContent();
    }
}
