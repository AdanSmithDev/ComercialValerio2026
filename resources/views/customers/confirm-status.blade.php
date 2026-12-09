@extends('layouts.app')

@section('title', $customer->is_active ? 'Desactivar cliente' : 'Reactivar cliente')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading :title="$customer->is_active ? 'Desactivar cliente' : 'Reactivar cliente'" description="Confirme el cambio de estado." />
    <div class="card">
        <div class="card-body">
            <p>Cliente: <strong>{{ $customer->person->first_names }} {{ $customer->person->last_names }}</strong> ({{ $customer->person->dni }}).</p>
            @if ($customer->is_active)
                <p>Dejará de aparecer en nuevas ventas y pedidos. Su información y su historial se conservarán.</p>
            @else
                <p>Volverá a estar disponible para nuevas ventas y pedidos.</p>
            @endif
        </div>
        <div class="card-footer d-flex gap-2">
            <form method="post" action="{{ route('customers.status', $customer) }}">
                @csrf
                @method('PATCH')
                <button class="btn {{ $customer->is_active ? 'btn-warning' : 'btn-primary' }}" type="submit">Confirmar {{ $customer->is_active ? 'desactivación' : 'reactivación' }}</button>
            </form>
            <a class="btn btn-outline-secondary" href="{{ route('customers.index') }}">Cancelar</a>
        </div>
    </div>
@endsection
