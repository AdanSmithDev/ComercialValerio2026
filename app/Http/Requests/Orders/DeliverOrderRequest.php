<?php

namespace App\Http\Requests\Orders;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeliverOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-sales');
    }

    protected function prepareForValidation(): void
    {
        $payments = $this->input('payments');
        if (! is_array($payments) || ! array_is_list($payments)) {
            return;
        }

        $this->merge(['payments' => array_values(array_filter(
            $payments,
            static fn (mixed $payment): bool => ! is_array($payment) || ($payment['amount'] ?? null) !== null,
        ))]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            'payments' => ['required', 'array', 'list', 'min:1', 'max:16'],
            'payments.*' => ['required', 'array:code,amount'],
            'payments.*.code' => ['required', 'alpha_dash:ascii', 'max:16', 'distinct:strict'],
            'payments.*.amount' => ['required', 'string', 'regex:/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/D', 'numeric', 'gt:0'],
        ];
    }

    public function actor(): User
    {
        /** @var User $actor */
        $actor = $this->user();

        return $actor;
    }

    /** @return array<string, string> */
    public function payments(): array
    {
        /** @var list<array{code: string, amount: string}> $payments */
        $payments = $this->validated('payments');

        return array_column($payments, 'amount', 'code');
    }
}
