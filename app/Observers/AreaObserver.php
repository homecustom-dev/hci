<?php

namespace App\Observers;

use App\Models\Area;
use App\Models\InventoryLocation;

class AreaObserver
{
    public function saved(Area $area): void
    {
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
    }
}