<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_orders', function (Blueprint $table) {
            $table->id();

            $table->string('order_number')->unique();

            $table->string('marketplace', 50);

            $table->string('store_name')->nullable();

            $table->string('customer_name')->nullable();

            $table->string('customer_phone')->nullable();

            $table->text('customer_address')->nullable();

            $table->string('product_name')->nullable();

            $table->string('product_sku')->nullable();

            $table->integer('qty')->default(1);

            $table->decimal('price', 15, 2)->default(0);

            $table->decimal('total_price', 15, 2)->default(0);

            $table->string('courier')->nullable();

            $table->string('resi')->nullable();

            $table->string('order_status')->default('menunggu_desain');

            $table->string('production_status')->default('belum_dikirim');

            $table->text('notes')->nullable();

            $table->timestamp('ordered_at')->nullable();

            $table->timestamp('imported_at')->nullable();

            $table->timestamps();

            $table->index('marketplace');
            $table->index('order_status');
            $table->index('production_status');
            $table->index('resi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_orders');
    }
};