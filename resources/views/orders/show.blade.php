@extends('layouts.app')

@section('title', 'Pedido #'.$order->id)
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading :title="'Pedido #'.$order->id" :description="($details->type === 'Special' ? 'Especial' : 'A domicilio').' · '.$order->statusLabel()">
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}">Volver a pedidos</a>
            @if ($order->status === 'InProgress')
                <a class="btn btn-primary" href="{{ route('orders.edit', $order) }}">Editar pedido</a>
            @endif
            @if ($order->status === 'Delivered')
                <a class="btn btn-outline-primary" href="{{ route('transactions.receipt', $order) }}">Comprobante PDF</a>
                @if ($order->canSendReceiptViaWhatsApp())
                    <a class="btn btn-outline-primary" href="{{ route('transactions.whatsapp.create', $order) }}">Enviar por WhatsApp</a>
                @endif
            @endif
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <dl class="card card-body">
        <dt>Cliente</dt><dd>{{ $order->customer_name }} · {{ $order->customer_document }}</dd>
        @if ($details->delivery_address)
            <dt>Dirección</dt><dd>{{ $details->delivery_address }}</dd>
        @endif
        <dt>Empleado</dt><dd>{{ $order->employee->name }}</dd>
        <dt>Registro</dt><dd>{{ \Carbon\CarbonImmutable::parse($order->occurred_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
        @if ($order->finalized_at)
            <dt>Entrega</dt><dd>{{ \Carbon\CarbonImmutable::parse($order->finalized_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
        @endif
        @if ($order->notes)
            <dt>Observación</dt><dd>{{ $order->notes }}</dd>
        @endif
        @if ($order->cancellation_reason)
            <dt>Motivo de cancelación</dt><dd>{{ $order->cancellation_reason }}</dd>
        @endif
        <dt>Subtotal</dt><dd>S/ {{ $order->gross_amount }}</dd>
        @if ($details->type === 'Delivery')
            <dt>Reparto</dt><dd>S/ {{ $order->charge_amount }}</dd>
            @if ($details->uses_gas_voucher)
                <dt>Vale de gas</dt><dd>− S/ {{ $order->discount_amount }}</dd>
            @endif
        @endif
        <dt>Total</dt><dd class="mb-0">S/ {{ $order->net_amount }}</dd>
    </dl>

    <x-modules.records title="Productos" :columns="['Producto', 'Variante', 'Cantidad', 'Precio unitario', 'Subtotal']">
        @foreach ($items as $item)
            <tr>
                <th scope="row">{{ $item->product_name }}</th>
                <td>{{ $item->variant_label ?? '—' }}</td>
                <td>{{ $item->quantity }}</td>
                <td>S/ {{ $item->unit_price }}</td>
                <td>S/ {{ $item->subtotal }}</td>
            </tr>
        @endforeach
    </x-modules.records>

    @if ($payments->isNotEmpty())
        <section class="card card-body mt-3" aria-labelledby="order-payments-title">
            <h2 class="h5" id="order-payments-title">Pagos registrados</h2>
            <dl class="mb-0">
                @foreach ($payments as $payment)
                    <dt>{{ $payment->name }}</dt><dd>S/ {{ $payment->amount }}</dd>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($revisions->isNotEmpty())
        <section class="card card-body mt-3">
            <h2 class="h5">Orden de compra</h2>
            <ul class="list-unstyled mb-0">
                @foreach ($revisions as $revision)
                    <li><a href="{{ route('orders.documents.show', [$order, $revision->version]) }}">PDF de la versión {{ $revision->version }}</a>{{ $loop->first ? ' · Vigente' : '' }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($order->status === 'InProgress')
        @php($previousPayments = collect(old('payments', []))->pluck('amount', 'code'))
        <details class="card card-body mt-3" @if(old('payments')) open @endif>
            <summary class="fw-semibold">Registrar entrega y pago</summary>
            <form class="mt-3" method="post" action="{{ route('orders.deliver', $order) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $order->lock_version }}">
                <p>Distribuye S/ {{ $order->net_amount }} entre los medios utilizados.</p>
                <div class="row g-3">
                    @foreach ($methods as $method)
                        <div class="col-sm-6 col-lg-3">
                            <input type="hidden" name="payments[{{ $loop->index }}][code]" value="{{ $method->code }}">
                            <label for="payment-{{ $method->code }}" class="form-label">{{ $method->name }}</label>
                            <input id="payment-{{ $method->code }}" name="payments[{{ $loop->index }}][amount]" class="form-control" type="number"
                                   min="0.01" step="0.01" inputmode="decimal" value="{{ $previousPayments->get($method->code) }}">
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-success mt-3"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Confirmar entrega</button>
            </form>
        </details>
        <details class="card card-body mt-3" @if($errors->has('reason')) open @endif>
            <summary class="fw-semibold">Cancelar pedido</summary>
            <form class="mt-3" method="post" action="{{ route('orders.cancel', $order) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $order->lock_version }}">
                <label for="order-cancel-reason" class="form-label">Motivo de cancelación</label>
                <textarea id="order-cancel-reason" name="reason" class="form-control" maxlength="500" required>{{ old('reason') }}</textarea>
                <button type="submit" class="btn btn-danger mt-3">Confirmar cancelación</button>
            </form>
        </details>
    @endif
@endsection
