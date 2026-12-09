<?php

namespace App\Domain\Inventory;

enum MovementType: string
{
    case Entry = 'Entry';
    case Exit = 'Exit';
    case Adjustment = 'Adjustment';
    case Cancellation = 'Cancellation';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada',
            self::Exit => 'Salida',
            self::Adjustment => 'Ajuste',
            self::Cancellation => 'Cancelación',
        };
    }
}
