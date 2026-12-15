@props(['title', 'icon', 'variant', 'value' => null, 'tone' => null])

<article {{ $attributes->class(['card', 'stats-card']) }} @if ($tone) data-stat-tone="{{ $tone }}" @endif>
    <x-ui.aurora-waves class="stats-waves" />
    <div class="card-body">
        <div class="d-flex align-items-center">
            <div class="flex-shrink-0">
                <div class="stats-icon bg-{{ $variant }} bg-opacity-10 text-{{ $variant }}">
                    <x-icon :name="$icon" />
                </div>
            </div>
            <div class="flex-grow-1 ms-3">
                <p class="h6 mb-0 text-muted">{{ $title }}</p>
                @if ($value !== null)
                    <div class="h3 mb-0" data-stat-value>{{ $value }}</div>
                @elseif (auth()->user()->can('preview-metis'))
                    <div class="h3 mb-0" data-demo-stat>—</div>
                    <small class="text-muted">Datos de prueba</small>
                @else
                    <div class="h3 mb-0" data-stat-value aria-label="Sin datos">—</div>
                    <small class="text-muted">Sin datos disponibles</small>
                @endif
            </div>
        </div>
    </div>
</article>
