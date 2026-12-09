@extends('layouts.app')

@php
    $reactivating = $product->status->value === 'InactiveManual';
    $title = $deleting ? 'Eliminar producto' : ($reactivating ? 'Reactivar producto' : 'Desactivar producto');
@endphp

@section('title', $title)
@section('page', 'products')

@section('content')
    <x-modules.page-heading :title="$title" :description="$product->name" />
    <div class="card">
        <div class="card-body">
            @if ($errors->any())
                <p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>
            @endif
            @if ($dependencies !== [])
                <p>Tiene registros asociados. Puedes desactivarlo para conservar su historial.</p>
                <ul class="mb-0">@foreach ($dependencies as $dependency)<li>{{ ucfirst($dependency) }}</li>@endforeach</ul>
            @elseif ($deleting)
                <p class="mb-0">La eliminación del producto y sus variantes es definitiva.</p>
            @elseif ($reactivating)
                <p class="mb-0">Se habilitará su categoría y se comprobará el umbral de stock. Puedes habilitar cada variante desde Editar producto.</p>
            @else
                <p class="mb-0">El producto y sus variantes dejarán de estar disponibles. Se conservarán el stock y el historial.</p>
            @endif
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
            @if ($dependencies === [])
                <form method="post" action="{{ $deleting ? route('admin.products.destroy', $product) : route('admin.products.status', $product) }}">
                    @csrf
                    @method($deleting ? 'DELETE' : 'PATCH')
                    @unless ($deleting)
                        <input type="hidden" name="is_active" value="{{ $reactivating ? 1 : 0 }}">
                        <input type="hidden" name="lock_version" value="{{ $product->lock_version }}">
                    @endunless
                    <button class="btn {{ $deleting ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $title }}</button>
                </form>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('products.show', $product) }}">Volver al detalle</a>
        </div>
    </div>
@endsection
