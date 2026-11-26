<?php

namespace App\Observers;

use App\Models\Branch;
use App\Models\InventoryLocation;

class BranchObserver
{
    public function saved(Branch $branch): void
    {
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
    }
}