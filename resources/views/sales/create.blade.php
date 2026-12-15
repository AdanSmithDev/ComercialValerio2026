@extends('layouts.app')

@section('title', 'Venta')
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
        $preview = Gate::allows('preview-metis');
        $catalog = array_map(static function (array $product) use ($illustrations, $preview): array {
            $product['art'] = $illustrations[Str::after($product['name'], '[Prueba] ')] ?? null;
            if ($preview) {
                $product['name'] = Str::after($product['name'], '[Prueba] ');
                $product['category'] = Str::after($product['category'], '[Prueba] ');
            }

            return $product;
        }, $products);
    @endphp
    <div class="pos-workspace" x-data="pointOfSale({{ Js::from(['products' => $catalog, 'customers' => $customers, 'submissionId' => $submissionId]) }})">
        <noscript><p class="alert alert-warning">Activa JavaScript para usar el catálogo de caja.</p></noscript>
        <x-sales.catalog :types="$types" :count="count($catalog)" />
        <x-sales.checkout :methods="$methods" />
        <p class="visually-hidden" role="status" x-text="message"></p>
    </div>
@endsection
