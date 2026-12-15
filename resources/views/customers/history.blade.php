@extends('layouts.app')

@section('title', 'Historial del cliente')
@section('page', 'users')

@section('content')
    <x-modules.page-heading title="Historial del cliente" :description="$customer->person->first_names.' '.$customer->person->last_names">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('customers.index') }}">Volver a clientes</a></x-slot:actions>
    </x-modules.page-heading>
    <x-modules.records title="Transacciones" :columns="['Transacción', 'Fecha', 'Importe', 'Estado', 'Acciones']" :paginator="$history" empty="Este cliente todavía no tiene transacciones.">
        @foreach ($history as $entry)
            <tr>
                <th scope="row">{{ $entry->type === 'Sale' ? 'Venta' : 'Pedido' }} #{{ $entry->id }}</th>
                <td>{{ \Carbon\CarbonImmutable::parse($entry->occurred_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>S/ {{ $entry->net_amount }}</td>
                <td>{{ $entry->statusLabel() }}</td>
                <x-modules.row-actions>
                    <x-modules.row-action :href="route($entry->type === 'Sale' ? 'sales.show' : 'orders.show', $entry)" icon="eye">Ver detalle<span class="visually-hidden"> de {{ $entry->type === 'Sale' ? 'venta' : 'pedido' }} #{{ $entry->id }}</span></x-modules.row-action>
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
@endsection
