<?php

namespace App\Actions\Documents;

interface ReceiptWhatsAppProvider
{
    public function available(): bool;

    public function send(string $recipient, string $pdf, string $filename, int $deliveryId): string;
}
