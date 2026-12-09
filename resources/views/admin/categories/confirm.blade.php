@extends('layouts.app')

@php
    $action = $deleting ? 'Eliminar categoría' : ($category->is_active ? 'Desactivar categoría' : 'Reactivar categoría');
    $canSubmit = ! $deleting || $category->products_count === 0;
@endphp

@section('title', $action)
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    <x-modules.page-heading :title="$action" :description="$category->name" />

    <form method="post" class="card" action="{{ $deleting ? route('admin.categories.destroy', $category) : route('admin.categories.status', $category) }}">
        @csrf
        @method($deleting ? 'DELETE' : 'PATCH')
        <div class="card-body">
            @error('category')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            @if ($deleting)
                <p class="mb-0">{{ $canSubmit ? 'Eliminarás esta categoría definitivamente. Esta acción no se puede deshacer.' : 'La categoría todavía tiene productos asociados.' }}</p>
            @else
                <input type="hidden" name="is_active" value="{{ $category->is_active ? '0' : '1' }}">
                @if ($category->is_active)
                    <p class="mb-0">Los productos activos de esta categoría dejarán de estar disponibles.</p>
                @else
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="reactivate_products" value="1" id="reactivate-products" aria-describedby="reactivation-help">
                        <label class="form-check-label" for="reactivate-products">Reactivar productos suspendidos por la categoría</label>
                        <div class="form-text" id="reactivation-help">Solo se habilitarán los que cumplan el umbral de stock. Se respetarán las bajas manuales.</div>
                    </div>
                @endif
            @endif
        </div>
        <div class="card-footer d-flex gap-2">
            @if ($canSubmit)
                <button class="btn {{ $deleting ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $action }}</button>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
