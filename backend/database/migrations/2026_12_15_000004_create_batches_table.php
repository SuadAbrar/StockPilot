<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();
            $table->string('batch_number', 60);
            $table->date('expiry_date')->index();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->decimal('unit_cost', 10, 2);
            $table->date('received_at');
            $table->timestamps();

            $table->unique(['product_id', 'batch_number']);
            $table->index(['product_id', 'expiry_date', 'quantity_on_hand'], 'batches_fefo_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
