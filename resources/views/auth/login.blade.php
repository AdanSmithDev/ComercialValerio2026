@extends('layouts.guest')

@section('title', "Ingresar — Comercial's Valerio")

@section('content')
    <div class="auth-layout">
        <main class="auth-main">
            <div class="auth-topbar">
                <a class="auth-brand" href="{{ route('home') }}">
                    <img src="{{ asset('brand/metis-logo.svg') }}" alt="" width="28" height="28">
                    <span>Comercial's Valerio</span>
                </a>
                <x-layout.theme-toggle class="btn btn-sm btn-outline-secondary" />
            </div>

            <div class="auth-body" x-data="loginForm">
                <div class="auth-heading">
                    <h1>Ingresar</h1>
                    <p>Usa tus credenciales para acceder al panel.</p>
                </div>

                @if ($errors->any())
                    <div id="login-error" class="alert alert-danger py-2 px-3 small" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="auth-form" method="post" action="{{ route('login.store') }}" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="username">Usuario</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username"
                               autocapitalize="none" spellcheck="false" required
                               class="form-control @error('username') is-invalid @enderror" placeholder="Tu usuario"
                               @error('username') aria-invalid="true" aria-describedby="login-error" @enderror>
                    </div>
                    <div class="mb-4">
                        <div class="form-label-row">
                            <label class="form-label" for="password">Contraseña</label>
                        </div>
                        <div class="auth-password">
                            <input id="password" name="password" type="password" x-bind:type="showPassword ? 'text' : 'password'"
                                   autocomplete="current-password" class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Tu contraseña" required
                                   @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                            <button type="button" class="auth-password-toggle" x-on:click="togglePassword"
                                    aria-controls="password" aria-label="Mostrar" aria-pressed="false"
                                    x-bind:aria-label="showPassword ? 'Ocultar' : 'Mostrar'" x-bind:aria-pressed="showPassword" x-cloak>
                                <i class="bi bi-eye" x-bind:class="showPassword ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" x-bind:disabled="submitting">
                        <span class="spinner-border spinner-border-sm me-2" x-show="submitting" x-cloak aria-hidden="true"></span>
                        <span x-text="submitting ? 'Ingresando…' : 'Entrar'">Entrar</span>
                    </button>
                </form>
                <p class="auth-footnote">Solicita tus credenciales a la administración.</p>
            </div>

            <p class="auth-legal">Acceso exclusivo para personal autorizado. <x-template-credit /></p>
        </main>

        <aside class="auth-aside" aria-label="Información del sistema">
            <div class="auth-aside-inner">
                <p class="auth-quote">Gestión de Comercial's Valerio.</p>
                <ul class="auth-points">
                    <li><i class="bi bi-check" aria-hidden="true"></i><span>Consulta el panel al iniciar sesión.</span></li>
                    <li><i class="bi bi-check" aria-hidden="true"></i><span>Las opciones disponibles dependen de tu rol.</span></li>
                    <li><i class="bi bi-check" aria-hidden="true"></i><span>Los intentos de acceso quedan registrados.</span></li>
                </ul>
                <dl class="auth-stats">
                    <div><dt>1994</dt><dd>Inicio del negocio</dd></div>
                    <div><dt>2012</dt><dd>Formalización</dd></div>
                    <div><dt>2</dt><dd>Roles de acceso</dd></div>
                </dl>
            </div>
        </aside>
    </div>
@endsection
