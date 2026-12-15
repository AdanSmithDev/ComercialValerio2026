<?php

namespace App\Http\Resources\Api;

use App\Models\CommercialTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CommercialTransaction */
class SaleResource extends JsonResource
{
    /** @return array{ id: int, registered_at: string, total: string, currency: string} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registered_at' => CarbonImmutable::parse($this->occurred_at, 'UTC')->toIso8601ZuluString(),
            'total' => $this->net_amount,
            'currency' => 'PEN',
        ];
    }
}
