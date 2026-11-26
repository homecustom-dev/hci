<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_daily_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ecommerce_store_id')
                ->constrained('ecommerce_stores')
                ->restrictOnDelete();

            $table->date('report_date');

            $table->decimal('total_revenue', 15, 2)->default(0);
            $table->decimal('ads_revenue', 15, 2)->default(0);
            $table->decimal('ad_spend', 15, 2)->default(0);

            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('items_sold')->default(0);
            $table->unsignedInteger('completed_orders')->default(0);
            $table->unsignedInteger('cancelled_orders')->default(0);

            $table->unsignedBigInteger('ad_impressions')->default(0);
            $table->unsignedBigInteger('ad_clicks')->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['ecommerce_store_id', 'report_date'],
                'ecommerce_store_date_unique'
            );

            $table->index(['report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_daily_reports');
    }
};