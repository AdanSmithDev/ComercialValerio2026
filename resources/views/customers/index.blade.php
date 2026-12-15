@extends('layouts.app')

@section('title', 'Clientes')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading title="Clientes" description="Contactos e historial.">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('customers.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo cliente</a>
        </x-slot:actions>
    </x-modules.page-heading>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @metisDemo
        <x-metis.demo-registry title="Clientes" :columns="['Cliente', 'DNI', 'Teléfono', 'Dirección', 'Estado']"
            :filters="[['q', 'Buscar por nombre o DNI', 'search', null], ['status', 'Estado', 'select', ['active' => 'Activo', 'inactive' => 'Inactivo']]]" />
    @else
    <x-modules.records title="Registro de clientes"
        :columns="['Cliente', 'DNI', 'Teléfono', 'Dirección', 'Estado', 'Acciones']"
        :paginator="$customers" empty="No se encontraron clientes con estos filtros.">
        <x-slot:filters>
            <x-modules.filters route="customers.index">
                <x-modules.filter-field name="q" label="Buscar por nombre, teléfono o DNI" placeholder="Buscar cliente…" class="records-wide-field" />
                <x-modules.filter-field name="status" label="Estado" :options="['active' => 'Activo', 'inactive' => 'Inactivo']" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($customers as $customer)
            <tr>
                <th scope="row">{{ $customer->person->first_names }} {{ $customer->person->last_names }}</th>
                <td>{{ $customer->person->dni }}</td>
                <td>{{ $customer->person->phone ?? '—' }}</td>
                <td>{{ $customer->address }}</td>
                <td><span @class(['badge', 'text-bg-success' => $customer->is_active, 'text-bg-secondary' => ! $customer->is_active])>{{ $customer->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                <x-modules.row-actions>
                    <x-modules.row-action :href="route('customers.history', $customer)" icon="clock-history">Historial<span class="visually-hidden"> de {{ $customer->person->first_names }} {{ $customer->person->last_names }}</span></x-modules.row-action>
                    @can('update', $customer)
                        <x-modules.row-action :href="route('customers.edit', $customer)" icon="pencil" tone="edit">Editar<span class="visually-hidden"> cliente {{ $customer->person->dni }}</span></x-modules.row-action>
                        <x-modules.row-action :href="route('customers.status.confirm', $customer)" icon="power" :tone="$customer->is_active ? 'secondary' : 'success'">{{ $customer->is_active ? 'Desactivar' : 'Reactivar' }}<span class="visually-hidden"> cliente {{ $customer->person->dni }}</span></x-modules.row-action>
                        @can('delete', $customer)
                            <x-modules.row-action :href="route('customers.delete.confirm', $customer)" icon="trash" tone="danger">Eliminar<span class="visually-hidden"> cliente {{ $customer->person->dni }}</span></x-modules.row-action>
                        @endcan
                    @endcan
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
    @endmetisDemo
@endsection
