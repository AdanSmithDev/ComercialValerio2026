@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-modules.page-heading title="Dashboard" :description="auth()->user()->name.' · '.(auth()->user()->role === 'Administrator' ? 'Acceso de Administrador' : 'Acceso de Empleado')">
        <x-slot:actions>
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
        </x-slot:actions>
    </x-modules.page-heading>

    @if ($lastAccessAuditFailure)
        <p class="alert alert-warning" role="status">
            La bitácora no pudo registrar un acceso el {{ $lastAccessAuditFailure }}.
        </p>
    @endif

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
            <x-ui.dashboard-revenue />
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
        <div class="col-12"><x-ui.chart-card title="Ventas por categoría" description="Importes de muestra en soles" chart="salesByCategoryChart" :height="0" /></div>
    </div>

    <x-ui.quick-add />
    @else
        <section class="row row-cols-1 row-cols-sm-2 {{ auth()->user()->can('access-administration') ? 'row-cols-xl-4' : 'row-cols-lg-3' }} g-3 mb-4" aria-label="Resumen de operaciones">
            <div class="col">
                <x-ui.stat-card title="Clientes registrados" icon="users" variant="primary" tone="aqua" :value="$customerCount" />
            </div>
            <div class="col">
                <x-ui.stat-card title="Productos activos" icon="package" variant="success" tone="blue" :value="$activeProductCount" />
            </div>
            <div class="col">
                <x-ui.stat-card title="Pedidos en proceso" icon="truck" variant="primary" tone="amber" :value="$pendingOrders" />
            </div>
            @can('access-administration')
                <div class="col">
                    <x-ui.stat-card title="Alertas pendientes" icon="activity" variant="warning" tone="coral" :value="$pendingStockAlerts" />
                </div>
            @endcan
        </section>

        <div class="dashboard-charts row g-4 mb-4" data-dashboard-charts="{{ json_encode($dashboardCharts, JSON_THROW_ON_ERROR) }}">
            <div class="col-xl-8">
                <x-ui.dashboard-revenue />
            </div>
            <div class="col-xl-4">
                <x-ui.chart-card title="Pedidos por estado" description="Distribución de pedidos actuales" chart="orderStatusChart" :height="300" class="h-100" />
            </div>
            <div class="col-lg-7">
                <x-ui.chart-card title="Nuevos clientes (7 días)" chart="userGrowthChart" :height="280" class="h-100" />
            </div>
            <div class="col-lg-5">
                <x-ui.chart-card title="Estado del inventario" chart="storageStatusChart" :height="280" class="h-100" />
            </div>
            <div class="col-12">
                <x-ui.chart-card title="Ventas por categoría (30 días)" description="Importes en soles" chart="salesByCategoryChart" :height="0" />
            </div>
        </div>

        <section class="card mb-4" aria-labelledby="dashboard-activity-title" data-table-filter-scope>
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="h5 mb-1" id="dashboard-activity-title">Actividad comercial</h2>
                    <p class="small text-body-secondary mb-0">Ventas completadas y pedidos entregados.</p>
                </div>
                <x-modules.filters route="dashboard">
                    <div class="col-auto">
                        <label class="form-label small mb-1" for="activity-days">Periodo</label>
                        <select class="form-select form-select-sm" id="activity-days" name="days">
                            <option value="7" @selected($activityDays === 7)>Últimos 7 días</option>
                            <option value="30" @selected($activityDays === 30)>Últimos 30 días</option>
                        </select>
                    </div>
                </x-modules.filters>
            </div>
            <div class="card-body">
                <div class="d-flex gap-4 flex-wrap mb-2" data-table-filter-part="activity-totals">
                    <div><span class="text-body-secondary small d-block">Ventas completadas</span><strong class="fs-4">{{ array_sum(array_column($activitySeries, 'Sale')) }}</strong></div>
                    <div><span class="text-body-secondary small d-block">Pedidos entregados</span><strong class="fs-4">{{ array_sum(array_column($activitySeries, 'Order')) }}</strong></div>
                    <div><a class="small d-block" href="{{ route('orders.index', ['status' => 'InProgress']) }}">Pedidos en proceso</a><strong class="fs-4">{{ $pendingOrders }}</strong></div>
                </div>
                <div hidden data-activity-chart-source data-table-filter-part="activity-series">{{ json_encode($activityCount > 0 ? $activitySeries : [], JSON_THROW_ON_ERROR) }}</div>
                <div data-activity-chart hidden></div>
                <div data-table-filter-part="activity-details">
                    @if ($activityCount > 0)
                        <details>
                            <summary>Ver datos por fecha</summary>
                            <div class="table-responsive">
                                <table class="table table-sm mt-2" aria-label="Actividad comercial por fecha">
                                    <thead><tr><th scope="col">Fecha</th><th scope="col">Ventas</th><th scope="col">Entregas</th></tr></thead>
                                    <tbody>
                                        @foreach ($activitySeries as $entry)
                                            <tr><th scope="row">{{ $entry['label'] }}</th><td>{{ $entry['Sale'] }}</td><td>{{ $entry['Order'] }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @else
                        <p class="text-body-secondary mb-0">Aún no hay ventas completadas ni entregas en este periodo.</p>
                    @endif
                </div>
            </div>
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
                    <div class="row align-items-center g-3">
                        <div class="col-12 col-md-7 order-2 order-md-1">
                            <div data-stock-chart="{{ json_encode($catalogSeries, JSON_THROW_ON_ERROR) }}"></div>
                        </div>
                        <div class="col-12 col-md-5 order-1 order-md-2">
                            <dl class="dashboard-breakdown mb-0">
                                @foreach ($catalogSeries as $series)
                                    <div class="d-flex justify-content-between align-items-center gap-3 border-bottom px-2">
                                        <dt class="fw-normal">{{ $series['label'] }}</dt>
                                        <dd class="fw-semibold mb-0">{{ $series['count'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                @else
                    <p class="mb-0 text-body-secondary">No hay productos registrados.</p>
                @endif
            </div>
        </section>
    @endmetisDemo
@endsection
