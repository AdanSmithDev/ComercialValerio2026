<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Sales\RegisterSaleRequest;
use Illuminate\Validation\Validator;
use JsonException;
use stdClass;

class ApiSaleRequest extends RegisterSaleRequest
{
    private bool $objectBody = true;

    /** @var list<string> */
    private array $invalidLists = [];

    protected function prepareForValidation(): void
    {
        $mediaType = strtolower(trim(explode(';', $this->headers->get('Content-Type') ?? '', 2)[0]));
        abort_unless($mediaType === 'application/json', 415);

        try {
            $body = json_decode($this->getContent(), false, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(400);
        }

        $this->objectBody = $body instanceof stdClass;
        if ($body instanceof stdClass) {
            foreach (['lines', 'payments'] as $field) {
                if (isset($body->{$field}) && ! is_array($body->{$field})) {
                    $this->invalidLists[] = $field;
                }
            }
        }
    }

    /** @return array<array-key, mixed> */
    public function validationData(): array
    {
        return [...$this->json()->all(), 'Idempotency-Key' => $this->header('Idempotency-Key')];
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['submission_id']);

        return array_replace($rules, [
            'Idempotency-Key' => ['required', 'uuid:4'],
            'customer_id' => ['nullable', 'integer:strict', 'min:1'],
            'lines.*.product_id' => ['required', 'integer:strict', 'min:1'],
            'lines.*.variant_id' => ['nullable', 'integer:strict', 'min:1'],
            'lines.*.quantity' => ['required', 'integer:strict', 'between:1,2147483647'],
            'payments.*.amount' => ['required', 'string', 'regex:/^(?:[1-9][0-9]{0,11}\.[0-9]{2}|0\.(?:0[1-9]|[1-9][0-9]))$/D'],
        ]);
    }

    protected function passedValidation(): void
    {
        $this->merge(['submission_id' => $this->header('Idempotency-Key')]);
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->objectBody) {
                $validator->errors()->add('body', 'El cuerpo debe ser un objeto JSON.');
            }

            foreach ($this->invalidLists as $field) {
                $validator->errors()->add($field, 'El campo debe ser una lista JSON.');
            }

            foreach (array_diff(array_keys($this->json()->all()), ['customer_id', 'lines', 'payments']) as $field) {
                $validator->errors()->add((string) $field, 'Campo desconocido.');
            }

            if ($this->query() !== []) {
                $validator->errors()->add('query', 'La venta no admite parámetros de consulta.');
            }
        }];
    }
}
