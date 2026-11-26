<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->unsignedInteger('late_minutes')
                ->default(0)
                ->after('status');

            $table->index([
                'attendance_date',
                'late_minutes',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropIndex([
                'attendance_date',
                'late_minutes',
            ]);

            $table->dropColumn('late_minutes');
        });
    }
};