@extends('layouts.app')

@section('title', $category ? 'Editar categoría' : 'Nueva categoría')
@section('page', 'products')
@section('body-class', 'product-management')

@section('content')
    <x-modules.page-heading :title="$category ? 'Editar categoría' : 'Nueva categoría'" description="Asigna un nombre único para identificarla en el catálogo." />

    <form class="card" method="post" enctype="multipart/form-data" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category)
            @method('PUT')
        @endif
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="name">Nombre</label>
                <input class="form-control @error('name') is-invalid @enderror" type="text" name="name" id="name"
                    value="{{ old('name', $category?->name) }}" maxlength="120" required
                    @error('name') aria-invalid="true" aria-describedby="name-error" autofocus @enderror>
                @error('name')
                    <div class="invalid-feedback" id="name-error">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label class="form-label" for="description">Descripción (opcional)</label>
                <textarea class="form-control @error('description') is-invalid @enderror" name="description" id="description" rows="3" maxlength="2000"
                    @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $category?->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback" id="description-error">{{ $message }}</div>
                @enderror
            </div>
            <div class="mt-3">
                <p class="form-label mb-2">Imagen (opcional)</p>
                <x-modules.image-upload :current-image="$category?->imageUrl()" />
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Guardar categoría</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
