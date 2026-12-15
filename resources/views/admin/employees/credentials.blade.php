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
            <dl class="mb-3">
                <dt>Usuario</dt>
                <dd class="mb-0 text-break">{{ $employee->username ?? 'Se asigna al guardar' }}</dd>
            </dl>
            <div class="row g-3">
                <x-employees.password-fields label="Nueva contraseña" />
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Guardar credenciales</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.employees.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
