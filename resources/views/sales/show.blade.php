@extends('layouts.app')

@section('title', 'Venta #'.$sale->id)
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading :title="'Venta #'.$sale->id" :description="$sale->status === 'Completed' ? 'Completada' : 'Cancelada'">
        <x-slot:actions>
            <a class="btn btn-outline-secondary gap-2" href="{{ route('sales.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a ventas
            </a>
            <a class="btn btn-primary gap-2" href="{{ route('sales.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Nueva venta
            </a>
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    <div class="card mb-3">
        @if ($sale->status === 'Completed')
            <div class="card-header detail-actions" role="group" aria-label="Comprobante y cancelación">
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Comprobante de la venta">
                    <a class="btn btn-outline-primary" href="{{ route('transactions.receipt', $sale) }}">
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Comprobante PDF
                    </a>
                    @if ($sale->canSendReceiptViaWhatsApp())
                        <a class="btn btn-outline-secondary" href="{{ route('transactions.whatsapp.create', $sale) }}">
                            <i class="bi bi-chat-dots" aria-hidden="true"></i> Enviar por WhatsApp
                        </a>
                    @endif
                </div>
                <a class="btn btn-outline-danger" href="{{ route('sales.cancel.confirm', $sale) }}">
                    <i class="bi bi-x-circle" aria-hidden="true"></i> Cancelar venta
                </a>
            </div>
        @endif
        <dl class="card-body mb-0">
            <dt>Cliente</dt><dd>{{ $sale->customer_name }} · {{ $sale->customer_document }}</dd>
            <dt>Empleado</dt><dd>{{ $sale->employee->name }}</dd>
            <dt>Fecha</dt><dd>{{ \Carbon\CarbonImmutable::parse($sale->occurred_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd>
            <dt>Total</dt><dd class="mb-0">S/ {{ $sale->net_amount }}</dd>
            @if ($sale->status === 'Cancelled')
                <dt>Motivo de cancelación</dt><dd class="mb-0">{{ $sale->cancellation_reason }}</dd>
            @endif
        </dl>
    </div>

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

    <section class="card card-body mt-3" aria-labelledby="sale-payments-title">
        <h2 class="h5" id="sale-payments-title">Pagos</h2>
        <dl class="mb-0">
            @foreach ($payments as $payment)
                <dt>{{ $payment->name }}</dt><dd>S/ {{ $payment->amount }}</dd>
            @endforeach
        </dl>
    </section>
@endsection
