@extends('layouts.app')

@php($title = $adjustment ? 'Ajustar stock' : 'Ingresar stock')
@php([$singularUnit, $pluralUnit] = \App\Http\StockQuantity::unitLabels($product->unit))

@section('title', $title)
@section('page', 'products')

@section('content')
    <x-modules.page-heading :title="$title" :description="$product->name" />
    <form method="post" action="{{ route($adjustment ? 'admin.inventory.adjustments.store' : 'inventory.entries.store', $product) }}" class="card"
        data-stock-form data-singular-unit="{{ $singularUnit }}" data-plural-unit="{{ $pluralUnit }}">
        @csrf
        <input type="hidden" name="lock_version" value="{{ is_numeric(old('lock_version', $product->lock_version)) ? old('lock_version', $product->lock_version) : $product->lock_version }}">
        <div class="card-body">
            <p>Stock total <strong><x-ui.stock-quantity :value="$product->stock()" :unit="$product->unit" /></strong></p>
            @error('lock_version')
                <div class="alert alert-warning" role="alert">
                    {{ $message }}
                    <a href="{{ route($adjustment ? 'admin.inventory.adjustments.create' : 'inventory.entries.create', $product) }}">Abrir el formulario actualizado</a>
                </div>
            @enderror
            <div class="row g-3">
                @if ($product->type->value !== 'Fixed')
                    <div class="col-12 col-md-7">
                        <label class="form-label" for="variant_id">{{ $product->type->value === 'Clothing' ? 'Talla' : 'Presentación' }}</label>
                        <select name="variant_id" id="variant_id" required class="form-select @error('variant_id') is-invalid @enderror"
                            @error('variant_id') aria-invalid="true" aria-describedby="variant-error" @enderror>
                            <option value="">Selecciona una opción</option>
                            @foreach ($product->sizes as $size)
                                <option value="{{ $size->id }}" @selected((string) $size->id === (is_scalar(old('variant_id')) ? (string) old('variant_id') : ''))>
                                    {{ $size->size }} · <x-ui.stock-quantity :value="$size->stock" :unit="$product->unit" /> en stock{{ $size->is_active ? '' : ' · Inactiva' }}
                                </option>
                            @endforeach
                            @foreach ($product->presentations as $format)
                                <option value="{{ $format->id }}" data-base-quantity="{{ $format->base_quantity }}"
                                    @selected((string) $format->id === (is_scalar(old('variant_id')) ? (string) old('variant_id') : ''))>
                                    <x-ui.stock-quantity :value="$format->base_quantity" :unit="$product->unit" />{{ $format->is_active ? '' : ' · Inactiva' }}
                                </option>
                            @endforeach
                        </select>
                        @error('variant_id')
                            <div class="invalid-feedback" id="variant-error">{{ $message }}</div>
                        @enderror
                    </div>
                @endif
                <div class="col-12 col-md-5">
                    <x-products.field name="quantity" :label="$product->type->value === 'Fractional' ? 'Número de presentaciones' : 'Cantidad'"
                        type="number" required min="1" max="2147483647" step="1" />
                    @if ($product->type->value === 'Fractional')
                        <output class="form-text d-block" for="variant_id quantity" data-stock-equivalent></output>
                    @endif
                </div>
                <div class="col-12">
                    <x-products.field name="reason" :label="$adjustment ? 'Motivo del ajuste' : 'Observación (opcional)'"
                        type="textarea" :required="$adjustment" rows="2" maxlength="500" />
                </div>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">{{ $adjustment ? 'Registrar ajuste' : 'Registrar ingreso' }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('inventory.index') }}">Volver al inventario</a>
        </div>
    </form>
@endsection
