<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_opname_id')
                ->constrained('stock_opnames')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedBigInteger('system_quantity')->default(0);

            $table->unsignedBigInteger('physical_quantity')->default(0);

            $table->bigInteger('difference')->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['stock_opname_id', 'product_id'],
                'stock_opname_product_unique'
            );

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
    }
};