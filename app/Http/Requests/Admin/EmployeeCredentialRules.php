<?php

namespace App\Http\Requests\Admin;

class EmployeeCredentialRules
{
    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'password' => ['bail', 'required', 'string', 'size:10'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'password.required' => 'Ingresa la contraseña.',
            'password.size' => 'La contraseña debe tener exactamente :size caracteres.',
            'password_confirmation.required' => 'Confirma la contraseña.',
            'password_confirmation.same' => 'Las contraseñas deben coincidir.',
        ];
    }
}
