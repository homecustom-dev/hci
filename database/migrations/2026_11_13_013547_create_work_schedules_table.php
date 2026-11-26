<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            $table->foreignId('shift_id')
                ->nullable()
                ->constrained('shifts')
                ->restrictOnDelete();

            $table->date('schedule_date');

            $table->enum('status', [
                'scheduled',
                'off',
                'leave',
                'permission',
                'sick',
                'holiday',
            ])->default('scheduled');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['employee_id', 'schedule_date'],
                'work_schedule_employee_date_unique'
            );

            $table->index(['schedule_date', 'status']);
            $table->index(['employee_id', 'schedule_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};