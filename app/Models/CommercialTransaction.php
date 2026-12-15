<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $status
 * @property string $occurred_at
 * @property string $type
 * @property int $customer_id
 * @property string $net_amount
 * @property string $gross_amount
 */
#[Fillable([
    'type', 'status', 'customer_id', 'employee_id', 'customer_name', 'customer_document',
    'occurred_at', 'finalized_at', 'gross_amount', 'net_amount', 'submission_id', 'submission_hash',
    'cancelled_at', 'cancelled_by', 'cancellation_reason', 'discount_amount', 'charge_amount', 'notes', 'lock_version',
])]
class CommercialTransaction extends Model
{
    #[\Override]
    protected $table = 'transactions';

    /** @return BelongsTo<User, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function canSendReceiptViaWhatsApp(): bool
    {
        if (! in_array($this->status, ['Completed', 'Delivered'], true)) {
            return false;
        }

        $this->loadMissing('customer');

        return $this->customer?->is_generic === false;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'Completed' => 'Completada',
            'Delivered' => 'Entregado',
            'InProgress' => 'En proceso',
            'Cancelled' => $this->type === 'Order' ? 'Cancelado' : 'Cancelada',
            default => $this->status,
        };
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'net_amount' => 'decimal:2', 'gross_amount' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'charge_amount' => 'decimal:2', 'lock_version' => 'integer',
        ];
    }
}
