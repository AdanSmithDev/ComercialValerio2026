<?php

namespace App\Http\Requests\Admin;

use App\Domain\Inventory\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterInventoryHistoryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(MovementType::class)],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'product' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'employee' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_format' => 'Selecciona una fecha válida.',
            'to.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'integer' => 'Selecciona una opción válida.',
            'exists' => 'La opción seleccionada no está disponible.',
            'enum' => 'Selecciona un tipo de movimiento válido.',
        ];
    }
}
