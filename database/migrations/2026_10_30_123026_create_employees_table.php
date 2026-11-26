<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Identitas karyawan
            $table->string('employee_number', 30)->unique();
            $table->string('name', 150);
            $table->string('email')->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('identity_number', 30)->nullable()->unique();

            // Informasi pribadi
            $table->string('gender', 20)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();

            // Pekerjaan
            $table->foreignId('position_id')
                ->nullable()
                ->constrained('positions')
                ->restrictOnDelete();

            $table->foreignId('area_id')
                ->nullable()
                ->constrained('areas')
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->date('join_date')->nullable();
            $table->date('end_date')->nullable();

            $table->string('employment_status', 30)
                ->default('training');

            // Informasi tambahan
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['area_id', 'branch_id']);
            $table->index(['employment_status', 'join_date']);
            $table->index('position_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
