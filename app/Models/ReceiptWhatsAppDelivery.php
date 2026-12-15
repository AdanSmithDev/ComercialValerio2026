<?php

namespace App\Models;

use App\Domain\Documents\ReceiptDeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $transaction_id
 * @property int $requested_by
 * @property string $recipient
 * @property string $provider
 * @property string $dispatch_key
 * @property ReceiptDeliveryStatus $status
 * @property int $attempts
 * @property ?string $error_code
 */
#[Fillable(['transaction_id', 'requested_by', 'recipient', 'recipient_key', 'provider', 'status', 'dispatch_key', 'attempts', 'provider_message_id', 'error_code', 'consented_at', 'accepted_at'])]
#[Hidden(['recipient', 'recipient_key', 'dispatch_key'])]
class ReceiptWhatsAppDelivery extends Model
{
    #[\Override]
    protected $table = 'receipt_whatsapp_deliveries';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'recipient' => 'encrypted',
            'status' => ReceiptDeliveryStatus::class,
            'consented_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'attempts' => 'integer',
        ];
    }

    public function maskedRecipient(): string
    {
        return '•••• '.substr($this->recipient, -4);
    }

    public function feedback(): string
    {
        if ($this->status === ReceiptDeliveryStatus::Accepted) {
            return $this->provider === 'simulated' ? 'Simulación completada' : 'Aceptado por Meta';
        }

        return match ($this->error_code) {
            'QUEUE_UNAVAILABLE' => 'No se pudo poner en cola. Puedes confirmar de nuevo.',
            'DOCUMENT_UNAVAILABLE' => 'El comprobante no está disponible. Revisa el PDF.',
            'INELIGIBLE' => 'La transacción o el usuario ya no cumplen las condiciones.',
            'PROVIDER_DISABLED' => 'El proveedor seleccionado no está habilitado.',
            'PROVIDER_REJECTED' => 'El proveedor rechazó la solicitud. Revisa el número y la configuración.',
            'PROVIDER_BUSY' => $this->status === ReceiptDeliveryStatus::Queued
                ? 'El proveedor pidió esperar. El reintento está en cola.'
                : 'El proveedor sigue ocupado. Puedes confirmar de nuevo más tarde.',
            'OUTCOME_UNKNOWN' => 'El proveedor requiere verificación antes de otro intento.',
            default => $this->status->label(),
        };
    }
}
