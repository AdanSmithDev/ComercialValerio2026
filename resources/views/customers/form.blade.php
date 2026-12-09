@extends('layouts.app')

@section('title', $customer ? 'Editar cliente' : 'Nuevo cliente')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading :title="$customer ? 'Editar cliente' : 'Nuevo cliente'" description="Complete los datos de identificación y contacto." />

    <form method="post" action="{{ $customer ? route('customers.update', $customer) : route('customers.store') }}" class="card">
        @csrf
        @if ($customer)
            @method('PUT')
        @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Revise los campos marcados antes de guardar.</div>
            @endif
            @php $firstErrorField = $errors->keys()[0] ?? null; @endphp
            <div class="row g-3">
                @foreach (['first_names' => 'Nombres', 'last_names' => 'Apellidos', 'dni' => 'DNI', 'phone' => 'Teléfono', 'address' => 'Dirección'] as $field => $label)
                    @php
                        $default = $field === 'address' ? $customer?->address : $customer?->person?->{$field};
                    @endphp
                    <div class="col-12 {{ $field === 'address' ? '' : 'col-md-6' }}">
                        <label for="{{ $field }}" class="form-label">{{ $label }}{{ $field === 'phone' ? ' (opcional)' : '' }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}"
                            class="form-control @error($field) is-invalid @enderror"
                            value="{{ old($field, $default) }}"
                            autocomplete="{{ ['first_names' => 'given-name', 'last_names' => 'family-name', 'dni' => 'off', 'phone' => 'tel', 'address' => 'street-address'][$field] }}"
                            @if ($field !== 'phone') required @endif
                            @if ($field === 'dni') inputmode="numeric" maxlength="8" pattern="[0-9]{8}" @endif
                            @if ($field === 'phone') inputmode="tel" @endif
                            @if ($firstErrorField === $field) autofocus @endif
                            aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                            @if ($field === 'dni') aria-describedby="{{ $errors->has($field) ? 'dni-hint dni-error' : 'dni-hint' }}"
                            @elseif ($errors->has($field)) aria-describedby="{{ $field }}-error" @endif>
                        @if ($field === 'dni')
                            <div class="form-text" id="dni-hint">Ingrese exactamente 8 dígitos.</div>
                        @endif
                        @error($field)
                            <div class="invalid-feedback" id="{{ $field }}-error">{{ $message }}</div>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Guardar cliente</button>
            <a class="btn btn-outline-secondary" href="{{ route('customers.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
