<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class GenericCustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(static function (): void {
            $person = Person::query()->firstOrCreate(
                ['dni' => '00000000'],
                ['first_names' => 'Cliente', 'last_names' => 'Genérico', 'phone' => null],
            );
            $customer = $person->customer()->firstOrCreate(
                ['person_id' => $person->getKey()],
                ['address' => 'No aplica', 'is_active' => true, 'is_generic' => true],
            );

            if (! $customer->is_generic || ! $customer->is_active) {
                throw new LogicException('El DNI reservado no corresponde a un cliente genérico activo.');
            }
        });
    }
}
