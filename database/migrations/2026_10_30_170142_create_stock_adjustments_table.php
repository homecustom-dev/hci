<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();

            $table->string('adjustment_number', 50)->unique();

            $table->foreignId('stock_opname_id')
                ->unique()
                ->constrained('stock_opnames')
                ->restrictOnDelete();

            $table->foreignId('inventory_location_id')
                ->constrained('inventory_locations')
                ->restrictOnDelete();

            $table->date('adjustment_date');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('adjustment_date');
            $table->index('inventory_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};