@extends('layouts.app')

@section('title', 'Cancelar venta')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.page-heading title="Cancelar venta" :description="'Venta #'.$sale->id" />

    <form method="post" class="card" action="{{ route('sales.cancel', $sale) }}">
        @csrf
        @method('PATCH')
        <div class="card-body">
            @if ($sale->status === 'Completed')
                <p>Se cancelará la venta y se devolverán las cantidades vendidas al inventario.</p>
                <label class="form-label" for="reason">Motivo de cancelación</label>
                <textarea class="form-control" id="reason" name="reason" maxlength="500" required>{{ old('reason') }}</textarea>
            @else
                <p class="mb-0">La venta ya fue cancelada.</p>
            @endif
            @error('reason')
                <p class="text-danger mt-2 mb-0" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="card-footer d-flex gap-2">
            @if ($sale->status === 'Completed')
                <button class="btn btn-danger" type="submit">Confirmar cancelación</button>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('sales.show', $sale) }}">Volver a la venta</a>
        </div>
    </form>
@endsection
