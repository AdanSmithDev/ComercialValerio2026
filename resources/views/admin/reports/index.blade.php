@extends('layouts.app')

@section('title', $title)
@section('page', 'reports')

@section('content')
    @php
        $filters = match ($report) {
            'daily' => ['date' => $starts],
            'monthly' => ['month' => substr($starts, 0, 7)],
            default => ['from' => $starts, 'to' => $ends, 'top' => $top],
        };
    @endphp
    <div data-table-filter-scope>
        <x-modules.page-heading :title="$title">
            <x-slot:actions>
                <form method="post" action="{{ route('admin.reports.export', $report) }}">
                    <div hidden data-table-filter-part="export">
                        @csrf
                        @foreach ($filters as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                    </div>
                    <button class="btn btn-primary" type="submit">Exportar PDF</button>
                </form>
            </x-slot:actions>
        </x-modules.page-heading>

        <nav class="nav nav-pills gap-1 mb-3" aria-label="Tipos de reporte">
            @foreach (['daily' => 'Diario', 'monthly' => 'Mensual', 'rotation' => 'Rotación'] as $type => $label)
                <a class="nav-link {{ $report === $type ? 'active' : '' }}" href="{{ route('admin.reports.'.$type) }}" @if($report === $type) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <x-modules.filters :route="'admin.reports.'.$report" class="mb-3">
            @if ($report === 'daily')
                <x-modules.filter-field name="date" label="Fecha" type="date" :default="$starts" class="col-lg-3" />
            @elseif ($report === 'monthly')
                <x-modules.filter-field name="month" label="Mes" type="month" :default="$filters['month']" class="col-lg-3" />
            @else
                <x-modules.filter-field name="from" label="Desde" type="date" :default="$starts" class="col-lg-3" />
                <x-modules.filter-field name="to" label="Hasta" type="date" :default="$ends" class="col-lg-3" />
                <x-modules.filter-field name="top" label="Productos" type="number" :default="$top" :min="1" :max="100" class="col-lg-2" />
            @endif
        </x-modules.filters>

        @if ($report === 'monthly')
            <section class="card mb-3" aria-labelledby="report-month-chart">
                <div class="card-header"><h2 class="h5 mb-0" id="report-month-chart">Operaciones por día</h2></div>
                <div hidden data-activity-chart-source data-table-filter-part="activity">{{ json_encode($activity, JSON_THROW_ON_ERROR) }}</div>
                <div class="card-body" data-activity-chart aria-hidden="true" hidden></div>
            </section>
        @endif

        <div class="row g-3">
            @foreach ($tables as $table)
                <div class="col-12 {{ $report !== 'rotation' ? 'col-xl-6' : '' }}">
                    <section class="card h-100" aria-labelledby="report-table-{{ $loop->index }}">
                        <div class="card-header"><h2 class="h5 mb-0" id="report-table-{{ $loop->index }}">{{ $table['title'] }}</h2></div>
                        <div class="table-responsive" tabindex="0" role="region" aria-labelledby="report-table-{{ $loop->index }}">
                            <table class="table mb-0" aria-labelledby="report-table-{{ $loop->index }}">
                                <thead><tr>@foreach ($table['headers'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                                <tbody data-table-filter-part="report-{{ $loop->index }}">
                                    @forelse ($table['rows'] as $row)
                                        <tr>
                                            @foreach ($row as $cell)
                                                @if ($loop->first)<th scope="row">{{ $cell }}</th>@else<td>{{ $cell }}</td>@endif
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ count($table['headers']) }}" class="text-body-secondary">Sin datos para este periodo.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            @endforeach
        </div>
    </div>
@endsection
