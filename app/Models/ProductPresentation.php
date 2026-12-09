<?php

namespace App\Models;

use Database\Factories\ProductPresentationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $base_quantity
 * @property string $price
 * @property bool $is_active
 */
#[Fillable(['base_quantity', 'price', 'is_active'])]
class ProductPresentation extends Model
{
    /** @use HasFactory<ProductPresentationFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['base_quantity' => 'decimal:4', 'price' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
