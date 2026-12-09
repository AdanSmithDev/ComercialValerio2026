@props(['route'])

<form action="{{ route($route) }}" method="get" class="row g-2 align-items-end" aria-label="Filtros">
    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-2" role="alert">{{ $errors->first() }}</div>
        </div>
    @endif
    {{ $slot }}
    <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Filtrar</button>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route($route) }}">Limpiar</a>
    </div>
</form>
