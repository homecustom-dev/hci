
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_order_item_designs', function (Blueprint $table) {
            $table->unsignedInteger('design_qty')
                ->default(1)
                ->after('design_number');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_order_item_designs', function (Blueprint $table) {
            $table->dropColumn('design_qty');
        });
    }
};
