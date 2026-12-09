@extends('layouts.app')

@section('title', 'Parámetros')
@section('page', 'settings')
@section('body-class', 'settings-page')

@section('content')
    <x-modules.page-heading title="Parámetros" description="Configura el bloqueo de acceso y los valores de pedidos." />
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="settings-layout">
        <div class="row g-4">
            <div class="col-lg-3">
                <nav class="settings-nav nav nav-pills flex-column" aria-label="Secciones de parámetros">
                    <a href="#access-settings" class="nav-link active" aria-current="location"><i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Acceso y bloqueo</a>
                    <a href="{{ route('admin.access-log.index') }}" class="nav-link"><i class="bi bi-activity me-2" aria-hidden="true"></i>Bitácora</a>
                </nav>
            </div>
            <div class="col-lg-9 settings-content">
                <section class="settings-section" id="access-settings" @metisDemo x-data="{ checked: false }" @endmetisDemo>
                    @metisDemo
                        <h2 class="h5">Acceso y bloqueo</h2>
                        <p class="text-muted">Prueba el formulario con valores ficticios.</p>
                        <form x-on:submit.prevent="checked = true" x-on:reset="checked = false" x-on:input="checked = false">
                        @foreach (['Intentos de muestra' => 3, 'Duración de muestra (minutos)' => 5] as $label => $value)
                            <div class="setting-item d-flex flex-wrap gap-2">
                                <label class="fw-semibold" for="demo-setting-{{ $loop->index }}">{{ $label }}</label>
                                <input class="form-control w-auto" type="number" id="demo-setting-{{ $loop->index }}" value="{{ $value }}" min="1" required>
                            </div>
                        @endforeach
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="reset" class="btn btn-outline-secondary">Restablecer muestra</button>
                            <button type="submit" class="btn btn-primary">Validar muestra</button>
                        </div>
                        <p class="alert alert-success mt-3 mb-0" role="status" x-show="checked" x-transition x-cloak>Valores de prueba validados.</p>
                        </form>
                    @else
                        <form method="post" action="{{ route('admin.settings.update') }}">
                            @csrf
                            @method('PUT')
                            @error('values')
                                <p class="alert alert-danger" role="alert">{{ $message }}</p>
                            @enderror
                            @foreach ($definitions as $key => $definition)
                                @if ($loop->first)
                                    <h2 class="h5">Acceso y bloqueo</h2>
                                @elseif ($key === 'DELIVERY_FEE')
                                    <h2 class="h5 mt-4">Pedidos</h2>
                                @endif
                                <div class="setting-item d-flex flex-wrap gap-2">
                                    <div class="setting-info">
                                        <label class="fw-semibold" for="{{ $key }}">{{ $definition['label'] }}</label>
                                    </div>
                                    <div>
                                        <input class="form-control w-auto @error('values.'.$key) is-invalid @enderror" type="number"
                                            name="values[{{ $key }}]" id="{{ $key }}" value="{{ old('values.'.$key, $parameters[$key] ?? '') }}"
                                            min="{{ $definition['decimal'] ? '0' : '1' }}" step="{{ $definition['decimal'] ? '0.01' : '1' }}" required
                                            @error('values.'.$key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
                                        @error('values.'.$key)
                                            <div class="invalid-feedback" id="{{ $key }}-error">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-primary mt-3">Guardar cambios</button>
                        </form>
                    @endmetisDemo
                </section>
            </div>
        </div>
    </div>
@endsection
