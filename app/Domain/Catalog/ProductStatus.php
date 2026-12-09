<?php

namespace App\Domain\Catalog;

enum ProductStatus: string
{
    case Active = 'Active';
    case InactiveManual = 'InactiveManual';
    case InactiveThreshold = 'InactiveThreshold';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::InactiveManual => 'Inactivo',
            self::InactiveThreshold => 'Inactivo por umbral',
        };
    }
}
