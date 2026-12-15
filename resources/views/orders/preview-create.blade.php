@extends('layouts.app')

@section('title', $special ? 'Pedido especial' : 'Pedido a domicilio')
@section('page', 'orders')
@section('body-class', 'order-management')

@section('content')
    <x-modules.transaction-preview :title="$special ? 'Pedido especial' : 'Pedido a domicilio'"
        :description="$special ? 'Solicitud de ovillos al por mayor.' : 'Solicitud de productos para entrega a domicilio.'"
        back="orders.index"
        :fields="$special
            ? [['Cliente', 'select', ['Selecciona un cliente registrado']], ['Observación']]
            : [['Cliente', 'select', ['Selecciona un cliente registrado']], ['Dirección'], ['Vale'], ['Observación']]"
        :item-fields="$special
            ? [['Ovillo', 'select', ['Selecciona un producto mayorista']], ['Cantidad', 'number']]
            : [['Producto', 'select', ['Selecciona un producto para pedido']], ['Talla o presentación'], ['Cantidad', 'number']]" />
@endsection
