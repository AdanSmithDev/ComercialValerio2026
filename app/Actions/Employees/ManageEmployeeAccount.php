<?php

namespace App\Actions\Employees;

use App\Models\Person;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class ManageEmployeeAccount
{
    /**
     * RF-006 / CU-04.
     *
     * @param  array{first_names: string, last_names: string, dni: string, phone: string}  $identity
     * @return array{User, string}
     */
    public function create(array $identity, #[\SensitiveParameter] ?string $password = null): array
    {
        $password ??= Str::password(18);
        $hash = $this->hashPassword($password);
        $identifier = Str::lower((string) Str::ulid());
        $name = Str::limit(trim($identity['first_names'].' '.$identity['last_names']), 255, '');

        $employee = $this->saveWithUniqueUsername(function () use ($identity, $name, $identifier, $hash): User {
            $person = $this->saveIdentity(new Person, $identity);
            $employee = new User([
                'name' => $name,
                'username' => $this->availableUsername($identity['first_names'], $identity['last_names']),
                'email' => $identifier.'@empleados.invalid',
                'password' => $hash,
                'role' => 'Employee',
                'is_active' => true,
            ]);
            $employee->person()->associate($person);
            $employee->save();

            return $employee;
        });

        return [$employee, $password];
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
            $current->name = Str::limit(trim($identity['first_names'].' '.$identity['last_names']), 255, '');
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
    public function changeCredentials(User $employee, #[\SensitiveParameter] string $password): User
    {
        $hash = $this->hashPassword($password);

        return $this->saveWithUniqueUsername(function () use ($employee, $hash): User {
            $current = $this->lockEmployee($employee);
            $current->username ??= $this->availableUsername(
                $current->person->first_names ?? $current->name,
                $current->person->last_names ?? '',
            );
            $current->password = $hash;
            $current->failed_attempts = 0;
            $current->locked_until = null;
            $current->setRememberToken(Str::random(60));
            $current->save();

            return $current;
        });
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

            if ($sqlState !== '23503' && ! ($sqlState === '23000' && in_array($driverCode, [19, '19'], true))) {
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

    private function availableUsername(string $firstNames, string $lastNames): string
    {
        $firstName = Str::slug(Str::before(Str::squish($firstNames), ' ')) ?: 'empleado';
        $lastName = Str::slug(Str::before(Str::squish($lastNames), ' '));
        $base = $lastName === '' ? $firstName : $firstName.'.'.$lastName;
        $base = Str::limit($base, 240, '');

        $username = $base;
        for ($suffix = 2; User::query()->whereLike('username', $username)->exists(); $suffix++) {
            $username = $base.'.'.$suffix;
        }

        return $username;
    }

    /** @param Closure(): User $save */
    private function saveWithUniqueUsername(Closure $save): User
    {
        return retry(3, static fn (): User => DB::transaction($save, 3), when: static fn (Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException
            && Str::contains($exception->getPrevious()?->getMessage() ?? '', ['users.username', 'users_username_unique']));
    }

    private function hashPassword(#[\SensitiveParameter] string $password): string
    {
        if (config('hashing.driver') !== 'argon2id') {
            throw new LogicException('Las credenciales de empleados requieren Argon2id.');
        }

        return Hash::make($password);
    }
}
