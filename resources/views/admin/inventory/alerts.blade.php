@extends('layouts.app')

@section('title', 'Alertas de stock')
@section('page', 'products')

@section('content')
    <x-modules.page-heading title="Alertas de stock" description="Revisa los productos bajo umbral y quién procesó cada alerta.">
        <x-slot:actions><a class="btn btn-outline-primary" href="{{ route('inventory.index') }}">Ver inventario</a></x-slot:actions>
    </x-modules.page-heading>
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <x-modules.records title="Registro de alertas" :columns="['Producto', 'Existencia al alertar', 'Umbral', 'Fecha', 'Estado', 'Acciones']"
        :paginator="$alerts" empty="No hay alertas de stock.">
        @foreach ($alerts as $alert)
            <tr>
                <th scope="row">{{ $alert->name }}</th>
                <td>{{ $alert->stock_base }} {{ $alert->unit }}</td>
                <td>{{ $alert->stock_threshold }}</td>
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
                <td>
                    @if ($alert->processed_at === null && $alert->status === 'InactiveThreshold' && $alert->category_active)
                        <a class="btn btn-sm btn-outline-warning" href="{{ route('admin.inventory.alerts.edit', $alert->product_id) }}">Procesar alerta<span class="visually-hidden"> de {{ $alert->name }}</span></a>
                    @elseif ($alert->processed_at === null)
                        <span class="text-body-secondary">Producto desactivado</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach
    </x-modules.records>
@endsection
