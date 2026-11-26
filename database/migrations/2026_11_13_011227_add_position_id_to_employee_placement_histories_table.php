<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_placement_histories', function (Blueprint $table) {
            $table->foreignId('position_id')
                ->nullable()
                ->after('employee_id')
                ->constrained('positions')
                ->restrictOnDelete();

            $table->index([
                'employee_id',
                'position_id',
                'start_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('employee_placement_histories', function (Blueprint $table) {
            $table->dropForeign([
                'position_id',
            ]);

            $table->dropIndex([
                'employee_id',
                'position_id',
                'start_date',
            ]);

            $table->dropColumn('position_id');
        });
    }
};