<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — Comercial's Valerio</title>
    <x-layout.theme-init />
    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body class="admin-layout @yield('body-class')" data-page="@yield('page', 'dashboard')"
      @metisDemo data-metis-demo="{{ request()->route()?->getName() }}" @endmetisDemo>
    <a href="#main-content" class="skip-link">Ir al contenido</a>
    <div class="admin-app">
        <div class="admin-wrapper" id="admin-wrapper">
            <x-layout.topbar />
            <x-layout.sidebar />
            <div class="sidebar-backdrop" aria-hidden="true"></div>
            <main id="main-content" class="admin-main" tabindex="-1">
                <div class="container-fluid p-3 p-lg-4">
                    @metisDemo
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="status">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <span><strong>Demostración local.</strong> Datos ficticios y cambios temporales en esta pantalla.</span>
                        </div>
                    @endmetisDemo
                    @yield('content')
                </div>
            </main>
            <x-layout.footer />
        </div>
    </div>
</body>
</html>
