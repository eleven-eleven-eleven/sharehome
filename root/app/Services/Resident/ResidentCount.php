<?php

namespace App\Services\Resident;

use App\Models\Resident;

class ResidentCount
{
    public function getCount(?int $houseId = null)
    {
        return Resident::where('house_id', $houseId)->count();
    }
}
