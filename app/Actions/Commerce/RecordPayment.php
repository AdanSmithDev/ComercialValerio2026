<?php

namespace App\Actions\Commerce;

use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    /** @param array<string, string> $payments */
    public function handle(int $transaction, array $payments, BigDecimal $total): void
    {
        DB::table('transaction_payments')->insert(array_map(
            static fn (array $payment): array => ['transaction_id' => $transaction, ...$payment],
            $this->rows($payments, $total),
        ));
    }

    /**
     * @param  array<string, string>  $payments
     * @return list<array{payment_method_id: int, amount: string}>
     */
    public function rows(array $payments, BigDecimal $total): array
    {
        $paid = array_reduce($payments, static fn (BigDecimal $sum, string $amount): BigDecimal => $sum->plus($amount), BigDecimal::zero());
        if ($total->isZero() || $total->isGreaterThan('999999999999.99') || ! $total->isEqualTo($paid)) {
            throw ValidationException::withMessages(['payments' => 'Los pagos deben sumar el total vigente de la operación.']);
        }

        $methods = DB::table('payment_methods')->where('is_active', true)
            ->whereIn('code', array_keys($payments))->pluck('id', 'code');
        $rows = [];
        foreach ($payments as $code => $amount) {
            $id = $methods->get($code);
            if (! is_int($id)) {
                throw ValidationException::withMessages(['payments' => 'Hay medios de pago que ya no están disponibles.']);
            }

            $rows[] = ['payment_method_id' => $id, 'amount' => $amount];
        }

        return $rows;
    }
}
