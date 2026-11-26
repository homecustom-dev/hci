
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_order_item_designs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ecommerce_order_item_id')
                ->constrained('ecommerce_order_items')
                ->cascadeOnDelete();

            // Urutan desain: 1, 2, 3, dan seterusnya
            $table->unsignedInteger('design_number');

            $table->string('design_image_path');

            $table->unsignedSmallInteger('pin_size_mm')->default(44);

            $table->json('design_data')->nullable();

            // draft = tersimpan, belum difinalisasi
            // selesai = sudah difinalisasi
            $table->string('status')->default('draft');

            $table->timestamp('saved_at')->nullable();

            $table->timestamps();

            $table->unique([
                'ecommerce_order_item_id',
                'design_number',
            ]);

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_order_item_designs');
    }
};
