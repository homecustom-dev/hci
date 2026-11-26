
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_face_profiles', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_version', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_face_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'consented_at',
                'consent_version',
            ]);
        });
    }
};
