<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_attendance_locations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('branch_id')
                ->unique()
                ->constrained('branches')
                ->cascadeOnDelete();

            $table->string('label', 100)->nullable();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 11, 7);

            $table->unsignedSmallInteger('radius_meters')
                ->default(100);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_attendance_locations');
    }
};