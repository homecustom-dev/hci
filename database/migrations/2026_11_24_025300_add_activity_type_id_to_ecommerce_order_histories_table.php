<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_order_histories', function (Blueprint $table) {
            $table->foreignId('activity_type_id')
                ->nullable()
                ->after('user_id')
                ->constrained('ecommerce_order_activity_types')
                ->nullOnDelete();

            $table->index('activity_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_order_histories', function (Blueprint $table) {
            $table->dropForeign([
                'activity_type_id',
            ]);

            $table->dropIndex([
                'activity_type_id',
            ]);

            $table->dropColumn('activity_type_id');
        });
    }
};