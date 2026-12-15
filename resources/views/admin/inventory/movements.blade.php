@extends('layouts.app')

@section('title', 'Movimientos de inventario')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    @metisDemo
    <x-modules.registry-preview title="Movimientos de inventario" description="Historial de entradas, salidas y ajustes."
        route="admin.inventory.movements.index" :columns="['Fecha', 'Producto', 'Variante', 'Tipo', 'Cantidad base', 'Responsable']"
        :filters="[['q', 'Buscar producto', 'search', null], ['date', 'Fecha', 'date', null], ['type', 'Tipo', 'select', ['entry' => 'Entrada', 'exit' => 'Salida', 'adjustment' => 'Ajuste']]]"
        empty="El historial de inventario está en preparación.">
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ route('inventory.index', ['metis_demo' => 1]) }}">Volver al inventario</a>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#adjustment-preview">Ajustar stock</button>
        </x-slot:actions>
        <x-modules.preview-modal id="adjustment-preview" title="Ajuste de stock"
            :fields="[['Producto', 'select', ['Selecciona un producto'], 'products.index'], ['Variante', 'select', ['Según modalidad'], 'variants'], ['Cantidad base', 'number'], ['Motivo']]" />
    </x-modules.registry-preview>
    @else
        <x-modules.page-heading title="Movimientos de inventario" description="Entradas, salidas y ajustes.">
            <x-slot:actions>
                <a class="btn btn-outline-primary" href="{{ route('inventory.index') }}">Ver stock y ajustes</a>
            </x-slot:actions>
        </x-modules.page-heading>
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        <x-modules.records title="Historial" :columns="['Fecha y hora', 'Producto', 'Variante', 'Tipo', 'Cantidad base', 'Responsable', 'Motivo']"
            :paginator="$movements" empty="No se encontraron movimientos.">
            <x-slot:filters>
                <x-modules.filters route="admin.inventory.movements.index">
                    <x-modules.filter-field name="type" label="Tipo" :options="$types" />
                    <x-modules.filter-field name="category" label="Categoría" :options="$categories" />
                    <x-modules.filter-field name="product" label="Producto" :options="$products" />
                    <x-modules.filter-field name="employee" label="Responsable" :options="$employees" />
                    <x-modules.filter-field name="from" label="Desde" type="date" class="col-lg-5" />
                    <x-modules.filter-field name="to" label="Hasta" type="date" class="col-lg-5" />
                </x-modules.filters>
            </x-slot:filters>
            @foreach ($movements as $movement)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($movement->created_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <th scope="row">{{ $movement->product_name }}</th>
                <td>
                    @if ($movement->presentation_quantity !== null)
                        <x-ui.stock-quantity :value="$movement->presentation_quantity" :unit="$movement->unit" />
                    @else
                        {{ $movement->variant_label ?? '—' }}
                    @endif
                </td>
                    <td>{{ $types[$movement->type] }}</td>
                <td class="text-nowrap"><x-ui.stock-quantity :value="$movement->base_quantity" :unit="$movement->unit" /></td>
                    <td>{{ $movement->employee_name }}</td>
                    <td>{{ $movement->reason ?? '—' }}</td>
                </tr>
            @endforeach
        </x-modules.records>
    @endmetisDemo
@endsection
