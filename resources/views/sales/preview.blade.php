@extends('layouts.app')

@section('title', 'Ventas')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.registry-preview title="Ventas" description="Seguimiento de ventas al contado."
        route="sales.index" :columns="['Venta', 'Fecha', 'Cliente', 'Total', 'Estado']"
        :filters="[['q', 'Buscar venta o cliente', 'search', null], ['date', 'Fecha', 'date', null], ['status', 'Estado', 'select', ['completed' => 'Completada', 'cancelled' => 'Cancelada']]]"
        :statistics="[['Ventas', 'cart', 'primary'], ['Completadas', 'cart', 'success'], ['Canceladas', 'cart', 'warning'], ['Importe de ventas', 'trend', 'info']]"
        :charts="[['Ventas por periodo', 'area', 350], ['Ventas por estado', 'donut', 350]]"
        empty="El seguimiento aparecerá cuando se habilite el registro de ventas.">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('sales.create', ['metis_demo' => 1]) }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nueva venta</a>
        </x-slot:actions>
    </x-modules.registry-preview>
@endsection
