<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Administrator');
    }

    public function test_it_lists_paginated_suppliers_with_per_page(): void
    {
        Supplier::factory()->count(7)->create();

        $response = $this->getJson('/api/suppliers?per_page=3&page=2');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 7);
    }

    public function test_it_filters_suppliers_by_search_and_is_active(): void
    {
        $alphaActive = Supplier::factory()->create([
            'name' => 'Abyssinia Pharma Wholesale',
            'contact_person' => 'Selamawit Tadesse',
            'phone' => '+251911234567',
            'email' => 'orders@abyssiniapharma.et',
            'is_active' => true,
        ]);
        Supplier::factory()->inactive()->create([
            'name' => 'Abyssinia Legacy Supply',
            'contact_person' => 'Dawit Bekele',
            'phone' => '+251912345678',
            'email' => 'legacy@abyssiniapharma.et',
        ]);
        Supplier::factory()->create([
            'name' => 'Sheba Medical Imports',
            'contact_person' => 'Tigist Haile',
            'phone' => '+251913456789',
            'email' => 'sales@shebamedical.et',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/suppliers?search=Abyssinia&is_active=true');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alphaActive->id)
            ->assertJsonPath('data.0.is_active', true);

        $inactiveResponse = $this->getJson('/api/suppliers?is_active=false');

        $inactiveResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Abyssinia Legacy Supply')
            ->assertJsonPath('data.0.is_active', false);
    }

    public function test_it_creates_a_supplier_and_validates_payload(): void
    {
        $response = $this->postJson('/api/suppliers', [
            'name' => 'Addis Care Distributors',
            'contact_person' => 'Mekdes Alemu',
            'phone' => '+251911445566',
            'email' => 'mekdes@addiscare.et',
            'address' => 'Bole Sub-City, Addis Ababa',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Addis Care Distributors')
            ->assertJsonPath('data.phone', '+251911445566')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Addis Care Distributors',
            'phone' => '+251911445566',
            'email' => 'mekdes@addiscare.et',
            'is_active' => 1,
        ]);

        $invalidResponse = $this->postJson('/api/suppliers', [
            'name' => '',
            'email' => 'not-an-email',
        ]);

        $invalidResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_it_shows_a_supplier_and_returns_404_when_missing(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Entoto Health Supply']);

        $this->getJson("/api/suppliers/{$supplier->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $supplier->id)
            ->assertJsonPath('data.name', 'Entoto Health Supply');

        $this->getJson('/api/suppliers/999999')
            ->assertNotFound();
    }

    public function test_it_updates_supplier_with_put_and_supports_partial_patch(): void
    {
        $supplier = Supplier::factory()->create([
            'name' => 'Zemen Pharma Trading',
            'contact_person' => 'Abebe Kebede',
            'phone' => '+251911112233',
            'email' => 'abebe@zemenpharma.et',
            'address' => 'Piassa, Addis Ababa',
            'is_active' => true,
        ]);

        // PUT requires name
        $this->putJson("/api/suppliers/{$supplier->id}", [
            'phone' => '+251922334455',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Full PUT succeeds
        $this->putJson("/api/suppliers/{$supplier->id}", [
            'name' => 'Zemen Medical Wholesale',
            'contact_person' => 'Hanna Girma',
            'phone' => '+251922334455',
            'email' => 'hanna@zemenpharma.et',
            'address' => 'Kazanchis, Addis Ababa',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Zemen Medical Wholesale')
            ->assertJsonPath('data.contact_person', 'Hanna Girma');

        // Genuine partial PATCH only updates specified fields
        $this->patchJson("/api/suppliers/{$supplier->id}", [
            'phone' => '+251933445566',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Zemen Medical Wholesale')
            ->assertJsonPath('data.contact_person', 'Hanna Girma')
            ->assertJsonPath('data.email', 'hanna@zemenpharma.et')
            ->assertJsonPath('data.phone', '+251933445566')
            ->assertJsonPath('data.is_active', false);

        // PATCH with empty name still fails validation
        $this->patchJson("/api/suppliers/{$supplier->id}", [
            'name' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_supplier_delete_endpoint_is_disabled_for_unused_suppliers(): void
    {
        $supplier = Supplier::factory()->create();

        $this->deleteJson("/api/suppliers/{$supplier->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_disabled_supplier_delete_preserves_suppliers_referenced_by_batches(): void
    {
        $supplier = Supplier::factory()->create();
        $category = Category::factory()->create();
        $product = $category->products()->create([
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'unit' => 'capsule',
            'selling_price' => 245.00,
        ]);

        Batch::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity_on_hand' => 50,
            'unit_cost' => 180.00,
            'received_at' => now()->toDateString(),
        ]);

        $this->deleteJson("/api/suppliers/{$supplier->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }
}
