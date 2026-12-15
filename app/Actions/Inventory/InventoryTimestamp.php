<?php

namespace App\Actions\Inventory;

use Carbon\CarbonInterface;

class InventoryTimestamp
{
    public static function format(CarbonInterface $utc): string
    {
        return $utc->format('Y-m-d H:i:s');
    }
}
