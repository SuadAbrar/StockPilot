<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_remains_public(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_unauthenticated_requests_receive_401_for_protected_endpoints(): void
    {
        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->getJson('/api/batches')->assertUnauthorized();
        $this->getJson('/api/reports/inventory-valuation')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Analgesics'])->assertUnauthorized();
        $this->postJson('/api/stock/in', [])->assertUnauthorized();
        $this->postJson('/api/stock/out', [])->assertUnauthorized();
        $this->postJson('/api/stock/adjustments', [])->assertUnauthorized();
    }

    public function test_authenticated_users_without_roles_receive_403_and_cannot_write(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->getJson('/api/dashboard/summary')->assertForbidden();
        $this->getJson('/api/reports/stock-levels')->assertForbidden();
        $this->postJson('/api/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);

        $product = Product::factory()->create();
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'batch_number' => 'BLOCKED-001',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity' => 10,
            'unit_cost' => 10,
        ])->assertForbidden();

        $this->assertDatabaseCount('batches', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inactive_users_receive_403_even_with_administrator_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole('Administrator');
        $this->actingAs($user, 'web');

        $this->getJson('/api/dashboard/summary')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is inactive.');

        $this->postJson('/api/categories', ['name' => 'Blocked'])
            ->assertForbidden();

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_administrator_can_manage_categories_and_suppliers_and_view_valuation_but_cannot_use_stock_operations(): void
    {
        $this->actingAsRole('Administrator');

        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_on_hand' => 10,
        ]);

        $this->postJson('/api/categories', ['name' => 'Analgesics'])->assertCreated();
        $this->postJson('/api/suppliers', ['name' => 'New Supplier'])->assertCreated();
        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/batches')->assertOk();
        $this->getJson('/api/reports/stock-levels')->assertOk();
        $this->getJson('/api/reports/inventory-valuation')->assertOk();
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.valuation.currency', 'ETB');

        $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'ADMIN-DENIED',
            'name' => 'Admin Denied Product',
            'unit' => 'tablet',
            'selling_price' => 100,
        ])->assertForbidden();
        $this->patchJson("/api/products/{$product->id}", ['name' => 'Blocked'])->assertForbidden();

        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'batch_number' => 'ADMIN-001',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity' => 5,
            'unit_cost' => 10,
        ])->assertForbidden();
        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertForbidden();
        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => 1,
            'notes' => 'Administrator should not adjust stock.',
        ])->assertForbidden();

        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 10]);
    }

    public function test_pharmacist_can_manage_products_and_adjust_stock_but_cannot_receive_or_issue_routine_stock(): void
    {
        $this->actingAsRole('Pharmacist');

        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity_on_hand' => 10,
        ]);

        $createResponse = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'PHARM-001',
            'name' => 'Pharmacist Product',
            'unit' => 'tablet',
            'selling_price' => 100,
        ])->assertCreated();
        $createdProductId = $createResponse->json('data.id');

        $this->patchJson("/api/products/{$createdProductId}", ['name' => 'Updated Product'])->assertOk();
        $this->patchJson("/api/products/{$createdProductId}", ['is_active' => false])->assertOk();

        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => 2,
            'notes' => 'Pharmacist adjustment.',
        ])->assertCreated();

        $this->getJson('/api/reports/stock-levels')->assertOk();
        $this->getJson('/api/reports/inventory-valuation')->assertOk();
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.valuation.currency', 'ETB');

        $this->postJson('/api/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->postJson('/api/suppliers', ['name' => 'Blocked'])->assertForbidden();
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'batch_number' => 'PHARM-001',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity' => 5,
            'unit_cost' => 10,
        ])->assertForbidden();
        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertForbidden();

        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 12]);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_storekeeper_can_receive_and_issue_but_cannot_adjust_write_master_data_or_view_valuation(): void
    {
        $this->actingAsRole('Storekeeper');

        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'SK-001',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity' => 20,
            'unit_cost' => 50,
        ])->assertCreated();

        $batch = Batch::query()->firstOrFail();
        $this->assertSame(20, (int) $batch->quantity_on_hand);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertCreated();
        $this->assertSame(15, (int) $batch->fresh()->quantity_on_hand);

        $this->getJson('/api/batches')->assertOk();
        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/reports/stock-levels')->assertOk();
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.valuation', null);

        $this->getJson('/api/reports/inventory-valuation')->assertForbidden();

        $movementCount = StockMovement::query()->count();
        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => 2,
            'notes' => 'Storekeeper must not adjust stock.',
        ])->assertForbidden();

        $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'BLOCKED-001',
            'name' => 'Blocked Product',
            'unit' => 'tablet',
            'selling_price' => 100,
        ])->assertForbidden();
        $this->patchJson("/api/products/{$product->id}", ['name' => 'Blocked'])->assertForbidden();
        $this->postJson('/api/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->postJson('/api/suppliers', ['name' => 'Blocked'])->assertForbidden();

        $this->assertSame(15, (int) $batch->fresh()->quantity_on_hand);
        $this->assertSame($movementCount, StockMovement::query()->count());
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_product_update_permission_does_not_allow_status_changes(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $product = Product::factory()->create([
            'name' => 'Original Product',
            'is_active' => true,
        ]);

        $updateOnly = User::factory()->create();
        $updateOnly->givePermissionTo('products.update');
        $this->actingAs($updateOnly, 'web');

        $this->patchJson("/api/products/{$product->id}", ['name' => 'Updated Product'])->assertOk();
        $this->patchJson("/api/products/{$product->id}", ['is_active' => false])->assertForbidden();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product',
            'is_active' => true,
        ]);
    }

    public function test_product_status_permission_does_not_allow_other_product_updates(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $product = Product::factory()->create([
            'name' => 'Original Product',
            'is_active' => true,
        ]);

        $statusOnly = User::factory()->create();
        $statusOnly->givePermissionTo('products.update-status');
        $this->actingAs($statusOnly, 'web');

        $this->patchJson("/api/products/{$product->id}", ['is_active' => false])->assertOk();
        $this->patchJson("/api/products/{$product->id}", ['name' => 'Blocked'])->assertForbidden();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Original Product',
            'is_active' => false,
        ]);
    }

    public function test_supplier_update_permission_does_not_allow_status_changes(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $supplier = Supplier::factory()->create([
            'name' => 'Original Supplier',
            'is_active' => true,
        ]);

        $updateOnly = User::factory()->create();
        $updateOnly->givePermissionTo('suppliers.update');
        $this->actingAs($updateOnly, 'web');

        $this->patchJson("/api/suppliers/{$supplier->id}", ['name' => 'Updated Supplier'])->assertOk();
        $this->patchJson("/api/suppliers/{$supplier->id}", ['is_active' => false])->assertForbidden();
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Updated Supplier',
            'is_active' => true,
        ]);
    }

    public function test_supplier_status_permission_does_not_allow_other_supplier_updates(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $supplier = Supplier::factory()->create([
            'name' => 'Original Supplier',
            'is_active' => true,
        ]);

        $statusOnly = User::factory()->create();
        $statusOnly->givePermissionTo('suppliers.update-status');
        $this->actingAs($statusOnly, 'web');

        $this->patchJson("/api/suppliers/{$supplier->id}", ['is_active' => false])->assertOk();
        $this->patchJson("/api/suppliers/{$supplier->id}", ['name' => 'Blocked'])->assertForbidden();
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Original Supplier',
            'is_active' => false,
        ]);
    }

    public function test_authorization_runs_before_validation_and_business_rule_errors(): void
    {
        $this->actingAsRole('Storekeeper');

        $this->postJson('/api/categories', ['name' => ''])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);

        $this->postJson('/api/stock/in', [
            'product_id' => 999999,
            'batch_number' => '',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity' => 0,
            'unit_cost' => -1,
        ])->assertUnprocessable();
    }

    public function test_batch_unit_cost_is_visible_to_administrator_and_pharmacist_but_hidden_from_storekeeper(): void
    {
        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $expiringBatch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'COST-EXPIRING-01',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 15,
            'unit_cost' => 125.50,
        ]);
        $expiredBatch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'COST-EXPIRED-01',
            'expiry_date' => now()->subDays(2)->toDateString(),
            'quantity_on_hand' => 5,
            'unit_cost' => 95.00,
        ]);
        StockMovement::query()->create([
            'batch_id' => $expiringBatch->id,
            'type' => 'in',
            'quantity' => 15,
            'quantity_before' => 0,
            'quantity_after' => 15,
            'reference' => 'PO-COST-01',
        ]);

        foreach (['Administrator', 'Pharmacist'] as $role) {
            $this->actingAsRole($role);

            $this->getJson('/api/batches')
                ->assertOk()
                ->assertJsonPath('data.0.unit_cost', '95.00')
                ->assertJsonPath('data.1.unit_cost', '125.50');
            $this->getJson("/api/batches/{$expiringBatch->id}")
                ->assertOk()
                ->assertJsonPath('data.unit_cost', '125.50');
            $this->getJson('/api/alerts/expiring')
                ->assertOk()
                ->assertJsonPath('data.0.unit_cost', '125.50');
            $this->getJson('/api/alerts/expired')
                ->assertOk()
                ->assertJsonPath('data.0.unit_cost', '95.00');
            $this->getJson('/api/stock-movements')
                ->assertOk()
                ->assertJsonPath('data.0.batch.unit_cost', '125.50');
            $this->getJson('/api/dashboard/recent-stock-movements')
                ->assertOk()
                ->assertJsonPath('data.0.batch.unit_cost', '125.50');
        }

        $this->actingAsRole('Pharmacist');
        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $expiringBatch->id,
            'quantity' => 1,
            'notes' => 'Pharmacist sees unit cost.',
        ])->assertCreated()
            ->assertJsonPath('data.batch.unit_cost', '125.50');

        $this->actingAsRole('Storekeeper');
        $this->getJson('/api/batches')
            ->assertOk()
            ->assertJsonMissingPath('data.0.unit_cost')
            ->assertJsonMissingPath('data.1.unit_cost');
        $this->getJson("/api/batches/{$expiringBatch->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.unit_cost');
        $this->getJson('/api/alerts/expiring')
            ->assertOk()
            ->assertJsonMissingPath('data.0.unit_cost');
        $this->getJson('/api/alerts/expired')
            ->assertOk()
            ->assertJsonMissingPath('data.0.unit_cost');
        $this->getJson('/api/stock-movements')
            ->assertOk()
            ->assertJsonMissingPath('data.0.batch.unit_cost');
        $this->getJson('/api/dashboard/recent-stock-movements')
            ->assertOk()
            ->assertJsonMissingPath('data.0.batch.unit_cost');

        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'COST-SK-01',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity' => 10,
            'unit_cost' => 88.25,
        ])->assertCreated()
            ->assertJsonMissingPath('data.batch.unit_cost')
            ->assertJsonMissingPath('data.movement.batch.unit_cost');

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonMissingPath('data.0.batch.unit_cost');
    }

    public function test_product_creation_requires_status_permission_to_supply_is_active(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $category = Category::factory()->create();

        $createOnly = User::factory()->create();
        $createOnly->givePermissionTo('products.create');
        $this->actingAs($createOnly, 'web');

        $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'CREATE-STATUS-DENIED',
            'name' => 'Blocked Status Product',
            'unit' => 'tablet',
            'selling_price' => 50,
            'is_active' => false,
        ])->assertForbidden();

        $this->assertDatabaseMissing('products', ['sku' => 'CREATE-STATUS-DENIED']);

        $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'CREATE-DEFAULT-OK',
            'name' => 'Allowed Product',
            'unit' => 'tablet',
            'selling_price' => 50,
        ])->assertCreated();
    }

    public function test_supplier_creation_requires_status_permission_to_supply_is_active(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $createOnly = User::factory()->create();
        $createOnly->givePermissionTo('suppliers.create');
        $this->actingAs($createOnly, 'web');

        $this->postJson('/api/suppliers', [
            'name' => 'Blocked Status Supplier',
            'is_active' => false,
        ])->assertForbidden();

        $this->assertDatabaseMissing('suppliers', ['name' => 'Blocked Status Supplier']);

        $this->postJson('/api/suppliers', [
            'name' => 'Allowed Supplier',
        ])->assertCreated();
    }
}
