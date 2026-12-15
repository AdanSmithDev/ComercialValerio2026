<x-ui.chart-card title="Resumen de ventas" description="Evolución de ventas y pedidos entregados" chart="revenueChart" :height="320" class="h-100">
    <x-slot:actions>
        <div class="btn-group btn-group-sm" role="group" aria-label="Periodo de ventas">
            @foreach (['7d' => '7 días', '30d' => '30 días', '90d' => '90 días', '1y' => '1 año'] as $period => $label)
                <button type="button" @class(['btn btn-outline-primary', 'active' => $loop->first])
                        data-chart-period="{{ $period }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="{{ $period === '1y' ? 'Último año' : 'Últimos '.$label }}"
                        aria-controls="revenueChart">{{ $label }}</button>
            @endforeach
        </div>
    </x-slot:actions>
</x-ui.chart-card>
