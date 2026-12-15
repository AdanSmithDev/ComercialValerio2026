<header class="admin-header">
    <nav class="navbar navbar-expand-lg bg-white border-bottom" aria-label="Barra principal">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}" aria-label="Comercial's Valerio, inicio">
                <img class="valerio-header-mark" src="{{ asset('brand/valerio-header-icon.png') }}" alt="" width="128" height="128">
                <span class="valerio-header-wordmark d-none d-md-block">
                    <img src="{{ asset('brand/valerio-header-wordmark.png') }}" alt="" width="300" height="127">
                </span>
            </a>
            <button class="hamburger-menu" type="button" data-sidebar-toggle data-metis-action disabled aria-label="Menú lateral" aria-controls="admin-sidebar" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>

            <div class="search-container flex-grow-1 mx-4" x-data="searchComponent" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                <div class="position-relative">
                    <input type="search" class="form-control" placeholder="Buscar… (Ctrl+K)" x-model="query"
                           x-on:input="open = true; search()" x-on:focus="open = true" data-search-input aria-label="Buscar sección">
                    <i class="bi bi-search position-absolute top-50 end-0 translate-middle-y me-3" aria-hidden="true"></i>
                    <div x-show="open && query.trim().length >= 2" x-cloak x-transition
                         class="position-absolute top-100 start-0 w-100 bg-body border rounded-2 shadow-lg mt-1 z-3">
                        <template x-for="result in results" x-bind:key="result.title">
                            <a x-bind:href="result.url" class="d-flex gap-2 align-items-center px-3 py-2 border-bottom text-decoration-none text-body">
                                <i class="bi bi-file-text text-muted" aria-hidden="true"></i><span x-text="result.title"></span>
                                <small class="ms-auto text-muted">Página</small>
                            </a>
                        </template>
                        <p x-show="!isLoading && results.length === 0" class="mb-0 px-3 py-2 text-body-secondary" role="status">No se encontró esa sección.</p>
                    </div>
                </div>
            </div>

            <div class="navbar-nav flex-row">
                @can('access-sales')
                    @if (request()->routeIs('sales.create'))
                        <a class="btn pos-header-link" href="{{ route('sales.index', request()->boolean('metis_demo') ? ['metis_demo' => 1] : []) }}">
                            <i class="bi bi-list-check" aria-hidden="true"></i><span class="d-none d-sm-inline ms-2">Ventas</span>
                            <span class="visually-hidden d-sm-none">Ventas</span>
                        </a>
                        <a class="btn pos-header-link" href="{{ route('dashboard') }}">
                            <x-icon name="dashboard" /><span class="d-none d-sm-inline ms-2">Dashboard</span>
                            <span class="visually-hidden d-sm-none">Dashboard</span>
                        </a>
                    @else
                        <a class="btn valerio-pos-link" href="{{ route('sales.create', request()->boolean('metis_demo') ? ['metis_demo' => 1] : []) }}">
                            <x-icon name="cart" /><span class="ms-2">Caja</span>
                        </a>
                    @endif
                @endcan
                <div>
                    <x-layout.theme-toggle class="btn btn-outline-secondary me-2" />
                </div>
                <button class="btn btn-outline-secondary me-2 d-none d-lg-inline-block" type="button"
                        data-fullscreen-toggle data-bs-toggle="tooltip" data-bs-placement="bottom"
                        title="Pantalla completa" aria-label="Pantalla completa">
                    <i class="bi bi-arrows-fullscreen icon-hover" aria-hidden="true"></i>
                </button>
                @metisDemo
                @unless (request()->routeIs('sales.create'))
                <div class="dropdown me-2">
                    <button class="btn btn-outline-secondary position-relative" type="button" data-bs-toggle="dropdown" data-metis-action disabled
                            aria-expanded="false" aria-label="Notificaciones">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h2 class="dropdown-header">Notificaciones</h2></li>
                        <li><span class="dropdown-item-text text-body-secondary">Sin notificaciones disponibles.</span></li>
                    </ul>
                </div>
                @endunless
                @endmetisDemo
                <div class="dropdown">
                    <button class="btn btn-outline-secondary d-flex align-items-center" type="button" data-bs-toggle="dropdown" data-metis-action disabled
                            aria-expanded="false" aria-label="Menú de usuario">
                        <img src="{{ asset('brand/avatar-placeholder.svg') }}" alt="" width="24" height="24" class="rounded-circle">
                        <span class="d-none d-md-inline text-truncate user-menu-name">{{ auth()->user()->name }}</span>
                        <i class="bi bi-chevron-down ms-1 d-none d-sm-inline" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <span class="dropdown-header">{{ auth()->user()->name }} · {{ auth()->user()->role === 'Administrator' ? 'Administrador' : 'Empleado' }}</span>
                        <hr class="dropdown-divider">
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Cerrar sesión</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>
