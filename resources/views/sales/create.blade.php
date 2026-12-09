@extends('layouts.app')

@section('title', 'Punto de venta')
@section('page', 'point-of-sale')
@section('body-class', 'pos-page')

@section('content')
    @php
        $illustrations = [
            'Arroz de 1 kg' => 'rice',
            'Aceite de 900 ml' => 'oil',
            'Azúcar rubia de 1 kg' => 'sugar',
            'Agua de 20 L' => 'water',
            'Polo de algodón' => 'shirt',
            'Delantal escolar' => 'apron',
            'Quinua' => 'grain',
            'Tela de algodón' => 'fabric',
        ];
        $catalog = array_map(static function (array $product) use ($illustrations): array {
            $product['name'] = Str::after($product['name'], '[Prueba] ');
            $product['category'] = Str::after($product['category'], '[Prueba] ');
            $product['art'] = $illustrations[$product['name']] ?? null;

            return $product;
        }, $products);
    @endphp
    <div class="pos-workspace" x-data="pointOfSale({{ Js::from(['products' => $catalog, 'customers' => $customers]) }})">
        <noscript><p class="alert alert-warning">Activa JavaScript para usar el catálogo de caja.</p></noscript>
        <x-sales.catalog :types="$types" :count="count($catalog)" />
        <x-sales.checkout :customers="$customers" :methods="$methods" />
        <p class="visually-hidden" role="status" x-text="message"></p>
    </div>
@endsection
