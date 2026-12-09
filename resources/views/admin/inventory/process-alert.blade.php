@extends('layouts.app')

@section('title', 'Procesar alerta')
@section('page', 'products')

@section('content')
    <x-modules.page-heading title="Procesar alerta" :description="$product->name" />
    <div class="card">
        <div class="card-body">
            @error('alert')
                <div class="alert alert-warning" role="alert">{{ $message }}</div>
            @enderror
            <p>Existencia total <strong>{{ $product->stock() }} {{ $product->unit }}</strong></p>
            <p class="mb-0">Al confirmar, el producto quedará habilitado por debajo del umbral hasta agotar sus existencias.</p>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
            <form method="post" action="{{ route('admin.inventory.alerts.update', $product) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $product->lock_version }}">
                <button class="btn btn-warning" type="submit">Confirmar procesamiento</button>
            </form>
            <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.alerts.index') }}">Volver a alertas</a>
        </div>
    </div>
@endsection
