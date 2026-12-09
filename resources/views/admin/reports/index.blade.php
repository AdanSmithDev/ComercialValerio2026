@extends('layouts.app')

@section('title', 'Reportes')
@section('page', 'reports')
@section('body-class', 'reports-page')

@section('content')
    @php
        $titles = ['daily' => 'Reporte diario', 'monthly' => 'Reporte mensual', 'rotation' => 'Rotación de productos'];
        $title = $titles[$report];
        $periodOptions = ['day' => 'Día', 'month' => 'Mes'];
    @endphp

    <x-modules.page-heading :title="$title" description="Consultas y reportes de las operaciones comerciales.">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary" disabled><i class="bi bi-download me-2" aria-hidden="true"></i>Exportar PDF</button>
        </x-slot:actions>
    </x-modules.page-heading>

    <nav class="nav nav-pills flex-wrap gap-2 mb-4" aria-label="Tipo de reporte">
        @foreach ($titles as $key => $name)
            <a href="{{ route('admin.reports.'.$key, ['metis_demo' => 1]) }}" @class(['nav-link', 'active' => $report === $key])
               @if ($report === $key) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>

    @unlessmetisDemo
        <div class="card report-filter mb-4">
            <div class="card-body">
                <x-modules.filters :route="'admin.reports.'.$report">
                    @if ($report === 'rotation')
                        <x-modules.filter-field name="from" label="Desde" type="date" />
                        <x-modules.filter-field name="to" label="Hasta" type="date" />
                        <x-modules.filter-field name="limit" label="Primeros productos" :options="[10 => '10', 25 => '25', 50 => '50']" />
                    @else
                        <x-modules.filter-field name="period" :label="$report === 'daily' ? $periodOptions['day'] : $periodOptions['month']" :type="$report === 'daily' ? 'date' : 'month'" />
                    @endif
                </x-modules.filters>
            </div>
        </div>
    @endmetisDemo

    <x-modules.overview
        :statistics="$report === 'rotation'
            ? [['Productos', 'package', 'primary'], ['Unidades', 'boxes', 'success'], ['Importe', 'trend', 'warning'], ['Categorías', 'package', 'info']]
            : [['Ventas', 'cart', 'primary'], ['Pedidos entregados', 'order', 'success'], ['Pagos', 'activity', 'warning'], ['Importe', 'trend', 'info']]"
        :charts="$report === 'rotation'
            ? [['Unidades por producto', 'bar', 350], ['Rotación por categoría', 'donut', 200]]
            : [['Resumen de importes', 'area', 350], ['Medios de pago', 'donut', 200]]" />

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-ui.chart-card :title="$report === 'rotation' ? 'Importe por producto' : 'Operaciones del periodo'"
                chart="report-breakdown" :height="250" type="bar" />
        </div>
        <div class="col-lg-6">
            <x-ui.chart-card title="Distribución por categoría" chart="report-distribution" :height="250" type="radar" />
        </div>
    </div>

    @php
        $columns = $report === 'rotation'
            ? ['Producto', 'Categoría', 'Unidades', 'Importe']
            : ['Fecha', 'Ventas completadas', 'Pedidos entregados', 'Importe'];
    @endphp
    @metisDemo
        <x-metis.demo-registry title="Detalle del reporte" :columns="$columns"
            :filters="$report === 'rotation'
                ? [['q', 'Buscar producto', 'search', null], ['from', 'Desde', 'date', null], ['to', 'Hasta', 'date', null], ['limit', 'Primeros productos', 'select', [10 => '10', 25 => '25', 50 => '50']]]
                : [['period', $report === 'daily' ? 'Día' : 'Mes', $report === 'daily' ? 'date' : 'month', null]]" />
    @else
        <x-modules.records title="Detalle del reporte" :columns="$columns"
            empty="El reporte se generará cuando estén disponibles los datos de las operaciones." />
    @endmetisDemo
@endsection
