<?php

namespace App\Http\Requests\Sales;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RegisterSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-sales');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'submission_id' => ['required', 'uuid:4'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'lines' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'lines.*' => ['required', 'array:product_id,variant_id,quantity'],
            'lines.*.product_id' => ['required', 'integer', 'min:1'],
            'lines.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,2147483647'],
            'payments' => ['required', 'array', 'list', 'min:1', 'max:16'],
            'payments.*' => ['required', 'array:code,amount'],
            'payments.*.code' => ['required', 'alpha_dash:ascii', 'max:16', 'distinct:strict'],
            'payments.*.amount' => ['required', 'string', 'regex:/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/D', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array{user: User, submission: string, customer: ?int, lines: list<array{product_id: int, variant_id: ?int, quantity: int}>, payments: array<string, string>}
     */
    public function saleData(): array
    {
        /** @var User $user */
        $user = $this->user();
        /** @var list<array{product_id: int|string, variant_id?: int|string|null, quantity: int|string}> $lines */
        $lines = $this->validated('lines');
        /** @var list<array{code: string, amount: string}> $payments */
        $payments = $this->validated('payments');

        return [
            'user' => $user,
            'submission' => strtolower($this->string('submission_id')->toString()),
            'customer' => $this->filled('customer_id') ? $this->integer('customer_id') : null,
            'lines' => array_map(static fn (array $line): array => [
                'product_id' => (int) $line['product_id'],
                'variant_id' => isset($line['variant_id']) ? (int) $line['variant_id'] : null,
                'quantity' => (int) $line['quantity'],
            ], $lines),
            'payments' => array_column($payments, 'amount', 'code'),
        ];
    }
}
