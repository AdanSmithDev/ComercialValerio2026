@extends('layouts.app')

@section('title', $product->name)
@section('page', 'products')

@section('content')
    <x-modules.page-heading :title="$product->name" :description="$product->type->label()">
        <x-slot:actions>
            @can('access-administration')
                <a class="btn btn-primary" href="{{ route('admin.products.edit', $product) }}">Editar producto</a>
                <a class="btn btn-outline-secondary" href="{{ route('admin.products.status.confirm', $product) }}">
                    {{ $product->status->value === 'InactiveManual' ? 'Reactivar producto' : 'Desactivar producto' }}
                </a>
                <a class="btn btn-outline-danger" href="{{ route('admin.products.delete.confirm', $product) }}">Eliminar producto</a>
            @endcan
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="card mb-3">
        <dl class="card-body row mb-0">
            <dt class="col-sm-4">Categoría</dt><dd class="col-sm-8">{{ $product->category->name }}</dd>
            <dt class="col-sm-4">Estado</dt><dd class="col-sm-8">{{ $product->status->label() }}</dd>
            <dt class="col-sm-4">Existencia total</dt><dd class="col-sm-8">{{ $product->stock() }} {{ $product->unit }}</dd>
            @if ($product->standard_price !== null)
                <dt class="col-sm-4">Precio estándar</dt><dd class="col-sm-8">S/ {{ $product->standard_price }}</dd>
            @endif
            @if ($product->wholesale_enabled)
                <dt class="col-sm-4">Precio mayorista</dt><dd class="col-sm-8">S/ {{ $product->wholesale_price }} desde {{ $product->wholesale_min_quantity }} unidades</dd>
            @endif
            @if ($product->description)
                <dt class="col-sm-4">Descripción</dt><dd class="col-sm-8">{{ $product->description }}</dd>
            @endif
        </dl>
    </div>
    @if ($product->type->value === 'Clothing')
        <x-modules.records title="Tallas" :columns="['Talla', 'Stock', 'Disponibilidad']">
            @foreach ($product->sizes as $size)
                <tr><th scope="row">{{ $size->size }}</th><td>{{ $size->stock }}</td><td>{{ $size->is_active ? 'Activa' : 'Inactiva' }}</td></tr>
            @endforeach
        </x-modules.records>
    @elseif ($product->type->value === 'Fractional')
        <x-modules.records title="Presentaciones" :columns="['Cantidad', 'Precio', 'Disponibilidad']">
            @foreach ($product->presentations as $presentation)
                <tr><th scope="row">{{ $presentation->base_quantity }} {{ $product->unit }}</th><td>S/ {{ $presentation->price }}</td><td>{{ $presentation->is_active ? 'Activa' : 'Inactiva' }}</td></tr>
            @endforeach
        </x-modules.records>
    @endif
    @can('access-administration')
        <a class="btn btn-outline-secondary mt-3" href="{{ route('admin.products.index') }}">Volver a administrar productos</a>
    @else
        <a class="btn btn-outline-secondary mt-3" href="{{ route('products.index') }}">Volver a productos</a>
    @endcan
@endsection
