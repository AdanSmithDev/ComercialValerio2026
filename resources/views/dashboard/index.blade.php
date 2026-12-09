@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0">Dashboard</h1>
            <p class="text-muted mb-0">{{ auth()->user()->name }} · {{ auth()->user()->role === 'Administrator' ? 'Acceso de Administrador' : 'Acceso de Empleado' }}</p>
        </div>
        @metisDemo
        <div class="d-flex gap-2 flex-shrink-0">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#newItemModal" aria-label="Nuevo registro">
                <i class="bi bi-plus-lg me-sm-2" aria-hidden="true"></i><span class="d-none d-sm-inline">Nuevo registro</span>
            </button>
            <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}" data-bs-toggle="tooltip" title="Actualizar panel" aria-label="Actualizar panel">
                <i class="bi bi-arrow-clockwise icon-hover" aria-hidden="true"></i>
            </a>
            <button class="btn btn-outline-secondary d-none d-sm-inline-block" type="button" disabled title="Exportar datos (en preparación)" aria-label="Exportar datos (en preparación)">
                <i class="bi bi-download icon-hover" aria-hidden="true"></i>
            </button>
            @can('access-administration')
                <a class="btn btn-outline-secondary d-none d-sm-inline-block" href="{{ route('admin.settings.index') }}" data-bs-toggle="tooltip" title="Parámetros" aria-label="Parámetros">
                    <i class="bi bi-gear icon-hover" aria-hidden="true"></i>
                </a>
            @endcan
        </div>
        @else
            <a class="btn btn-primary" href="{{ route('customers.create') }}">
                <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo cliente
            </a>
        @endmetisDemo
    </div>

    @metisDemo
    <section class="row g-3 g-lg-4 mb-4" aria-label="Resumen de operaciones">
        @foreach (config('ui.statistics') as $statistic)
            <div class="col-sm-6 col-xl-3">
                <x-ui.stat-card :title="$statistic['label']" :icon="$statistic['icon']" :variant="$statistic['variant']" />
            </div>
        @endforeach
    </section>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <x-ui.chart-card title="Resumen de ventas" chart="revenueChart" :height="320">
                <x-slot:actions>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Periodo de ventas">
                        @foreach (['7d' => '7D', '30d' => '30D', '90d' => '90D', '1y' => '1A'] as $period => $label)
                            <button type="button" @class(['btn btn-outline-primary', 'active' => $loop->first])
                                    data-chart-period="{{ $period }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </x-slot:actions>
            </x-ui.chart-card>
        </div>
        <div class="col-lg-4">
            <section class="card card-fill-row">
                <div class="card-header"><h2 class="h5 card-title mb-0">Actividad reciente</h2></div>
                <div class="card-body">
                    <div class="activity-feed">
                        @metisDemo
                            @foreach ([['cart', 'Venta de mostrador', 'Registro ficticio VT-001'], ['truck', 'Pedido a domicilio', 'Registro ficticio PE-002'], ['boxes', 'Entrada en inventario', 'Registro ficticio MO-001']] as [$icon, $label, $note])
                                <div class="activity-item">
                                    <div class="activity-icon"><x-icon :name="$icon" /></div>
                                    <div class="activity-content"><p class="mb-1">{{ $label }}</p><small class="text-muted">{{ $note }}</small></div>
                                </div>
                            @endforeach
                        @else
                        <div class="activity-item">
                            <div class="activity-icon"><i class="bi bi-activity" aria-hidden="true"></i></div>
                            <div class="activity-content">
                                <p class="mb-1">Sin operaciones para mostrar</p>
                                <small class="text-muted">Módulos en preparación.</small>
                            </div>
                        </div>
                        @endmetisDemo
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6"><x-ui.chart-card title="Nuevos clientes (7 días)" chart="userGrowthChart" :height="280" /></div>
        <div class="col-lg-6"><x-ui.chart-card title="Pedidos por estado" chart="orderStatusChart" :height="280" /></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8"><x-ui.recent-orders /></div>
        <div class="col-lg-4"><x-ui.chart-card title="Estado del inventario" chart="storageStatusChart" :height="280" /></div>
    </div>

    <div class="row g-4">
        <div class="col-12"><x-ui.chart-card title="Ventas por categoría" chart="salesByLocationChart" :height="400" /></div>
    </div>

    <x-ui.quick-add />
    @else
        <section class="row g-3 mb-4" aria-label="Resumen de operaciones">
            <div class="col-sm-6 col-xl-4">
                <x-ui.stat-card title="Clientes registrados" icon="users" variant="primary" :value="$customerCount" />
            </div>
            <div class="col-sm-6 col-xl-4">
                <x-ui.stat-card title="Productos activos" icon="package" variant="success" :value="$activeProductCount" />
            </div>
            @can('access-administration')
                <div class="col-sm-6 col-xl-4">
                    <x-ui.stat-card title="Alertas pendientes" icon="activity" variant="warning" :value="$pendingStockAlerts" />
                </div>
            @endcan
        </section>
        <section class="card" aria-labelledby="catalog-overview">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <h2 class="h5 mb-0" id="catalog-overview">Productos por modalidad</h2>
                <div class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('inventory.index') }}">Ver inventario</a>
                    @can('access-administration')
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.inventory.alerts.index') }}">Ver alertas</a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                @if ($productCount > 0)
                    <div data-stock-chart="{{ json_encode($catalogSeries, JSON_THROW_ON_ERROR) }}" aria-hidden="true"></div>
                    <dl class="d-flex flex-wrap justify-content-center gap-3 mb-0">
                        @foreach ($catalogSeries as $series)
                            <div class="d-flex align-items-center gap-2">
                                <dt class="fw-normal">{{ $series['label'] }}</dt><dd class="fw-semibold mb-0">{{ $series['count'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mb-0 text-body-secondary">No hay productos registrados.</p>
                @endif
            </div>
        </section>
    @endmetisDemo
@endsection
