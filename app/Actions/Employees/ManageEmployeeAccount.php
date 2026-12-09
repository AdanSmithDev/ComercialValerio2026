<?php

namespace App\Actions\Employees;

use App\Models\Person;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class ManageEmployeeAccount
{
    /**
     * RF-006 / CU-04.
     *
     * @param  array{first_names: string, last_names: string, dni: string, phone: string}  $identity
     * @return array{User, string}
     */
    public function create(array $identity): array
    {
        $password = $this->newPassword();
        $identifier = Str::lower((string) Str::ulid());
        $name = Str::limit($identity['first_names'].' '.$identity['last_names'], 255, '');
        $prefix = Str::slug(Str::limit($identity['first_names'], 40, '')) ?: 'empleado';

        return DB::transaction(function () use ($identity, $name, $prefix, $identifier, $password): array {
            $person = $this->saveIdentity(new Person, $identity);
            $employee = new User([
                'name' => $name,
                'username' => $prefix.'.'.$identifier,
                'email' => $identifier.'@empleados.invalid',
                'password' => $password,
                'role' => 'Employee',
                'is_active' => true,
            ]);
            $employee->person()->associate($person);
            $employee->save();

            return [$employee, $password];
        }, 3);
    }

    /**
     * RF-007 / CU-05.
     *
     * @param  array{first_names: string, last_names: string, dni: string, phone: string}  $identity
     */
    public function update(User $employee, array $identity): void
    {
        DB::transaction(function () use ($employee, $identity): void {
            $current = $this->lockEmployee($employee);
            $person = $this->saveIdentity($current->person()->first() ?? new Person, $identity);
            $current->person()->associate($person);
            $current->name = Str::limit($identity['first_names'].' '.$identity['last_names'], 255, '');
            $current->save();
        }, 3);
    }

    /** RF-008 / CU-06. */
    public function changeStatus(User $employee, bool $isActive): void
    {
        DB::transaction(function () use ($employee, $isActive): void {
            $current = $this->lockEmployee($employee);
            $current->update(['is_active' => $isActive]);
        }, 3);
    }

    /** RF-009 / CU-07. */
    public function changeCredentials(User $employee, string $username, bool $resetPassword): ?string
    {
        $password = $resetPassword ? $this->newPassword() : null;

        try {
            DB::transaction(function () use ($employee, $username, $password): void {
                $current = $this->lockEmployee($employee);
                $current->username = $username;

                if ($password !== null) {
                    $current->password = $password;
                    $current->failed_attempts = 0;
                    $current->locked_until = null;
                    $current->setRememberToken(Str::random(60));
                }

                $current->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Ese usuario ya está en uso.']);
        }

        return $password;
    }

    /** @return list<string> */
    public function dependencies(User $employee): array
    {
        $id = $employee->getKey();
        $references = [
            ['access_logs', 'user_id', 'bitácora de accesos'],
            ['transactions', 'employee_id', 'transacciones'],
            ['transactions', 'cancelled_by', 'cancelaciones'],
            ['orders', 'delivered_by', 'entregas'],
            ['inventory_movements', 'user_id', 'movimientos de inventario'],
            ['stock_alerts', 'processed_by', 'alertas de stock'],
            ['reports', 'user_id', 'reportes'],
            ['system_parameters', 'updated_by', 'parámetros del sistema'],
        ];
        $dependencies = [];

        foreach ($references as [$table, $column, $description]) {
            if (DB::table($table)->where($column, $id)->exists()) {
                $dependencies[] = $description;
            }
        }

        return $dependencies;
    }

    /** RF-026 / CU-08. */
    public function delete(User $employee): void
    {
        try {
            DB::transaction(function () use ($employee): void {
                $current = $this->lockEmployee($employee);
                $dependencies = $this->dependencies($current);

                if ($dependencies !== []) {
                    throw ValidationException::withMessages([
                        'employee' => 'La cuenta tiene registros asociados en '.implode(', ', $dependencies).'.',
                    ]);
                }

                $person = $current->person()->lockForUpdate()->first();
                $current->delete();

                if ($person !== null && ! $person->customer()->exists()) {
                    $person->delete();
                }
            }, 3);
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $driverCode = $exception->errorInfo[1] ?? null;

            if ($sqlState !== '23503' && ! ($sqlState === '23000' && in_array($driverCode, [19, '19', 547, '547'], true))) {
                throw $exception;
            }

            throw ValidationException::withMessages(['employee' => 'La cuenta tiene registros asociados y se conserva.']);
        }
    }

    /** @param array{first_names: string, last_names: string, dni: string, phone: string} $identity */
    private function saveIdentity(Person $person, array $identity): Person
    {
        try {
            $person->fill($identity)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['dni' => 'Ya existe una persona con ese DNI.']);
        }

        return $person;
    }

    private function lockEmployee(User $employee): User
    {
        return User::query()->whereKey($employee->getKey())->where('role', 'Employee')->lockForUpdate()->firstOrFail();
    }

    private function newPassword(): string
    {
        if (config('hashing.driver') !== 'argon2id') {
            throw new LogicException('Las credenciales de empleados requieren Argon2id.');
        }

        return Str::password(24);
    }
}
