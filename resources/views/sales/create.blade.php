@extends('layouts.app')

@section('title', 'Nueva venta')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.transaction-preview title="Nueva venta" description="Venta al contado con uno o más medios de pago."
        back="sales.index" :fields="[['Cliente', 'select', ['Cliente genérico o registrado']]]"
        :item-fields="[['Producto', 'select', ['Selecciona un producto']], ['Talla o presentación'], ['Cantidad', 'number']]" :payments="true" />
@endsection
