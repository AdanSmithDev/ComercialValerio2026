@extends('layouts.app')

@php
    $title = $order ? 'Editar pedido #'.$order->id : ($special ? 'Pedido especial' : 'Pedido a domicilio');
    $action = $order ? route('orders.update', $order) : route($special ? 'orders.special.store' : 'orders.store');
    $previousLines = old('lines', $lines);
    $builder = [
        'products' => $products, 'lines' => is_array($previousLines) ? array_values($previousLines) : $lines, 'special' => $special,
        'charge' => $special ? 0 : $parameters->get('DELIVERY_FEE', 0),
        'discount' => $special ? 0 : $parameters->get('GAS_VOUCHER_DISCOUNT', 0),
        'voucher' => (bool) old('uses_gas_voucher', $voucher),
    ];
@endphp

@section('title', $title)
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading :title="$title" :description="$special ? 'Ovillos al por mayor.' : 'Entrega a domicilio.'">
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ $order ? route('orders.show', $order) : route('orders.index') }}">Volver</a>
        </x-slot:actions>
    </x-modules.page-heading>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($products === [] || (! $order && count($customers) === 0))
        <p class="alert alert-info">{{ $products === [] ? 'No hay productos habilitados para este tipo de pedido.' : 'Registra un cliente activo para crear el pedido.' }}</p>
    @else
        <noscript><p class="alert alert-warning">Activa JavaScript para seleccionar productos y variantes.</p></noscript>
        <form method="post" action="{{ $action }}" data-order-builder x-data="orderBuilder({{ Js::from($builder) }})" x-cloak>
            @csrf
            @if ($order)
                @method('PUT')
                <input type="hidden" name="lock_version" value="{{ old('lock_version', $order->lock_version) }}">
            @else
                <input type="hidden" name="submission_id" value="{{ old('submission_id', $submissionId) }}">
            @endif
            <div class="row g-3 align-items-start">
                <div class="col-xl-8">
                    <section class="card" aria-labelledby="order-products-title">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="h5 mb-0" id="order-products-title">Productos</h2>
                            <button type="button" class="btn btn-outline-primary btn-sm" @click="add()" :disabled="lines.length >= 100">Añadir producto</button>
                        </div>
                        <div class="card-body d-grid gap-3">
                            @if ($special)
                                <p class="text-body-secondary mb-0">El total de ovillos debe superar {{ $parameters->get('SPECIAL_ORDER_MIN_YARNS', 1) }}. El stock se descuenta al entregar.</p>
                            @endif
                            <template x-for="(line, index) in lines" :key="line.key">
                                <fieldset class="border rounded-3 p-3">
                                    <legend class="float-none w-auto px-1 fs-6 mb-2" x-text="'Producto ' + (index + 1)"></legend>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-5">
                                            <label class="form-label" :for="'order-product-' + line.key">Producto</label>
                                            <select class="form-select" :id="'order-product-' + line.key" :name="'lines[' + index + '][product_id]'" x-model="line.product" @change="selectProduct(line)" required>
                                                <option value="">Selecciona un producto</option>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product['id'] }}">{{ $product['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4" x-show="product(line) && product(line).type !== 'Fixed'">
                                            <label class="form-label" :for="'order-variant-' + line.key">Variante</label>
                                            <select class="form-select" :id="'order-variant-' + line.key" :name="'lines[' + index + '][variant_id]'" x-model="line.variant"
                                                    :disabled="!product(line) || product(line).type === 'Fixed'" :required="product(line) && product(line).type !== 'Fixed'">
                                                <option value="">Selecciona una variante</option>
                                                <template x-for="option in product(line)?.options ?? []" :key="option.id">
                                                    <option :value="option.id" x-text="option.label" :selected="line.variant === String(option.id)"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label" :for="'order-quantity-' + line.key">Cantidad</label>
                                            <input class="form-control" :id="'order-quantity-' + line.key" :name="'lines[' + index + '][quantity]'" type="number"
                                                   inputmode="numeric" min="1" max="2147483647" x-model.number="line.quantity" required>
                                        </div>
                                        <div class="col-auto">
                                            <button type="button" class="btn btn-outline-danger" :aria-label="'Quitar producto ' + (index + 1)" @click="remove(index)" :disabled="lines.length < 2"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                    <p class="small mb-0 mt-2 text-body-secondary" x-show="product(line)" x-text="'Precio unitario ' + format(price(line))"></p>
                                    @unless ($special)
                                        <p class="small mb-0 text-body-secondary" x-show="option(line)">
                                            {{ $order ? 'Stock fuera de la reserva' : 'Stock disponible' }}
                                            <strong x-text="stockLabel(line)"></strong>
                                        </p>
                                    @endunless
                                </fieldset>
                            </template>
                        </div>
                    </section>
                </div>
                <div class="col-xl-4">
                    <section class="card" aria-labelledby="order-details-title">
                        <div class="card-header"><h2 class="h5 mb-0" id="order-details-title">Datos del pedido</h2></div>
                        <div class="card-body d-grid gap-3">
                            @if ($order)
                                <p class="mb-0"><strong>Cliente</strong><br>{{ $order->customer_name }}</p>
                            @else
                                <div>
                                    <label class="form-label" for="order-customer">Cliente</label>
                                    <select class="form-select" id="order-customer" name="customer_id" required>
                                        <option value="">Selecciona un cliente</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}" @selected((int) old('customer_id') === $customer->id)>
                                                {{ $customer->person->first_names }} {{ $customer->person->last_names }} · {{ $special ? $customer->person->dni : $customer->address }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @unless ($special)
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="order-voucher" name="uses_gas_voucher" value="1" x-model="voucher">
                                    <label for="order-voucher" class="form-check-label">Aplicar vale de gas</label>
                                </div>
                            @endunless
                            <div>
                                <label for="order-notes" class="form-label">Observación (opcional)</label>
                                <textarea class="form-control" id="order-notes" name="notes" rows="2" maxlength="500">{{ old('notes', $order?->notes) }}</textarea>
                            </div>
                            <dl class="border-top pt-3 mb-0">
                                <div class="d-flex justify-content-between gap-2"><dt class="fw-normal">Subtotal</dt><dd x-text="format(subtotal)"></dd></div>
                                @unless ($special)
                                    <div class="d-flex justify-content-between gap-2"><dt class="fw-normal">Reparto</dt><dd>S/ {{ $builder['charge'] }}</dd></div>
                                    <div class="d-flex justify-content-between gap-2" x-show="voucher"><dt class="fw-normal">Vale de gas</dt><dd>− S/ {{ $builder['discount'] }}</dd></div>
                                @endunless
                                <div class="d-flex justify-content-between gap-2 fw-bold"><dt>Total estimado</dt><dd class="mb-0" x-text="format(total)"></dd></div>
                            </dl>
                        </div>
                        <div class="card-footer"><button class="btn btn-primary w-100" type="submit">{{ $order ? 'Guardar cambios' : 'Registrar pedido' }}</button></div>
                    </section>
                </div>
            </div>
        </form>
    @endif
@endsection
