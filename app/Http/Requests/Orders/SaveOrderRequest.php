<?php

namespace App\Http\Requests\Orders;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-sales');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $editing = $this->routeIs('orders.update');

        return [
            'customer_id' => $editing ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'submission_id' => $editing ? ['prohibited'] : ['required', 'uuid:4'],
            'lock_version' => $editing ? ['required', 'integer', 'min:0'] : ['prohibited'],
            'notes' => ['nullable', 'string', 'max:500'],
            'uses_gas_voucher' => ['sometimes', 'boolean'],
            'lines' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'lines.*' => ['array:product_id,variant_id,quantity'],
            'lines.*.product_id' => ['required', 'integer', 'min:1'],
            'lines.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,2147483647'],
        ];
    }

    public function actor(): User
    {
        /** @var User $actor */
        $actor = $this->user();

        return $actor;
    }

    /** @return list<array{product_id: int, variant_id: ?int, quantity: int}> */
    public function lines(): array
    {
        /** @var list<array{product_id: int|string, variant_id?: int|string|null, quantity: int|string}> $lines */
        $lines = $this->validated('lines');

        return array_map(static fn (array $line): array => [
            'product_id' => (int) $line['product_id'],
            'variant_id' => isset($line['variant_id']) ? (int) $line['variant_id'] : null,
            'quantity' => (int) $line['quantity'],
        ], $lines);
    }

    public function notes(): ?string
    {
        return $this->filled('notes') ? $this->string('notes')->toString() : null;
    }
}
