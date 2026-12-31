<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_guests_cannot_retrieve_the_current_user_or_logout(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_login_returns_the_user_with_effective_role_and_direct_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'name' => 'Pharmacist Test',
            'email' => 'pharmacist@example.com',
            'password' => 'secret-password',
        ]);
        $user->assignRole('Pharmacist');
        $user->givePermissionTo('users.view');

        $response = $this->postJson('/api/login', [
            'email' => 'pharmacist@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Pharmacist Test')
            ->assertJsonPath('data.email', 'pharmacist@example.com')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.roles', ['Pharmacist']);

        $permissions = $response->json('data.permissions');
        $this->assertContains('products.update-status', $permissions);
        $this->assertContains('users.view', $permissions);
        $this->assertNotContains('audit-logs.view', $permissions);
        $this->assertNotContains('stock.receive', $permissions);
        $this->assertSame($permissions, collect($permissions)->sort()->values()->all());

        $userResponse = $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'pharmacist@example.com');
        $this->assertSame($permissions, $userResponse->json('data.permissions'));

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
            'is_active' => false,
        ]);
        $user->assignRole('Administrator');

        $this->postJson('/api/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Your account is inactive.');

        $this->assertGuest('web');
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_login_rejects_invalid_or_missing_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertGuest('web');
    }

    public function test_login_ignores_role_permission_and_status_inputs(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'email' => 'storekeeper@example.com',
            'password' => 'secret-password',
        ]);
        $user->assignRole('Storekeeper');

        $response = $this->postJson('/api/login', [
            'email' => 'storekeeper@example.com',
            'password' => 'secret-password',
            'roles' => ['Administrator'],
            'permissions' => ['users.view'],
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.roles', ['Storekeeper'])
            ->assertJsonPath('data.is_active', true);

        $permissions = $response->json('data.permissions');
        $this->assertContains('stock.receive', $permissions);
        $this->assertNotContains('users.view', $permissions);
        $this->assertNotContains('products.create', $permissions);
    }

    public function test_login_attempts_are_throttled(): void
    {
        User::factory()->create([
            'email' => 'throttle@example.com',
            'password' => 'secret-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'throttle@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'logout@example.com',
            'password' => 'secret-password',
        ])->assertOk();

        $this->getJson('/api/user')->assertOk();
        $tokenBefore = session()->token();

        $this->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
        $this->assertNotSame($tokenBefore, session()->token());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
