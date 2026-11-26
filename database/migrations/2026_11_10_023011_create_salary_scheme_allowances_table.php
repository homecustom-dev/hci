<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_scheme_allowances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('salary_scheme_id')
                ->constrained('salary_schemes')
                ->cascadeOnDelete();

            $table->foreignId('allowance_id')
                ->constrained('allowances')
                ->cascadeOnDelete();

            $table->decimal('amount', 15, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['salary_scheme_id', 'allowance_id'],
                'salary_scheme_allowance_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_scheme_allowances');
    }
};