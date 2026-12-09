@props(['title', 'description', 'back', 'fields', 'itemFields', 'payments' => false])

<x-modules.page-heading :title="$title" :description="$description">
    <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route($back, ['metis_demo' => 1]) }}">Volver al listado</a></x-slot:actions>
</x-modules.page-heading>

@metisDemo
    <x-metis.demo-transaction :payments="$payments" :fields="$fields" />
@else
<div class="alert alert-info" role="status">Vista previa. Esta pantalla se habilitará cuando estén disponibles las reglas de registro.</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="card mb-4">
            <div class="card-header"><h2 class="h5 card-title mb-0">Datos del registro</h2></div>
            <div class="card-body"><x-modules.preview-fields prefix="transaction" :fields="$fields" /></div>
        </section>
        <x-modules.records title="Productos" :columns="['Producto', 'Variante', 'Cantidad', 'Precio', 'Importe']" empty="Todavía no puedes agregar productos.">
            <x-slot:filters>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#transaction-item">Agregar producto</button>
            </x-slot:filters>
        </x-modules.records>
    </div>
    <div class="col-lg-4">
        <section class="card">
            <div class="card-header"><h2 class="h5 card-title mb-0">Resumen</h2></div>
            <div class="card-body">
                <dl class="d-flex justify-content-between align-items-center mb-3"><dt>Total</dt><dd class="mb-0" aria-label="Sin total">—</dd></dl>
                @if ($payments)
                    <x-modules.preview-fields prefix="payment" :fields="[['Medio de pago', 'select', ['Selecciona un medio']], ['Importe', 'number']]" />
                @endif
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100" type="button" disabled>Confirmar registro</button></div>
        </section>
    </div>
</div>
<x-modules.preview-modal id="transaction-item" title="Agregar producto" :fields="$itemFields" />
@endmetisDemo
