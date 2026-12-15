@extends('layouts.app')

@section('title', $product ? 'Editar producto' : 'Nuevo producto')
@section('page', 'products')

@section('content')
    @php
        $fractional = $type->value === 'Fractional';
        $clothing = $type->value === 'Clothing';
        $edit = $product !== null;
        $currentImage = $product?->referenceImageUrl();
    @endphp
    <x-modules.page-heading :title="$edit ? 'Editar producto' : 'Nuevo producto'" :description="$type->label()" />

    @if ($categories->isEmpty())
        <p class="alert alert-warning">Crea o activa una categoría para registrar el producto.</p>
        <a class="btn btn-primary" href="{{ route('admin.categories.index') }}">Ver categorías</a>
    @else
        <form method="post" enctype="multipart/form-data" action="{{ $edit ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card" data-product-form>
            @csrf
            @if ($edit)
                @method('PUT')
                <input type="hidden" name="lock_version" value="{{ is_numeric(old('lock_version', $product->lock_version)) ? old('lock_version', $product->lock_version) : $product->lock_version }}">
            @else
                <input type="hidden" name="type" value="{{ $type->value }}">
            @endif

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <p class="mb-1">Revisa los datos antes de guardar.</p>
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <x-products.field name="name" label="Nombre" :value="$product?->name" required maxlength="120" />
                    </div>
                    <div class="col-12 col-md-6">
                        <x-products.field name="category_id" label="Categoría" :options="$categories" :value="$product?->category_id" required />
                    </div>
                    <div class="col-12">
                        <x-products.field name="description" label="Descripción" :value="$product?->description" type="textarea" rows="2" maxlength="1500" />
                    </div>
                    <div class="col-12">
                        <x-modules.image-upload :current-image="$currentImage" />
                    </div>
                    @if ($edit)
                        <div class="col-12 col-md-4">
                            <div class="form-label">Unidad base</div><p class="mb-0">{{ \App\Http\StockQuantity::unitLabels($product->unit)[0] }}</p>
                        </div>
                    @else
                        <div class="col-12 col-md-4">
                            <x-products.field name="unit" label="Unidad base" :value="$fractional ? null : 'unidad'" required maxlength="32" />
                        </div>
                    @endif
                    @unless ($fractional)
                        <div class="col-12 col-md-4">
                            <x-products.field name="standard_price" label="Precio estándar" :value="$product?->standard_price" type="number"
                                required min="0" max="9999999999.99" step="0.01" />
                        </div>
                    @endunless
                    <div class="col-12 col-md-4">
                        <x-products.field name="stock_threshold" label="Umbral de stock" :value="$product?->stock_threshold ?? 0" type="number"
                            required min="0" max="99999999999.9999" step="0.0001" />
                    </div>
                    @if (! $edit && ! $fractional && ! $clothing)
                        <div class="col-12 col-md-4">
                            <x-products.field name="stock_initial" label="Stock inicial" :value="0" type="number" required min="0" max="2147483647" step="1" />
                        </div>
                    @endif
                </div>

                @if ($clothing || $fractional)
                    @php
                        $variants = $clothing ? 'sizes' : 'presentations';
                        $variantName = $clothing ? 'Talla' : 'Presentación';
                        $existing = $clothing ? $product?->sizes : $product?->presentations;
                        $rows = old($variants, $existing?->toArray() ?: [[]]);
                        $rows = is_array($rows) && $rows !== [] ? array_values($rows) : [[]];
                    @endphp
                    <fieldset class="border rounded p-3 mt-4" data-variants>
                        <legend class="float-none w-auto px-2 h6">{{ $clothing ? 'Tallas' : 'Presentaciones' }}</legend>
                        @if ($edit && $clothing)
                            <p class="text-muted">Las tallas nuevas empiezan con stock cero.</p>
                        @endif
                        <div data-variant-rows>
                            @foreach ($rows as $index => $row)
                                <x-products.variant :name="$variants" :index="$index" :row="$row" :editing="$edit" />
                            @endforeach
                        </div>
                        <template data-variant-template>
                            <x-products.variant :name="$variants" index="__index__" :editing="$edit" />
                        </template>
                        <button type="button" class="btn btn-outline-primary mt-2" data-add-variant hidden>Agregar {{ strtolower($variantName) }}</button>
                    </fieldset>
                @endif

                <fieldset class="border rounded p-3 mt-4">
                    <legend class="float-none w-auto px-2 h6">Opciones comerciales</legend>
                    @unless ($fractional)
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" name="wholesale_enabled" id="wholesale_enabled"
                                @checked(old('wholesale_enabled', $product?->wholesale_enabled && ! $errors->any())) data-product-toggle="wholesale">
                            <label class="form-check-label" for="wholesale_enabled">Habilitar precio mayorista</label>
                        </div>
                        <div class="row g-3 mb-3" data-product-fields="wholesale">
                            <div class="col-12 col-md">
                                <x-products.field name="wholesale_min_quantity" label="Cantidad mínima mayorista" :value="$product?->wholesale_min_quantity"
                                    type="number" min="1" max="2147483647" step="1" />
                            </div>
                            <div class="col-12 col-md">
                                <x-products.field name="wholesale_price" label="Precio mayorista" :value="$product?->wholesale_price"
                                    type="number" min="0" max="9999999999.99" step="0.01" />
                            </div>
                        </div>
                    @endunless
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" name="for_order" id="for_order"
                            @checked(old('for_order', $product?->for_order && ! $errors->any())) data-product-toggle="order">
                        <label class="form-check-label" for="for_order">Habilitar para pedidos</label>
                    </div>
                    <div data-product-fields="order">
                        <x-products.field name="order_type" label="Tipo de pedido"
                            :options="$fractional ? ['Delivery' => 'Domicilio'] : ['Delivery' => 'Domicilio', 'Special' => 'Especial de ovillos']"
                            :value="$product?->order_type" />
                    </div>
                </fieldset>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">Guardar producto</button>
                <a class="btn btn-outline-secondary" href="{{ $edit ? route('products.show', $product) : route('admin.products.create') }}">Cancelar</a>
            </div>
        </form>
    @endif
@endsection
