@extends('layouts.app')

@section('title', 'Inventario')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    @metisDemo
    <x-modules.registry-preview title="Inventario" description="Stock por producto."
        route="inventory.index" :columns="['Producto', 'Variante', 'Stock', 'Reservado', 'Disponible', 'Umbral']"
        :filters="[['q', 'Buscar producto', 'search', null], ['stock', 'Disponibilidad', 'select', ['available' => 'Con stock', 'low' => 'Stock bajo', 'out' => 'Sin stock']]]"
        :statistics="[['Productos', 'package', 'primary'], ['Con stock', 'boxes', 'success'], ['Stock bajo', 'activity', 'warning'], ['Sin stock', 'boxes', 'info']]"
        :charts="[['Movimientos recientes', 'bar', 300], ['Disponibilidad', 'donut', 300]]"
        empty="Inventario pendiente de habilitación.">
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
        <x-modules.page-heading title="Inventario" description="Stock por producto.">
            @can('access-administration')
                <x-slot:actions>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.movements.index') }}">Ver movimientos</a>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.alerts.index') }}">Alertas de stock</a>
                </x-slot:actions>
            @endcan
        </x-modules.page-heading>
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        <x-modules.records title="Stock de productos" :columns="['Producto', 'Categoría', 'Stock', 'Umbral', 'Estado', 'Acciones']"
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
                                            <li>{{ $size->size }} · <x-ui.stock-quantity :value="$size->stock" :unit="$product->unit" />{{ $size->is_active ? '' : ' · Inactiva' }}</li>
                                    @endforeach
                                    @foreach ($product->presentations as $presentation)
                                            <li><x-ui.stock-quantity :value="$presentation->base_quantity" :unit="$product->unit" />{{ $presentation->is_active ? '' : ' · Inactiva' }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </th>
                    <td>{{ $product->category->name }}</td>
                    <td class="text-nowrap"><x-ui.stock-quantity :value="$product->stock()" :unit="$product->unit" /></td>
                    <td><x-ui.stock-quantity :value="$product->stock_threshold" /></td>
                    <td>{{ $product->status->label() }}</td>
                    <x-modules.row-actions>
                        <x-modules.row-action :href="route('inventory.entries.create', $product)" icon="plus-lg" tone="success">Ingresar stock<span class="visually-hidden"> de {{ $product->name }}</span></x-modules.row-action>
                        @can('access-administration')
                            <x-modules.row-action :href="route('admin.inventory.adjustments.create', $product)" icon="pencil" tone="edit">Ajustar stock<span class="visually-hidden"> de {{ $product->name }}</span></x-modules.row-action>
                        @endcan
                    </x-modules.row-actions>
                </tr>
            @endforeach
        </x-modules.records>
    @endmetisDemo
@endsection
