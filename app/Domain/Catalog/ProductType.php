<?php

namespace App\Domain\Catalog;

enum ProductType: string
{
    case Fixed = 'Fixed';
    case Clothing = 'Clothing';
    case Fractional = 'Fractional';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Unidad fija',
            self::Clothing => 'Vestimenta',
            self::Fractional => 'Fraccionable',
        };
    }
}
