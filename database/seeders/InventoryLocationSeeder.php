<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Branch;
use App\Models\InventoryLocation;
use Illuminate\Database\Seeder;

class InventoryLocationSeeder extends Seeder
{
    public function run(): void
    {
        // Membuat lokasi persediaan untuk setiap Kantor Area.
        Area::query()->each(function (Area $area) {
            InventoryLocation::updateOrCreate(
                [
                    'location_type' => 'area',
                    'area_id' => $area->id,
                ],
                [
                    'branch_id' => null,
                    'code' => 'AREA-' . $area->code,
                    'name' => 'Kantor Area ' . $area->name,
                    'is_active' => $area->is_active,
                ]
            );
        });

        // Membuat lokasi persediaan untuk setiap Cabang.
        Branch::query()->each(function (Branch $branch) {
            InventoryLocation::updateOrCreate(
                [
                    'location_type' => 'branch',
                    'branch_id' => $branch->id,
                ],
                [
                    'area_id' => $branch->area_id,
                    'code' => 'CAB-' . $branch->code,
                    'name' => 'Cabang ' . $branch->name,
                    'is_active' => $branch->is_active,
                ]
            );
        });
    }
}