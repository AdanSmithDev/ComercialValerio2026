@extends('layouts.app')

@section('title', 'Pedidos')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading title="Pedidos" description="Consulta el estado, los importes y las entregas de tus pedidos.">
        <x-slot:actions>
            <a class="btn btn-outline-primary" href="{{ route('orders.special.create') }}">Pedido especial</a>
            <a class="btn btn-primary" href="{{ route('orders.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Pedido a domicilio</a>
        </x-slot:actions>
    </x-modules.page-heading>

    <x-modules.records title="Seguimiento de pedidos"
        :columns="['Pedido', 'Cliente', 'Modalidad', 'Importe', 'Estado', 'Fecha', 'Empleado', 'Acciones']"
        :paginator="$orders" empty="No se encontraron pedidos con estos filtros.">
        <x-slot:filters>
            <x-modules.filters route="orders.index">
                <x-modules.filter-field name="q" label="Cliente" />
                <x-modules.filter-field name="type" label="Modalidad" :options="['Delivery' => 'A domicilio', 'Special' => 'Especial']" />
                <x-modules.filter-field name="status" label="Estado" :options="['InProgress' => 'En proceso', 'Delivered' => 'Entregado', 'Cancelled' => 'Cancelado']" />
                <x-modules.filter-field name="from" label="Desde" type="date" />
                <x-modules.filter-field name="to" label="Hasta" type="date" />
                <x-modules.filter-field name="category" label="Categoría" />
                <x-modules.filter-field name="product" label="Producto" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($orders as $order)
            <tr>
                <th scope="row">Pedido #{{ $order->id }}</th>
                <td>{{ $order->customer_name }}</td>
                <td>{{ $order->order_kind === 'Special' ? 'Especial' : 'A domicilio' }}</td>
                <td>S/ {{ $order->net_amount }}</td>
                <td><span @class(['badge', 'text-bg-success' => $order->status === 'Delivered', 'text-bg-warning' => $order->status === 'InProgress', 'text-bg-danger' => $order->status === 'Cancelled'])>{{ $order->statusLabel() }}</span></td>
                <td>{{ \Carbon\CarbonImmutable::parse($order->occurred_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>{{ $order->employee->name }}</td>
                <x-modules.row-actions>
                    <x-modules.row-action :href="route('orders.show', $order)" icon="eye">Ver detalle<span class="visually-hidden"> del pedido #{{ $order->id }}</span></x-modules.row-action>
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
@endsection
