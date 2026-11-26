<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payroll_settings');

        Schema::create('payroll_settings', function (Blueprint $table) {
            $table->id();

            $table->string('code', 100)->unique();
            $table->string('name', 150);

            $table->string('category', 50)->default('other');

            $table->decimal('value', 15, 2)->default(0);

            $table->string('value_type', 30)->default('number');

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('category');
            $table->index('is_active');
        });

        DB::table('payroll_settings')->insert([
            [
                'code' => 'WORKING_DAYS',
                'name' => 'Hari Kerja',
                'category' => 'attendance',
                'value' => 26,
                'value_type' => 'number',
                'description' => 'Jumlah hari kerja dalam satu periode payroll.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'LATE_DEDUCTION',
                'name' => 'Potongan Terlambat',
                'category' => 'attendance',
                'value' => 5000,
                'value_type' => 'currency',
                'description' => 'Potongan untuk setiap kejadian terlambat.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'PERMISSION_DEDUCTION',
                'name' => 'Potongan Izin',
                'category' => 'attendance',
                'value' => 100,
                'value_type' => 'percentage',
                'description' => 'Persentase potongan gaji untuk izin.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'SICK_WITHOUT_DOCTOR',
                'name' => 'Sakit Tanpa Surat Dokter',
                'category' => 'attendance',
                'value' => 100,
                'value_type' => 'percentage',
                'description' => 'Persentase potongan sakit tanpa surat dokter.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'SICK_WITH_DOCTOR',
                'name' => 'Sakit Dengan Surat Dokter',
                'category' => 'attendance',
                'value' => 50,
                'value_type' => 'percentage',
                'description' => 'Persentase potongan sakit dengan surat dokter.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'ABSENT_DEDUCTION',
                'name' => 'Potongan Alpa',
                'category' => 'attendance',
                'value' => 100,
                'value_type' => 'percentage',
                'description' => 'Persentase potongan gaji karena alpa.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'ABSENT_PENALTY',
                'name' => 'Denda Alpa',
                'category' => 'attendance',
                'value' => 25000,
                'value_type' => 'currency',
                'description' => 'Denda tambahan untuk alpa.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_settings');
    }
};