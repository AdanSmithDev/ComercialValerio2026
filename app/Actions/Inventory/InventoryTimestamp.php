<?php

namespace App\Actions\Inventory;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class InventoryTimestamp
{
    public static function format(CarbonInterface $utc): string
    {
        return $utc->format(DB::getDriverName() === 'sqlsrv' ? 'Y-m-d\TH:i:s.v' : 'Y-m-d H:i:s');
    }
}
