<?php

namespace App\Domain\Documents;

enum ReceiptDeliveryStatus: string
{
    case Queued = 'Queued';
    case Sending = 'Sending';
    case Accepted = 'Accepted';
    case Failed = 'Failed';
    case Uncertain = 'Uncertain';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En cola',
            self::Sending => 'Procesando',
            self::Accepted => 'Aceptado',
            self::Failed => 'Fallido',
            self::Uncertain => 'Pendiente de verificación',
        };
    }
}
