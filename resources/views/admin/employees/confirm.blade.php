@extends('layouts.app')

@php($title = $deleting ? 'Eliminar empleado' : ($employee->is_active ? 'Desactivar empleado' : 'Reactivar empleado'))

@section('title', $title)
@section('page', 'users')
@section('body-class', 'user-management')

@section('content')
    <x-modules.page-heading :title="$title" :description="$employee->name" />

    <div class="card">
        <div class="card-body">
            @error('employee')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            @error('is_active')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            @if ($dependencies !== [])
                <p>La cuenta tiene registros asociados. Puede desactivarla para conservar su historial.</p>
                <ul class="mb-0">
                    @foreach ($dependencies as $dependency)
                        <li>{{ ucfirst($dependency) }}</li>
                    @endforeach
                </ul>
            @elseif ($deleting)
                <p class="mb-0">La eliminación de esta cuenta es definitiva.</p>
            @elseif ($employee->is_active)
                <p class="mb-0">El empleado perderá el acceso. Sus registros y su historial se conservarán.</p>
            @else
                <p class="mb-0">El empleado recuperará el acceso con sus credenciales vigentes.</p>
            @endif
        </div>
        <div class="card-footer d-flex gap-2">
            @if ($dependencies === [])
                <form method="post" action="{{ $deleting ? route('admin.employees.destroy', $employee) : route('admin.employees.status', $employee) }}">
                    @csrf
                    @method($deleting ? 'DELETE' : 'PATCH')
                    @unless ($deleting)
                        <input type="hidden" name="is_active" value="{{ $employee->is_active ? 0 : 1 }}">
                    @endunless
                    <button class="btn {{ $deleting ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $title }}</button>
                </form>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('admin.employees.index') }}">{{ $dependencies === [] ? 'Cancelar' : 'Volver' }}</a>
        </div>
    </div>
@endsection
