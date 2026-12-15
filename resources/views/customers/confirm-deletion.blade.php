@extends('layouts.app')

@section('title', 'Eliminar cliente')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading title="Eliminar cliente" :description="$customer->person->first_names.' '.$customer->person->last_names" />

    <form method="post" class="card" action="{{ route('customers.destroy', $customer) }}">
        @csrf
        @method('DELETE')
        <div class="card-body">
            @error('customer')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            <p class="mb-0">{{ $dependencies === [] ? 'Eliminarás este cliente definitivamente. Esta acción no se puede deshacer.' : 'El cliente tiene '.implode(' y ', $dependencies).' asociados. Puedes desactivarlo desde el listado.' }}</p>
        </div>
        <div class="card-footer d-flex gap-2">
            @if ($dependencies === [])
                <button class="btn btn-danger" type="submit">Eliminar cliente</button>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('customers.index') }}">Volver a clientes</a>
        </div>
    </form>
@endsection
