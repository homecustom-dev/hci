<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payroll_period_id')
                ->constrained('payroll_periods')
                ->cascadeOnDelete();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();

            // Snapshot gaji pada saat payroll dibuat
            $table->decimal('basic_salary', 15, 2)->default(0);

            // Total seluruh tunjangan
            $table->decimal('total_allowance', 15, 2)->default(0);

            // Total potongan dari Finance
            $table->decimal('total_deduction', 15, 2)->default(0);

            // Gaji kotor
            $table->decimal('gross_salary', 15, 2)->default(0);

            // Take Home Pay
            $table->decimal('net_salary', 15, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['payroll_period_id', 'employee_id'],
                'payroll_period_employee_unique'
            );

            $table->index(['payroll_period_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};