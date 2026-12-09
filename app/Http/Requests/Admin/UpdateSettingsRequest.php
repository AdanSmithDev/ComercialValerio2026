<?php

namespace App\Http\Requests\Admin;

use App\Models\SystemParameter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = ['values' => ['required', 'array:'.implode(',', array_keys(SystemParameter::EDITABLE))]];

        foreach (SystemParameter::EDITABLE as $key => $definition) {
            $rules["values.{$key}"] = $definition['decimal']
                ? ['required', 'string', 'regex:/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/']
                : ['required', 'integer', 'between:1,2147483647'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'values.array' => 'Solo se pueden editar los parámetros disponibles.',
            'values.*.required' => 'Ingresa un valor para este parámetro.',
            'values.*.integer' => 'Ingresa un número entero.',
            'values.*.between' => 'Ingresa un valor entre 1 y 2147483647.',
            'values.*.regex' => 'Ingresa un monto no negativo con hasta dos decimales.',
        ];
    }
}
