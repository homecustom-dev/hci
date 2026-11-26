<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();

            // =========================================================
            // IDENTITAS KARYAWAN
            // =========================================================
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            // Referensi jadwal kerja karyawan pada tanggal tersebut
            $table->foreignId('work_schedule_id')
                ->nullable()
                ->constrained('work_schedules')
                ->nullOnDelete();

            $table->date('attendance_date');

            // =========================================================
            // LOKASI ABSENSI
            // =========================================================
            // area / branch
            $table->string('location_type', 20);

            // ID area atau branch sesuai location_type
            $table->unsignedBigInteger('location_id');

            // =========================================================
            // CHECK IN
            // =========================================================
            $table->timestamp('check_in_at')->nullable();

            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();

            $table->decimal('check_in_accuracy_meters', 8, 2)->nullable();

            $table->unsignedInteger('check_in_distance_meters')->nullable();

            $table->string('check_in_photo_path')->nullable();

            // =========================================================
            // CHECK OUT
            // =========================================================
            $table->timestamp('check_out_at')->nullable();

            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();

            $table->decimal('check_out_accuracy_meters', 8, 2)->nullable();

            $table->unsignedInteger('check_out_distance_meters')->nullable();

            $table->string('check_out_photo_path')->nullable();

            // =========================================================
            // STATUS ABSENSI
            // =========================================================
            $table->string('status', 30)->default('present');

            /*
             * Status yang digunakan:
             *
             * present  = Hadir
             * late     = Terlambat
             * izin     = Izin
             * sick     = Sakit
             * wfh      = Work From Home
             * dinas    = Dinas
             * cuti     = Cuti
             * alpa     = Tidak hadir tanpa keterangan
             * holiday  = Libur
             */

            $table->text('notes')->nullable();

            // =========================================================
            // APPROVAL / PENGAJUAN
            // =========================================================
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            // =========================================================
            // SYSTEM
            // =========================================================
            $table->timestamps();

            // =========================================================
            // CONSTRAINT
            // =========================================================

            // 1 karyawan hanya memiliki 1 record absensi per tanggal
            $table->unique(
                ['employee_id', 'attendance_date'],
                'attendance_employee_date_unique'
            );

            // Filter berdasarkan lokasi
            $table->index([
                'location_type',
                'location_id',
            ]);

            // Filter rekap berdasarkan tanggal dan status
            $table->index([
                'attendance_date',
                'status',
            ]);

            // Pencarian berdasarkan jadwal
            $table->index([
                'work_schedule_id',
                'attendance_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};