<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class SystemParameter extends Model
{
    public const array EDITABLE = [
        'LOGIN_MAX_ATTEMPTS' => ['label' => 'Intentos máximos', 'decimal' => false],
        'LOGIN_LOCK_MINUTES' => ['label' => 'Duración del bloqueo (minutos)', 'decimal' => false],
        'DELIVERY_FEE' => ['label' => 'Cargo de reparto', 'decimal' => true],
        'GAS_VOUCHER_DISCOUNT' => ['label' => 'Descuento del vale de gas', 'decimal' => true],
        'SPECIAL_ORDER_MIN_YARNS' => ['label' => 'Mínimo de ovillos para pedido especial', 'decimal' => false],
    ];

    public static function positiveInteger(string $key, int $default): int
    {
        $value = static::query()->where('key', $key)->value('value');

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }
}
