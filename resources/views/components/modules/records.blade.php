@props(['title', 'columns', 'empty' => 'No hay registros para mostrar.', 'paginator' => null])

<section class="card" aria-labelledby="records-title">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <h2 class="h5 card-title mb-0" id="records-title">{{ $title }}</h2>
        @isset($filters)
            <div class="records-filters flex-grow-1">{{ $filters }}</div>
        @endisset
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" tabindex="0" role="region" aria-labelledby="records-title">
            <table class="table table-hover mb-0" aria-labelledby="records-title">
                <thead class="table-light">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @if ($paginator?->isNotEmpty() || ($paginator === null && $slot->isNotEmpty()))
                        {{ $slot }}
                    @else
                        <tr><td colspan="{{ count($columns) }}" class="text-center text-muted py-5">{{ $empty }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        @if ($paginator?->total())
            <small class="text-muted">
                @if ($paginator->isNotEmpty())
                    {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
                @else
                    Sin resultados en esta página · {{ $paginator->total() }} en total
                @endif
            </small>
        @else
            <small class="text-muted">0 resultados</small>
        @endif
        @if ($paginator?->hasPages())
            {{ $paginator->onEachSide(1)->links('pagination.metis') }}
        @endif
    </div>
</section>
