<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::selectOne("
            SELECT 1
            FROM pg_constraint
            WHERE conname = 'inventory_stocks_product_id_foreign'
        ");

        if (!$exists) {
            DB::statement("
                ALTER TABLE inventory_stocks
                ADD CONSTRAINT inventory_stocks_product_id_foreign
                FOREIGN KEY (product_id)
                REFERENCES inventory_products(id)
                ON DELETE RESTRICT
            ");
        }
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE inventory_stocks
            DROP CONSTRAINT IF EXISTS inventory_stocks_product_id_foreign
        ");
    }
};