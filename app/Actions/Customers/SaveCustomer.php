<?php

namespace App\Actions\Customers;

use App\Models\Customer;
use App\Models\Person;
use Illuminate\Support\Facades\DB;

class SaveCustomer
{
    /**
     * RF-010/011 CU-09/10: write identity and customer details atomically.
     *
     * @param  array{first_names: string, last_names: string, dni: string, phone?: ?string, address: string}  $data
     */
    public function handle(array $data, ?Customer $customer = null): Customer
    {
        return DB::transaction(function () use ($data, $customer): Customer {
            $personData = [
                'first_names' => $data['first_names'],
                'last_names' => $data['last_names'],
                'dni' => $data['dni'],
                'phone' => $data['phone'] ?? null,
            ];

            if ($customer === null) {
                $person = Person::query()->create($personData);

                return $person->customer()->create(['address' => $data['address']]);
            }

            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $customer->person()->firstOrFail()->update($personData);
            $customer->update(['address' => $data['address']]);

            return $customer;
        }, 3);
    }
}
