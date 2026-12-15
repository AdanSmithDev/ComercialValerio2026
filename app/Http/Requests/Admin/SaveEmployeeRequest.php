<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof User
            ? ($this->user()?->can('update', $employee) ?? false)
            : ($this->user()?->can('create', User::class) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');
        $personId = $employee instanceof User ? $employee->person_id : null;

        $rules = [
            'first_names' => ['required', 'string', 'max:255'],
            'last_names' => ['nullable', 'string', 'max:255'],
            'dni' => ['required', 'string', 'digits:8', Rule::notIn(['00000000']), Rule::unique('people', 'dni')->ignore($personId)],
            'phone' => ['required', 'string', 'regex:/^[0-9]{6,15}$/'],
        ];

        return $employee instanceof User ? $rules : $rules + EmployeeCredentialRules::rules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return EmployeeCredentialRules::messages();
    }

    /** @return array{first_names: string, last_names: string, dni: string, phone: string} */
    public function identity(): array
    {
        return [
            'first_names' => $this->string('first_names')->toString(),
            'last_names' => $this->string('last_names')->toString(),
            'dni' => $this->string('dni')->toString(),
            'phone' => $this->string('phone')->toString(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        if (is_string($phone)) {
            $this->merge(['phone' => preg_replace('/[\s()+-]/', '', $phone)]);
        }
    }
}
