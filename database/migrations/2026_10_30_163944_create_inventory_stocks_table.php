<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('inventory_location_id')
                ->constrained('inventory_locations')
                ->restrictOnDelete();

            $table->unsignedBigInteger('quantity')->default(0);

            $table->timestamps();

            $table->unique(
                ['product_id', 'inventory_location_id'],
                'inventory_stocks_product_location_unique'
            );

            $table->index('inventory_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stocks');
    }
};
