<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_adjustment_id')
                ->constrained('stock_adjustments')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedBigInteger('system_quantity');

            $table->unsignedBigInteger('physical_quantity');

            // Positif = stok bertambah, negatif = stok berkurang.
            $table->bigInteger('difference');

            $table->timestamps();

            $table->unique(
                ['stock_adjustment_id', 'product_id'],
                'stock_adjustment_product_unique'
            );

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};