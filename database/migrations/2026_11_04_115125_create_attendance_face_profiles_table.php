<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_face_profiles', function (Blueprint $table) {
            $table->id();

            // Satu profil wajah untuk satu karyawan
            $table->foreignId('employee_id')
                ->unique()
                ->constrained('employees')
                ->cascadeOnDelete();

            // Lokasi file foto referensi wajah
            $table->string('reference_photo_path')->nullable();

            // Data fitur wajah (face embedding) terenkripsi melalui Model
            $table->longText('face_embedding')->nullable();

            // Waktu pendaftaran wajah
            $table->timestamp('enrolled_at')->nullable();

            // Status profil wajah
            $table->boolean('is_active')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_face_profiles');
    }
};
