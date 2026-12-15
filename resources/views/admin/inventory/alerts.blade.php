@extends('layouts.app')

@section('title', 'Alertas de stock')
@section('page', 'products')

@section('content')
    <x-modules.page-heading title="Alertas de stock" description="Alertas pendientes y procesadas.">
        <x-slot:actions><a class="btn btn-outline-primary" href="{{ route('inventory.index') }}">Ver inventario</a></x-slot:actions>
    </x-modules.page-heading>
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <x-modules.records title="Registro de alertas" :columns="['Producto', 'Stock al alertar', 'Umbral', 'Fecha', 'Estado', 'Acciones']"
        :paginator="$alerts" empty="No se encontraron alertas de stock.">
        <x-slot:filters>
            <x-modules.filters route="admin.inventory.alerts.index">
                <x-modules.filter-field name="q" label="Buscar producto" class="records-wide-field" />
                <x-modules.filter-field name="status" label="Estado" :options="['pending' => 'Pendiente', 'processed' => 'Procesada']" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($alerts as $alert)
            <tr>
                <th scope="row">{{ $alert->name }}</th>
                <td class="text-nowrap"><x-ui.stock-quantity :value="$alert->stock_base" :unit="$alert->unit" /></td>
                <td><x-ui.stock-quantity :value="$alert->stock_threshold" /></td>
                <td>{{ \Illuminate\Support\Carbon::parse($alert->created_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>
                    @if ($alert->processed_at === null)
                        <span class="badge text-bg-warning">Pendiente</span>
                    @else
                        <span class="badge text-bg-success">Procesada</span>
                        <span class="d-block small text-body-secondary">
                            {{ $alert->actor_name ?? 'Automáticamente' }} ·
                            {{ \Illuminate\Support\Carbon::parse($alert->processed_at, 'UTC')->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        </span>
                    @endif
                </td>
                <x-modules.row-actions>
                    @if ($alert->processed_at === null && $alert->status === 'InactiveThreshold' && $alert->category_active)
                        <x-modules.row-action :href="route('admin.inventory.alerts.edit', $alert->product_id)" icon="check-lg" tone="success">Procesar alerta<span class="visually-hidden"> de {{ $alert->name }}</span></x-modules.row-action>
                    @elseif ($alert->processed_at === null)
                        <span class="text-body-secondary">Producto desactivado</span>
                    @else
                        —
                    @endif
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
@endsection
