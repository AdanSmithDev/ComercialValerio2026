<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ChangeStockRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'between:1,2147483647'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'reason' => [$this->routeIs('admin.inventory.adjustments.store') ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'quantity.*' => 'Ingresa una cantidad entera positiva dentro del límite permitido.',
            'variant_id.*' => 'Selecciona una variante válida.',
            'lock_version.*' => 'Vuelve a abrir el formulario para revisar el stock.',
            'reason.required' => 'Indica el motivo del ajuste.',
            'reason.*' => 'La observación admite hasta 500 caracteres.',
        ];
    }
}
