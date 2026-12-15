<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('api:token {username} {name} {--write : Autorizar también el registro de ventas} {--revoke : Revocar los tokens con este nombre}')]
#[Description('Emite o revoca un token personal de la API v1')]
class ManageApiToken extends Command
{
    public function handle(): int
    {
        $username = $this->argument('username');
        $name = $this->argument('name');
        if (! is_string($username) || ! is_string($name)) {
            return self::INVALID;
        }

        $name = trim($name);
        $user = User::query()->where('username', $username)->first();
        if ($user === null || $name === '' || mb_strlen($name) > 100) {
            $this->error('Indica un usuario existente y un nombre de token de hasta 100 caracteres.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $revoked = $user->tokens()->where('name', $name)->toBase()->delete();
            $this->info("Tokens revocados: {$revoked}");

            return self::SUCCESS;
        }

        if (! $user->is_active || ! in_array($user->role, ['Administrator', 'Employee'], true)) {
            $this->error('Solo los empleados y administradores activos pueden obtener tokens.');

            return self::FAILURE;
        }

        $abilities = $this->option('write') ? ['products:read', 'sales:write'] : ['products:read'];
        $token = $user->createToken($name, $abilities, now()->addDays(30));
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
