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
    <x-modules.registry-preview :title="$title" description="Catálogo de productos."
        :route="$manage ? 'admin.products.index' : 'products.index'"
        :columns="['Producto', 'Categoría', 'Modalidad', 'Precio', 'Stock', 'Estado']"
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
        <x-modules.page-heading :title="$title" :description="$manage ? 'Gestión del catálogo.' : 'Catálogo de productos.'">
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

        <x-modules.records title="Registro de productos"
            :columns="['Producto', 'Categoría', 'Modalidad', 'Stock', 'Estado', 'Acciones']"
            :paginator="$products" empty="No se encontraron productos con estos filtros.">
            <x-slot:filters>
                <x-modules.filters :route="$manage ? 'admin.products.index' : 'products.index'">
                    <x-modules.filter-field name="q" label="Buscar producto" placeholder="Buscar por nombre" class="records-wide-field" />
                    <x-modules.filter-field name="category" label="Categoría" :options="$categories" />
                    <x-modules.filter-field name="type" label="Modalidad" :options="$types" />
                    <x-modules.filter-field name="image" label="Imagen" :options="['assigned' => 'Con imagen', 'pending' => 'Pendiente']" />
                    @if ($manage)
                        <x-modules.filter-field name="status" label="Estado" :options="$statuses" />
                    @endif
                </x-modules.filters>
            </x-slot:filters>
            @foreach ($products as $product)
                <tr>
                    <th scope="row">
                        <div class="d-flex align-items-center gap-2">
                            @if ($image = $product->referenceImageUrl())
                                <img class="product-row-thumb" src="{{ $image }}" alt="" width="48" height="48" loading="lazy" decoding="async">
                            @else
                                <span class="product-row-thumb"><x-icon name="package" /></span>
                            @endif
                            {{ $product->name }}
                        </div>
                    </th>
                    <td><span class="records-category"><i class="bi bi-tag" aria-hidden="true"></i>{{ $product->category->name }}</span></td>
                    <td>{{ $product->type->label() }}</td>
                    <td class="text-nowrap"><x-ui.stock-quantity :value="$product->stock()" :unit="$product->unit" /></td>
                    <td><span @class(['badge', 'text-bg-success' => $product->status->value === 'Active', 'text-bg-secondary' => $product->status->value !== 'Active'])>{{ $product->status->label() }}</span></td>
                    <x-modules.row-actions>
                        <x-modules.row-action :href="route('products.show', $product)" icon="eye">Ver detalle<span class="visually-hidden"> de {{ $product->name }}</span></x-modules.row-action>
                        @if ($manage)
                            @php($reactivating = $product->status === \App\Domain\Catalog\ProductStatus::InactiveManual)
                            <x-modules.row-action :href="route('admin.products.edit', $product)" icon="pencil" tone="edit">Editar<span class="visually-hidden"> {{ $product->name }}</span></x-modules.row-action>
                            <x-modules.row-action :href="route('admin.products.status.confirm', $product)" icon="power" :tone="$reactivating ? 'success' : 'secondary'">{{ $reactivating ? 'Reactivar' : 'Desactivar' }}<span class="visually-hidden"> {{ $product->name }}</span></x-modules.row-action>
                            <x-modules.row-action :href="route('admin.products.delete.confirm', $product)" icon="trash" tone="danger">Eliminar<span class="visually-hidden"> {{ $product->name }}</span></x-modules.row-action>
                        @endif
                    </x-modules.row-actions>
                </tr>
            @endforeach
        </x-modules.records>
    @endmetisDemo
@endsection
