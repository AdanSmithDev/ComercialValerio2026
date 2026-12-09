@extends('layouts.app')

@section('title', 'Nuevo producto')
@section('page', 'products')

@section('content')
    <x-modules.page-heading title="Nuevo producto" description="Elige la modalidad del producto." />
    <div class="row g-3">
        @foreach ($types as $type)
            <div class="col-12 col-md-4">
                <a class="btn btn-outline-primary d-block p-3" href="{{ route('admin.products.create', ['type' => $type->value]) }}">{{ $type->label() }}</a>
            </div>
        @endforeach
    </div>
    <a class="btn btn-outline-secondary mt-3" href="{{ route('admin.products.index') }}">Volver al catálogo</a>
@endsection
