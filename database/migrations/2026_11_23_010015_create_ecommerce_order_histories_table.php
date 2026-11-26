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
        Schema::create('ecommerce_order_histories', function (Blueprint $table) {
            $table->id();

            // Order
            $table->foreignId('ecommerce_order_id')
                ->constrained('ecommerce_orders')
                ->cascadeOnDelete();

            // Specific order item, optional
            $table->foreignId('ecommerce_order_item_id')
                ->nullable()
                ->constrained('ecommerce_order_items')
                ->nullOnDelete();

            // User who performed the action
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Status history
            $table->string('previous_status')->nullable();
            $table->string('new_status');

            // Activity information
            $table->string('activity');
            $table->text('description')->nullable();

            // Cancellation information
            $table->string('cancel_reason')->nullable();
            $table->text('cancel_note')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('ecommerce_order_id');
            $table->index('ecommerce_order_item_id');
            $table->index('user_id');
            $table->index('previous_status');
            $table->index('new_status');
            $table->index('activity');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecommerce_order_histories');
    }
};