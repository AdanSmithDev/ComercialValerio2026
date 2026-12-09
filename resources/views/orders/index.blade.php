@extends('layouts.app')

@section('title', 'Pedidos')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.registry-preview title="Pedidos" description="Seguimiento de pedidos a domicilio y especiales."
        route="orders.index" :columns="['Pedido', 'Cliente', 'Modalidad', 'Importe', 'Estado', 'Fecha']"
        :filters="[['q', 'Buscar pedido o cliente', 'search', null], ['type', 'Modalidad', 'select', ['delivery' => 'A domicilio', 'special' => 'Especial']], ['status', 'Estado', 'select', ['processing' => 'En proceso', 'delivered' => 'Entregado', 'cancelled' => 'Cancelado']]]"
        :statistics="[['Pedidos', 'order', 'primary'], ['Entregados', 'truck', 'success'], ['En proceso', 'order', 'warning'], ['Cancelados', 'order', 'info']]"
        :charts="[['Pedidos por periodo', 'area', 300], ['Pedidos por estado', 'donut', 200]]"
        empty="Los pedidos registrados aparecerán cuando se habilite el módulo.">
        <x-slot:actions>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-metis-action disabled aria-expanded="false">
                    <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo pedido
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('orders.create', ['metis_demo' => 1]) }}">Pedido a domicilio</a></li>
                    <li><a class="dropdown-item" href="{{ route('orders.special.create', ['metis_demo' => 1]) }}">Pedido especial</a></li>
                </ul>
            </div>
        </x-slot:actions>
    </x-modules.registry-preview>
@endsection
