<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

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
        return EmployeeCredentialRules::rules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return EmployeeCredentialRules::messages();
    }
}
