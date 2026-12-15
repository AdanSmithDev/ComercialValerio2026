@extends('layouts.app')

@section('title', 'Ventas')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading title="Ventas" description="Consulta las ventas registradas y sus comprobantes.">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('sales.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nueva venta</a>
        </x-slot:actions>
    </x-modules.page-heading>

    <x-modules.records title="Historial de ventas" :columns="['Venta', 'Fecha', 'Cliente', 'Total', 'Empleado', 'Estado', 'Acciones']"
        :paginator="$sales" empty="No se encontraron ventas con estos filtros.">
        <x-slot:filters>
            <x-modules.filters route="sales.index">
                <x-modules.filter-field name="from" label="Desde" type="date" />
                <x-modules.filter-field name="to" label="Hasta" type="date" />
                <x-modules.filter-field name="category" label="Categoría" />
                <x-modules.filter-field name="product" label="Producto" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($sales as $sale)
            <tr>
                <th scope="row">Venta #{{ $sale->id }}</th>
                <td>{{ \Carbon\CarbonImmutable::parse($sale->occurred_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>{{ $sale->customer_name }}</td>
                <td>S/ {{ $sale->net_amount }}</td>
                <td>{{ $sale->employee->name }}</td>
                <td><span @class(['badge', 'text-bg-success' => $sale->status === 'Completed', 'text-bg-danger' => $sale->status !== 'Completed'])>{{ $sale->status === 'Completed' ? 'Completada' : 'Cancelada' }}</span></td>
                <x-modules.row-actions>
                    <x-modules.row-action :href="route('sales.show', $sale)" icon="eye">Ver detalle<span class="visually-hidden"> de la venta #{{ $sale->id }}</span></x-modules.row-action>
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
@endsection
