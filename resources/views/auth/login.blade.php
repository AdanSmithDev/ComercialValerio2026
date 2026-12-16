@extends('layouts.guest')

@section('title', "Ingresar — Comercial's Valerio")

@section('content')
    <div class="auth-layout">
        <div class="auth-scene" role="img" aria-label="Fachada turquesa de Comercial's Valerio"></div>
        @include('auth.aurora', ['placement' => 'background'])

        <main class="auth-main">
            @include('auth.aurora', ['placement' => 'top'])
            @include('auth.aurora', ['placement' => 'bottom'])

            <div class="auth-topbar">
                <a class="auth-brand" href="{{ route('home') }}" aria-label="Comercial Valerio, inicio">
                    <img class="auth-brand-mark" src="{{ asset('brand/valerio-header-icon.png') }}" alt="" width="128" height="128">
                    <span class="auth-brand-wordmark">
                        <img src="{{ asset('brand/valerio-header-wordmark.png') }}" alt="" width="300" height="127">
                    </span>
                </a>
                <x-layout.theme-toggle class="btn btn-sm btn-outline-secondary" />
            </div>

            <div class="auth-body" x-data="loginForm">
                <div class="auth-heading">
                    <span class="auth-heading-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                    <div>
                        <h1>Ingresar</h1>
                        <p>Accede con tu cuenta de trabajo.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div id="login-error" class="alert alert-danger py-2 px-3 small" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="auth-form" method="post" action="{{ route('login.store') }}" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
                    @csrf
                    <div class="auth-form-group">
                        <label class="form-label" for="username">Usuario</label>
                        <div class="auth-field">
                            <i class="bi bi-person auth-field-icon" aria-hidden="true"></i>
                            <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username"
                                   autocapitalize="none" spellcheck="false" required
                                   class="form-control @error('username') is-invalid @enderror" placeholder="Tu usuario"
                                   @error('username') aria-invalid="true" aria-describedby="login-error" @enderror>
                        </div>
                    </div>
                    <div class="auth-form-group">
                        <label class="form-label" for="password">Contraseña</label>
                        <div class="auth-field auth-password">
                            <i class="bi bi-lock auth-field-icon" aria-hidden="true"></i>
                            <input id="password" name="password" type="password" x-bind:type="showPassword ? 'text' : 'password'"
                                   x-on:keydown="checkCapsLock($event)" x-on:keyup="checkCapsLock($event)" x-on:blur="capsLock = false"
                                   autocomplete="current-password" class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Tu contraseña" required
                                   @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                            <button type="button" class="auth-password-toggle" x-on:click="togglePassword"
                                    aria-controls="password" aria-label="Mostrar" aria-pressed="false"
                                    x-bind:aria-label="showPassword ? 'Ocultar' : 'Mostrar'" x-bind:aria-pressed="showPassword" x-cloak>
                                <i class="bi bi-eye" x-bind:class="showPassword ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="auth-caps-note small mt-2 mb-0" role="status" x-cloak x-show="capsLock">
                            <i class="bi bi-arrow-up-square me-1" aria-hidden="true"></i>Bloq Mayús está activado.
                        </p>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" x-bind:disabled="submitting" x-bind:aria-busy="submitting">
                        <span class="spinner-border spinner-border-sm me-2" x-show="submitting" x-cloak aria-hidden="true"></span>
                        <span x-text="submitting ? 'Ingresando…' : 'Entrar'">Entrar</span>
                        <i class="bi bi-arrow-right" x-show="!submitting" aria-hidden="true"></i>
                    </button>
                </form>
                <p class="auth-footnote">Solicita tus credenciales a la administración.</p>
            </div>
        </main>

        <aside class="auth-presentation" aria-label="Comercial's Valerio">
            <div>
                <p class="auth-photo-title">El corazón digital<br> de tu negocio</p>
                <ul class="auth-features list-unstyled">
                    <li><span class="auth-feature-icon"><x-icon name="cart" /></span><span><strong>Ventas</strong><small>Controla tus ventas</small></span></li>
                    <li><span class="auth-feature-icon"><x-icon name="boxes" /></span><span><strong>Inventario</strong><small>Gestiona tus productos</small></span></li>
                    <li><span class="auth-feature-icon"><x-icon name="trend" /></span><span><strong>Reportes</strong><small>Analiza tu negocio</small></span></li>
                </ul>
                <span class="auth-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> El Sauce - Las Lomas, Piura</span>
            </div>
        </aside>
    </div>
@endsection
