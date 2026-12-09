@extends('layouts.app')

@section('title', 'Bitácora')
@section('page', 'security')
@section('body-class', 'security-page')

@section('content')
    <x-modules.page-heading title="Bitácora" description="Consulta de los intentos de ingreso registrados por Laravel." />

    @metisDemo
        <x-metis.demo-registry title="Accesos al sistema" :columns="['Fecha y hora', 'Usuario ingresado', 'Resultado', 'Dirección IP']" :filters="[['q', 'Buscar cuenta', 'search', null], ['result', 'Resultado', 'select', ['success' => 'Exitoso', 'failure' => 'Fallido']], ['from', 'Desde', 'date', null], ['to', 'Hasta', 'date', null]]" />
    @else
    <x-modules.records title="Accesos al sistema" :columns="['Fecha y hora', 'Usuario ingresado', 'Resultado', 'Dirección IP']"
        :paginator="$logs" empty="No hay intentos de acceso para los filtros seleccionados.">
        <x-slot:filters>
            <x-modules.filters route="admin.access-log.index">
                <x-modules.filter-field name="user_id" label="Cuenta" :options="$accounts->mapWithKeys(fn ($account) => [$account->id => $account->name.' · '.$account->username])->all()" placeholder="Todas las cuentas" />
                <x-modules.filter-field name="result" label="Resultado" :options="['success' => 'Exitoso', 'failure' => 'Fallido']" />
                <x-modules.filter-field name="from" label="Desde" type="date" />
                <x-modules.filter-field name="to" label="Hasta" type="date" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($logs as $log)
            <tr>
                <td>{{ $log->created_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
                <th scope="row" class="text-break">{{ $log->attempted_username }}</th>
                <td><span @class(['badge', 'text-bg-success' => $log->result === 'success', 'text-bg-danger' => $log->result === 'failure'])>{{ match ($log->result) { 'success' => 'Exitoso', 'failure' => 'Fallido', default => 'Desconocido' } }}</span></td>
                <td>{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @endforeach
    </x-modules.records>
    @endmetisDemo
@endsection
