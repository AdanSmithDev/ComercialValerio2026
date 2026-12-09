@props(['statistics' => [], 'charts' => [], 'periods' => false])

@if ($statistics !== [])
    <div class="row g-3 g-lg-4 mb-4" aria-label="Indicadores">
        @foreach ($statistics as [$label, $icon, $variant])
            <div class="col-sm-6 col-xl-3"><x-ui.stat-card class="h-100" :title="$label" :icon="$icon" :variant="$variant" /></div>
        @endforeach
    </div>
@endif

@if ($charts !== [])
    <div class="row g-4 mb-4">
        @foreach ($charts as [$label, $type, $height])
            <div @class(['col-lg-8' => $loop->first, 'col-lg-4' => ! $loop->first])>
                <x-ui.chart-card class="h-100" :title="$label" :chart="'overview-chart-'.$loop->index" :height="$height" :type="$type">
                    @if ($periods && $loop->first)
                        <x-slot:actions>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Periodo del gráfico">
                                @foreach ([7, 30, 90] as $days)
                                    <button type="button" @class(['btn btn-outline-secondary', 'active' => $loop->first])
                                            data-overview-period="{{ $days }}" aria-label="{{ $days }} días"
                                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $days }}D</button>
                                @endforeach
                            </div>
                        </x-slot:actions>
                    @endif
                </x-ui.chart-card>
            </div>
        @endforeach
    </div>
@endif
