
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_locations', function (Blueprint $table) {
            $table->id();

            // area atau branch
            $table->enum('location_type', ['area', 'branch']);

            $table->foreignId('area_id')
                ->nullable()
                ->constrained('areas')
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->string('code', 30)->unique();
            $table->string('name', 150);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['location_type', 'is_active']);
            $table->index('area_id');
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_locations');
    }
};
