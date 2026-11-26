
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_order_items', function (Blueprint $table) {
            $table->string('design_image_path')->nullable();
            $table->unsignedSmallInteger('pin_size_mm')->nullable();
            $table->json('design_data')->nullable();
            $table->timestamp('designed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_order_items', function (Blueprint $table) {
            $table->dropColumn([
                'design_image_path',
                'pin_size_mm',
                'design_data',
                'designed_at',
            ]);
        });
    }
};
