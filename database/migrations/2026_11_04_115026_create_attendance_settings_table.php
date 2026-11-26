
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();

            // Nama pengaturan
            $table->string('name')
                ->default('Pengaturan Absensi HCI');

            // Jam kerja
            $table->time('work_start_time')
                ->default('08:00:00');

            $table->time('work_end_time')
                ->default('17:00:00');

            // Batas waktu check-in dan check-out
            $table->time('check_in_start_time')->nullable();
            $table->time('check_out_end_time')->nullable();

            // Toleransi keterlambatan dalam menit
            $table->unsignedSmallInteger('late_tolerance_minutes')
                ->default(0);

            // Ketentuan GPS dan wajah
            $table->boolean('require_gps')->default(true);
            $table->boolean('require_face_verification')->default(true);

            // Pengaturan geofencing
            $table->boolean('allow_outside_geofence')->default(false);

            $table->unsignedSmallInteger('default_geofence_radius_meters')
                ->default(100);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
    }
};
