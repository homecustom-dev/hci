<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->string('resi_pdf_path')->nullable()->after('resi');
            $table->unsignedInteger('resi_pdf_page')->nullable()->after('resi_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropColumn([
                'resi_pdf_path',
                'resi_pdf_page',
            ]);
        });
    }
};