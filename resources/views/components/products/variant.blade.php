@props(['name', 'index', 'row' => [], 'editing' => false])

@php
    $size = $name === 'sizes';
    $prefix = $name.'['.$index.']';
    $id = $name.'-'.$index;
@endphp

<div class="row g-2 align-items-end mb-2" data-variant-row>
    @if ($size)
        <div class="col-12 col-md">
            <x-products.field :name="$prefix.'[size]'" :id="$id.'-size'" label="Talla" :value="data_get($row, 'size')" required maxlength="32" />
        </div>
        @unless ($editing)
            <div class="col-12 col-md">
                <x-products.field :name="$prefix.'[stock]'" :id="$id.'-stock'" label="Stock de la talla" :value="data_get($row, 'stock', 0)"
                    type="number" required min="0" max="2147483647" step="1" />
            </div>
        @endunless
    @else
        <div class="col-12 col-md">
            <x-products.field :name="$prefix.'[base_quantity]'" :id="$id.'-quantity'" label="Cantidad en unidad base" :value="data_get($row, 'base_quantity')"
                type="number" required min="0.0001" max="99999999999.9999" step="0.0001" />
        </div>
        <div class="col-12 col-md">
            <x-products.field :name="$prefix.'[price]'" :id="$id.'-price'" label="Precio de la presentación" :value="data_get($row, 'price')"
                type="number" required min="0.01" max="9999999999.99" step="0.01" />
        </div>
    @endif
    <div class="col-8 col-md">
        <x-products.field :name="$prefix.'[is_active]'" :id="$id.'-status'" label="Disponibilidad"
            :options="[1 => 'Activa', 0 => 'Inactiva']" :value="data_get($row, 'is_active', 1) ? 1 : 0" required />
    </div>
    <div class="col-4 col-md-auto">
        <button type="button" class="btn btn-outline-danger" data-remove-variant hidden>Quitar</button>
    </div>
</div>
