<?php

namespace App\Actions\Customers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteCustomer
{
    /** RF-026 / CU-12. */
    public function handle(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $current = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $dependencies = $this->dependencies($current);

            if ($dependencies !== []) {
                throw ValidationException::withMessages(['customer' => 'El cliente tiene '.implode(' y ', $dependencies).' asociados.']);
            }

            $person = $current->person()->lockForUpdate()->firstOrFail();
            $current->delete();

            if (! User::query()->where('person_id', $person->id)->exists()) {
                $person->delete();
            }
        }, 3);
    }

    /** @return list<string> */
    public function dependencies(Customer $customer): array
    {
        $types = DB::table('transactions')->where('customer_id', $customer->id)->distinct()->pluck('type');
        $dependencies = [];

        if ($types->contains('Sale')) {
            $dependencies[] = 'ventas';
        }

        if ($types->contains('Order')) {
            $dependencies[] = 'pedidos';
        }

        return $dependencies;
    }
}
