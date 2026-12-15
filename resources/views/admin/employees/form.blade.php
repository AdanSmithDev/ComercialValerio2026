@extends('layouts.app')

@section('title', $employee ? 'Editar empleado' : 'Nuevo empleado')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading :title="$employee ? 'Editar empleado' : 'Nuevo empleado'"
        :description="$employee ? 'Datos personales y de contacto.' : 'Datos personales y acceso.'" />

    <form method="post" action="{{ $employee ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="card">
        @csrf
        @if ($employee)
            @method('PUT')
        @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Revise los campos marcados antes de guardar.</div>
            @endif
            <div class="row g-3">
                @foreach (['first_names' => 'Nombres', 'last_names' => 'Apellidos (opcional)', 'dni' => 'DNI', 'phone' => 'Teléfono'] as $field => $label)
                    <div class="col-12 col-md-6">
                        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}"
                            class="form-control @error($field) is-invalid @enderror" @required($field !== 'last_names')
                            value="{{ old($field, $employee?->person?->{$field}) }}"
                            autocomplete="{{ ['first_names' => 'given-name', 'last_names' => 'family-name', 'dni' => 'off', 'phone' => 'tel'][$field] }}"
                            @if ($field === 'dni') inputmode="numeric" maxlength="8" pattern="[0-9]{8}" @endif
                            @if (($errors->keys()[0] ?? null) === $field) autofocus @endif
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @error($field)
                            <div class="invalid-feedback" id="{{ $field }}-error">{{ $message }}</div>
                        @enderror
                    </div>
                @endforeach
            </div>
            @unless ($employee)
                <fieldset class="border-top pt-3 mt-4">
                    <legend class="float-none w-auto h6 mb-1">Credenciales de acceso</legend>
                    <p class="text-body-secondary small mb-3">Usuario automático. Por ejemplo, <strong>ana.perez</strong> o <strong>ana</strong> sin apellido.</p>
                    <div class="row g-3">
                        <x-employees.password-fields />
                    </div>
                </fieldset>
            @endunless
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Guardar empleado</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.employees.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
