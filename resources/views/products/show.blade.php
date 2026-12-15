@extends('layouts.app')

@section('title', $product->name)
@section('page', 'products')

@section('content')
    <x-modules.page-heading :title="$product->name" :description="$product->type->label()">
        <x-slot:actions>
            <a class="btn btn-outline-secondary gap-2" href="{{ route(auth()->user()->can('access-administration') ? 'admin.products.index' : 'products.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a productos
            </a>
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card product-detail mb-3" aria-labelledby="product-detail-title">
        <div class="card-body p-3 p-md-4">
            <div class="product-detail-layout">
                @if ($image = $product->referenceImageUrl())
                    <figure class="mb-0">
                        <div class="product-detail-media">
                            <img src="{{ $image }}" alt="{{ $product->name }}" decoding="async">
                        </div>
                        @if ($product->uploadedImagePath() === null)
                            <figcaption class="small text-body-secondary text-center mt-2">Imagen referencial</figcaption>
                        @endif
                    </figure>
                @else
                    <div class="product-detail-media product-detail-placeholder">
                        <span class="chart-heading-icon"><x-icon name="package" /></span>
                        <span class="small text-body-secondary">Sin imagen del producto</span>
                    </div>
                @endif

                <div class="product-detail-information">
                    <h2 class="h5 mb-3" id="product-detail-title">Ficha del producto</h2>
                    <dl class="product-detail-fields mb-0">
                        <div>
                            <dt>Categoría</dt>
                            <dd>{{ $product->category->name }}</dd>
                        </div>
                        <div>
                            <dt>Estado</dt>
                            <dd>
                                <span @class(['badge', 'text-bg-success' => $product->status->value === 'Active'])>
                                    {{ $product->status->label() }}
                                </span>
                            </dd>
                        </div>
                        <div class="product-detail-metric">
                            <dt>Stock total</dt>
                            <dd class="product-detail-value"><x-ui.stock-quantity :value="$product->stock()" :unit="$product->unit" /></dd>
                        </div>
                        <div class="product-detail-metric">
                            <dt>Precio estándar</dt>
                            <dd @class(['product-detail-value' => $product->standard_price !== null])>
                                @if ($product->standard_price !== null)
                                    S/ {{ $product->standard_price }}
                                @elseif ($product->type->value === 'Fractional')
                                    Por presentación
                                @else
                                    Sin precio registrado
                                @endif
                            </dd>
                        </div>
                        @if ($product->wholesale_enabled)
                            <div class="product-detail-wide">
                                <dt>Precio mayorista</dt>
                                <dd>S/ {{ $product->wholesale_price }} <span class="fw-normal text-body-secondary">desde {{ $product->wholesale_min_quantity }} unidades</span></dd>
                            </div>
                        @endif
                        <div class="product-detail-wide border-top pt-3">
                            <dt>Descripción</dt>
                            <dd class="product-detail-description fw-normal">{{ filled($product->description) ? $product->description : 'Sin descripción registrada.' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
        @can('access-administration')
            <div class="card-footer detail-actions px-3 px-md-4" role="group" aria-label="Acciones del producto">
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" href="{{ route('admin.products.edit', $product) }}">
                        <i class="bi bi-pencil" aria-hidden="true"></i> Editar producto
                    </a>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.products.status.confirm', $product) }}">
                        <i class="bi bi-power" aria-hidden="true"></i>
                        {{ $product->status->value === 'InactiveManual' ? 'Reactivar producto' : 'Desactivar producto' }}
                    </a>
                </div>
                <a class="btn btn-outline-danger" href="{{ route('admin.products.delete.confirm', $product) }}">
                    <i class="bi bi-trash" aria-hidden="true"></i> Eliminar producto
                </a>
            </div>
        @endcan
    </section>
    @if ($product->type->value === 'Clothing')
        <x-modules.records title="Tallas" :columns="['Talla', 'Stock', 'Disponibilidad']" empty="Este producto no tiene tallas registradas.">
            @foreach ($product->sizes as $size)
                <tr><th scope="row">{{ $size->size }}</th><td><x-ui.stock-quantity :value="$size->stock" :unit="$product->unit" /></td><td>{{ $size->is_active ? 'Activa' : 'Inactiva' }}</td></tr>
            @endforeach
        </x-modules.records>
    @elseif ($product->type->value === 'Fractional')
        <x-modules.records title="Presentaciones" :columns="['Cantidad', 'Precio', 'Disponibilidad']" empty="Este producto no tiene presentaciones registradas.">
            @foreach ($product->presentations as $presentation)
                <tr><th scope="row"><x-ui.stock-quantity :value="$presentation->base_quantity" :unit="$product->unit" /></th><td>S/ {{ $presentation->price }}</td><td>{{ $presentation->is_active ? 'Activa' : 'Inactiva' }}</td></tr>
            @endforeach
        </x-modules.records>
    @endif
@endsection
