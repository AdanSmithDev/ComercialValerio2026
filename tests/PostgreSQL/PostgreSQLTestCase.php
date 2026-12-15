<?php

namespace Tests\PostgreSQL;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

abstract class PostgreSQLTestCase extends TestCase
{
    private static bool $schemaPrepared = false;

    public function createApplication(): Application
    {
        $host = getenv('PG_TEST_HOST');
        $port = getenv('PG_TEST_PORT');
        $username = getenv('PG_TEST_USERNAME');
        $password = getenv('PG_TEST_PASSWORD');

        if (! in_array($host, ['127.0.0.1', '::1'], true) || $port === false || ! ctype_digit($port)
            || $username === false || $username === '' || $password === false || $password === '') {
            throw new RuntimeException('La suite requiere PG_TEST_HOST local, PG_TEST_PORT, PG_TEST_USERNAME y PG_TEST_PASSWORD.');
        }

        $app = parent::createApplication();
        $app['config']->set('database.default', 'pgsql');
        $app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => $host,
            'port' => $port,
            'database' => 'cv_pgsql_test',
            'username' => $username,
            'password' => $password,
            'charset' => 'utf8',
            'prefix' => '',
            'search_path' => 'public',
            'timezone' => 'UTC',
            'sslmode' => 'disable',
        ]);

        if (! self::$schemaPrepared) {
            if (DB::scalar('SELECT current_database()') !== 'cv_pgsql_test') {
                throw new RuntimeException('La suite de integración solo puede preparar cv_pgsql_test.');
            }

            DB::unprepared('DROP SCHEMA IF EXISTS public CASCADE; CREATE SCHEMA public;');
            $artisan = $app->make(Kernel::class);
            if ($artisan->call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException($artisan->output());
            }
            self::$schemaPrepared = true;
        }

        return $app;
    }
}
