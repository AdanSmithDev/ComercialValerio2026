<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $product_id
 * @property ?int $product_size_id
 * @property string $base_quantity
 */
class InventoryMovement extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['product_id' => 'integer', 'product_size_id' => 'integer', 'base_quantity' => 'decimal:4'];
    }
}
