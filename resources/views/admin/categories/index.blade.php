@extends('layouts.app')

@section('title', 'Categorías')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    @metisDemo
        <x-modules.registry-preview title="Categorías" description="Clasificación del catálogo."
            route="admin.categories.index" :columns="['Categoría', 'Estado', 'Productos asociados']"
            :filters="[['q', 'Buscar categoría', 'search', null], ['status', 'Estado', 'select', ['active' => 'Activa', 'inactive' => 'Inactiva']]]"
            empty="No hay categorías.">
            <x-slot:actions>
                <a class="btn btn-outline-secondary" href="{{ route('admin.products.index', ['metis_demo' => 1]) }}">Administrar productos</a>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#category-preview">Nueva categoría</button>
            </x-slot:actions>
            <x-modules.preview-modal id="category-preview" title="Nueva categoría" :fields="[['Nombre']]" />
        </x-modules.registry-preview>
    @else
        <x-modules.page-heading title="Categorías" description="Clasificación del catálogo.">
            <x-slot:actions>
                <a class="btn btn-outline-secondary" href="{{ route('admin.products.index') }}">Administrar productos</a>
                <a class="btn btn-primary" href="{{ route('admin.categories.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nueva categoría</a>
            </x-slot:actions>
        </x-modules.page-heading>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <x-modules.records title="Registro de categorías" :columns="['Categoría', 'Descripción', 'Estado', 'Productos asociados', 'Acciones']"
            :paginator="$categories" empty="No se encontraron categorías.">
            <x-slot:filters>
                <x-modules.filters route="admin.categories.index">
                    <x-modules.filter-field name="q" label="Buscar categoría" />
                    <x-modules.filter-field name="status" label="Estado" :options="['active' => 'Activa', 'inactive' => 'Inactiva']" />
                </x-modules.filters>
            </x-slot:filters>
            @foreach ($categories as $category)
                <tr>
                    <th scope="row">
                        <div class="d-flex align-items-center gap-2">
                            @if ($imageUrl = $category->imageUrl())
                                <img class="rounded border object-fit-cover" src="{{ $imageUrl }}" alt="" width="40" height="40" loading="lazy">
                            @endif
                            {{ $category->name }}
                        </div>
                    </th>
                    <td>{{ $category->description ?? '—' }}</td>
                    <td><span @class(['badge', 'text-bg-success' => $category->is_active, 'text-bg-secondary' => ! $category->is_active])>{{ $category->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                    <td>{{ $category->products_count }}</td>
                    <x-modules.row-actions>
                        <x-modules.row-action :href="route('admin.categories.edit', $category)" icon="pencil" tone="edit">Editar<span class="visually-hidden"> {{ $category->name }}</span></x-modules.row-action>
                        <x-modules.row-action :href="route('admin.categories.status.confirm', $category)" icon="power" :tone="$category->is_active ? 'secondary' : 'success'">{{ $category->is_active ? 'Desactivar' : 'Reactivar' }}<span class="visually-hidden"> {{ $category->name }}</span></x-modules.row-action>
                        @if ($category->products_count === 0)
                            <x-modules.row-action :href="route('admin.categories.delete.confirm', $category)" icon="trash" tone="danger">Eliminar<span class="visually-hidden"> {{ $category->name }}</span></x-modules.row-action>
                        @endif
                    </x-modules.row-actions>
                </tr>
            @endforeach
        </x-modules.records>
    @endmetisDemo
@endsection
