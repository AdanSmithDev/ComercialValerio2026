<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof User && $this->user()?->can('update', $employee) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($employee instanceof User ? $employee->getKey() : null),
            ],
            'reset_password' => ['sometimes', 'boolean'],
        ];
    }
}
