<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_schemes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('position_id')
                ->constrained('positions')
                ->cascadeOnDelete();

            $table->enum('employment_status', [
                'training',
                'probation',
                'active',
            ]);

            $table->decimal('basic_salary', 15, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['position_id', 'employment_status'],
                'salary_scheme_position_status_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_schemes');
    }
};