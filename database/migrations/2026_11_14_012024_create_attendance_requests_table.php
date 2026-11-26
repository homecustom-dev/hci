<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            $table->date('attendance_date');

            $table->enum('request_type', [
                'izin',
                'sick',
                'wfh',
                'dinas',
                'cuti',
            ]);

            $table->text('reason');

            $table->string('attachment_path')->nullable();

            $table->enum('approval_status', [
                'pending',
                'approved',
                'rejected',
            ])->default('pending');

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index([
                'employee_id',
                'attendance_date',
            ]);

            $table->index([
                'approval_status',
            ]);

            $table->index([
                'request_type',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_requests');
    }
};