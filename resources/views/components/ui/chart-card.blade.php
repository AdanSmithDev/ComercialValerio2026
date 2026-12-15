@props(['title', 'chart', 'height', 'type' => null, 'description' => null])

@php($hasBreakdown = false)
@metisDemo
    @php($hasBreakdown = $type === 'donut' && request()->routeIs('sales.index', 'orders.index'))
@endmetisDemo
@php($plotHeight = $hasBreakdown ? 200 : $height)

<section {{ $attributes->class(['card', 'chart-shell']) }}>
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div class="chart-heading">
            <span class="chart-heading-icon"><i @class(['bi', 'bi-stack' => $chart === 'orderStatusChart', 'bi-bar-chart-fill' => $chart !== 'orderStatusChart']) aria-hidden="true"></i></span>
            <div>
                <h2 id="{{ $chart }}-title" class="h5 card-title mb-0">{{ $title }}</h2>
                @if ($description)
                    <p class="small text-body-secondary mb-0">{{ $description }}</p>
                @endif
            </div>
        </div>
        {{ $actions ?? '' }}
    </div>
    <div class="card-body">
        <div id="{{ $chart }}" style="min-height: {{ $plotHeight }}px;" aria-labelledby="{{ $chart }}-title"
             @if ($type) data-empty-chart="{{ $type }}" data-chart-height="{{ $plotHeight }}" @endif>
            <noscript><p class="text-muted">Activa JavaScript para visualizar este gráfico.</p></noscript>
        </div>
        @if ($hasBreakdown)
            <ul class="list-unstyled mb-0" x-data="demoBreakdown" x-cloak>
                <template x-for="status in statuses" x-bind:key="status.label">
                    <li class="d-flex align-items-center gap-2 py-1 small">
                        <span class="flex-grow-1" x-text="status.label"></span>
                        <span class="text-body-secondary" x-text="status.share + '%'"></span>
                        <strong x-text="status.total"></strong>
                    </li>
                </template>
            </ul>
        @endif
    </div>
</section>
