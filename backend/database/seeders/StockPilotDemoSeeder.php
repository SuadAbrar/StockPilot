<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class StockPilotDemoSeeder extends Seeder
{
    /**
     * Create repeatable GreenCross Pharmacy inventory samples for local development.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('StockPilot demo data may only be seeded in local or testing environments.');
        }

        DB::transaction(function (): void {
            $this->call(CategorySeeder::class);

            $categories = Category::query()
                ->whereIn('name', [
                    'Antibiotics',
                    'Antiviral',
                    'Antifungal',
                    'Antihypertensive',
                    'Antidepressant',
                    'Antacid',
                ])
                ->get()
                ->keyBy('name');

            $suppliers = $this->seedSuppliers();

            foreach ($this->products() as $productData) {
                $category = $categories->get($productData['category']);

                if ($category === null) {
                    throw new LogicException("Missing seeded product category: {$productData['category']}");
                }

                $product = Product::query()->firstOrCreate(
                    ['sku' => $productData['sku']],
                    [
                        'category_id' => $category->id,
                        'name' => $productData['name'],
                        'generic_name' => $productData['generic_name'],
                        'unit' => $productData['unit'],
                        'selling_price' => $productData['selling_price'],
                        'reorder_level' => $productData['reorder_level'],
                        'is_active' => true,
                    ],
                );

                $supplier = $suppliers[$productData['supplier']];
                $batchData = $productData['batch'];
                $batch = Batch::query()->firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'batch_number' => $batchData['batch_number'],
                    ],
                    [
                        'supplier_id' => $supplier->id,
                        'expiry_date' => $batchData['expiry_date'],
                        'quantity_on_hand' => $batchData['quantity_on_hand'],
                        'unit_cost' => $batchData['unit_cost'],
                        'received_at' => $batchData['received_at'],
                    ],
                );

                $this->seedOpeningMovements($batch, $batchData);
            }
        });
    }

    /**
     * @return array<string, Supplier>
     */
    private function seedSuppliers(): array
    {
        $suppliers = [
            [
                'name' => 'Abyssinia Pharma Distributors',
                'contact_person' => 'Selamawit Bekele',
                'phone' => '+251911234567',
                'email' => 'orders@abyssiniapharma.et',
                'address' => 'Bole Sub-City, Addis Ababa',
            ],
            [
                'name' => 'Sheba Medical Imports',
                'contact_person' => 'Tigist Haile',
                'phone' => '+251912345678',
                'email' => 'sales@shebamedical.et',
                'address' => 'Kirkos Sub-City, Addis Ababa',
            ],
            [
                'name' => 'Zemen Pharma Trading',
                'contact_person' => 'Abebe Kebede',
                'phone' => '+251913456789',
                'email' => 'supply@zemenpharma.et',
                'address' => 'Kazanchis, Addis Ababa',
            ],
            [
                'name' => 'Entoto Health Supply',
                'contact_person' => 'Mekdes Alemu',
                'phone' => '+251914567890',
                'email' => 'orders@entotohealth.et',
                'address' => 'Gullele Sub-City, Addis Ababa',
            ],
        ];

        $result = [];

        foreach ($suppliers as $supplierData) {
            $result[$supplierData['name']] = Supplier::query()->firstOrCreate(
                ['name' => $supplierData['name']],
                [...$supplierData, 'is_active' => true],
            );
        }

        return $result;
    }

    /**
     * Return fixed demo records with expiry dates chosen to demonstrate alert states.
     *
     * @return array<int, array<string, mixed>>
     */
    private function products(): array
    {
        return [
            $this->product('GC-AMOX-500', 'Amoxicillin 500mg', 'Amoxicillin', 'capsule', 'Antibiotics', 'Abyssinia Pharma Distributors', 245.00, 30, 'GC-AMOX-2701-01', '2027-01-10', 12, 120.50, 30, 18),
            $this->product('GC-AZIT-250', 'Azithromycin 250mg', 'Azithromycin', 'tablet', 'Antibiotics', 'Sheba Medical Imports', 380.00, 20, 'GC-AZIT-2709-01', '2027-09-30', 85, 205.00, 100, 15),
            $this->product('GC-ACYC-400', 'Acyclovir 400mg', 'Acyclovir', 'tablet', 'Antiviral', 'Zemen Pharma Trading', 340.00, 20, 'GC-ACYC-2702-01', '2027-02-28', 35, 280.00, 40, 5),
            $this->product('GC-OSEL-75', 'Oseltamivir 75mg', 'Oseltamivir', 'capsule', 'Antiviral', 'Abyssinia Pharma Distributors', 520.00, 15, 'GC-OSEL-2706-01', '2027-06-30', 0, 420.00, 25, 25),
            $this->product('GC-FLUC-150', 'Fluconazole 150mg', 'Fluconazole', 'capsule', 'Antifungal', 'Sheba Medical Imports', 175.00, 15, 'GC-FLUC-2701-01', '2027-01-05', 9, 130.00, 20, 11),
            $this->product('GC-CLOT-1', 'Clotrimazole 1% cream', 'Clotrimazole', 'tube', 'Antifungal', 'Entoto Health Supply', 115.00, 10, 'GC-CLOT-2708-01', '2027-08-31', 32, 80.00, 40, 8),
            $this->product('GC-AMLO-5', 'Amlodipine 5mg', 'Amlodipine', 'tablet', 'Antihypertensive', 'Zemen Pharma Trading', 95.00, 25, 'GC-AMLO-2710-01', '2027-10-31', 60, 65.00, 80, 20),
            $this->product('GC-LISI-10', 'Lisinopril 10mg', 'Lisinopril', 'tablet', 'Antihypertensive', 'Abyssinia Pharma Distributors', 125.00, 20, 'GC-LISI-2611-01', '2026-11-30', 14, 90.00, 20, 6),
            $this->product('GC-SERT-50', 'Sertraline 50mg', 'Sertraline', 'tablet', 'Antidepressant', 'Sheba Medical Imports', 220.00, 20, 'GC-SERT-2704-01', '2027-04-30', 18, 180.00, 30, 12),
            $this->product('GC-FLUO-20', 'Fluoxetine 20mg', 'Fluoxetine', 'capsule', 'Antidepressant', 'Entoto Health Supply', 190.00, 15, 'GC-FLUO-2707-01', '2027-07-31', 32, 150.00, 40, 8),
            $this->product('GC-OMEP-20', 'Omeprazole 20mg', 'Omeprazole', 'capsule', 'Antacid', 'Zemen Pharma Trading', 165.50, 30, 'GC-OMEP-2701-01', '2027-01-20', 25, 110.00, 30, 5),
            $this->product('GC-CARB-500', 'Calcium carbonate 500mg', 'Calcium carbonate', 'tablet', 'Antacid', 'Abyssinia Pharma Distributors', 85.00, 20, 'GC-CARB-2705-01', '2027-05-31', 45, 52.00, 60, 15),
        ];
    }

    /**
     * Define one product and its final batch balance alongside its demo ledger movements.
     *
     * @return array<string, mixed>
     */
    private function product(
        string $sku,
        string $name,
        string $genericName,
        string $unit,
        string $category,
        string $supplier,
        float $sellingPrice,
        int $reorderLevel,
        string $batchNumber,
        string $expiryDate,
        int $quantityOnHand,
        float $unitCost,
        int $receiptQuantity,
        int $issueQuantity,
    ): array {
        if ($receiptQuantity <= 0 || $issueQuantity < 0 || $receiptQuantity - $issueQuantity !== $quantityOnHand) {
            throw new LogicException("Invalid demo movement balances for product {$sku}.");
        }

        return [
            'sku' => $sku,
            'name' => $name,
            'generic_name' => $genericName,
            'unit' => $unit,
            'category' => $category,
            'supplier' => $supplier,
            'selling_price' => $sellingPrice,
            'reorder_level' => $reorderLevel,
            'batch' => [
                'batch_number' => $batchNumber,
                'expiry_date' => $expiryDate,
                'quantity_on_hand' => $quantityOnHand,
                'unit_cost' => $unitCost,
                'received_at' => '2026-12-01',
                'receipt_quantity' => $receiptQuantity,
                'issue_quantity' => $issueQuantity,
            ],
        ];
    }

    /**
     * Add opening demo ledger entries only when the batch has no existing movement history.
     *
     * @param  array<string, mixed>  $batchData
     */
    private function seedOpeningMovements(Batch $batch, array $batchData): void
    {
        if ($batch->stockMovements()->exists()) {
            return;
        }

        $expectedBalance = (int) $batchData['receipt_quantity'] - (int) $batchData['issue_quantity'];

        if ((int) $batch->quantity_on_hand !== $expectedBalance) {
            return;
        }

        $receiptReference = 'DEMO-RCPT-'.$batchData['batch_number'];

        StockMovement::query()->firstOrCreate(
            ['batch_id' => $batch->id, 'reference' => $receiptReference],
            [
                'type' => StockMovementType::In,
                'quantity' => $batchData['receipt_quantity'],
                'quantity_before' => 0,
                'quantity_after' => $batchData['receipt_quantity'],
                'notes' => 'Demo opening receipt from supplier.',
                'created_at' => '2026-12-01 09:00:00',
            ],
        );

        if ($batchData['issue_quantity'] > 0) {
            StockMovement::query()->firstOrCreate(
                ['batch_id' => $batch->id, 'reference' => 'DEMO-ISSUE-'.$batchData['batch_number']],
                [
                    'type' => StockMovementType::Out,
                    'quantity' => $batchData['issue_quantity'],
                    'quantity_before' => $batchData['receipt_quantity'],
                    'quantity_after' => $expectedBalance,
                    'notes' => 'Demo issue recorded with positive movement quantity.',
                    'created_at' => '2026-12-10 14:00:00',
                ],
            );
        }
    }
}
