@extends('layouts.app')

@section('title', ($manage ?? false) ? 'Administrar productos' : 'Productos')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    @php
        $manage = $manage ?? false;
        $title = $manage ? 'Administrar productos' : 'Productos';
    @endphp
    @metisDemo
    <x-modules.registry-preview :title="$title" description="Catálogo, variantes y disponibilidad."
        :route="$manage ? 'admin.products.index' : 'products.index'"
        :columns="['Producto', 'Categoría', 'Modalidad', 'Precio', 'Existencia', 'Estado']"
        :filters="[['q', 'Buscar producto', 'search', null], ['type', 'Modalidad', 'select', ['fixed' => 'Unidad fija', 'clothing' => 'Vestimenta', 'fractional' => 'Fraccionable']], ['status', 'Estado', 'select', ['active' => 'Activo', 'inactive' => 'Inactivo']]]"
        :statistics="[['Productos', 'package', 'primary'], ['Unidad fija', 'boxes', 'success'], ['Vestimenta', 'package', 'warning'], ['Fraccionables', 'boxes', 'info']]"
        :charts="[['Movimiento del catálogo', 'area', 300], ['Productos por modalidad', 'donut', 200]]"
        empty="El catálogo se mostrará aquí cuando el módulo esté habilitado.">
        @can('access-administration')
            <x-slot:actions>
                @if ($manage)
                    <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index', ['metis_demo' => 1]) }}">Categorías</a>
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#product-preview">
                        <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo producto
                    </button>
                @else
                    <a class="btn btn-outline-primary" href="{{ route('admin.products.index', ['metis_demo' => 1]) }}">Administrar productos</a>
                @endif
            </x-slot:actions>
        @endcan
        @if ($manage)
            <x-modules.preview-modal id="product-preview" title="Nuevo producto"
                :fields="[['Nombre'], ['Categoría', 'select', ['Selecciona una categoría'], 'admin.categories.index'], ['Modalidad', 'select', ['Unidad fija', 'Vestimenta', 'Fraccionable']], ['Precio base', 'number'], ['Stock inicial', 'number'], ['Umbral', 'number']]" />
        @endif
    </x-modules.registry-preview>
    @else
        <x-modules.page-heading :title="$title" description="Consulta el catálogo, sus variantes y existencias.">
            <x-slot:actions>
                @if ($manage)
                    <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Categorías</a>
                    <a class="btn btn-primary" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo producto</a>
                @else
                    @can('access-administration')
                        <a class="btn btn-outline-primary" href="{{ route('admin.products.index') }}">Administrar productos</a>
                    @endcan
                @endif
            </x-slot:actions>
        </x-modules.page-heading>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <div data-live-catalog>
            <x-modules.records title="Registro de productos"
                :columns="['Producto', 'Categoría', 'Modalidad', 'Existencia', 'Estado', 'Acciones']"
                :paginator="$products" empty="No se encontraron productos con estos filtros.">
                <x-slot:filters>
                    <x-modules.filters :route="$manage ? 'admin.products.index' : 'products.index'">
                        <x-modules.filter-field name="q" label="Buscar producto" />
                        <x-modules.filter-field name="category" label="Categoría" :options="$categories" />
                        <x-modules.filter-field name="type" label="Modalidad" :options="$types" />
                        @if ($manage)
                            <x-modules.filter-field name="status" label="Estado" :options="$statuses" />
                        @endif
                    </x-modules.filters>
                </x-slot:filters>
                @foreach ($products as $product)
                    <tr>
                        <th scope="row">{{ $product->name }}</th>
                        <td>{{ $product->category->name }}</td>
                        <td>{{ $product->type->label() }}</td>
                        <td>{{ $product->stock() }} {{ $product->unit }}</td>
                        <td><span @class(['badge', 'text-bg-success' => $product->status->value === 'Active', 'text-bg-secondary' => $product->status->value !== 'Active'])>{{ $product->status->label() }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('products.show', $product) }}">Ver detalle<span class="visually-hidden"> de {{ $product->name }}</span></a></td>
                    </tr>
                @endforeach
            </x-modules.records>
        </div>
    @endmetisDemo
@endsection
