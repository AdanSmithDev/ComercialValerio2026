@extends('layouts.app')

@section('title', 'Credenciales de empleado')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading title="Credenciales de empleado" :description="$employee->name" />

    <form method="post" action="{{ route('admin.employees.credentials', $employee) }}" class="card">
        @csrf
        @method('PATCH')
        <div class="card-body">
            <label for="username" class="form-label">Usuario</label>
            <input id="username" name="username" class="form-control @error('username') is-invalid @enderror"
                value="{{ old('username', $employee->username) }}" maxlength="255" autocomplete="off" required
                @error('username') aria-invalid="true" aria-describedby="username-error" autofocus @enderror>
            @error('username')
                <div class="invalid-feedback" id="username-error">{{ $message }}</div>
            @enderror
            <div class="form-check mt-3">
                <input class="form-check-input @error('reset_password') is-invalid @enderror" type="checkbox"
                    id="reset_password" name="reset_password" value="1" @checked(old('reset_password'))
                    @error('reset_password') aria-invalid="true" aria-describedby="reset-password-error" @enderror>
                <label class="form-check-label" for="reset_password">Generar una nueva clave provisional</label>
                @error('reset_password')
                    <div class="invalid-feedback" id="reset-password-error">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Guardar credenciales</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.employees.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
