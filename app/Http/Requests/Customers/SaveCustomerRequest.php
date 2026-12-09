<?php

namespace App\Http\Requests\Customers;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;

class SaveCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer
            ? ($this->user()?->can('update', $customer) ?? false)
            : ($this->user()?->can('create', Customer::class) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $customer = $this->route('customer');
        $personId = $customer instanceof Customer ? $customer->person_id : null;

        return [
            'first_names' => ['required', 'string', 'max:255'],
            'last_names' => ['required', 'string', 'max:255'],
            'dni' => ['required', 'string', 'digits:8', Rule::notIn(['00000000']), Rule::unique('people', 'dni')->ignore($personId)],
            'phone' => ['nullable', 'string', 'regex:/^\d{6,15}$/'],
            'address' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array{first_names: string, last_names: string, dni: string, phone: ?string, address: string} */
    public function customerData(): array
    {
        $data = $this->validated();
        $firstNames = $data['first_names'] ?? null;
        $lastNames = $data['last_names'] ?? null;
        $dni = $data['dni'] ?? null;
        $phone = $data['phone'] ?? null;
        $address = $data['address'] ?? null;

        if (! is_string($firstNames) || ! is_string($lastNames) || ! is_string($dni)
            || ! is_string($address) || ($phone !== null && ! is_string($phone))) {
            throw new LogicException('Los datos validados del cliente tienen un tipo inesperado.');
        }

        return [
            'first_names' => $firstNames,
            'last_names' => $lastNames,
            'dni' => $dni,
            'phone' => $phone,
            'address' => $address,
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
