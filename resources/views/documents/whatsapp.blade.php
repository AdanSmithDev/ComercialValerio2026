@extends('layouts.app')

@section('title', 'Enviar comprobante por WhatsApp')
@section('page', 'orders')

@section('content')
    <x-modules.page-heading title="Enviar comprobante por WhatsApp"
        :description="($transaction->type === 'Sale' ? 'Venta' : 'Pedido').' #'.$transaction->id.' · '.$transaction->customer_name">
        <x-slot:actions>
            <a class="btn btn-outline-secondary" href="{{ route($transaction->type === 'Sale' ? 'sales.show' : 'orders.show', $transaction) }}">Volver al detalle</a>
            <a class="btn btn-outline-primary" href="{{ route('transactions.receipt', $transaction) }}">Comprobante PDF</a>
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <p class="alert alert-info" role="status">{{ session('status') }}</p>
    @endif

    <section class="card mb-4" aria-labelledby="whatsapp-recipient">
        <div class="card-header">
            <h2 id="whatsapp-recipient" class="h5 mb-0">Destinatario</h2>
        </div>
        <form method="post" action="{{ route('transactions.whatsapp.store', $transaction) }}" class="card-body">
            @csrf
            @if ($simulated)
                <p class="alert alert-info">Modo simulado. La solicitud se procesa en la cola de prueba.</p>
            @endif
            <div class="col-12 col-sm-8 col-lg-5 mb-3">
                <label class="form-label" for="whatsapp-phone">Teléfono del cliente</label>
                <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="whatsapp-phone" name="phone"
                    value="{{ old('phone', $registeredPhone) }}" maxlength="60" autocomplete="off" required
                    aria-describedby="whatsapp-phone-help @error('phone') whatsapp-phone-error @enderror"
                    @error('phone') aria-invalid="true" @enderror>
                <div id="whatsapp-phone-help" class="form-text">Incluye el prefijo del país, o ingresa un móvil peruano de 9 dígitos.</div>
                @error('phone')
                    <p id="whatsapp-phone-error" class="invalid-feedback">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" value="1" name="consent"
                    id="whatsapp-consent" required @error('consent') aria-invalid="true" aria-describedby="whatsapp-consent-error" @enderror>
                <label class="form-check-label" for="whatsapp-consent">El cliente autorizó recibir este comprobante en el número indicado.</label>
                @error('consent')
                    <p id="whatsapp-consent-error" class="invalid-feedback">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary">Confirmar envío</button>
        </form>
    </section>

    @if ($deliveries->isNotEmpty())
        <x-modules.records title="Solicitudes recientes" :columns="['Destinatario', 'Estado', 'Fecha']">
            @foreach ($deliveries as $delivery)
                <tr>
                    <th scope="row">{{ $delivery->maskedRecipient() }}</th>
                    <td>{{ $delivery->feedback() }}</td>
                    <td>{{ $delivery->created_at?->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </x-modules.records>
    @endif
@endsection
