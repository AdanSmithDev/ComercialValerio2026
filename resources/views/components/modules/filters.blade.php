@props(['route'])

<form action="{{ route($route) }}" method="get" {{ $attributes->class(['records-filters']) }} aria-label="Filtros" data-table-filters>
    <div class="row g-2 align-items-end">
        {{ $slot }}
        <div class="col-auto">
            <x-modules.filter-clear :href="route($route)" data-table-filter-clear />
        </div>
    </div>
    <div class="mt-2" data-table-filter-error @if (! $errors->any()) hidden @endif>
        <div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>
    </div>
    <span class="visually-hidden" role="status" data-table-filter-status></span>
</form>
