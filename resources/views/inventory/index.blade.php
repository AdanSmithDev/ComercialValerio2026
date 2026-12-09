@extends('layouts.app')

@section('title', 'Inventario')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    @metisDemo
    <x-modules.registry-preview title="Inventario" description="Disponibilidad por producto, talla o presentación."
        route="inventory.index" :columns="['Producto', 'Variante', 'Existencia', 'Reservado', 'Disponible', 'Umbral']"
        :filters="[['q', 'Buscar producto', 'search', null], ['stock', 'Disponibilidad', 'select', ['available' => 'Con existencia', 'low' => 'Bajo umbral', 'out' => 'Sin existencia']]]"
        :statistics="[['Productos', 'package', 'primary'], ['Con existencia', 'boxes', 'success'], ['Bajo umbral', 'activity', 'warning'], ['Sin existencia', 'boxes', 'info']]"
        :charts="[['Movimientos recientes', 'bar', 300], ['Disponibilidad', 'donut', 300]]"
        empty="Las existencias se mostrarán cuando se habilite el inventario.">
        <x-slot:actions>
            @can('access-administration')
                <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.movements.index', ['metis_demo' => 1]) }}">Ver movimientos</a>
            @endcan
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#stock-preview">Ingreso de stock</button>
        </x-slot:actions>
        <x-modules.preview-modal id="stock-preview" title="Ingreso de stock"
            :fields="[['Producto', 'select', ['Selecciona un producto'], 'products.index'], ['Talla o presentación', 'select', ['Según modalidad'], 'variants'], ['Cantidad', 'number'], ['Observación']]" />
    </x-modules.registry-preview>
    @else
        <x-modules.page-heading title="Inventario" description="Consulta las existencias y registra ingresos por producto.">
            @can('access-administration')
                <x-slot:actions>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.movements.index') }}">Ver movimientos</a>
                    <a class="btn btn-outline-warning" href="{{ route('admin.inventory.alerts.index') }}">Alertas de stock</a>
                </x-slot:actions>
            @endcan
        </x-modules.page-heading>
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        <x-modules.records title="Existencias" :columns="['Producto', 'Categoría', 'Existencia', 'Umbral', 'Estado', 'Acciones']"
            :paginator="$products" empty="No se encontraron productos.">
            <x-slot:filters>
                <x-modules.filters route="inventory.index">
                    <x-modules.filter-field name="q" label="Buscar producto" />
                </x-modules.filters>
            </x-slot:filters>
            @foreach ($products as $product)
                <tr>
                    <th scope="row">
                        {{ $product->name }}
                        @if ($product->sizes->isNotEmpty() || $product->presentations->isNotEmpty())
                            <details class="mt-1 fw-normal small text-body-secondary">
                                <summary>{{ $product->sizes->isNotEmpty() ? 'Ver tallas' : 'Ver presentaciones' }}</summary>
                                <ul class="mb-0">
                                    @foreach ($product->sizes as $size)
                                        <li>{{ $size->size }} · {{ $size->stock }}{{ $size->is_active ? '' : ' · Inactiva' }}</li>
                                    @endforeach
                                    @foreach ($product->presentations as $presentation)
                                        <li>{{ $presentation->base_quantity }} {{ $product->unit }}{{ $presentation->is_active ? '' : ' · Inactiva' }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </th>
                    <td>{{ $product->category->name }}</td>
                    <td>{{ $product->stock() }} {{ $product->unit }}</td>
                    <td>{{ $product->stock_threshold }}</td>
                    <td>{{ $product->status->label() }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('inventory.entries.create', $product) }}">Ingresar stock<span class="visually-hidden"> de {{ $product->name }}</span></a>
                            @can('access-administration')
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.inventory.adjustments.create', $product) }}">Ajustar stock<span class="visually-hidden"> de {{ $product->name }}</span></a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-modules.records>
    @endmetisDemo
@endsection
