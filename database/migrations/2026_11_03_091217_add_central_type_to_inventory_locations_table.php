<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Lepas constraint lama jika ada
        DB::statement("
            ALTER TABLE inventory_locations
            DROP CONSTRAINT IF EXISTS inventory_locations_location_type_check
        ");

        // Ubah location_type menjadi VARCHAR
        DB::statement("
            ALTER TABLE inventory_locations
            ALTER COLUMN location_type TYPE VARCHAR(20)
            USING location_type::TEXT
        ");

        // Batasi value yang diperbolehkan
        DB::statement("
            ALTER TABLE inventory_locations
            ADD CONSTRAINT inventory_locations_location_type_check
            CHECK (location_type IN ('central', 'area', 'branch'))
        ");

        // Pastikan tidak boleh NULL
        DB::statement("
            ALTER TABLE inventory_locations
            ALTER COLUMN location_type SET NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE inventory_locations
            DROP CONSTRAINT IF EXISTS inventory_locations_location_type_check
        ");
    }
};