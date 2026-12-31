<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('roleEndpointAccessProvider')]
    public function test_role_endpoint_access_matches_the_approved_matrix(
        string $role,
        string $method,
        string $path,
        array $payload,
        bool $allowed,
    ): void {
        $this->createFixtures();
        $this->actingAsRole($role);

        $response = $this->sendRequest($method, $this->resolvePath($path), $this->resolvePayload($payload));

        if ($allowed) {
            $response->assertSuccessful();
        } else {
            $response->assertForbidden();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('protectedEndpointProvider')]
    public function test_unauthenticated_requests_are_rejected_for_every_protected_endpoint(
        string $method,
        string $path,
        array $payload,
    ): void {
        $response = $this->sendRequest($method, $path, $this->replacePlaceholders($payload, 999999));

        $response->assertUnauthorized();
    }

    public function test_inactive_users_are_rejected_for_every_protected_endpoint(): void
    {
        $this->createFixtures();
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole('Administrator');
        $this->actingAs($user, 'web');

        foreach (self::endpointMatrix() as [$method, $path, $payload]) {
            $response = $this->sendRequest($method, $this->resolvePath($path), $this->resolvePayload($payload));

            $response->assertForbidden()
                ->assertJsonPath('message', 'Your account is inactive.');
        }
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: bool}>
     */
    public static function roleEndpointAccessProvider(): array
    {
        $cases = [];
        $roles = ['Administrator', 'Pharmacist', 'Storekeeper'];

        foreach (self::endpointMatrix() as [$method, $path, $payload, $allowedRoles]) {
            foreach ($roles as $role) {
                $cases["{$role} {$method} {$path}"] = [
                    $role,
                    $method,
                    $path,
                    $payload,
                    in_array($role, $allowedRoles, true),
                ];
            }
        }

        return $cases;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    public static function protectedEndpointProvider(): array
    {
        $cases = [];

        foreach (self::endpointMatrix() as [$method, $path, $payload]) {
            $cases["{$method} {$path}"] = [$method, $path, $payload];
        }

        return $cases;
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: array<string, mixed>, 3: array<int, string>}>
     */
    private static function endpointMatrix(): array
    {
        $allRoles = ['Administrator', 'Pharmacist', 'Storekeeper'];

        return [
            ['GET', '/api/alerts/low-stock', [], $allRoles],
            ['GET', '/api/users', [], ['Administrator']],
            ['POST', '/api/users', [
                'name' => 'Matrix Staff',
                'email' => 'matrix.staff@example.com',
                'password' => 'InitialPass1',
                'password_confirmation' => 'InitialPass1',
                'roles' => ['Pharmacist'],
            ], ['Administrator']],
            ['PATCH', '/api/users/{user}', ['name' => 'Updated Matrix Staff'], ['Administrator']],
            ['GET', '/api/profile', [], $allRoles],
            ['PATCH', '/api/profile', ['name' => 'Matrix Profile'], $allRoles],
            ['PATCH', '/api/profile/password', [
                'current_password' => 'password',
                'password' => 'MatrixPass123',
                'password_confirmation' => 'MatrixPass123',
            ], $allRoles],
            ['GET', '/api/alerts/expiring', [], $allRoles],
            ['GET', '/api/alerts/expired', [], $allRoles],
            ['GET', '/api/dashboard/summary', [], $allRoles],
            ['GET', '/api/dashboard/recent-stock-movements', [], $allRoles],
            ['GET', '/api/reports/stock-levels', [], $allRoles],
            ['GET', '/api/reports/inventory-valuation', [], ['Administrator', 'Pharmacist']],
            ['GET', '/api/reports/stock-movements', [], $allRoles],
            ['GET', '/api/reports/expiry', [], $allRoles],
            ['GET', '/api/categories', [], $allRoles],
            ['GET', '/api/categories/{category}', [], $allRoles],
            ['POST', '/api/categories', ['name' => 'Matrix Category'], ['Administrator']],
            ['PATCH', '/api/categories/{category}', ['name' => 'Updated Matrix Category'], ['Administrator']],
            ['GET', '/api/suppliers', [], $allRoles],
            ['GET', '/api/suppliers/{supplier}', [], $allRoles],
            ['POST', '/api/suppliers', ['name' => 'Matrix Supplier'], ['Administrator']],
            ['PATCH', '/api/suppliers/{supplier}', ['name' => 'Updated Matrix Supplier'], ['Administrator']],
            ['GET', '/api/products', [], $allRoles],
            ['GET', '/api/products/{product}', [], $allRoles],
            ['POST', '/api/products', [
                'category_id' => '{category}',
                'sku' => 'MATRIX-001',
                'name' => 'Matrix Product',
                'unit' => 'tablet',
                'selling_price' => 100,
            ], ['Pharmacist']],
            ['PATCH', '/api/products/{product}', ['name' => 'Updated Matrix Product'], ['Pharmacist']],
            ['GET', '/api/batches', [], $allRoles],
            ['GET', '/api/batches/{batch}', [], $allRoles],
            ['POST', '/api/stock/in', [
                'product_id' => '{product}',
                'supplier_id' => '{supplier}',
                'batch_number' => 'MATRIX-IN-001',
                'expiry_date' => '2099-12-31',
                'quantity' => 5,
                'unit_cost' => 10,
            ], ['Storekeeper']],
            ['POST', '/api/stock/out', [
                'product_id' => '{product}',
                'quantity' => 1,
            ], ['Storekeeper']],
            ['GET', '/api/stock-movements', [], $allRoles],
            ['POST', '/api/stock/adjustments', [
                'batch_id' => '{batch}',
                'quantity' => 1,
                'notes' => 'Matrix adjustment.',
            ], ['Pharmacist']],
            ['POST', '/api/expired-stock/dispose', [
                'batch_id' => '{expired_batch}',
                'quantity' => 1,
            ], ['Pharmacist']],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function placeholderMap(): array
    {
        return [
            '{category}' => Category::query()->firstOrFail()->id,
            '{supplier}' => Supplier::query()->firstOrFail()->id,
            '{product}' => Product::query()->firstOrFail()->id,
            '{batch}' => Batch::query()->firstOrFail()->id,
            '{expired_batch}' => Batch::factory()->create([
                'expiry_date' => now()->subDay()->toDateString(),
                'quantity_on_hand' => 10,
            ])->id,
            '{user}' => User::factory()->create()->id,
        ];
    }

    private function createFixtures(): void
    {
        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity_on_hand' => 10,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);
    }

    private function resolvePath(string $path): string
    {
        return $this->replacePlaceholders($path, $this->placeholderMap());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resolvePayload(array $payload): array
    {
        return $this->replacePlaceholders($payload, $this->placeholderMap());
    }

    /**
     * @param  array<string, mixed>|string  $value
     * @return array<string, mixed>|string
     */
    private function replacePlaceholders(array|string $value, array|int $replacements): array|string
    {
        if (is_string($value)) {
            return is_array($replacements) ? strtr($value, $replacements) : $value;
        }

        return array_map(
            function (mixed $item) use ($replacements): mixed {
                if (is_string($item) && is_array($replacements) && array_key_exists($item, $replacements)) {
                    return $replacements[$item];
                }

                if (is_string($item) && is_int($replacements)) {
                    return str_replace(['{category}', '{supplier}', '{product}', '{batch}', '{expired_batch}', '{user}'], (string) $replacements, $item);
                }

                return $item;
            },
            $value,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendRequest(string $method, string $uri, array $payload): TestResponse
    {
        return match ($method) {
            'GET' => $this->getJson($uri),
            'POST' => $this->postJson($uri, $payload),
            'PATCH' => $this->patchJson($uri, $payload),
            default => throw new \InvalidArgumentException("Unsupported method [{$method}]."),
        };
    }
}
