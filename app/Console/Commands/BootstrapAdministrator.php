<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:bootstrap-administrator')]
#[Description('Crea la primera cuenta administradora sin guardar una clave por defecto')]
class BootstrapAdministrator extends Command
{
    /**
     * BR-052: solo se permite crear la cuenta inicial en una base vacía.
     */
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->error('La base ya contiene usuarios. No se creó ninguna cuenta.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Ejecuta este comando en una terminal interactiva para ingresar la clave de forma privada.');

            return self::FAILURE;
        }

        if (config('hashing.driver') !== 'argon2id') {
            $this->error('Configura HASH_DRIVER=argon2id antes de crear la cuenta inicial.');

            return self::FAILURE;
        }

        $name = $this->ask('Nombre');
        $username = $this->ask('Usuario');
        $email = $this->ask('Correo');
        $password = $this->secret('Contraseña (no se muestra)');

        $validator = Validator::make(compact('name', 'username', 'email', 'password'), [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails() || ! is_string($password)) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'Administrator',
            'is_active' => true,
        ]);

        $this->info('Cuenta administradora creada.');

        return self::SUCCESS;
    }
}
