@props(['title', 'columns', 'empty' => 'No hay registros para mostrar.', 'paginator' => null])

@php
    $columnIcons = [
        'Cliente' => 'people', 'Empleado' => 'person', 'DNI' => 'card-text',
        'Teléfono' => 'telephone', 'Dirección' => 'geo-alt', 'Producto' => 'box',
        'Categoría' => 'tag',
        'Estado' => 'activity', 'Acciones' => 'gear', 'Fecha' => 'clock',
        'Usuario' => 'person', 'Tipo' => 'tag', 'Movimiento' => 'arrow-repeat',
        'Venta' => 'cart', 'Pedido' => 'bag-check', 'Total' => 'currency-dollar',
        'Código' => 'card-text', 'Nombre' => 'card-text', 'Fecha y hora' => 'calendar3',
        'Último ingreso' => 'clock-history', 'Usuario ingresado' => 'person',
        'Resultado' => 'shield-check', 'Dirección IP' => 'hdd', 'Umbral' => 'activity',
        'Variante' => 'grid', 'Cantidad' => 'box', 'Cantidad base' => 'box',
        'Modalidad' => 'stack', 'Disponibilidad' => 'activity', 'Talla' => 'tag',
        'Stock' => 'archive', 'Stock al alertar' => 'archive', 'Precio' => 'currency-dollar',
        'Precio unitario' => 'currency-dollar', 'Subtotal' => 'currency-dollar', 'Importe' => 'currency-dollar',
        'Transacción' => 'cart', 'Responsable' => 'person', 'Destinatario' => 'person',
        'Productos asociados' => 'box', 'Descripción' => 'card-text', 'Motivo' => 'card-text',
    ];
@endphp

<section class="card records-card" aria-labelledby="records-title" @isset($filters) data-table-filter-scope @endisset>
    <div class="card-header d-grid gap-3">
        <h2 class="h5 card-title mb-0" id="records-title"><i class="bi bi-clipboard records-title-icon" aria-hidden="true"></i> {{ $title }}</h2>
        @isset($filters)
            {{ $filters }}
        @endisset
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" tabindex="0" role="region" aria-labelledby="records-title" data-table-filter-focus>
            <table class="table table-hover mb-0" aria-labelledby="records-title">
                <thead class="table-light">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col">
                                @isset($columnIcons[$column])
                                    <i class="bi bi-{{ $columnIcons[$column] }} records-column-icon" aria-hidden="true"></i>
                                @endisset
                                {{ $column }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody data-table-filter-part="rows">
                    @if ($paginator?->isNotEmpty() || ($paginator === null && $slot->isNotEmpty()))
                        {{ $slot }}
                    @else
                        <tr><td colspan="{{ count($columns) }}" class="text-center text-muted py-5">{{ $empty }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
    @if ($paginator !== null || isset($filters))
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2" data-table-filter-part="pagination">
            @if ($paginator?->total())
                <small class="text-muted" data-table-filter-count>
                    @if ($paginator->isNotEmpty())
                        {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
                    @else
                        Sin resultados en esta página · {{ $paginator->total() }} en total
                    @endif
                </small>
            @else
                <small class="text-muted" data-table-filter-count>0 resultados</small>
            @endif
            @if ($paginator?->hasPages())
                {{ $paginator->onEachSide(1)->links('pagination.metis') }}
            @endif
        </div>
    @endif
</section>
