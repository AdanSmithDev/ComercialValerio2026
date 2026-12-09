<?php

use Database\Migrations\RowChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/support/RowChecks.php';

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ($this->checks() as [$table, $name, $condition]) {
                RowChecks::add($table, $name, $condition);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach ($this->checks() as [$table, $name]) {
                RowChecks::drop($table, $name);
            }
        });
    }

    /** @return list<array{string, string, string}> */
    private function checks(): array
    {
        $driver = DB::getDriverName();
        $dni = $this->digits($driver, 'dni', 8, 8);
        $phone = $this->digits($driver, 'phone', 6, 15);

        return [
            ['people', 'people_dni_digits', $dni],
            ['people', 'people_phone_digits', "phone IS NULL OR ($phone)"],
            ['users', 'users_role_valid', $this->allowedValues($driver, 'role', "'Administrator', 'Employee'")],
            ['users', 'users_failed_attempts_valid', $driver === 'sqlite'
                ? "typeof(failed_attempts) = 'integer' AND failed_attempts >= 0" : 'failed_attempts >= 0'],
            ['access_logs', 'access_logs_result_valid', $this->allowedValues($driver, 'result', "'success', 'failure'")],
        ];
    }

    private function digits(string $driver, string $column, int $minimum, int $maximum): string
    {
        return match ($driver) {
            'pgsql' => "LENGTH($column) BETWEEN $minimum AND $maximum AND $column COLLATE \"C\" !~ '[^0-9]'",
            'sqlsrv' => "LEN($column) BETWEEN $minimum AND $maximum AND DATALENGTH($column) = 2 * LEN($column)
                AND $column COLLATE Latin1_General_100_BIN2 NOT LIKE N'%[^0-9]%'",
            'sqlite' => "typeof($column) = 'text' AND LENGTH($column) BETWEEN $minimum AND $maximum
                AND INSTR($column, CHAR(0)) = 0 AND $column NOT GLOB '*[^0-9]*'",
            default => "CHAR_LENGTH($column) BETWEEN $minimum AND $maximum AND $column NOT REGEXP '[^0-9]'",
        };
    }

    private function allowedValues(string $driver, string $column, string $values): string
    {
        return match ($driver) {
            'pgsql' => "$column COLLATE \"C\" IN ($values)",
            'sqlsrv' => "$column COLLATE Latin1_General_100_BIN2 IN ($values) AND DATALENGTH($column) = DATALENGTH(RTRIM($column))",
            'sqlite' => "$column COLLATE BINARY IN ($values)",
            default => "BINARY $column IN ($values)",
        };
    }
};
