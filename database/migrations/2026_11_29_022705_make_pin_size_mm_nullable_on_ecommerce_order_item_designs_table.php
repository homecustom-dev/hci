<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_order_item_designs', function (Blueprint $table) {
            $table->unsignedInteger('pin_size_mm')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_order_item_designs', function (Blueprint $table) {
            $table->unsignedInteger('pin_size_mm')
                ->nullable(false)
                ->change();
        });
    }
};