<?php

namespace App\Actions\Documents;

class SimulatedWhatsAppProvider implements ReceiptWhatsAppProvider
{
    public function available(): bool
    {
        return true;
    }

    public function send(string $recipient, string $pdf, string $filename, int $deliveryId): string
    {
        return 'simulated-'.$deliveryId;
    }
}
