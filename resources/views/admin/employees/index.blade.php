@extends('layouts.app')

@section('title', 'Empleados')
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading title="Empleados" description="Personal y cuentas de acceso.">
        <x-slot:actions>
            @metisDemo
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-metis-action disabled data-bs-target="#employee-preview">
                    <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo empleado
                </button>
            @else
                <a class="btn btn-primary" href="{{ route('admin.employees.create') }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Nuevo empleado</a>
            @endmetisDemo
        </x-slot:actions>
    </x-modules.page-heading>
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($issuedPassword !== null)
        <div class="alert alert-warning" role="status" aria-label="Credenciales emitidas">
            <p class="mb-2">Copie estas credenciales y entréguelas al empleado por un canal privado. La clave se muestra una sola vez.</p>
            <dl class="mb-0">
                <dt>Usuario</dt>
                <dd><code>{{ $issuedUsername }}</code></dd>
                <dt>Clave provisional</dt>
                <dd class="mb-0"><code>{{ $issuedPassword }}</code></dd>
            </dl>
        </div>
    @endif
    @metisDemo
        <x-modules.overview :statistics="[['Empleados', 'users', 'primary'], ['Activos', 'user', 'success'], ['Inactivos', 'user', 'warning'], ['Altas recientes', 'activity', 'info']]"
            :charts="[['Altas de empleados', 'bar', 300], ['Estado de las cuentas', 'donut', 200]]" />
        <x-metis.demo-registry title="Cuentas de empleados" :columns="['Nombre', 'Usuario', 'Estado', 'Último ingreso']" :filters="[['q', 'Buscar empleado', 'search', null], ['status', 'Estado', 'select', ['active' => 'Activo', 'inactive' => 'Inactivo']]]" />
        <x-modules.preview-modal id="employee-preview" title="Nuevo empleado" :fields="[['Nombres'], ['Apellidos'], ['DNI'], ['Teléfono', 'tel'], ['Dirección']]" />
    @else
    <x-modules.records title="Cuentas de empleados" :columns="['Nombre', 'DNI', 'Teléfono', 'Usuario', 'Estado', 'Último ingreso', 'Acciones']"
        :paginator="$employees" empty="No se encontraron empleados con estos filtros.">
        <x-slot:filters>
            <x-modules.filters route="admin.employees.index">
                <x-modules.filter-field name="q" label="Buscar por nombre, teléfono, DNI o usuario" />
                <x-modules.filter-field name="status" label="Estado" :options="['active' => 'Activo', 'inactive' => 'Inactivo']" />
            </x-modules.filters>
        </x-slot:filters>
        @foreach ($employees as $employee)
            <tr>
                <th scope="row">{{ $employee->name }}</th>
                <td>{{ $employee->person?->dni ?? '—' }}</td>
                <td>{{ $employee->person?->phone ?? '—' }}</td>
                <td class="text-break">{{ $employee->username ?? '—' }}</td>
                <td><span @class(['badge', 'text-bg-success' => $employee->is_active, 'text-bg-secondary' => ! $employee->is_active])>{{ $employee->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                <td>{{ $employee->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                <x-modules.row-actions>
                    <x-modules.row-action :href="route('admin.employees.edit', $employee)" icon="pencil" tone="edit">Editar<span class="visually-hidden"> {{ $employee->name }}</span></x-modules.row-action>
                    <x-modules.row-action :href="route('admin.employees.credentials.edit', $employee)" icon="key">Credenciales<span class="visually-hidden"> de {{ $employee->name }}</span></x-modules.row-action>
                    <x-modules.row-action :href="route('admin.employees.status.confirm', $employee)" icon="power" :tone="$employee->is_active ? 'secondary' : 'success'">{{ $employee->is_active ? 'Desactivar' : 'Reactivar' }}<span class="visually-hidden"> {{ $employee->name }}</span></x-modules.row-action>
                    <x-modules.row-action :href="route('admin.employees.delete.confirm', $employee)" icon="trash" tone="danger">Eliminar<span class="visually-hidden"> {{ $employee->name }}</span></x-modules.row-action>
                </x-modules.row-actions>
            </tr>
        @endforeach
    </x-modules.records>
    @endmetisDemo
@endsection
