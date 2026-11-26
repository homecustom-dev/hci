<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ecommerce_order_id')
                ->constrained('ecommerce_orders')
                ->cascadeOnDelete();

            // Jangan gunakan foreign key dulu.
            // Master Produk belum dipastikan nama tabelnya.
            $table->unsignedBigInteger('product_id')->nullable();

            $table->unsignedBigInteger('product_category_id')->nullable();

            $table->string('product_name');

            $table->string('product_sku', 100)
                ->nullable();

            $table->integer('qty')
                ->default(1);

            $table->decimal('price', 15, 2)
                ->default(0);

            $table->decimal('total_price', 15, 2)
                ->default(0);

            $table->string('design_status')
                ->default('menunggu_desain');

            $table->string('production_status')
                ->default('belum_produksi');

            $table->text('notes')
                ->nullable();

            $table->timestamps();

            $table->index('ecommerce_order_id');
            $table->index('product_id');
            $table->index('product_category_id');
            $table->index('design_status');
            $table->index('production_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_order_items');
    }
};